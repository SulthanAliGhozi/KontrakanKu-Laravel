# 🏠 KontrakanKu Laravel — Sistem Manajemen Rumah Kontrakan & Finansial Bersama

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+" />
  <img src="https://img.shields.io/badge/PostgreSQL-Ready-4169E1?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL" />
  <img src="https://img.shields.io/badge/TailwindCSS-Ready-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS" />
  <img src="https://img.shields.io/badge/OpenStreetMap-Leaflet.js-78C257?style=for-the-badge&logo=openstreetmap&logoColor=white" alt="Leaflet OpenStreetMap" />
  <img src="https://img.shields.io/badge/AI_Assistant-Google_Gemini-4285F4?style=for-the-badge&logo=google&logoColor=white" alt="Gemini AI" />
</p>

---

## 👨‍💻 Identitas Pengembang
* **Nama:** Sulthan Ali Ghozi
* **NIM:** `607062530015`
* **Program Studi:** D3 Rekayasa Perangkat Lunak Aplikasi (D3IF-49-02)
* **Institusi:** Telkom University

---

## 📖 Tentang Aplikasi
**KontrakanKu Laravel** adalah aplikasi web manajemen rumah kontrakan bersama modern yang mentransformasikan dinamika kehidupan anak kontrakan menjadi transparan, adil, dan terotomatisasi.

Aplikasi ini dimigrasikan dari arsitektur *Pure PHP Native MVC* (`kontrakanku-web`) ke standar industri modern **Laravel MVC** dengan dukungan database relasional (PostgreSQL & SQLite) dan interaktivitas reaktif (Alpine.js & Tailwind CSS).

---

## 🌟 Fitur Utama & Modul

### 💰 Modul 1: Finansial, Settlement Utang & Dynamic QRIS Engine
1. **Dynamic QRIS EMVCo Generator:** Mengubah QRIS statis milik penghuni (BCA, DANA, GoPay, Mandiri, dll.) menjadi QRIS Dinamis secara otomatis dengan menyuntikkan nominal tagihan ke spesifikasi standar nasional (TLV Tag 54) dan menghitung ulang kode verifikasi keamanan CRC16-CCITT secara real-time. Penghuni yang ditagih tinggal scan tanpa perlu ketik nominal uang.
2. **Split Bill & Equal Sharing:** Pembagian biaya pengeluaran bersama (tagihan WiFi, air, token, perlengkapan dapur) dengan status pelunasan transparan per-anggota.
3. **Greedy Net Balance Engine:** Algoritma penyederhanaan utang piutang sirkular di antara penghuni rumah menjadi transaksi transfer seminimal mungkin.
4. **Kas Kontrakan (House Wallet):** Pencatatan saldo kas bersama, uang masuk, uang keluar, mutasi transparan, dan ekspor pembukuan kas CSV.
5. **Personal Finance Tracker:** Pencatatan arus keuangan pribadi masing-masing anak kontrakan di luar kas bersama.

### 🧹 Modul 2: Operasional Belanja, Utilitas Listrik & Maintenance Hub
1. **Fair Duty Rotation Engine:** Algoritma pembagian giliran belanja otomatis berbasis skor keadilan dan riwayat belanja:
   - **Air Galon:** Giliran 1 orang berputar berurutan.
   - **Gas LPG:** Giliran berpasangan 2 orang sekaligus.
   - **Minyak Goreng:** Giliran khusus kelompok memasak.
2. **Auto Velocity & Consumption Tracking:** Menghitung rata-rata interval konsumsi dan estimasi tanggal habisnya galon atau gas berikutnya secara otomatis.
3. **Smart Electricity Multi-Meter Hub:** Pengelolaan meteran listrik token PLN multi-lantai (Lantai 1 & Lantai 2), pencatatan riwayat kode token 20 digit, dan kalkulator estimasi konsumsi kWh harian.
4. **Damage & Maintenance Hub:** Pelaporan fasilitas rusak (keran mampet, genteng bocor, pompa mati), estimasi biaya vs biaya aktual, penugasan penanggung jawab, dan pelacakan status penanganan.

### 🤖 Modul 3: In-App AI Chatbot, Kalender, Piket & Musyawarah
1. **In-App AI Chatbot Assistant (SiPalingKontrakan):** Widget asisten pintar di pojok dashboard yang ditenagai **Google Gemini API** dengan multi-key failover rotation. Asisten membaca data kontrakan secara real-time (cek saldo kas, siapa yang belum bayar WiFi, giliran beli galon hari ini, dan lokasi resmi kontrakan).
2. **Jadwal Piket Kebersihan Rumah (Chores Hub):** Papan jadwal piket harian dan mingguan antar-penghuni dilengkapi fitur unggah foto bukti kebersihan dan denda otomatis bagi yang mangkir.
3. **Kalender Rumah & Agenda Bersama:** Visualisasi bulanan interaktif untuk agenda kontrakan (kerja bakti, belajar bersama, jatuh tempo sewa) dengan kode warna dinamis per kategori.
4. **Ruang Musyawarah, Pengumuman & Polling:** Papan pengumuman rumah, voting keputusan bersama secara demokratis, dan direktori kontak penting.
5. **User Management & RBAC:** Pendaftaran penghuni baru menggunakan Kode Undangan Rumah, pemisahan hak akses Admin dan Member, serta fitur reset password.

---

## 🗺️ Integrasi API Eksternal (OpenStreetMap & Leaflet.js)
Aplikasi terintegrasi langsung dengan **OpenStreetMap Nominatim Reverse Geocoding API** dan **Leaflet.js** untuk menampilkan lokasi fisik rumah kontrakan bersama secara real-time:
* **Lokasi Kontrakan:** Kantor LOGIKAin
* **Koordinat GPS:** `-6.9743357, 107.656311` (Bojongsoang, Dayeuhkolot, Kabupaten Bandung, Jawa Barat 40287)
* **Tautan Google Maps:** [https://maps.app.goo.gl/MfBitGanQ28e1Mhv6](https://maps.app.goo.gl/MfBitGanQ28e1Mhv6)
* **Endpoint Backend:** `GET /api/house/location`

---

## 🛠️ Panduan Instalasi Lokal

### 1. Kloning Repositori
```bash
git clone https://github.com/SulthanAliGhozi/KontrakanKu-Laravel.git
cd KontrakanKu-Laravel
```

### 2. Instalasi Dependensi Composer
```bash
composer install
```

### 3. Konfigurasi Environment
Salin file konfigurasi lingkungan:
```bash
cp .env.example .env
php artisan key:generate
```
Sesuaikan konfigurasi database PostgreSQL atau SQLite pada `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kontrakanku_db
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

### 4. Migrasi & Seeder Database
```bash
php artisan migrate:fresh --seed
```

### 5. Menjalankan Server Development
```bash
php artisan serve
```
Akses aplikasi melalui browser di [http://localhost:8000](http://localhost:8000).

#### Akun Demo Default:
* **Admin:** `ghozi` / `ghozi@kontrakan.id` (Password: `password123`)
* **Member:** `budi` / `budi@kontrakan.id` (Password: `password123`)
* **Kode Undangan Rumah:** `KTRK-2026`

---

## 🧪 Pengujian Otomatis (Automated Testing)
Jalankan pengujian unit dan fitur menggunakan PHPUnit:
```bash
php artisan test
```

---

## 📄 Lisensi
Hak Cipta © 2026 Sulthan Ali Ghozi. Dikembangkan untuk Tugas Besar Pemrograman Berbasis Web 2 (PBW2) - D3 Rekayasa Perangkat Lunak Aplikasi, Telkom University.
