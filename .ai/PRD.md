# PRODUCT REQUIREMENTS DOCUMENT (PRD)
# RENTRIDE — Vehicle Rental Management System

**Versi:** 2.1  
**Tanggal:** 14 Desember 2026  
**Jenis Aplikasi:** Fullstack Web Application  
**Platform:** Web  
**Arsitektur:** Monolithic Application  
**Deployment Environment:** Docker

---

## 1. Product Overview

RentRide adalah aplikasi penyewaan kendaraan berbasis web yang memungkinkan pelanggan menyewa kendaraan motor maupun mobil secara online.

Aplikasi ini dikembangkan untuk satu perusahaan rental kendaraan, bukan marketplace multi-vendor.

RentRide memiliki tiga jenis pengguna:
- Customer
- Admin
- Petugas (Staff)

Customer dapat mencari kendaraan, melihat detail, melakukan pemesanan, dan memantau status penyewaan. Admin bertanggung jawab mengelola keseluruhan sistem, sedangkan petugas menangani proses operasional penyewaan dan pengembalian kendaraan.

## 2. Product Goals

1. Mempermudah pelanggan dalam melakukan penyewaan kendaraan.
2. Mempermudah perusahaan mengelola kendaraan dan transaksi penyewaan.
3. Mengurangi kesalahan pencatatan jadwal penyewaan.
4. Menyediakan sistem administrasi yang terintegrasi.
5. Mempermudah pemantauan kondisi kendaraan sebelum dan sesudah penyewaan.

## 3. User Roles

### 3.1 Customer

- Registrasi dan login.
- Melihat katalog mobil dan motor.
- Mencari dan memfilter kendaraan.
- Melihat detail kendaraan.
- Memeriksa ketersediaan kendaraan berdasarkan tanggal.
- Melakukan pemesanan.
- Mengunggah bukti pembayaran.
- Melihat riwayat dan status pemesanan.
- Mengelola profil.
- Memberikan ulasan setelah penyewaan selesai *(Pasca-MVP; skema database disiapkan di ERD)*.

### 3.2 Admin

- Mengakses dashboard administrasi.
- Mengelola data kendaraan.
- Mengelola kategori kendaraan.
- Mengelola data customer dan petugas.
- Mengelola seluruh pemesanan.
- Memverifikasi pembayaran.
- Mengelola transaksi penyewaan.
- Melihat laporan penyewaan dan pendapatan.
- Mengelola pengaturan aplikasi.

### 3.3 Petugas (Staff)

- Melihat jadwal penyewaan.
- Melihat informasi customer dan kendaraan.
- Memproses serah terima kendaraan.
- Memeriksa identitas dan persyaratan penyewa.
- Mencatat kondisi kendaraan sebelum disewakan.
- Memproses pengembalian kendaraan.
- Mencatat kondisi kendaraan setelah dikembalikan.
- Mencatat biaya tambahan apabila diperlukan.

## 4. Technology Stack

### 4.1 Backend

| Teknologi | Penggunaan |
|---|---|
| PHP 8.3+ | Bahasa pemrograman backend |
| Laravel 12 | Backend framework |
| Laravel Eloquent ORM | Interaksi dengan database |
| Laravel Validation | Validasi input |
| Laravel Authentication | Autentikasi pengguna |
| Service Layer | Pemisahan business logic |

### 4.2 Frontend

| Teknologi | Penggunaan |
|---|---|
| Blade | Template engine Laravel |
| HTML5 | Struktur halaman |
| CSS3 | Styling |
| JavaScript | Interaksi halaman |
| Tailwind CSS | Utility-first CSS framework |

### 4.3 Database

- MySQL 8.0
- Relational Database Management System (RDBMS)

### 4.4 Infrastructure & Development Tools

| Teknologi | Penggunaan |
|---|---|
| Docker | Containerization |
| Docker Compose | Mengelola beberapa container |
| Nginx | Web server dan reverse proxy |
| PHP-FPM | Menjalankan aplikasi PHP |
| phpMyAdmin | Antarmuka pengelolaan database (opsional) |
| Linux / WSL2 Ubuntu | Lingkungan pengembangan Linux |
| Visual Studio Code | Code editor |
| Git & GitHub | Version control |

