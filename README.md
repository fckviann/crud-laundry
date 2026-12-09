# LaundryCrafty — Laundry Management System

Aplikasi manajemen operasional usaha laundry berbasis web yang dibangun dengan **PHP Native 8.x**, **MySQL (PDO)**, **HTML5**, **CSS3**, **Bootstrap 5**, dan **Vanilla JavaScript**. Siap dijalankan secara lokal menggunakan **XAMPP** atau **Laragon**.

---

## 1. Fitur Utama

1. **Autentikasi & Role-Based Access Control** — Login/logout berbasis PHP Session dengan regenerasi session ID, CSRF protection, dan pembatasan hak akses di backend untuk **Admin** dan **Kasir/Operator**.
2. **Dashboard Statistik & Grafik** — Data aktual langsung dari database (grafik pendapatan, jumlah transaksi, distribusi status cucian berbasis HTML5 Canvas tanpa ketergantungan internet).
3. **Manajemen Pelanggan** — CRUD data pelanggan, pencarian berdasarkan nama/nomor HP, pencegahan duplikasi nomor HP, dan proteksi histori transaksi saat penghapusan.
4. **Manajemen Layanan (Admin)** — CRUD jenis layanan, pengaturan tarif per kilogram, dan aktivasi/nonaktivasi layanan tanpa mengubah histori transaksi lama.
5. **Pencatatan Transaksi & Kalkulasi Otomatis** — Perhitungan otomatis `Berat × Harga/kg` (preview di browser dan dihitung ulang secara eksak di server PHP tanpa floating-point), penyimpanan snapshot harga layanan, dan generator kode nota unik (`LC-YYYYMMDD-XXXX`).
6. **Pengelolaan Status Cucian** — Alur tervalidasi `Proses → Selesai → Sudah Diambil`.
7. **Cetak Nota** — Tampilan nota transaksi siap cetak menggunakan CSS `@media print` dan `window.print()`.
8. **Laporan Keuangan (Admin)** — Laporan Harian, Mingguan (Senin–Minggu), dan Bulanan berdasarkan tanggal masuk transaksi.
9. **Pencarian, Filter & Pagination** — Pencarian server-side menggunakan PDO Prepared Statements.

---

## 2. Teknologi yang Digunakan

- **Frontend:** HTML5, CSS3, Bootstrap 5 (dilengkapi fallback CSS lokal agar tetap rapi saat offline), Vanilla JavaScript, HTML5 Canvas Charts.
- **Backend:** PHP Native 8.x, PHP Session, PDO Prepared Statements.
- **Database:** MySQL / MariaDB (`InnoDB`, `utf8mb4`).
- **Web Server:** Apache (XAMPP / Laragon).

---

## 3. Struktur Folder

```text
laundrycrafty/
├── .htaccess
├── index.php
├── setup.php
├── README.md
├── config/
│   ├── app.php
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── business.php
│   ├── csrf.php
│   ├── helpers.php
│   ├── layout.php
│   └── validators.php
├── auth/
│   ├── login.php
│   └── logout.php
├── admin/
│   └── dashboard.php
├── kasir/
│   └── dashboard.php
├── pelanggan/
│   ├── index.php
│   ├── create.php
│   ├── edit.php
│   ├── detail.php
│   └── delete.php
├── layanan/
│   ├── index.php
│   ├── create.php
│   ├── edit.php
│   └── toggle.php
├── transaksi/
│   ├── index.php
│   ├── create.php
│   ├── detail.php
│   ├── update_status.php
│   └── nota.php
├── laporan/
│   └── index.php
├── assets/
│   ├── css/
│   │   ├── app.css
│   │   └── print.css
│   └── js/
│       ├── app.js
│       └── charts.js
├── database/
│   └── db_laundrycrafty.sql
└── storage/
    └── logs/
```

---

## 4. Persyaratan Sistem

