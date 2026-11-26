<?php
    $houseInviteCode = $house['invite_code'] ?? ($user['house_invite_code'] ?? 'MRKS-WRNG');
    $inviteLink = (function_exists('detectBaseUrl') ? detectBaseUrl() : '') . '/register?invite_code=' . urlencode($houseInviteCode);
?>

<div class="max-w-4xl mx-auto space-y-6" x-data="profileManager()">
    
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-zinc-200/80">
        <div>
            <h1 class="text-xl font-bold text-zinc-900 tracking-tight">Pengaturan Akun & Profil</h1>
            <p class="text-xs text-zinc-500 mt-0.5">Kelola data diri, ganti kata sandi, undang teman kontrakan, dan atur QRIS pribadi Anda</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold <?= !empty($qrisData) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' ?>">
                <span class="w-2 h-2 rounded-full <?= !empty($qrisData) ? 'bg-emerald-500' : 'bg-amber-500 animate-pulse' ?>"></span>
                <span><?= !empty($qrisData) ? 'QRIS Aktif' : 'Belum Ada QRIS' ?></span>
            </span>
        </div>
    </div>

    <!-- Alert / Toast Messages -->
    <?php if (!empty($success)): ?>
    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-xs font-medium">
        <div class="flex items-center gap-2.5">
            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
            <span><?= e($success) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-xs font-medium">
        <div class="flex items-center gap-2.5">
            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 flex-shrink-0"></i>
            <span><?= e($error) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Segmented Navigation Tabs -->
    <div class="flex border-b border-zinc-200 gap-6 text-xs font-medium">
        <button @click="activeTab = 'profile'" 
                :class="activeTab === 'profile' ? 'border-zinc-900 text-zinc-900 font-bold border-b-2 pb-3 -mb-px' : 'text-zinc-500 hover:text-zinc-800 pb-3'"
                class="flex items-center gap-2 transition-all">
            <i data-lucide="user" class="w-4 h-4"></i>
            <span>Data Profil & Kontak</span>
        </button>

        <button @click="activeTab = 'qris'" 
                :class="activeTab === 'qris' ? 'border-zinc-900 text-zinc-900 font-bold border-b-2 pb-3 -mb-px' : 'text-zinc-500 hover:text-zinc-800 pb-3'"
                class="flex items-center gap-2 transition-all">
            <i data-lucide="qr-code" class="w-4 h-4"></i>
            <span>QRIS Pribadi Saya</span>
        </button>

        <button @click="activeTab = 'password'" 
                :class="activeTab === 'password' ? 'border-zinc-900 text-zinc-900 font-bold border-b-2 pb-3 -mb-px' : 'text-zinc-500 hover:text-zinc-800 pb-3'"
                class="flex items-center gap-2 transition-all">
            <i data-lucide="key" class="w-4 h-4"></i>
            <span>Ganti Kata Sandi</span>
        </button>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 1: DATA PROFIL & INFO KONTRAKAN -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'profile'" class="space-y-6">
        
        <!-- Kartu Foto Profil Penghuni (Avatar Upload & Edit) -->
        <div class="p-6 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-zinc-100 dark:border-zinc-800">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center">
                        <i data-lucide="camera" class="w-4 h-4 text-emerald-400 dark:text-emerald-600"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Foto Profil Akun</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Tampilkan foto Anda di profil rumah, buletin, piket, dan sistem kontrakan.</p>
                    </div>
                </div>

                <div>
                    <template x-if="avatarPreview">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-200 dark:border-amber-800 animate-pulse">
                            Pratinjau Foto Baru
                        </span>
                    </template>
                    <template x-if="!avatarPreview && currentAvatar">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            Foto Profil Aktif
                        </span>
                    </template>
                    <template x-if="!avatarPreview && !currentAvatar">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-700">
                            Inisial Default
                        </span>
                    </template>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                <!-- Avatar Visual Display / Preview -->
                <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden flex-shrink-0 shadow-md border-2 border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-800 group">
                    <template x-if="avatarPreview">
                        <img :src="avatarPreview" alt="Pratinjau Foto" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!avatarPreview && currentAvatar">
                        <img :src="currentAvatar" alt="<?= e($user['name'] ?? 'Avatar') ?>" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!avatarPreview && !currentAvatar">
                        <div class="w-full h-full bg-gradient-to-br from-zinc-800 to-zinc-950 text-white font-mono font-bold text-2xl flex items-center justify-center">
                            <?= strtoupper(substr($user['name'] ?? 'U', 0, 2)) ?>
                        </div>
                    </template>

                    <!-- Camera overlay trigger -->
                    <button type="button" @click="$refs.avatarInput.click()" 
                            class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-[10px] font-medium cursor-pointer">
                        <i data-lucide="upload" class="w-5 h-5 mb-1"></i>
                        <span>Ganti Foto</span>
                    </button>
                </div>

                <!-- Avatar Actions & Guidance -->
                <div class="space-y-3 flex-1 min-w-0">
                    <div>
                        <h3 class="text-sm font-bold text-zinc-900 dark:text-zinc-100"><?= e($user['name'] ?? 'Penghuni') ?></h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 font-mono">@<?= e($user['username'] ?? 'username') ?></p>
                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-1 leading-relaxed">
                            Mendukung file format <strong>JPG, PNG, atau WEBP</strong> (Maksimal 4 MB). Disarankan menggunakan foto persegi rasio 1:1 agar tidak terpotong.
                        </p>
                    </div>

                    <!-- Hidden File Input & Upload Form -->
                    <form action="/profile/avatar" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" 
                               x-ref="avatarInput" @change="handleAvatarChange($event)" class="hidden">

                        <!-- When no new preview selected: Trigger Choose File -->
                        <template x-if="!avatarPreview">
                            <button type="button" @click="$refs.avatarInput.click()" 
                                    class="px-3.5 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 dark:bg-zinc-100 dark:hover:bg-white text-white dark:text-zinc-900 text-xs font-semibold transition-colors flex items-center gap-2 shadow-xs cursor-pointer">
                                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                                <span x-text="currentAvatar ? 'Ganti Foto Profil' : 'Upload Foto Profil'"></span>
                            </button>
                        </template>

                        <!-- When preview selected: Save Button & Cancel Button -->
                        <template x-if="avatarPreview">
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="submit" 
                                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors flex items-center gap-2 shadow-sm cursor-pointer">
                                    <i data-lucide="check" class="w-4 h-4"></i>
                                    <span>Simpan Foto Ini</span>
                                </button>
                                <button type="button" @click="cancelAvatarPreview()" 
                                        class="px-3.5 py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 text-xs font-semibold transition-colors cursor-pointer">
                                    Batal
                                </button>
                            </div>
                        </template>

                        <!-- Delete button (if current avatar exists and not currently previewing) -->
                        <template x-if="!avatarPreview && currentAvatar">
                            <button type="button" @click="confirmDeleteAvatar()" 
                                    class="px-3 py-2 rounded-xl border border-rose-200 dark:border-rose-800 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-xs font-semibold transition-colors flex items-center gap-1.5 cursor-pointer">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                <span>Hapus Foto</span>
                            </button>
                        </template>
                    </form>

                    <!-- Hidden Delete Avatar Form -->
                    <form id="delete-avatar-form" action="/profile/avatar/delete" method="POST" class="hidden">
                        <?= csrf_field() ?>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Info Rumah Kontrakan & Kode Undangan Teman Baru -->
        <div class="p-5 rounded-2xl bg-white border border-zinc-200/80 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-zinc-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-zinc-900 text-white flex items-center justify-center font-bold text-sm">
                        <i data-lucide="home" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-zinc-900"><?= e($house['name'] ?? 'Rumah Kontrakan') ?></h2>
                        <p class="text-xs text-zinc-500"><?= e($house['address'] ?? 'Alamat Kontrakan Bersama') ?></p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-lg bg-zinc-100 border border-zinc-200 font-mono font-bold text-xs text-zinc-800 tracking-wider">
                        <?= e($houseInviteCode) ?>
                    </span>
                    <button onclick="navigator.clipboard.writeText('<?= e($houseInviteCode) ?>'); alert('Kode kontrakan disalin: <?= e($houseInviteCode) ?>');"
                            title="Salin Kode Undangan"
                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-zinc-100 border border-zinc-200 text-zinc-700 font-semibold text-xs transition-colors flex items-center gap-1.5 shadow-2xs">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        <span>Salin Kode</span>
                    </button>
                </div>
            </div>

            <!-- Cara Daftar Penghuni Baru -->
            <div class="p-3.5 rounded-xl bg-zinc-50 border border-zinc-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="space-y-1">
                    <p class="font-bold text-zinc-900 flex items-center gap-1.5">
                        <i data-lucide="user-plus" class="w-4 h-4 text-emerald-600"></i>
                        <span>Ingin mengajak teman baru masuk ke kontrakan ini?</span>
                    </p>
                    <p class="text-zinc-500">
                        Bagikan link pendaftaran di bawah. Siapa pun yang mendaftar lewat link ini otomatis langsung masuk ke rumah kontrakan yang sama!
                    </p>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <button onclick="const base = (window.getShareBaseUrl ? window.getShareBaseUrl() : window.location.origin); const link = base + '/register?invite_code=<?= urlencode($houseInviteCode) ?>'; navigator.clipboard.writeText(link); alert('Link pendaftaran disalin! Tinggal tempel di grup WhatsApp:\n' + link);"
                            class="px-3 py-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer">
                        <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
                        <span>Salin Link WA</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Form Edit Data Diri -->
        <div class="p-6 rounded-2xl bg-white border border-zinc-200/80 shadow-xs">
            <h2 class="text-sm font-bold text-zinc-900 mb-4 flex items-center gap-2">
                <i data-lucide="edit-3" class="w-4 h-4 text-zinc-400"></i>
                <span>Edit Informasi Pribadi</span>
            </h2>

            <form action="/profile/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nama Lengkap</label>
                        <input type="text" name="name" required value="<?= e($user['name'] ?? '') ?>"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Username (ID Akun)</label>
                        <input type="text" value="<?= e($user['username'] ?? '') ?>" disabled
                            class="w-full px-3 py-2 rounded-lg bg-zinc-100 border border-zinc-200 text-zinc-500 text-xs font-mono cursor-not-allowed">
                        <span class="text-[10px] text-zinc-400">Username bersifat permanen untuk identitas sistem</span>
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nomor WhatsApp / HP</label>
                        <input type="text" name="phone" placeholder="08123456789 atau 628123456789" value="<?= e($user['phone'] ?? '') ?>"
                            onblur="if(this.value && window.formatWhatsApp){ this.value = window.formatWhatsApp(this.value); }"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none">
                        <span class="text-[10px] text-zinc-400">Otomatis diubah ke 628xxx agar langsung terhubung WhatsApp</span>
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Alamat Email</label>
                        <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Peran di Kontrakan</label>
                        <input type="text" value="<?= e(strtoupper($user['role'] ?? 'MEMBER')) ?>" disabled
                            class="w-full px-3 py-2 rounded-lg bg-zinc-100 border border-zinc-200 text-zinc-500 text-xs font-mono font-bold cursor-not-allowed">
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tanggal Bergabung</label>
                        <input type="text" value="<?= date('d F Y', strtotime($user['created_at'] ?? 'now')) ?>" disabled
                            class="w-full px-3 py-2 rounded-lg bg-zinc-100 border border-zinc-200 text-zinc-500 text-xs cursor-not-allowed">
                    </div>
                </div>

                <div class="pt-3 border-t border-zinc-100 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors shadow-sm flex items-center gap-2">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan Perubahan Profil</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 2: QRIS PRIBADI SAYA -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'qris'" class="space-y-6">
        <div class="bg-white rounded-2xl border border-zinc-200/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-zinc-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center justify-center font-bold">
                        <i data-lucide="qr-code" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-zinc-900">Konfigurasi QRIS Statis Anda</h2>
                        <p class="text-xs text-zinc-500">Upload screenshot QRIS dari m-Banking (BCA, Mandiri, BRI) atau e-Wallet (GoPay, DANA, ShopeePay)</p>
                    </div>
                </div>
                
                <form action="/profile/qris/demo" method="POST" onsubmit="return confirm('Aktifkan template QRIS standar nasional untuk akun Anda?')">
                <?= csrf_field() ?>
                    <button type="submit" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 text-xs font-semibold transition-colors">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-600"></i>
                        <span>Gunakan Template Standar</span>
                    </button>
                </form>
            </div>

            <div class="p-6 space-y-6">
                <!-- Active QRIS Summary Card -->
                <?php if (!empty($qrisData)): ?>
                <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-white border border-zinc-200 flex items-center justify-center flex-shrink-0 shadow-2xs">
                            <i data-lucide="shield-check" class="w-6 h-6 text-emerald-600"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-zinc-900 font-mono"><?= e($qrisData['merchant_name'] ?? 'MERCHANT QRIS') ?></span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-100 text-emerald-800">Valid EMVCo</span>
                            </div>
                            <p class="text-xs text-zinc-500 mt-0.5">Kota: <strong class="text-zinc-700"><?= e($qrisData['merchant_city'] ?? 'INDONESIA') ?></strong> · Tag 54 Dinamis Siap</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="showPreview = !showPreview" 
                                class="px-3 py-1.5 rounded-lg bg-white hover:bg-zinc-100 border border-zinc-200 text-zinc-700 text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-2xs">
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                            <span x-text="showPreview ? 'Sembunyikan Preview' : 'Tes Simulasi Dinamis'"></span>
                        </button>
                    </div>
                </div>

                <!-- Simulator Dynamic Preview Drawer -->
                <div x-show="showPreview" x-cloak class="p-5 rounded-xl bg-zinc-900 text-white space-y-4">
                    <div class="flex items-center justify-between border-b border-zinc-800 pb-3">
                        <div class="flex items-center gap-2">
                            <i data-lucide="smartphone" class="w-4 h-4 text-emerald-400"></i>
                            <span class="text-xs font-bold tracking-tight">Simulasi QRIS Dinamis Saat Teman Membayar</span>
                        </div>
                        <span class="text-[10px] font-mono text-zinc-400">Tag 54 Nominal Terkunci</span>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center gap-6">
                        <div class="bg-white p-3 rounded-xl shadow-lg">
                            <div id="preview-qris-container" class="flex items-center justify-center"></div>
                        </div>
                        <div class="space-y-2 text-xs text-zinc-300">
                            <p class="font-semibold text-white">Merchant: <?= e($qrisData['merchant_name'] ?? 'MERCHANT QRIS') ?></p>
                            <p class="text-zinc-400">Ketika teman kontrakan memilih untuk melunasi hutang ke Anda sebesar <strong class="text-emerald-400 font-mono">Rp 25.000</strong>, sistem otomatis mengonversi QRIS statis Anda menjadi QRIS Dinamis di atas.</p>
                            <p class="text-[11px] text-zinc-400">Mereka cukup membuka m-Banking atau GoPay/DANA, scan barcode, dan nominal otomatis terkunci tanpa perlu ketik manual!</p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- QRIS Upload Form -->
                <form action="/profile/qris" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                    <!-- File Dropzone -->
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-2">Upload File Gambar QRIS</label>
                        <div class="border-2 border-dashed border-zinc-300 hover:border-zinc-400 rounded-xl p-6 text-center cursor-pointer transition-colors bg-zinc-50/50 hover:bg-zinc-50"
                             @click="$refs.fileInput.click()"
                             @dragover.prevent="$el.classList.add('border-zinc-900', 'bg-zinc-100/50')"
                             @dragleave.prevent="$el.classList.remove('border-zinc-900', 'bg-zinc-100/50')"
                             @drop.prevent="handleDrop($event)">
                            
                            <input type="file" x-ref="fileInput" name="qris_image" accept="image/png, image/jpeg, image/webp" class="hidden" @change="handleFileSelect($event)">
                            
                            <div class="w-10 h-10 rounded-xl bg-white border border-zinc-200 text-zinc-600 flex items-center justify-center mx-auto mb-3 shadow-2xs">
                                <i data-lucide="upload-cloud" class="w-5 h-5 text-zinc-700"></i>
                            </div>
                            
                            <p class="text-xs font-bold text-zinc-800">
                                <span class="text-zinc-900 underline">Klik untuk pilih gambar</span> atau tarik file ke sini
                            </p>
                            <p class="text-[11px] text-zinc-400 mt-1">Mendukung format PNG, JPG, JPEG, WebP (screenshot dari aplikasi perbankan Anda)</p>
                        </div>
                    </div>

                    <!-- Instant Scan Status Feedback -->
                    <div x-show="scanStatus" x-cloak class="p-3.5 rounded-xl text-xs font-medium flex items-center justify-between"
                         :class="scanSuccess ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-800'">
                        <div class="flex items-center gap-2">
                            <i :data-lucide="scanSuccess ? 'check-circle' : 'alert-circle'" class="w-4 h-4 flex-shrink-0"></i>
                            <span x-text="scanStatus"></span>
                        </div>
                    </div>

                    <!-- Raw Payload Textarea -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="qris_payload" class="text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider">
                                String Payload QRIS (EMVCo TLV)
                            </label>
                            <span class="text-[10px] text-zinc-400 font-mono">Otomatis terisi saat gambar diupload</span>
                        </div>
                        <textarea id="qris_payload" name="qris_payload" rows="3" required x-model="payloadString"
                            placeholder="00020101021126600014ID.LINKAJA.WWW..."
                            class="w-full px-3 py-2 rounded-lg bg-zinc-50 border border-zinc-300 font-mono text-[11px] text-zinc-800 focus:bg-white focus:border-zinc-900 focus:outline-none transition-all"></textarea>
                    </div>

                    <!-- Hidden canvas for image decoding -->
                    <canvas x-ref="decodeCanvas" class="hidden"></canvas>

                    <!-- Submit Button -->
                    <div class="pt-2 flex items-center justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors shadow-sm flex items-center gap-2">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan & Aktifkan QRIS Saya</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 3: GANTI KATA SANDI -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'password'" class="space-y-6">
        <div class="max-w-lg p-6 rounded-2xl bg-white border border-zinc-200/80 shadow-xs">
            <h2 class="text-sm font-bold text-zinc-900 mb-1 flex items-center gap-2">
                <i data-lucide="lock" class="w-4 h-4 text-zinc-400"></i>
                <span>Ganti Kata Sandi Akun</span>
            </h2>
            <p class="text-xs text-zinc-500 mb-4">Pastikan menggunakan kombinasi kata sandi yang aman dan mudah Anda ingat.</p>

            <form action="/profile/password" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" name="old_password" required placeholder="Masukkan kata sandi lama"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kata Sandi Baru</label>
                    <input type="password" name="new_password" required minlength="6" placeholder="Minimal 6 karakter"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="confirm_password" required minlength="6" placeholder="Ketik ulang kata sandi baru"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="pt-3 border-t border-zinc-100 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors shadow-sm flex items-center gap-2">
                        <i data-lucide="key" class="w-4 h-4"></i>
                        <span>Perbarui Kata Sandi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- QR Code Generator & jsQR Standalone Scripts -->
