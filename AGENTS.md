# AGENTS.md — ikimukti/laravue

Fork publik dari [tuandm/laravue](https://github.com/tuandm/laravue) (dashboard admin
Laravel 7 + Vue 2 + Element UI, lisensi MIT upstream — jangan diganti). Branch default
`master`. Satu-satunya commit lokal di luar upstream saat audit 2026-12-28 adalah
pipeline Woodpecker smoke (`.woodpecker.yaml`).

## Aturan kerja di fork ini

- Hormati lisensi MIT upstream dan atribusi penulis asli; jangan melisensikan ulang.
- Perubahan yang juga berguna untuk upstream sebaiknya diusulkan ke upstream, bukan
  hanya menumpuk divergensi di fork.
- Stack lama (PHP ^7.2.5, Laravel ^7.0, Vue 2.6.10) sudah EOL: jangan deploy ke
  produksi apa adanya; lihat issue audit soal upgrade.
- Jangan commit secret: `.env`, `docker/docker.env` berisi nilai nyata, APP_KEY,
  JWT_SECRET, kredensial DB. Seeder membuat akun demo berpassword default yang
  diketahui publik — wajib diganti/dinonaktifkan di lingkungan mana pun yang nyata.
- Jangan menjalankan kode dari repo ini di mesin yang tidak tepercaya tanpa sandbox.

## Perintah (dari README upstream, belum diverifikasi ulang di audit ini)

- Backend: `composer install`, salin `.env.example` ke `.env`, `php artisan key:generate`,
  `php artisan migrate --seed`, `php artisan serve`.
- Frontend (Vite 7 + Vue 2.7 sejak tahap 6): `npm install`, `npm run dev` / `npm run build`.
- Test: `vendor/bin/phpunit` (baru 2 test contoh), frontend tanpa eslint sejak tahap 6.

## Issue

Pakai template di `.github/ISSUE_TEMPLATE/`; setiap temuan wajib bukti yang bisa
dicek ulang (file/baris, output perintah, hash commit). Nilai secret tidak pernah
ditulis di issue — cukup file/baris dan jenisnya, nilai disamarkan.
