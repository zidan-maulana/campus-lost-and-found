# FindUMB — Campus Lost & Found Platform
> Sistem Informasi Pelayanan Sivitas Akademika Berbasis Web Terintegrasi (*Campus Lost & Found*) untuk Universitas Mercu Buana.

---

## 📌 Tentang Aplikasi

**FindUMB** adalah platform pelaporan dan pencarian barang hilang atau temuan yang dirancang khusus untuk sivitas akademika Universitas Mercu Buana (mahasiswa, dosen, tenaga kependidikan, dan petugas keamanan kampus). Aplikasi ini menerapkan arsitektur *Mobile-First Web App* yang responsif dan ringan, memastikan proses klaim serta serah terima barang berlangsung aman, transparan, dan terverifikasi.

---

## 🚀 Fitur Utama

- **Pencarian & Filter Pintar:** Filter berdasarkan kategori barang, lokasi kampus (Meruya, Menteng, Pejaten, Warung Buncit), jenis laporan (Hilang / Temuan), dan rentang waktu.
- **Pelaporan Cepat:** Formulir pelaporan terstruktur dengan dukungan unggah foto barang, detail lokasi penemuan, dan catatan penyimpanan barang.
- **Verifikasi Klaim & Kepemilikan:** Alur validasi kepemilikan barang bertingkat untuk mencegah klaim palsu sebelum barang diserahterimakan.
- **Chat Privat Terintegrasi:** Ruang komunikasi langsung antara penemu dan pemilik barang untuk koordinasi serah terima.
- **Otentikasi Civitas Resmi:** Pembatasan akses fitur inti hanya untuk akun dengan domain email resmi kampus (`@mercubuana.ac.id` & `@student.mercubuana.ac.id`) menggunakan verifikasi kode OTP.
- **Pusat Notifikasi Real-time:** Notifikasi dalam aplikasi terkait status laporan, klaim baru, pesan masuk, dan konfirmasi serah terima.
- **Dashboard Manajemen & Moderasi:** Panel kendali khusus administrator dan satpam kampus untuk monitoring tren laporan, moderasi konten, dan penanganan laporan penyalahgunaan.

---

## 🛠️ Tech Stack

- **Backend:** PHP 8.2+ / Laravel 12.x
- **Basis Data:** PostgreSQL (Supabase) / SQLite (Local Dev)
- **Frontend:** Blade Template Engine, Tailwind CSS, Vanilla JS
- **Ikon & Visual:** Lucide Icons, Chart.js
- **Pengujian:** PHPUnit 11 (93 Unit & Feature Tests, 417 assertions)

---

## ⚙️ Instalasi & Menjalankan Proyek

### 1. Prasyarat
- PHP >= 8.2 (dengan ekstensi `pdo_pgsql`, `pdo_sqlite`, `curl`, `mbstring`, `fileinfo`, `gd`, `openssl`)
- Composer >= 2.x
- Node.js >= 18.x & NPM

### 2. Kloning & Pengaturan Dependensi
```bash
git clone <repository-url>
cd campus-lost-and-found
composer install
npm install
```

### 3. Konfigurasi Lingkungan (.env)
```bash
cp .env.example .env
php artisan key:generate
```
Sesuaikan konfigurasi database (`DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, dll.) pada file `.env`.

### 4. Migrasi & Seeder Basis Data
```bash
php artisan migrate --seed
```

### 5. Menjalankan Server Pengembangan
```bash
# Menjalankan server aplikasi dan asset bundler secara bersamaan:
composer run dev

# Atau jalankan secara terpisah:
php artisan serve
npm run dev
```

---

## 🧪 Pengujian (Testing)

Proyek ini dilengkapi dengan rangkaian pengujian otomatis (*Unit & Feature Test*) yang komprehensif:
```bash
php artisan test
```

---

## 🛡️ Keamanan & Mitigasi Risiko

- **SQL Injection Prevention:** Seluruh query basis data menggunakan Eloquent ORM dan parameter binding (`?`).
- **XSS Protection:** Template Blade mengonversi seluruh output dinamis secara otomatis melalui fungsi *HTML escaping* (`{{ }}`).
- **Brute Force Rate Limiting:** Endpoint autentikasi (`/login`, `/register`, `/verify-otp`) dilindungi middleware `throttle` bertingkat.
- **CSRF Protection:** Seluruh form request non-idempotent (POST, PATCH, DELETE) divalidasi menggunakan CSRF token.
- **File Upload Hardening:** Validasi ketat untuk tipe berkas (MIME types: `jpg, jpeg, png, webp`), resolusi, dan batas kapasitas maksimal file gambar.

---

## 📄 Lisensi

Dikembangkan untuk Sivitas Akademika Universitas Mercu Buana. Seluruh hak cipta dilindungi undang-undang.