<script src="/js/jsqr.min.js"></script>
<script>
function profileManager() {
    return {
        activeTab: 'profile',
        currentAvatar: <?= json_encode($user['avatar_url'] ?? null) ?>,
        avatarPreview: null,
        payloadString: <?= json_encode($user['qris_payload'] ?? '') ?>,
        scanStatus: '',
        scanSuccess: false,
        showPreview: false,
        
        handleAvatarChange(event) {
            const file = event.target.files && event.target.files[0];
            if (!file) return;
            if (file.size > 4 * 1024 * 1024) {
                alert('Ukuran foto terlalu besar. Maksimal 4 MB.');
                event.target.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                this.avatarPreview = e.target.result;
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            };
            reader.readAsDataURL(file);
        },

        cancelAvatarPreview() {
            this.avatarPreview = null;
            if (this.$refs.avatarInput) {
                this.$refs.avatarInput.value = '';
            }
        },

        confirmDeleteAvatar() {
            if (confirm('Hapus foto profil dan gunakan inisial nama kembali?')) {
                document.getElementById('delete-avatar-form').submit();
            }
        },
        
        init() {
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
                this.renderPreviewQR();
            });
        },

        renderPreviewQR() {
            const container = document.getElementById('preview-qris-container');
            if (!container || !this.payloadString) return;
            container.innerHTML = '';
            
            try {
                if (window.QRCode) {
                    new QRCode(container, {
                        text: this.payloadString,
                        width: 130,
                        height: 130,
                        colorDark: "#000000",
                        colorLight: "#ffffff",
                        correctLevel: QRCode.CorrectLevel.M
                    });
                }
            } catch(e) {}
        },

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) this.decodeQRCodeImage(file);
        },

        handleDrop(event) {
            event.target.classList.remove('border-zinc-900', 'bg-zinc-100/50');
            const file = event.dataTransfer.files[0];
            if (file) {
                this.$refs.fileInput.files = event.dataTransfer.files;
                this.decodeQRCodeImage(file);
            }
        },

        decodeQRCodeImage(file) {
            this.scanStatus = 'Menganalisis gambar QRIS...';
            this.scanSuccess = false;

            const reader = new FileReader();
            reader.onload = (e) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = this.$refs.decodeCanvas;
                    const ctx = canvas.getContext('2d');
                    canvas.width = img.width;
                    canvas.height = img.height;
                    ctx.drawImage(img, 0, 0, img.width, img.height);
                    
                    const imageData = ctx.getImageData(0, 0, img.width, img.height);
                    
                    if (window.jsQR) {
                        const code = window.jsQR(imageData.data, imageData.width, imageData.height, {
                            inversionAttempts: "dontInvert",
                        });

                        if (code && code.data) {
                            if (code.data.startsWith('000201')) {
                                this.payloadString = code.data;
                                this.scanSuccess = true;
                                this.scanStatus = '✅ Gambar QRIS berhasil terbaca & valid (EMVCo 000201). Siap disimpan!';
                            } else {
                                this.payloadString = code.data;
                                this.scanSuccess = false;
                                this.scanStatus = '⚠️ Barcode terbaca, namun format bukan QRIS standar (tidak diawali 000201).';
                            }
                        } else {
                            this.scanSuccess = false;
                            this.scanStatus = '❌ Tidak dapat mendeteksi barcode QRIS dari gambar ini. Pastikan gambar jelas dan tidak terpotong.';
                        }
                    } else {
                        this.scanStatus = 'Gambar berhasil dipilih. Klik simpan untuk diproses.';
                        this.scanSuccess = true;
                    }

                    if (window.lucide) window.lucide.createIcons();
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }
    }
}
</script>
