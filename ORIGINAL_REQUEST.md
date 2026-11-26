# Original User Request

## Initial Request — 2026-09-22T05:03:12Z

# Teamwork Project Prompt — Draft

> Status: Launched
> Goal: Craft prompt → get user approval → delegate to teamwork_preview
> Requested team: Full Team

Membangun "Kontrakanku App" versi 2.0.0, sebuah platform web *closed-loop* berbasis Laravel 13 dan Filament 5 untuk mengelola keuangan dan logistik komunal (anak kontrakan). Eksekusi menggunakan tim skala besar (Full Team).

Working directory: `/home/ali/project/kontrakanku-app`
Integrity mode: benchmark

## Requirements

### R1. Basis Sistem & Admin Panel
Menggunakan Laravel 13 dan Filament 5. Siapkan sistem Autentikasi dengan Role 'Member' dan 'Bendahara'. Bendahara dapat mengatur Master Data, sementara Member hanya bisa mengakses menu operasional. Boleh menggunakan *package* open-source pendukung yang terpercaya.

### R2. Algoritma Net-Balance (Penyederhanaan Hutang)
Buat struktur database dan logika *Split Bill* di mana setiap pengeluaran mendebit pembeli dan mengkredit peserta. Implementasikan algoritma penyederhanaan hutang yang menyelesaikan hutang muter-muter secara linier (Netto).

### R3. Dynamic QRIS Generation
Buat modul yang menerima `qris_payload_string` milik user, membongkar *payload* untuk menemukan tag `54` (Transaction Amount), meng- *inject* tag tersebut dengan nominal tagihan spesifik, dan merender ulang menjadi *string* valid beserta kode QR-nya.

### R4. Sistem Poin Giliran Berbasis Cluster
Implementasikan skema *Many-to-Many* untuk barang kontrakan (contoh: Gas untuk 2 orang, Galon untuk 6 orang). Buat antrian *Self-Balancing*: user dengan poin beli terendah di satu *cluster* akan dipilih menjadi pembeli giliran selanjutnya.

### R5. Telegram Bot Dispatcher
Implementasikan modul pengiriman pesan Telegram ke personal maupun grup. Karena *Bot Token* akan di- *inject* via `.env` oleh pengguna nanti, siapkan struktur *service* dan *job/listener* yang rapi untuk pemicu seperti `OnItemDepleted` dan `OnSettleUpTriggered`.

## Acceptance Criteria

### Pengujian Logika Inti (Automated Testing)
- [ ] Terdapat *Unit Test* (PHPUnit/Pest) yang membuktikan algoritma Net-Balance berhasil menyederhanakan skenario hutang sirkular (A hutang ke B, B hutang ke C, C hutang ke A) menjadi saldo 0 atau transaksi linier yang lebih efisien.
- [ ] Terdapat *Unit Test* untuk QRIS Parser yang membuktikan nominal baru berhasil diinjeksi ke tag `54` secara valid tanpa merusak sisa *string*.
- [ ] Terdapat *Unit Test* untuk algoritma Poin Giliran yang memastikan antrian otomatis bergeser ke penghuni dengan skor/jumlah pembelian terendah dalam *cluster* tersebut.

### Pengujian Filament & Database
- [ ] Migrasi database berhasil dijalankan tanpa *error*.
- [ ] Panel Filament dapat diakses, dengan setidaknya dua tipe Role (Member & Bendahara) yang memiliki batasan akses berbeda.

## Follow-up — 2026-09-22T05:26:18Z

[USER REQUIREMENT UPDATE]
The user has requested additional features to be added to the ongoing PRD implementation. Please incorporate these into your execution plan and Filament implementation.

### R6. Monthly Expense Report
A monthly recap feature that displays the total expenses for the entire house, as well as a breakdown of total expenses for each individual member, so they can track how much they spend per month.

### R7. Visual Interactive Calendar
A calendar interface (not just a form/list) that marks the dates when specific items were purchased (e.g., Gas, Galon, Minyak). 
- Items must be color-coded based on category.
- Selecting/viewing a date on the calendar should display a detailed breakdown/description of the purchases made on that date below the calendar.
