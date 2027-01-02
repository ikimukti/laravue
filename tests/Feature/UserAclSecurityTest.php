<?php

namespace Tests\Feature;

use App\Laravue\Acl;
use App\Laravue\Models\Role;
use App\Laravue\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Matriks izin + regresi issue #6 #12 #13 #15 #17. */
class UserAclSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email, string $role): User
    {
        $user = User::create([
            'name' => 'Pengguna Uji', 'email' => $email,
            'password' => Hash::make('password-awal'),
        ]);
        $user->syncRoles([Role::findByName($role, 'api')]);
        return $user;
    }

    public function test_tamu_ditolak_dan_fake_api_tidak_publik(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->getJson('/api/articles')->assertUnauthorized();
    }

    public function test_user_biasa_tidak_bisa_kelola_user_lain_tapi_bisa_profil_sendiri(): void
    {
        $user = $this->makeUser('user@example.test', Acl::ROLE_USER);
        $other = $this->makeUser('lain@example.test', Acl::ROLE_USER);

        $this->actingAs($user, 'sanctum')->getJson('/api/users')->assertForbidden();
        $this->actingAs($user, 'sanctum')->putJson('/api/users/' . $other->id, [
            'name' => 'Diubah', 'email' => $other->email,
        ])->assertForbidden();
        $this->actingAs($user, 'sanctum')->putJson('/api/users/' . $user->id, [
            'name' => 'Nama Baru', 'email' => $user->email,
        ])->assertOk();
        // Eskalasi role sendiri ditolak.
        $this->actingAs($user, 'sanctum')->putJson('/api/users/' . $user->id, [
            'name' => 'Nama Baru', 'email' => $user->email, 'roles' => [Acl::ROLE_ADMIN],
        ])->assertForbidden();
        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_direct_permission_diakui_has_permission(): void
    {
        $user = $this->makeUser('direct@example.test', Acl::ROLE_USER);
        $other = $this->makeUser('target@example.test', Acl::ROLE_VISITOR);
        $user->givePermissionTo(Acl::PERMISSION_USER_MANAGE);
        $this->assertTrue($user->fresh()->hasPermission(Acl::PERMISSION_USER_MANAGE));
        $this->actingAs($user, 'sanctum')->putJson('/api/users/' . $other->id, [
            'name' => 'Target Baru', 'email' => $other->email,
        ])->assertOk();
    }

    public function test_store_role_tidak_valid_422_tanpa_user_yatim_dan_edit_role_tersimpan(): void
    {
        $manager = $this->makeUser('manager@example.test', Acl::ROLE_MANAGER);
        $this->actingAs($manager, 'sanctum')->postJson('/api/users', [
            'name' => 'Baru', 'email' => 'baru@example.test',
            'password' => 'password-baru', 'confirmPassword' => 'password-baru',
            'roles' => ['role-ngawur'],
        ])->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.test']);

        $victim = $this->makeUser('korban@example.test', Acl::ROLE_VISITOR);
        $this->actingAs($manager, 'sanctum')->putJson('/api/users/' . $victim->id, [
            'name' => 'Korban', 'email' => $victim->email, 'roles' => [Acl::ROLE_EDITOR],
        ])->assertOk();
        $this->assertTrue($victim->fresh()->hasRole(Acl::ROLE_EDITOR));
    }

    public function test_destroy_diri_sendiri_ditolak_dan_token_dicabut(): void
    {
        $manager = $this->makeUser('manager@example.test', Acl::ROLE_MANAGER);
        $this->actingAs($manager, 'sanctum')
            ->deleteJson('/api/users/' . $manager->id)->assertStatus(422);

        $victim = $this->makeUser('korban@example.test', Acl::ROLE_VISITOR);
        $victim->createToken('uji');
        $this->actingAs($manager, 'sanctum')
            ->deleteJson('/api/users/' . $victim->id)->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
