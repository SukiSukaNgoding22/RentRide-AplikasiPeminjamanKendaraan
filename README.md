# RentRide — Vehicle Rental Management System

RentRide adalah aplikasi manajemen penyewaan kendaraan (**mobil dan motor**) berbasis web untuk satu perusahaan rental kendaraan. Aplikasi dibangun menggunakan **Laravel 12** (MVC + Service Layer), **Blade + Tailwind CSS v4**, **MySQL 8.0**, serta **Docker Compose** (Nginx Alpine + PHP 8.3-FPM).

## Fitur Utama

### Customer
- Registrasi, login, logout, dan pengelolaan profil (foto profil, identitas KTP/SIM, ubah kata sandi).
- Katalog mobil & motor dengan pencarian (nama/merek/tipe), filter kategori, transmisi, urutan harga, dan filter ketersediaan berdasarkan rentang tanggal.
- Detail kendaraan lengkap dengan galeri foto dan kalkulator ketersediaan + estimasi biaya.
- Pemesanan kendaraan dengan proteksi konflik jadwal (*DB transaction* + *row-level locking*), kode booking unik, snapshot harga, batas waktu pembayaran otomatis (*auto-expiry*), dan pembatalan booking.
- Informasi transfer bank manual, unggah bukti pembayaran (tersimpan di *private storage*), riwayat pembayaran, serta unggah ulang bukti jika pembayaran ditolak.

### Admin (Sidebar Panel)
- Dashboard statistik menyeluruh (armada, pengguna, pemesanan, penyewaan aktif, pembayaran menunggu verifikasi, pendapatan terverifikasi, 5 kendaraan terpopuler, dan booking terbaru).
- CRUD Kategori Kendaraan dan CRUD Kendaraan beserta upload multi-foto, pemilihan foto utama, dan *soft delete*.
- Manajemen Pemesanan dan Verifikasi / Penolakan Pembayaran (disertai alasan penolakan & pembuatan otomatis jadwal rental saat terverifikasi).
- Pemantauan & audit Penyewaan (Rental), inspeksi kendaraan, dan biaya tambahan.
- Laporan penyewaan & pendapatan berdasarkan periode serta peringkat kendaraan paling sering disewa.
- Manajemen akun Customer & Petugas (tambah, ubah, aktifkan/nonaktifkan akun).
- Pengaturan aplikasi (identitas perusahaan, rekening bank, batas waktu bayar, toleransi keterlambatan, dan tarif denda per jam).

### Petugas / Staff (Sidebar Panel)
- Dashboard operasional & jadwal penyewaan (Siap Serah Terima, Sedang Disewa, Riwayat Pengembalian).
- Proses serah terima kendaraan dengan verifikasi identitas penyewa dan inspeksi sebelum sewa (*pre-rental*) beserta upload foto kondisi.
- Proses pengembalian kendaraan dengan inspeksi sesudah sewa (*post-rental*), kalkulasi estimasi denda keterlambatan otomatis, serta pencatatan & pelunasan biaya tambahan (`late_fee`, `damage_fee`, `fuel_fee`, `other`).

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 12 (Eloquent ORM, Form Request Validation, Service Layer, RBAC Middleware)
- **Frontend:** Blade, HTML5, CSS3, Vanilla JavaScript, Tailwind CSS v4 (Vite)
- **Database:** MySQL 8.0
- **Infrastructure:** Docker, Docker Compose, Nginx Alpine, PHP-FPM, phpMyAdmin (opsional)

## Arsitektur Docker

```text
Browser → Nginx (port 8080) → PHP-FPM (app:9000) → Laravel → MySQL 8.0 (rentride-net)
```

Database MySQL berjalan di jaringan internal `rentride-net` dan tidak diekspos ke port publik host.

## Instalasi & Menjalankan Lokal

### Prasyarat
- Docker Engine / Docker Desktop dengan Docker Compose v2
- Git

### Langkah Setup
```bash
# 1. Clone repository
git clone https://github.com/SukiSukaNgoding22/RentRide-AplikasiPeminjamanKendaraan.git
cd RentRide-AplikasiPeminjamanKendaraan

# 2. Salin environment template lalu atur DB_PASSWORD & DB_ROOT_PASSWORD di .env
cp .env.example .env

# 3. Build dan jalankan container (tambahkan --profile tools untuk phpMyAdmin)
docker compose up -d --build

# 4. Instal dependensi PHP & frontend, generate key, storage link, migrasi + seeder, dan build asset
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan storage:link
docker compose exec app php artisan migrate --seed
docker compose exec app npm install
docker compose exec app npm run build
```

## Akses Aplikasi & Akun Demo

- **Aplikasi:** `http://localhost:8080`
- **phpMyAdmin (opsional, `--profile tools`):** `http://localhost:8081`

Akun default dari seeder (kata sandi default: `password`, dapat disesuaikan via `SEED_DEFAULT_PASSWORD` di `.env`):
- **Admin:** `admin@rentride.local` → `/admin/dashboard`
- **Petugas:** `staff@rentride.local` → `/staff/dashboard`
- **Customer:** `customer@rentride.local` → `/customer/dashboard`

## Pengujian & Perintah Berguna

```bash
# Jalankan seluruh automated tests (PHPUnit)
docker compose exec app php artisan test

# Cek & rapikan format kode PHP (Laravel Pint)
docker compose exec app ./vendor/bin/pint --test

# Jalankan pembatalan otomatis booking kedaluwarsa secara manual
docker compose exec app php artisan bookings:expire

# Mode development Vite (hot reload)
docker compose exec app npm run dev -- --host 0.0.0.0

# Hentikan container
docker compose down
```
