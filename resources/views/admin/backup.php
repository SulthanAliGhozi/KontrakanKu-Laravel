<div x-data="adminBackupManager()" class="space-y-6">

    <!-- Flash Messages (Success / Error) -->
    <?php if (!empty($success)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-start justify-between gap-3 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="p-1 rounded-lg bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 mt-0.5">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            </div>
            <div>
                <h4 class="text-xs font-bold text-emerald-900 dark:text-emerald-200">Operasi Berhasil</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-0.5"><?= e($success) ?></p>
            </div>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-900 dark:hover:text-emerald-200 p-1">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-start justify-between gap-3 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="p-1 rounded-lg bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 mt-0.5">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            </div>
            <div>
                <h4 class="text-xs font-bold text-rose-900 dark:text-rose-200">Terjadi Kendala</h4>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-0.5"><?= e($error) ?></p>
            </div>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 dark:text-rose-400 hover:text-rose-900 dark:hover:text-rose-200 p-1">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Header Section -->
    <div data-aos="fade-up" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200 dark:border-zinc-800">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-600 dark:text-zinc-400 font-semibold px-2 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    Administrator
                </span>
                <span class="text-xs text-zinc-400 dark:text-zinc-500 font-mono">Keamanan & Pemeliharaan Data</span>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-zinc-100 tracking-tight">Backup & Restore Database</h1>
            <p class="text-xs sm:text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Kelola salinan cadangan lengkap MySQL (.sql dump) atau pulihkan sistem kapan saja secara mandiri.
            </p>
        </div>

        <!-- Quick Navigation -->
        <div class="flex items-center gap-2">
            <a href="/admin/users" 
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-zinc-50 dark:bg-zinc-900 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-200 border border-zinc-200/80 dark:border-zinc-800 shadow-xs text-xs font-semibold transition-all">
                <i data-lucide="users" class="w-4 h-4 text-zinc-500"></i>
                <span>Kelola Penghuni</span>
            </a>
            <button type="button" onclick="window.location.reload()" 
                    class="p-2 rounded-xl bg-white hover:bg-zinc-50 dark:bg-zinc-900 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300 border border-zinc-200/80 dark:border-zinc-800 shadow-xs transition-colors cursor-pointer"
                    title="Segarkan Data Statistik">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    <!-- 4 Stats Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Ukuran Database -->
        <div data-aos="fade-up" data-aos-delay="60" class="p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center flex-shrink-0">
                <i data-lucide="hard-drive" class="w-6 h-6"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-mono uppercase font-bold text-zinc-400 dark:text-zinc-500 block tracking-wider">Ukuran Database</span>
                <span class="text-xl font-bold text-zinc-900 dark:text-zinc-100 font-mono tracking-tight block truncate">
                    <?= e($stats['size_formatted'] ?? '0 KB') ?>
                </span>
                <span class="text-[10px] text-zinc-500 dark:text-zinc-400">Data & Indeks MySQL</span>
            </div>
        </div>

        <!-- Card 2: Total Tabel -->
        <div data-aos="fade-up" data-aos-delay="120" class="p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center flex-shrink-0">
                <i data-lucide="table" class="w-6 h-6"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-mono uppercase font-bold text-zinc-400 dark:text-zinc-500 block tracking-wider">Total Tabel</span>
                <span class="text-xl font-bold text-zinc-900 dark:text-zinc-100 font-mono tracking-tight block">
                    <?= e((string)($stats['tables_count'] ?? 0)) ?> Tabel
                </span>
                <span class="text-[10px] text-zinc-500 dark:text-zinc-400">InnoDB Base Tables</span>
            </div>
        </div>

        <!-- Card 3: Total Record / Baris -->
        <div data-aos="fade-up" data-aos-delay="180" class="p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0">
                <i data-lucide="rows" class="w-6 h-6"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-mono uppercase font-bold text-zinc-400 dark:text-zinc-500 block tracking-wider">Total Record / Baris</span>
                <span class="text-xl font-bold text-zinc-900 dark:text-zinc-100 font-mono tracking-tight block">
                    <?= number_format((int)($stats['total_rows'] ?? 0), 0, ',', '.') ?> Baris
                </span>
                <span class="text-[10px] text-zinc-500 dark:text-zinc-400">Semua entitas aktif</span>
            </div>
        </div>

        <!-- Card 4: Status Koneksi -->
        <div data-aos="fade-up" data-aos-delay="240" class="p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400 flex items-center justify-center flex-shrink-0">
                <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
            <div class="min-w-0">
                <span class="text-[11px] font-mono uppercase font-bold text-zinc-400 dark:text-zinc-500 block tracking-wider">Status Koneksi</span>
                <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5 truncate">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Aktif & Terhubung</span>
                </span>
                <span class="text-[10px] font-mono text-zinc-500 dark:text-zinc-400 truncate block">
                    <?= e($stats['database_name']) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Main Operational Grid: Download & Restore -->
    <div data-aos="fade-up" data-aos-delay="120" class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- CARD 1: DOWNLOAD BACKUP DATABASE -->
        <div class="p-6 sm:p-7 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3 pb-4 border-b border-zinc-100 dark:border-zinc-800 mb-5">
                    <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
                        <i data-lucide="download" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-base">Download Backup Database (.sql)</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Ekspor dump SQL mandiri berstandar MySQL / MariaDB.</p>
                    </div>
                </div>

                <p class="text-xs text-zinc-600 dark:text-zinc-300 leading-relaxed mb-5">
                    Dump ini mencakup seluruh struktur tabel (<code class="font-mono text-zinc-800 dark:text-zinc-200 bg-zinc-100 dark:bg-zinc-800 px-1 py-0.5 rounded">DROP &amp; CREATE TABLE</code>) dan seluruh isi data riil (<code class="font-mono text-zinc-800 dark:text-zinc-200 bg-zinc-100 dark:bg-zinc-800 px-1 py-0.5 rounded">batch INSERT INTO</code>) dengan integritas <code class="font-mono text-zinc-800 dark:text-zinc-200 bg-zinc-100 dark:bg-zinc-800 px-1 py-0.5 rounded">FOREIGN_KEY_CHECKS</code> yang dinonaktifkan sementara selama proses restorasi agar impor berjalan lancar tanpa benturan relasi.
                </p>

                <!-- Metadata Highlights -->
                <div class="grid grid-cols-2 gap-3 mb-6">
                    <div class="p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800">
                        <span class="text-[10px] font-mono uppercase font-bold text-zinc-400 block">Format Berkas</span>
                        <span class="text-xs font-semibold text-zinc-800 dark:text-zinc-200">ANSI / UTF-8 MySQL .sql</span>
                    </div>
                    <div class="p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800">
                        <span class="text-[10px] font-mono uppercase font-bold text-zinc-400 block">Terakhir Dicadangkan</span>
                        <span class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 font-mono">
                            <?= e($lastBackup ?? 'Belum pernah') ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Big Download Action Button -->
            <div class="pt-4 border-t border-zinc-100 dark:border-zinc-800">
                <a href="/admin/backup/download" 
                   class="w-full inline-flex items-center justify-center gap-3 px-5 py-3.5 rounded-xl bg-zinc-900 hover:bg-zinc-800 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white font-bold text-sm transition-all shadow-sm hover:shadow group cursor-pointer">
                    <i data-lucide="database" class="w-5 h-5 text-emerald-400 dark:text-white group-hover:scale-110 transition-transform"></i>
                    <span>Download Backup Database (.sql)</span>
                </a>
                <span class="block text-center text-[11px] text-zinc-400 dark:text-zinc-500 mt-2">
                    Proses instan tanpa henti operasional. File terunduh otomatis.
                </span>
            </div>
        </div>

        <!-- CARD 2: RESTORE DATABASE DARI FILE .SQL -->
        <div class="p-6 sm:p-7 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3 pb-4 border-b border-zinc-100 dark:border-zinc-800 mb-5">
                    <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400">
                        <i data-lucide="upload-cloud" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-base">Restore Database dari File .sql</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Pulihkan kondisi data dari berkas dump yang tersimpan.</p>
                    </div>
                </div>

                <!-- Warning Banner -->
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/80 mb-5">
                    <div class="flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5"></i>
                        <div class="text-xs text-amber-900 dark:text-amber-200 space-y-1">
                            <span class="font-bold block">Peringatan Kritis:</span>
                            <p class="leading-relaxed">
                                Proses restorasi akan <strong>menimpa data yang saat ini aktif</strong> dengan data dari berkas backup yang dipilih. Disarankan untuk men-download backup data terbaru terlebih dahulu sebelum menjalankan proses pemulihan.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Form Upload Input -->
                <form id="restoreForm" action="/admin/backup/restore" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <?= csrf_field() ?>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                            Pilih Berkas Backup (.sql)
                        </label>
                        <div class="relative border-2 border-dashed border-zinc-300 dark:border-zinc-700 hover:border-zinc-400 dark:hover:border-zinc-600 rounded-xl p-4 text-center bg-zinc-50/50 dark:bg-zinc-800/30 transition-colors cursor-pointer"
                             @click="$refs.fileInput.click()">
                            <input type="file" 
                                   name="sql_file" 
                                   x-ref="fileInput" 
                                   accept=".sql" 
                                   class="hidden" 
                                   @change="onFileChange($event)" 
                                   required>

                            <template x-if="!selectedFile">
                                <div class="py-2">
                                    <i data-lucide="file-up" class="w-7 h-7 mx-auto text-zinc-400 dark:text-zinc-500 mb-1.5"></i>
                                    <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-300 block">
                                        Klik untuk memilih berkas dump .sql
                                    </span>
                                    <span class="text-[11px] text-zinc-400 dark:text-zinc-500">
                                        Maksimal ukuran upload server: <?= e($envInfo['upload_max_filesize']) ?>
                                    </span>
                                </div>
                            </template>

                            <template x-if="selectedFile">
                                <div class="py-2 flex items-center justify-between text-left">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="p-2 rounded-lg bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 flex-shrink-0">
                                            <i data-lucide="file-check-2" class="w-5 h-5"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="text-xs font-bold text-zinc-900 dark:text-zinc-100 block truncate" x-text="fileName"></span>
                                            <span class="text-[10px] font-mono text-zinc-500 dark:text-zinc-400" x-text="fileSize"></span>
                                        </div>
                                    </div>
                                    <button type="button" @click.stop="resetFile()" class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-600 dark:hover:text-rose-400 transition-colors">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Trigger Modal Confirmation Button -->
                    <div class="pt-2">
                        <button type="button" 
                                @click="openRestoreModal()"
                                :disabled="!selectedFile"
                                :class="{'opacity-50 cursor-not-allowed': !selectedFile, 'hover:bg-amber-600': selectedFile}"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-xl bg-amber-500 dark:bg-amber-600 text-white font-bold text-xs sm:text-sm transition-all shadow-sm cursor-pointer">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            <span>Pulihkan Database dari Berkas...</span>
                        </button>
                    </div>
                </form>
            </div>

            <div class="pt-4 border-t border-zinc-100 dark:border-zinc-800 text-center">
                <span class="text-[11px] text-zinc-400 dark:text-zinc-500">
                    Proses pemulihan memerlukan konfirmasi keamanan sebelum dieksekusi.
                </span>
            </div>
        </div>

    </div>

    <!-- Explanatory Data Coverage Card -->
    <div class="p-6 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
        <div class="flex items-center gap-2.5 pb-4 border-b border-zinc-100 dark:border-zinc-800 mb-5">
            <i data-lucide="shield-check" class="w-5 h-5 text-emerald-600 dark:text-emerald-400"></i>
            <div>
                <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm">Cakupan Data Cadangan KontrakanKu</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Salinan dump ini mencakup seluruh modul aplikasi tanpa ada yang tertinggal:</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Item 1: Users & Auth -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="users" class="w-4 h-4 text-indigo-500"></i>
                    <span>Penghuni & Akses</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Akun penghuni, role admin/member, kredensial password hash, WhatsApp, dan gambar/payload QRIS.
                </p>
            </div>

            <!-- Item 2: House & Members -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="home" class="w-4 h-4 text-emerald-500"></i>
                    <span>Rumah Kontrakan</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Identitas hunian, alamat, kode undangan registrasi mandiri, dan relasi keanggotaan kamar.
                </p>
            </div>

            <!-- Item 3: Split Bill & Finance -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="wallet" class="w-4 h-4 text-teal-500"></i>
                    <span>Split Bill & Kas</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Patungan tagihan, pelunasan utang/piutang (settlements), mutasi dompet kas, dan bukti transaksi.
                </p>
            </div>

            <!-- Item 4: Chores & Piket -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="sparkles" class="w-4 h-4 text-amber-500"></i>
                    <span>Jadwal Piket (Chores)</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Rotasi tugas kebersihan rumah (kamar mandi, dapur, ruang tamu) dan log riwayat penyelesaian tugas.
                </p>
            </div>

            <!-- Item 5: Needs & Belanja -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="shopping-cart" class="w-4 h-4 text-rose-500"></i>
                    <span>Kebutuhan Bersama</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Stok galon air, gas elpiji, beras, minyak, sabun cuci, serta pencatatan struk pembelian.
                </p>
            </div>

            <!-- Item 6: Electricity Hub -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="zap" class="w-4 h-4 text-yellow-500"></i>
                    <span>Listrik & Token PLN</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Multi-meteran listrik kamar/utama, riwayat 20-digit token PLN, tarif KWh, dan kalkulator konsumsi.
                </p>
            </div>

            <!-- Item 7: Maintenance -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="wrench" class="w-4 h-4 text-sky-500"></i>
                    <span>Pemeliharaan Rumah</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Tiket perbaikan keran bocor, genteng, lampu putus, pompa air, beserta foto & estimasi biaya.
                </p>
            </div>

            <!-- Item 8: Bulletin & Polls -->
            <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-200/60 dark:border-zinc-800 space-y-1">
                <div class="flex items-center gap-2 font-bold text-xs text-zinc-900 dark:text-zinc-100">
                    <i data-lucide="megaphone" class="w-4 h-4 text-purple-500"></i>
                    <span>Mading & Musyawarah</span>
                </div>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed">
                    Pengumuman resmi rumah, voting jejak pendapat (polls), kontak darurat pemilik kos, RT, & keamanan.
                </p>
            </div>
        </div>
    </div>

    <!-- Detailed Database Tables Breakdown -->
    <div class="p-6 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs" x-data="{ expanded: false }">
        <div class="flex items-center justify-between cursor-pointer" @click="expanded = !expanded">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-lg bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm flex items-center gap-2">
                        <span>Rincian Struktur Tabel Basis Data</span>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400">
                            <?= count($stats['tables'] ?? []) ?> Tabel
                        </span>
                    </h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Klik untuk melihat daftar seluruh tabel dan volume rekaman.</p>
                </div>
            </div>
            <button type="button" class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200">
                <i data-lucide="chevron-down" class="w-5 h-5 transition-transform" :class="{'rotate-180': expanded}"></i>
            </button>
        </div>

        <div x-show="expanded" x-collapse x-cloak class="mt-5 pt-4 border-t border-zinc-100 dark:border-zinc-800">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-800 text-zinc-400 dark:text-zinc-500 uppercase font-mono text-[10px]">
                            <th class="py-2.5 px-3">Nama Tabel</th>
                            <th class="py-2.5 px-3 text-right">Jumlah Baris</th>
                            <th class="py-2.5 px-3 text-right">Ukuran File</th>
                            <th class="py-2.5 px-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800 font-mono">
                        <?php foreach (($stats['tables'] ?? []) as $t): ?>
                        <tr class="hover:bg-zinc-50/50 dark:hover:bg-zinc-800/40 transition-colors">
                            <td class="py-2.5 px-3 font-semibold text-zinc-800 dark:text-zinc-200">
                                `<?= e($t['name']) ?>`
                            </td>
                            <td class="py-2.5 px-3 text-right text-zinc-700 dark:text-zinc-300">
                                <?= number_format($t['rows'], 0, ',', '.') ?>
                            </td>
                            <td class="py-2.5 px-3 text-right text-zinc-500 dark:text-zinc-400">
                                <?= e($t['size']) ?>
                            </td>
                            <td class="py-2.5 px-3 font-sans">
                                <?php if ($t['rows'] > 0): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Berisi Data
                                    </span>
                                <?php else: ?>
                                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500">Kosong</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal Before Restoring -->
    <div x-show="confirmRestoreModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/70 backdrop-blur-xs"
         @keydown.escape.window="confirmRestoreModal = false">
        <div class="bg-white dark:bg-zinc-900 rounded-2xl max-w-md w-full p-6 shadow-2xl border border-zinc-200 dark:border-zinc-800 space-y-4"
             @click.outside="confirmRestoreModal = false">
            
            <div class="flex items-start gap-3.5">
                <div class="p-3 rounded-xl bg-rose-100 dark:bg-rose-950/80 text-rose-600 dark:text-rose-400 flex-shrink-0">
                    <i data-lucide="alert-octagon" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-base">Konfirmasi Pemulihan Database</h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">Tindakan ini tidak dapat dibatalkan</p>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/60 text-xs text-rose-900 dark:text-rose-200 leading-relaxed space-y-2">
                <p>
                    Anda akan memulihkan database dari berkas:
                </p>
                <div class="p-2 rounded bg-white/70 dark:bg-zinc-800/80 font-mono text-[11px] font-bold text-zinc-900 dark:text-zinc-100 truncate">
                    <span x-text="fileName"></span> (<span x-text="fileSize"></span>)
                </div>
                <p class="text-[11px] text-rose-800 dark:text-rose-300">
                    Seluruh tabel dan rekaman data saat ini akan <strong>ditimpa total</strong> dengan struktur dan data yang terdapat dalam berkas .sql tersebut.
                </p>
            </div>

            <!-- Checkbox Acknowledgement -->
            <label class="flex items-start gap-2.5 cursor-pointer pt-1">
                <input type="checkbox" x-model="confirmedAgreement" class="mt-0.5 rounded border-zinc-300 text-rose-600 focus:ring-rose-500">
                <span class="text-xs text-zinc-700 dark:text-zinc-300 select-none">
                    Saya memahami bahwa data aktif saat ini akan ditimpa dan saya siap melanjutkan proses pemulihan.
                </span>
            </label>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <button type="button" 
                        @click="confirmRestoreModal = false" 
                        class="px-4 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 text-xs font-semibold transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="button" 
                        @click="submitRestore()"
                        :disabled="!confirmedAgreement || isSubmitting"
                        :class="{'opacity-50 cursor-not-allowed': !confirmedAgreement || isSubmitting}"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all shadow-sm flex items-center gap-2 cursor-pointer">
                    <template x-if="isSubmitting">
                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i>
                    </template>
                    <template x-if="!isSubmitting">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </template>
                    <span x-text="isSubmitting ? 'Memulihkan...' : 'Ya, Timpa & Pulihkan'"></span>
                </button>
            </div>
        </div>
    </div>

</div>

<!-- Alpine.js Backup Manager Component Script -->
<script>
function adminBackupManager() {
    return {
        selectedFile: null,
        fileName: '',
        fileSize: '',
        confirmRestoreModal: false,
        confirmedAgreement: false,
        isSubmitting: false,

        onFileChange(event) {
            const files = event.target.files;
            if (files && files.length > 0) {
                const file = files[0];
                this.selectedFile = file;
                this.fileName = file.name;
                this.fileSize = this.formatBytes(file.size);
            } else {
                this.resetFile();
            }
            this.$nextTick(() => {
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            });
        },

        resetFile() {
            this.selectedFile = null;
            this.fileName = '';
            this.fileSize = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        openRestoreModal() {
            if (!this.selectedFile) {
                alert('Silakan pilih berkas .sql terlebih dahulu.');
                return;
            }
            this.confirmedAgreement = false;
            this.confirmRestoreModal = true;
            this.$nextTick(() => {
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            });
        },

        submitRestore() {
            if (!this.confirmedAgreement) {
                return;
            }
            this.isSubmitting = true;
            const form = document.getElementById('restoreForm');
            if (form) {
                form.submit();
            }
        },

        formatBytes(bytes) {
            if (!bytes || bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        }
    };
}
</script>
