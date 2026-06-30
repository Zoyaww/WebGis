# Dashboard Statistik Stunting

Dashboard admin sudah dipisahkan dari data mentah yang sebelumnya ditulis langsung di Blade.

## Perubahan utama

- Data statistik 2023–2025 disimpan di `database/data/stunting_statistics.json`.
- Seeder memasukkan data ke tabel `stunting_statistics`.
- Dashboard memakai `AdminDashboardController`.
- CSS dan JavaScript dipisahkan ke folder `public`.
- CRUD dan tabel `stuntings` lama tetap dipertahankan untuk data titik WebGIS.

## Menjalankan project

```bash
composer install
npm install
php artisan migrate
php artisan db:seed
php artisan optimize:clear
npm run build
php artisan serve
```

Dashboard admin:

```text
http://127.0.0.1:8000/admin/dashboard
```

Akun admin hasil seeder:

```text
Username: admin
Password: password
```

Jika database lama sudah berisi data dan tidak ingin menjalankan seluruh seeder, jalankan hanya statistik:

```bash
php artisan migrate
php artisan db:seed --class=StuntingStatisticSeeder
```