## 5. System Architecture

RentRide menggunakan arsitektur **Monolithic Laravel Application** dengan pendekatan MVC dan Service Layer.

Aplikasi dijalankan menggunakan beberapa container Docker yang memiliki tugas berbeda.

### 5.1 Docker Services

| Container | Image / Technology | Fungsi |
|---|---|---|
| app | PHP-FPM | Menjalankan Laravel |
| nginx | Nginx Alpine | Menerima HTTP request dan meneruskan request PHP ke PHP-FPM |
| mysql | MySQL 8.0 | Menyimpan data aplikasi |
| phpmyadmin | phpMyAdmin | Mengelola database melalui browser (opsional) |

### 5.2 Request Flow

Browser mengirimkan request ke Nginx. Nginx meneruskan request PHP ke PHP-FPM. PHP-FPM menjalankan Laravel, kemudian Laravel berinteraksi dengan MySQL apabila diperlukan.

Alur sistem:

Browser → Nginx → PHP-FPM → Laravel → MySQL

### 5.3 Docker Network

Seluruh container utama menggunakan jaringan internal Docker bernama `rentride-net`.

Konfigurasi koneksi database Laravel:
- DB_CONNECTION: mysql
- DB_HOST: mysql
- DB_PORT: 3306
- DB_DATABASE: rentride
- DB_USERNAME: disimpan dalam environment variable
- DB_PASSWORD: disimpan dalam environment variable

Database tidak perlu diekspos ke jaringan publik.

### 5.4 Development Environment

Pengembangan dilakukan di lingkungan Linux (Linux native maupun WSL2 Ubuntu pada Windows) dengan Docker Engine atau Docker Desktop.

Source code disimpan di filesystem Linux lokal agar proses pembacaan dan penulisan file container tetap optimal.

### 5.5 Local Development Access

- Aplikasi: `http://localhost:8080`
- phpMyAdmin: `http://localhost:8081` (jika dijalankan)

phpMyAdmin tidak wajib aktif sepanjang waktu.

## 6. Functional Requirements

### 6.1 Authentication & Authorization

- Pengguna dapat melakukan registrasi dan login.
- Sistem menyediakan logout.
- Password disimpan dalam bentuk hash.
- Sistem menerapkan role-based access control.
- Customer tidak dapat mengakses dashboard admin.
- Petugas hanya dapat mengakses fitur operasional yang diizinkan.
- Admin memiliki hak akses administrasi.

### 6.2 Vehicle Management

Admin dapat:
- Menambahkan kendaraan.
- Mengubah informasi kendaraan.
- Menghapus atau menonaktifkan kendaraan.
- Mengunggah beberapa foto kendaraan.
- Menentukan harga sewa per hari.
- Menentukan kategori kendaraan.
- Mengatur status kendaraan.

Informasi kendaraan mencakup:
- Nama kendaraan.
- Merek.
- Tipe kendaraan.
- Tahun produksi.
- Nomor plat.
- Kapasitas penumpang.
- Transmisi.
- Bahan bakar.
- Harga sewa.
- Deskripsi.
- Foto kendaraan.
- Status kendaraan.

### 6.3 Vehicle Catalog

Customer dapat:
- Melihat seluruh kendaraan yang tersedia.
- Memfilter berdasarkan kategori motor atau mobil.
- Mencari kendaraan berdasarkan nama atau merek.
- Mengurutkan kendaraan berdasarkan harga.
- Melihat detail kendaraan.
- Memeriksa ketersediaan berdasarkan periode penyewaan.

### 6.4 Booking Management

Customer dapat:
- Memilih kendaraan.
- Menentukan tanggal mulai dan selesai.
- Mengisi informasi penyewaan.
- Melihat estimasi biaya.
- Melakukan konfirmasi pemesanan.
- Melihat status pemesanan.

