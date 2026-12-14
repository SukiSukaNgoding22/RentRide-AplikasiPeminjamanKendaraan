# RentRide — Vehicle Rental Management System

RentRide adalah aplikasi manajemen penyewaan kendaraan (motor dan mobil) berbasis web untuk satu perusahaan rental kendaraan, dibangun dengan **Laravel 12**, **Blade + Tailwind CSS**, **MySQL 8.0**, serta **Docker Compose** (Nginx + PHP-FPM).

## Dokumentasi Proyek

- [PRD — Product Requirements Document](.ai/PRD.md): Spesifikasi produk, arsitektur sistem, tech stack, aturan bisnis, alur status, roadmap, dan ruang lingkup MVP.
- [ERD — Entity Relationship Diagram](.ai/ERD.md): Skema 12 tabel MySQL, daftar enum, constraint integritas, dan relasi antar entitas.
- [AGENTS.md](AGENTS.md): Aturan dan alur kerja pengembangan untuk AI agent.

## User Roles

- **Customer:** Mencari kendaraan, mengecek ketersediaan tanggal, melakukan pemesanan, mengunggah bukti pembayaran, dan memantau status booking.
- **Admin:** Mengelola kendaraan, kategori, pengguna, booking, verifikasi pembayaran, laporan, dan pengaturan aplikasi.
- **Petugas (Staff):** Menangani serah terima kendaraan, verifikasi identitas, inspeksi pra/pasca sewa, pengembalian, serta biaya tambahan.

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 12 (MVC + Service Layer)
- **Frontend:** Blade, HTML5, CSS3, JavaScript, Tailwind CSS
- **Database:** MySQL 8.0
- **Infrastructure:** Docker, Docker Compose, Nginx Alpine, PHP-FPM, phpMyAdmin (opsional)

## Struktur Infrastruktur Docker

```text
Browser → Nginx (port 8080) → PHP-FPM (app:9000) → Laravel → MySQL 8.0 (rentride-net)
```

Database MySQL tidak diekspos ke host secara publik dan hanya dapat diakses melalui jaringan internal `rentride-net`.

## Setup Lokal (Phase 1 — Project Initialization)

### Prasyarat
- Docker Engine / Docker Desktop dengan Docker Compose v2
- Git

### 1. Siapkan Environment Variable
Salin `.env.example` menjadi `.env` lalu ganti `DB_PASSWORD` dan `DB_ROOT_PASSWORD` (sesuaikan juga `UID`/`GID` dengan output `id -u` dan `id -g` jika berbeda dari `1000`):

```bash
cp .env.example .env
```

### 2. Build dan Jalankan Container
```bash
docker compose up -d --build
```

Untuk menyalakan **phpMyAdmin** (opsional) secara bersamaan:
```bash
docker compose --profile tools up -d
```

### 3. Inisialisasi Proyek Laravel 12 (Hanya Sekali saat Pertama Kali)
Karena folder proyek sudah berisi dokumentasi dan konfigurasi Docker, instal Laravel 12 ke direktori sementara lalu salin tanpa menimpa file yang sudah ada (`cp -rn`):

```bash
docker compose exec app sh -c 'composer create-project laravel/laravel:^12.0 /tmp/laravel && rm -f /tmp/laravel/database/database.sqlite && cp -rn /tmp/laravel/. /var/www/html/ && rm -rf /tmp/laravel'
```

### 4. Generate App Key, Storage Link, Migrasi & Build Asset
```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan storage:link
docker compose exec app php artisan migrate
docker compose exec app npm install
docker compose exec app npm run build
```

Untuk mode development asset dengan Vite (hot reload):
```bash
docker compose exec app npm run dev -- --host 0.0.0.0
```

### 5. Inisialisasi Git Repository (Opsional)
```bash
git init
git status
```
Pastikan file `.env` **tidak** muncul di daftar file yang akan di-commit.

## Akses Pengembangan Lokal

- **Aplikasi:** `http://localhost:8080`
- **phpMyAdmin (opsional, profile `tools`):** `http://localhost:8081`

## Perintah Berguna

```bash
# Cek status container
docker compose ps

# Lihat log Nginx / PHP-FPM / MySQL
docker compose logs -f nginx app

# Masuk ke shell container app
docker compose exec app bash

# Hentikan seluruh container
docker compose down
```