- PHP 8.0 atau lebih baru (ekstensi `pdo_mysql` aktif).
- MySQL 8.0+ atau MariaDB 10.4+.
- Apache Web Server (melalui XAMPP atau Laragon).

---

## 5. Panduan Instalasi (XAMPP / Laragon)

### Langkah 1: Jalankan Apache dan MySQL
1. Buka **XAMPP Control Panel** (atau **Laragon**).
2. Klik **Start** pada layanan **Apache** dan **MySQL**.

### Langkah 2: Tempatkan Folder Proyek
1. Ekstrak `LaundryCrafty_Fullstack.zip`.
2. Salin folder `laundrycrafty/` ke dalam direktori web root:
   - **XAMPP:** `C:\xampp\htdocs\laundrycrafty`
   - **Laragon:** `C:\laragon\www\laundrycrafty`

### Langkah 3: Buat Database & Import SQL
1. Buka browser dan akses `http://localhost/phpmyadmin`.
2. Klik tab **Import** (atau buat database baru bernama `db_laundrycrafty` terlebih dahulu).
3. Pilih file `laundrycrafty/database/db_laundrycrafty.sql`.
4. Klik **Go / Import** untuk membangun tabel (`users`, `pelanggan`, `layanan`, `transaksi`) dan seed layanan awal (`Cuci Kering`, `Cuci Setrika`, `Express`).

### Langkah 4: Konfigurasi Database (Jika Berbeda dari Default)
Aplikasi menggunakan pengaturan default XAMPP di `config/database.php`:
- `DB_HOST`: `127.0.0.1`
- `DB_PORT`: `3306`
- `DB_NAME`: `db_laundrycrafty`
- `DB_USER`: `root`
- `DB_PASS`: `""` (kosong)

Jika MySQL lokal Anda memiliki password atau port berbeda, sesuaikan konstanta di `config/database.php`.

### Langkah 5: Setup Akun Awal Admin dan Kasir
1. Buka browser dan akses:
   `http://localhost/laundrycrafty/setup.php`
2. Anda dapat mengisi username & password sendiri, atau klik tombol **Gunakan Kredensial Default** untuk membuat akun awal dengan `password_hash()`.
3. Setelah kedua akun dibuat, halaman `setup.php` otomatis terkunci.

### Langkah 6: Akses Aplikasi
Buka `http://localhost/laundrycrafty/` pada browser.

---

## 6. Kredensial Default & Cara Menggantinya

Jika Anda menggunakan tombol kredensial default pada `setup.php`:

| Role  | Username | Password   |
|-------|----------|------------|
| Admin | `admin`  | `admin123` |
| Kasir | `kasir`  | `kasir123` |

**Cara mengganti kredensial awal:**
- Paling disarankan: isi username & password kustom langsung pada formulir `setup.php` saat instalasi pertama.
- Jika ingin mengubah password setelah setup selesai, buat hash baru melalui CLI PHP:
  ```bash
  php -r "echo password_hash('PasswordBaruAnda', PASSWORD_DEFAULT);"
  ```
  Lalu jalankan query `UPDATE users SET password = '<hasil_hash>' WHERE username = 'admin';` melalui phpMyAdmin.

---

## 7. Perbedaan Hak Akses Role

| Fitur / Modul             | Admin | Kasir / Operator |
|---------------------------|:-----:|:----------------:|
| Dashboard Statistik       | Penuh (KPI & Grafik) | Operasional Harian |
| Lihat & Cari Pelanggan    | Ya    | Ya               |
| Tambah Pelanggan          | Ya    | Ya               |
| Edit & Hapus Pelanggan    | Ya    | Tidak            |
| Manajemen Layanan & Harga | Ya    | Tidak            |
| Buat & Lihat Transaksi    | Ya    | Ya               |
| Update Status Cucian      | Ya    | Ya               |
| Cetak Nota                | Ya    | Ya               |
| Laporan Keuangan          | Ya    | Tidak            |

Pembatasan hak akses diterapkan langsung di backend PHP (`require_role()`) pada setiap halaman dan endpoint.