Sistem harus:
- Menghasilkan kode booking unik.
- Memvalidasi tanggal penyewaan.
- Menghitung total biaya.
- Memastikan kendaraan tidak memiliki jadwal penyewaan yang bertabrakan.
- Menyimpan data pemesanan.

### 6.5 Payment Management

- Customer dapat melihat informasi pembayaran.
- Customer dapat mengunggah bukti transfer.
- Admin dapat memverifikasi pembayaran.
- Admin dapat menolak pembayaran dengan alasan.
- Sistem menyimpan status dan riwayat pembayaran.

Metode pembayaran pada MVP menggunakan transfer bank manual.

### 6.6 Rental Management

Petugas dapat:
- Melihat jadwal serah terima kendaraan.
- Memverifikasi identitas dan persyaratan penyewa sebelum serah terima (`identity_verified`).
- Memproses pengambilan kendaraan.
- Memproses pengembalian kendaraan.
- Mencatat waktu pengambilan dan pengembalian.
- Mencatat biaya tambahan (keterlambatan, kerusakan, bahan bakar, dll.) beserta status pelunasannya.
- Memperbarui status penyewaan.

### 6.7 Vehicle Inspection

Sistem menyediakan pemeriksaan kendaraan sebelum dan sesudah penyewaan.

Data pemeriksaan meliputi:
- Kondisi fisik kendaraan.
- Kondisi bahan bakar.
- Kelengkapan kendaraan.
- Catatan kerusakan.
- Foto kondisi kendaraan.

### 6.8 Reports & Dashboard

Admin dapat melihat:
- Jumlah kendaraan.
- Jumlah customer.
- Jumlah pemesanan.
- Jumlah penyewaan aktif.
- Total pendapatan (akumulasi `payments` berstatus `verified` ditambah `additional_charges` berstatus lunas / `is_paid = true`).
- Laporan transaksi berdasarkan periode.
- Kendaraan yang paling sering disewa.

## 7. Database Design

Rancangan tabel database awal:

| Tabel | Fungsi |
|---|---|
| users | Menyimpan data pengguna |
| vehicle_categories | Menyimpan kategori kendaraan |
| vehicles | Menyimpan data kendaraan |
| vehicle_images | Menyimpan foto kendaraan |
| bookings | Menyimpan data pemesanan |
| payments | Menyimpan data pembayaran |
| rentals | Menyimpan transaksi penyewaan |
| inspections | Menyimpan hasil pemeriksaan kendaraan |
| inspection_images | Menyimpan foto pemeriksaan |
| additional_charges | Menyimpan biaya tambahan |
| reviews | Menyimpan ulasan customer |
| settings | Menyimpan pengaturan aplikasi |

Relasi utama:
- Satu kategori memiliki banyak kendaraan.
- Satu kendaraan memiliki banyak foto.
- Satu customer dapat memiliki banyak booking.
- Satu kendaraan dapat memiliki banyak booking pada periode berbeda.
- Satu booking memiliki data pembayaran.
- Satu booking dapat memiliki data rental.
- Satu rental dapat memiliki pemeriksaan sebelum dan sesudah penyewaan.
- Satu customer dapat memberikan ulasan untuk penyewaan yang telah selesai.

Rancangan detail kolom, constraint, dan nilai enum terdokumentasi di `.ai/ERD.md` dan dapat berkembang mengikuti kebutuhan implementasi. Tabel `reviews` disiapkan sejak awal pada skema database, sedangkan antarmuka fiturnya masuk tahap Pasca-MVP.

## 8. Business Rules

