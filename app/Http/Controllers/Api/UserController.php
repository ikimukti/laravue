<?php
/**
 * File UserController.php
 *
 * @author Tuan Duong <bacduong@gmail.com>
 * @package Laravue
 * @version 1.0
 */

namespace App\Http\Controllers\Api;

use App\Http\Resources\PermissionResource;
use App\Http\Resources\UserResource;
use App\Laravue\JsonResponse;
use App\Laravue\Models\Permission;
use App\Laravue\Models\Role;
use App\Laravue\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Validator;

/**
 * Class UserController
 *
 * @package App\Http\Controllers\Api
 */
class UserController extends BaseController
{
    const ITEM_PER_PAGE = 15;

    /**
     * Display a listing of the user resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response|ResourceCollection
     */
    public function index(Request $request)
    {
        $searchParams = $request->all();
        $userQuery = User::query();
        $limit = min(100, max(1, (int) Arr::get($searchParams, 'limit', static::ITEM_PER_PAGE)));
        $role = Arr::get($searchParams, 'role', '');
        $keyword = addcslashes((string) Arr::get($searchParams, 'keyword', ''), '%_\\');

        if (!empty($role)) {
            $userQuery->whereHas('roles', function($q) use ($role) { $q->where('name', $role); });
        }

        if (!empty($keyword)) {
            $userQuery->where(function ($query) use ($keyword) {
                $query->where('name', 'LIKE', '%' . $keyword . '%')
                    ->orWhere('email', 'LIKE', '%' . $keyword . '%');
            });
        }

        return UserResource::collection($userQuery->paginate($limit));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            array_merge(
                $this->getValidationRules(),
                [
                    'password' => ['required', 'min:8'],
                    'confirmPassword' => 'same:password',
                ]
            )
        );
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Kontrak role tunggal/plural disamakan + tervalidasi exists,
        // create+syncRoles dalam transaksi: tidak ada user yatim (#12).
        $roleNames = $this->requestedRoleNames($request);
        if ($roleNames === []) {
            return response()->json(['errors' => ['roles' => ['Role wajib dipilih']]], 422);
        }
        $user = DB::transaction(function () use ($request, $roleNames) {
            $user = User::create([
                'name' => $request->get('name'),
                'email' => $request->get('email'),
                'password' => Hash::make($request->get('password')),
            ]);
            $user->syncRoles($roleNames);
            return $user;
        });
        return new UserResource($user);
    }

    /**
     * Display the specified resource.
     *
     * @param  User $user
     * @return UserResource|\Illuminate\Http\JsonResponse
     */
    public function show(User $user)
    {
        return new UserResource($user);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param User    $user
     * @return UserResource|\Illuminate\Http\JsonResponse
     */
    public function update(Request $request, User $user)
    {
        $currentUser = Auth::user();
        $isSelf = $currentUser && $currentUser->id === $user->id;
        $canManage = $currentUser
            && ($currentUser->isAdmin() || $currentUser->hasPermission(\App\Laravue\Acl::PERMISSION_USER_MANAGE));
        // Admin hanya boleh diubah dirinya sendiri; orang lain tidak (#6).
        if ($user->isAdmin() && !$isSelf) {
            return response()->json(['error' => 'Admin can not be modified'], 403);
        }
        if (!$isSelf && !$canManage) {
            return response()->json(['error' => 'Permission denied'], 403);
        }

        $validator = Validator::make($request->all(), array_merge(
            $this->getValidationRules(false),
            [
                'password' => ['nullable', 'min:8', 'confirmed'],
                'current_password' => ['nullable', 'string'],
            ]
        ));
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        $email = $request->get('email');
        $found = User::where('email', $email)->first();
        if ($found && $found->id !== $user->id) {
            return response()->json(['errors' => ['email' => ['Email has been taken']]], 422);
        }

        $passwordChanges = $request->filled('password');
        if ($passwordChanges && $isSelf
            && !Hash::check((string) $request->get('current_password'), $user->password)) {
            return response()->json(
                ['errors' => ['current_password' => ['Password saat ini wajib benar untuk mengganti password.']]],
                422
            );
        }

        // Role hanya berubah oleh pemegang manage user, bukan diri
        // sendiri, dan benar-benar disimpan (issue #12).
        $roleNames = null;
        if ($request->has('roles') || $request->has('role')) {
            if (!$canManage || $isSelf) {
                return response()->json(['error' => 'Permission denied'], 403);
            }
            $roleNames = $this->requestedRoleNames($request);
        }

        DB::transaction(function () use ($user, $request, $email, $passwordChanges, $roleNames) {
            $user->name = $request->get('name');
            $user->email = $email;
            if ($passwordChanges) {
                $user->password = Hash::make($request->get('password'));
            }
            $user->save();
            if ($roleNames !== null) {
                $user->syncRoles($roleNames);
            }
        });
        if ($passwordChanges) {
            $user->tokens()->delete();
        }
        return new UserResource($user->fresh());
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param User    $user
     * @return UserResource|\Illuminate\Http\JsonResponse
     */
    public function updatePermissions(Request $request, User $user)
    {
        if ($user === null) {
            return response()->json(['error' => 'User not found'], 404);
        }

        if ($user->isAdmin()) {
            return response()->json(['error' => 'Admin can not be modified'], 403);
        }

        $permissionIds = $request->get('permissions', []);
        $rolePermissionIds = array_map(
            function($permission) {
                return $permission['id'];
            },

            $user->getPermissionsViaRoles()->toArray()
        );

        $newPermissionIds = array_diff($permissionIds, $rolePermissionIds);
        $permissions = Permission::allowed()->whereIn('id', $newPermissionIds)->get();
        $user->syncPermissions($permissions);
        return new UserResource($user);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  User $user
     * @return \Illuminate\Http\Response
     */
    public function destroy(User $user)
    {
        if ($user->isAdmin()) {
            return response()->json(['error' => 'Ehhh! Can not delete admin user'], 403);
        }
        $currentUser = Auth::user();
        if ($currentUser && $currentUser->id === $user->id) {
            return response()->json(['error' => 'Tidak boleh menghapus akun sendiri'], 422);
        }
        // Manajer izin terakhir tidak boleh dihapus (issue #15).
        foreach ([\App\Laravue\Acl::PERMISSION_USER_MANAGE, \App\Laravue\Acl::PERMISSION_PERMISSION_MANAGE] as $permission) {
            try {
                if ($user->hasPermissionTo($permission)
                    && User::permission($permission)->count() <= 1) {
                    return response()->json(['error' => 'Tidak boleh menghapus pemegang izin terakhir'], 422);
                }
            } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
                // Permission belum di-seed; lanjut.
            }
        }

        try {
            DB::transaction(function () use ($user) {
                $user->tokens()->delete();
                $user->syncRoles([]);
                $user->syncPermissions([]);
                $user->delete();
            });
        } catch (\Exception $ex) {
            Log::error('user.destroy.failed', ['user_id' => $user->id, 'error' => $ex->getMessage()]);
            return response()->json(['error' => 'Gagal menghapus user'], 500);
        }
        return response()->json(null, 204);
    }

    public function permissions(User $user)
    {
        try {
            return new JsonResponse([
                'user' => PermissionResource::collection($user->getDirectPermissions()),
                'role' => PermissionResource::collection($user->getPermissionsViaRoles()),
            ]);
        } catch (\Exception $ex) {
            Log::error('user.permissions.failed', ['user_id' => $user->id, 'error' => $ex->getMessage()]);
            return response()->json(['error' => 'Gagal membaca permission user'], 500);
        }
    }

    /** Nama role dari `roles` (array) atau `role` (tunggal), tervalidasi. */
    private function requestedRoleNames(Request $request): array
    {
        $names = $request->get('roles');
        if (!is_array($names) || $names === []) {
            $names = array_filter([$request->get('role')]);
        }
        return array_values(array_unique($names));
    }

    /**
     * @param bool $isNew
     * @return array
     */
    private function getValidationRules($isNew = true)
    {
        return [
            'name' => 'required',
            'email' => $isNew ? 'required|email|unique:users' : 'required|email',
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
        ];
    }
}
