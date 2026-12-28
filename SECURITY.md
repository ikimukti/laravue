# Security Policy — ikimukti/laravue

Repo ini fork publik dari tuandm/laravue dengan stack EOL (Laravel 7, Vue 2, PHP 7.2).
Jangan deploy apa adanya ke produksi.

## Melaporkan kerentanan

Buka issue dengan template audit/bug tanpa menyertakan nilai secret, token, atau
data pribadi. Sebutkan file/baris, dampak, dan langkah reproduksi yang aman.
Untuk kerentanan di kode upstream, laporkan juga ke proyek upstream tuandm/laravue.

## Catatan yang sudah diketahui (audit 2026-12-28)

- `docker/docker.env` ter-track dan memuat APP_KEY/JWT_SECRET non-kosong.
- Seeder membuat akun demo dengan password default publik.
- CORS `allowed_origins: ['*']` dengan `supports_credentials: true` di `config/cors.php`.
Detail dan tindak lanjutnya ada di issue audit repo ini.