1. Customer harus login sebelum melakukan pemesanan.
2. Tanggal selesai harus lebih besar daripada tanggal mulai (`end_date > start_date`).
3. Durasi sewa dihitung berbasis selisih hari kalender (`total_days = end_date - start_date`, minimal 1 hari; 1 hari sewa setara 24 jam sejak waktu pengambilan).
4. Total biaya dihitung berdasarkan durasi sewa dikalikan harga sewa per hari saat booking dibuat (`total_price = total_days * price_per_day`), dan disimpan sebagai snapshot pada tabel `bookings`.
5. Kendaraan tidak boleh dipesan oleh dua customer pada periode yang bertabrakan (overlap dicek terhadap booking aktif berstatus `awaiting_payment`, `pending`, atau `confirmed` yang belum kedaluwarsa, serta jadwal rental aktif).
6. Status kendaraan tidak boleh menjadi satu-satunya acuan ketersediaan. Sistem harus memeriksa jadwal booking dan rental.
7. Pemeriksaan ketersediaan dan penyimpanan booking harus dilindungi dari pemesanan bersamaan (*race condition*), misalnya menggunakan database transaction dan row-level locking (`SELECT ... FOR UPDATE`).
8. Setiap booking memiliki batas waktu unggah bukti pembayaran (`expires_at`, default 2 jam dan dapat dikonfigurasi pada `settings` dengan key `booking_payment_expiry_minutes`). Jika melewati batas waktu tanpa bukti pembayaran, sistem membatalkan booking secara otomatis (`cancelled`) agar jadwal kendaraan kembali tersedia.
9. Booking hanya dapat diproses menjadi penyewaan setelah bukti pembayaran diverifikasi oleh admin (`payments.status = verified`).
10. Customer hanya dapat membatalkan booking sendiri selama status masih `awaiting_payment` atau `pending` (belum `confirmed`). Jika pembayaran ditolak (`rejected`), customer dapat mengunggah ulang bukti pembayaran selama booking belum kedaluwarsa atau dibatalkan.
11. Kendaraan yang berstatus `maintenance` atau `inactive` tidak dapat dipesan. Penghapusan kendaraan menggunakan *soft delete* agar histori transaksi tetap utuh.
12. Petugas wajib memverifikasi identitas penyewa dan mencatat inspeksi kondisi kendaraan sebelum (`pre_rental`) dan sesudah (`post_rental`) penyewaan.
13. Biaya keterlambatan dihitung berdasarkan kebijakan pada `settings` (default: toleransi keterlambatan `late_return_grace_minutes` = 60 menit; melewati toleransi dikenakan tarif denda keterlambatan per jam / tambahan hari sesuai konfigurasi) dan dicatat pada `additional_charges`.
14. Bukti pembayaran harus divalidasi oleh admin sebelum pembayaran dinyatakan berhasil (`verified`).

## 9. Status Management

### 9.1 User Roles (`users.role`)

- `customer` — Pelanggan penyewa kendaraan.
- `admin` — Pengelola keseluruhan sistem.
- `staff` — Petugas operasional serah terima, inspeksi, dan pengembalian.

### 9.2 Vehicle Status (`vehicles.status`)

- `available` — Siap disewakan (tetap dicek terhadap jadwal booking/rental).
- `maintenance` — Sedang dalam perawatan, tidak dapat dipesan.
- `inactive` — Dinonaktifkan sementara/permanen, tidak ditampilkan di katalog.

### 9.3 Booking Status (`bookings.status`)

- `awaiting_payment` — Booking baru dibuat dan menunggu customer mengunggah bukti transfer sebelum `expires_at`.
- `pending` — Bukti pembayaran sudah diunggah customer dan sedang menunggu verifikasi admin.
- `confirmed` — Pembayaran telah diverifikasi admin; jadwal rental otomatis dibuat.
- `cancelled` — Booking dibatalkan oleh customer/admin atau otomatis dibatalkan karena melewati `expires_at`.
- `completed` — Proses penyewaan telah selesai dan kendaraan telah dikembalikan.

### 9.4 Payment Status (`payments.status`)

- `pending` — Bukti transfer telah diunggah dan menunggu verifikasi admin.
- `verified` — Pembayaran valid dan disetujui admin.
- `rejected` — Pembayaran ditolak admin disertai `rejection_reason`.

### 9.5 Rental Status (`rentals.status`)

- `scheduled` — Rental terjadwal dan menunggu serah terima kendaraan.
- `ongoing` — Kendaraan telah diserahkan ke penyewa dan sedang digunakan.
- `returned` — Kendaraan telah dikembalikan dan inspeksi pasca-sewa selesai.

### 9.6 Inspection Type (`inspections.inspection_type`)

- `pre_rental` — Pemeriksaan kendaraan sebelum serah terima.
- `post_rental` — Pemeriksaan kendaraan setelah pengembalian.

### 9.7 Alur Transisi Status Utama

1. **Booking dibuat** → `bookings.status = awaiting_payment` (dengan `expires_at`).
2. **Customer unggah bukti transfer** → record baru `payments.status = pending`, `bookings.status = pending`.
3. **Admin verifikasi pembayaran** → `payments.status = verified`, `bookings.status = confirmed`, sistem otomatis membuat record `rentals` (`status = scheduled`).
4. **Admin tolak pembayaran** → `payments.status = rejected` (dengan alasan), `bookings.status` kembali ke `awaiting_payment` agar customer dapat mengunggah ulang bukti sebelum kedaluwarsa.
5. **Booking kedaluwarsa / dibatalkan** → `bookings.status = cancelled`.
6. **Petugas serah terima kendaraan** (verifikasi identitas + inspeksi `pre_rental`) → `rentals.status = ongoing`.
7. **Petugas terima pengembalian** (inspeksi `post_rental` + pencatatan/pelunasan `additional_charges` bila ada) → `rentals.status = returned` dan `bookings.status = completed`.

## 10. Non-Functional Requirements

### 10.1 Security

- Password menggunakan hashing.
- Validasi seluruh input pengguna.
- Menerapkan CSRF protection.
- Menerapkan autentikasi dan otorisasi berdasarkan role.
- Membatasi akses file bukti pembayaran.
- Menggunakan environment variables untuk kredensial.
- Tidak menyimpan file rahasia seperti `.env` di repository Git.
- Membatasi ukuran dan tipe file upload.
- Menggunakan query database melalui mekanisme aman Laravel.

### 10.2 Performance

- Mengoptimalkan query database.
- Menggunakan pagination untuk daftar kendaraan dan transaksi.
- Mengoptimalkan ukuran foto kendaraan.
- Menggunakan eager loading untuk mengurangi query berulang.
- Menggunakan Docker Compose untuk pengelolaan service.
- Menjaga penggunaan resource Docker tetap efisien.

### 10.3 Usability

- Tampilan responsif untuk desktop, tablet, dan mobile.
- Navigasi mudah dipahami.
- Form memiliki validasi dan pesan kesalahan yang jelas.
- Status booking dan pembayaran ditampilkan secara informatif.

### 10.4 Maintainability

- Mengikuti struktur dan konvensi Laravel.
- Memisahkan business logic menggunakan Service Layer.
- Menggunakan migration untuk perubahan database.
- Menggunakan Git untuk version control.
- Menggunakan konfigurasi Docker yang terpisah dan mudah dipelihara.

## 11. UI/UX Requirements

### 11.1 Customer Interface

Halaman utama:
- Landing page.
- Vehicle catalog.
- Vehicle detail.
- Login.
- Register.
- Booking form.
- Payment page.
- Booking history.
- Customer profile.

### 11.2 Admin Interface

Halaman administrasi:
- Dashboard.
- Vehicle management.
- Category management.
- Customer management.
- Staff management.
- Booking management.
- Payment verification.
- Rental management.
- Reports.
- Settings.

### 11.3 Staff Interface

Halaman petugas:
- Staff dashboard.
- Rental schedule.
- Vehicle handover.
- Vehicle inspection.
- Vehicle return.
- Rental history.

## 12. Development Roadmap

### Phase 1 — Project Initialization

- Menyiapkan WSL2 Ubuntu.
- Menyiapkan Docker Desktop dan integrasi WSL2.
- Membuat struktur project Laravel.
- Menyiapkan Docker Compose.
- Mengonfigurasi Nginx dan PHP-FPM.
- Menghubungkan Laravel dengan MySQL.
- Menyiapkan Git repository.

### Phase 2 — Database & Authentication

- Membuat migration.
- Membuat model dan relasi.
- Membuat autentikasi.
- Membuat role dan middleware.
- Membuat dashboard berdasarkan role.

### Phase 3 — Vehicle Management

- CRUD kendaraan.
- CRUD kategori.
- Upload foto kendaraan.
- Katalog kendaraan.
- Detail kendaraan.
- Fitur pencarian dan filter.

### Phase 4 — Booking System

- Form pemesanan.
- Pengecekan ketersediaan.
- Perhitungan harga.
- Penyimpanan booking.
- Riwayat pemesanan.

### Phase 5 — Payment System

- Informasi pembayaran.
- Upload bukti pembayaran.
- Verifikasi pembayaran.
- Pengelolaan status pembayaran.

### Phase 6 — Rental Operations

- Jadwal penyewaan.
- Serah terima kendaraan.
- Pemeriksaan kendaraan.
- Pengembalian kendaraan.
- Biaya tambahan.

### Phase 7 — Dashboard & Reports

- Statistik kendaraan.
- Statistik pemesanan.
- Statistik pendapatan.
- Laporan transaksi.

### Phase 8 — Testing & Finalization

- Pengujian autentikasi dan otorisasi.
- Pengujian booking.
- Pengujian konflik jadwal.
- Pengujian pembayaran.
- Pengujian operasional petugas.
- Pengujian responsivitas.
- Perbaikan bug.

## 13. MVP Scope

Fitur yang wajib tersedia pada versi pertama:

**Customer**
- Registrasi dan login.
- Katalog mobil dan motor (pencarian, filter, urutan harga).
- Detail kendaraan dan cek ketersediaan berdasarkan tanggal.
- Pemesanan kendaraan.
- Upload bukti pembayaran.
- Riwayat dan status booking.
- Profil customer.

**Admin**
- Dashboard statistik dan laporan transaksi dasar.
- CRUD kendaraan dan foto kendaraan.
- CRUD kategori.
- Manajemen customer dan petugas.
- Manajemen booking.
- Verifikasi pembayaran.
- Pengaturan dasar aplikasi (rekening transfer, batas waktu bayar, kebijakan denda).

**Petugas**
- Melihat jadwal penyewaan.
- Verifikasi identitas dan serah terima kendaraan.
- Pemeriksaan kendaraan (`pre_rental` & `post_rental`).
- Pengembalian kendaraan dan pencatatan biaya tambahan.

**Infrastructure**
- Laravel 12.
- PHP-FPM.
- Nginx.
- MySQL 8.0.
- Docker Compose.
- Linux / WSL2 Ubuntu.

phpMyAdmin disediakan sebagai alat bantu administrasi database, bukan ketergantungan utama aplikasi.

## 14. Future Enhancements

Fitur yang dapat dikembangkan setelah MVP selesai:

- Ulasan dan rating customer (`reviews` — skema database sudah disiapkan di ERD).
- Integrasi payment gateway.
- Notifikasi WhatsApp.
- Notifikasi email.
- Kalender ketersediaan kendaraan.
- Export laporan PDF dan Excel.
- Sistem diskon dan promo.
- Pengingat jadwal pengembalian.
- Integrasi layanan pihak ketiga.

## 15. Success Criteria

RentRide dianggap berhasil pada tahap MVP apabila:

1. Customer dapat melakukan registrasi dan login.
2. Customer dapat melihat kendaraan mobil dan motor.
3. Customer dapat melakukan pemesanan berdasarkan jadwal.
4. Sistem dapat mencegah pemesanan kendaraan yang bertabrakan.
5. Customer dapat mengunggah bukti pembayaran.
6. Admin dapat mengelola kendaraan dan pemesanan.
7. Petugas dapat memproses serah terima dan pengembalian kendaraan.
8. Sistem dapat mencatat kondisi kendaraan.
9. Aplikasi berjalan melalui Docker Compose.
10. Seluruh fitur utama dapat digunakan tanpa kesalahan kritis.

---

**Dokumen ini menjadi acuan utama pengembangan RentRide. Implementasi dilakukan secara bertahap berdasarkan Development Roadmap, dengan fokus menyelesaikan fitur MVP terlebih dahulu.**