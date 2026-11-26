<div x-data="adminUsersManager()" class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-600 font-semibold px-2 py-0.5 rounded bg-zinc-100 border border-zinc-200">
                    Administrator
                </span>
                <span class="text-xs text-zinc-400 font-mono">Manajemen Penghuni & Akses</span>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Panel Kelola Penghuni Kontrakan</h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                Kelola data anggota secara penuh (tambah, perbarui profil, ubah role, reset kata sandi, atau hapus).
            </p>
        </div>

        <!-- Header Actions & House Invite Code Box -->
        <div class="flex flex-wrap items-center gap-3">
            <a href="/admin/backup" 
               class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-white hover:bg-zinc-50 dark:bg-zinc-900 dark:hover:bg-zinc-800 text-zinc-800 dark:text-zinc-100 border border-zinc-200/80 dark:border-zinc-800 shadow-xs text-xs font-semibold transition-all">
                <i data-lucide="database" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                <span>Backup Database</span>
            </a>

            <!-- House Invite Code Box -->
            <div class="p-3 px-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs flex items-center justify-between sm:justify-end gap-3">
                <div>
                    <span class="text-[10px] uppercase font-mono font-bold text-zinc-400 block tracking-wider">Kode Undangan Rumah:</span>
                    <span class="font-mono font-bold text-zinc-900 text-sm tracking-wider"><?= e($house['invite_code'] ?? 'KTRK-2026') ?></span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" 
                            onclick="navigator.clipboard.writeText('<?= e($house['invite_code'] ?? 'MRKS-WRNG') ?>'); alert('Kode undangan berhasil disalin: <?= e($house['invite_code'] ?? 'MRKS-WRNG') ?>');" 
                            class="p-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 transition-colors cursor-pointer" 
                            title="Salin Kode Undangan">
                        <i data-lucide="copy" class="w-4 h-4"></i>
                    </button>
                    <button type="button" 
                            onclick="const base = (window.getShareBaseUrl ? window.getShareBaseUrl() : window.location.origin); const link = base + '/register?invite_code=<?= e($house['invite_code'] ?? 'MRKS-WRNG') ?>'; navigator.clipboard.writeText(link); alert('Tautan registrasi berhasil disalin:\n' + link);" 
                            class="p-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white transition-colors cursor-pointer" 
                            title="Salin Tautan Registrasi">
                        <i data-lucide="share-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- House & Invite Code Settings Form -->
    <div class="p-6 rounded-2xl bg-white border border-zinc-200/80 shadow-xs" x-data="{ inviteCode: '<?= e($house['invite_code'] ?? 'KTRK-2026') ?>' }">
        <div class="flex items-center justify-between pb-4 border-b border-zinc-100 mb-5">
            <div>
                <h3 class="font-bold text-zinc-900 text-sm flex items-center gap-2">
                    <i data-lucide="home" class="w-4 h-4 text-zinc-700"></i>
                    <span>Pengaturan Rumah Kontrakan</span>
                </h3>
                <p class="text-xs text-zinc-500 mt-0.5">Kelola identitas kontrakan dan kode unik agar penghuni baru dapat bergabung otomatis.</p>
            </div>
        </div>

        <form action="/admin/house" method="POST" class="space-y-4">
                <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nama Kontrakan</label>
                    <input type="text" name="name" required value="<?= e($house['name'] ?? 'KontrakanKu') ?>"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Alamat Kontrakan</label>
                    <input type="text" name="address" required value="<?= e($house['address'] ?? '') ?>"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kode Undangan Kontrakan</label>
                    <div class="flex gap-2">
                        <input type="text" name="invite_code" required x-model="inviteCode"
                            class="w-full px-3 py-2 rounded-lg bg-zinc-50 border border-zinc-300 text-zinc-900 font-mono font-bold text-xs uppercase focus:bg-white focus:border-zinc-900 focus:outline-none">
                        <button type="button" @click="inviteCode = 'KTRK-' + Math.random().toString(36).substring(2, 6).toUpperCase()"
                                title="Acak Kode Baru"
                                class="px-2.5 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 text-xs font-semibold flex-shrink-0 cursor-pointer">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-zinc-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-[11px] text-zinc-500">
                    Penghuni baru dapat mendaftar mandiri via <a href="/register?invite_code=<?= e($house['invite_code'] ?? 'KTRK-2026') ?>" target="_blank" class="text-zinc-900 font-semibold underline">halaman registrasi</a> menggunakan kode ini.
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors shadow-sm flex items-center justify-center gap-2 cursor-pointer">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Simpan Pengaturan Kontrakan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Members Table Section with CRUD -->
    <div class="p-6 rounded-2xl bg-white border border-zinc-200/80 shadow-xs">
        
        <!-- Controls: Search, Filter, and "+ Tambah Penghuni" Button -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <h3 class="font-bold text-zinc-900 text-sm flex items-center gap-2">
                    <i data-lucide="users" class="w-4 h-4 text-zinc-600"></i>
                    <span>Daftar Penghuni Kontrakan</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono bg-zinc-100 text-zinc-700 font-semibold" x-text="filteredMembers.length + ' Orang'"></span>
                </h3>
                <p class="text-xs text-zinc-500 mt-0.5">Kelola anggota kontrakan secara langsung (CRUD).</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Search Input -->
                <div class="relative w-full sm:w-52">
                    <i data-lucide="search" class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400"></i>
                    <input type="text" 
                           x-model="searchQuery" 
                           placeholder="Cari nama, user, email..." 
                           class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-zinc-50 border border-zinc-200 text-xs focus:bg-white focus:border-zinc-900 focus:outline-none transition-colors">
                </div>

                <!-- Status Filter -->
                <select x-model="statusFilter" 
                        class="px-2.5 py-1.5 rounded-lg bg-zinc-50 border border-zinc-200 text-xs font-semibold text-zinc-700 focus:outline-none cursor-pointer">
                    <option value="all">Semua Status</option>
                    <option value="active">Aktif Saja</option>
                    <option value="inactive">Nonaktif Saja</option>
                </select>

                <!-- Role Filter -->
                <select x-model="roleFilter" 
                        class="px-2.5 py-1.5 rounded-lg bg-zinc-50 border border-zinc-200 text-xs font-semibold text-zinc-700 focus:outline-none cursor-pointer">
                    <option value="all">Semua Role</option>
                    <option value="admin">Admin Saja</option>
                    <option value="member">Warga Saja</option>
                </select>

                <!-- Create Button (C in CRUD) -->
                <button type="button" 
                        @click="openCreate()" 
                        class="px-3.5 py-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors flex items-center gap-1.5 shadow-xs cursor-pointer">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5 text-emerald-400"></i>
                    <span>Tambah Penghuni</span>
                </button>
            </div>
        </div>

        <!-- Table Display (R in CRUD) -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-zinc-100 text-[11px] font-mono font-semibold text-zinc-400 uppercase tracking-wider">
                        <th class="pb-3 pl-2">Penghuni</th>
                        <th class="pb-3">Username & Akun</th>
                        <th class="pb-3">Kontak WhatsApp</th>
                        <th class="pb-3">Role</th>
                        <th class="pb-3">Status Akun</th>
                        <th class="pb-3">Status QRIS</th>
                        <th class="pb-3 text-right pr-2">Aksi Kelola</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <template x-for="m in filteredMembers" :key="m.uid">
                        <tr :class="Number(m.is_active) === 0 ? 'bg-zinc-50/50 hover:bg-zinc-100/60 opacity-80' : 'hover:bg-zinc-50/70'" class="transition-colors">
                            <!-- Name & Avatar -->
                            <td class="py-3.5 pl-2">
                                <div class="flex items-center gap-2.5">
                                    <template x-if="m.avatar_url">
                                        <img :src="m.avatar_url" class="w-8 h-8 rounded-lg object-cover border border-zinc-200 dark:border-zinc-700 flex-shrink-0">
                                    </template>
                                    <template x-if="!m.avatar_url">
                                        <div class="w-8 h-8 rounded-lg text-white font-mono font-bold text-xs flex items-center justify-center flex-shrink-0"
                                             :class="Number(m.is_active) === 0 ? 'bg-zinc-400' : 'bg-zinc-900'"
                                             x-text="(m.name || 'P').substring(0, 2).toUpperCase()">
                                        </div>
                                    </template>
                                    <div class="overflow-hidden">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-zinc-900 truncate" x-text="m.name"></span>
                                            <template x-if="m.uid === currentUid">
                                                <span class="text-[10px] font-mono text-zinc-400 font-normal">(Anda)</span>
                                            </template>
                                        </div>
                                        <span class="text-[10px] font-mono text-zinc-400" x-text="'Bergabung: ' + (m.created_at ? m.created_at.substring(0, 10) : '-')"></span>
                                    </div>
                                </div>
                            </td>

                            <!-- Account -->
                            <td class="py-3.5 text-zinc-600 font-mono">
                                <span class="font-bold text-zinc-900" x-text="'@' + m.username"></span>
                                <span class="block text-zinc-400 text-[11px]" x-text="m.email"></span>
                            </td>

                            <!-- Phone / WA -->
                            <td class="py-3.5 text-zinc-600">
                                <template x-if="m.phone">
                                    <a :href="'https://wa.me/' + (window.formatWhatsApp ? window.formatWhatsApp(m.phone) : m.phone.replace(/^0/, '62').replace(/[^0-9]/g, ''))" 
                                       target="_blank" 
                                       title="Kirim pesan WhatsApp"
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-[11px] font-mono font-semibold transition-colors">
                                        <i data-lucide="message-circle" class="w-3 h-3 text-emerald-600"></i>
                                        <span x-text="m.phone"></span>
                                    </a>
                                </template>
                                <template x-if="!m.phone">
                                    <span class="text-zinc-400 font-mono text-[11px]">-</span>
                                </template>
                            </td>

                            <!-- Role -->
                            <td class="py-3.5">
                                <template x-if="m.role === 'admin' || m.role === 'super_admin'">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-zinc-900 text-white">
                                        <i data-lucide="shield-check" class="w-3 h-3 text-emerald-400"></i>
                                        <span>ADMIN</span>
                                    </span>
                                </template>
                                <template x-if="m.role !== 'admin' && m.role !== 'super_admin'">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-zinc-100 text-zinc-700 border border-zinc-200">
                                        <span>WARGA</span>
                                    </span>
                                </template>
                            </td>

                            <!-- Account Status (Aktif / Nonaktif) -->
                            <td class="py-3.5">
                                <template x-if="Number(m.is_active) === 1">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>Aktif</span>
                                    </span>
                                </template>
                                <template x-if="Number(m.is_active) === 0">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                </template>
                            </td>

                            <!-- QRIS Status -->
                            <td class="py-3.5">
                                <template x-if="m.qris_payload">
                                    <span class="inline-flex items-center gap-1 text-emerald-700 font-mono font-semibold text-[11px]">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        <span>Terhubung</span>
                                    </span>
                                </template>
                                <template x-if="!m.qris_payload">
                                    <span class="text-zinc-400 font-mono text-[11px]">Belum Ada</span>
                                </template>
                            </td>

                            <!-- Action Buttons (U and D in CRUD) -->
                            <td class="py-3.5 pr-2 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <!-- Quick Reactivate Button for Nonaktif Users -->
                                    <template x-if="Number(m.is_active) === 0">
                                        <form action="/admin/users/activate" method="POST" class="inline" @submit="if(!confirm('Aktifkan kembali akses login penghuni ' + m.name + '?')) $event.preventDefault()">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="uid" :value="m.uid">
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] shadow-xs transition-colors cursor-pointer mr-1"
                                                    title="Aktifkan Kembali Akun">
                                                <i data-lucide="user-check" class="w-3 h-3"></i>
                                                <span>Aktifkan</span>
                                            </button>
                                        </form>
                                    </template>

                                    <!-- Edit Profile Button (U in CRUD) -->
                                    <button type="button" 
                                            @click="openEdit(m)" 
                                            class="p-1.5 rounded-lg text-zinc-500 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                                            title="Edit Data Penghuni">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Reset Password Button -->
                                    <button type="button" 
                                            @click="openReset(m)" 
                                            class="p-1.5 rounded-lg text-zinc-500 hover:text-amber-600 hover:bg-amber-50 transition-colors cursor-pointer"
                                            title="Reset Kata Sandi">
                                        <i data-lucide="key" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Delete / Deactivate Button (D in CRUD) -->
                                    <template x-if="m.uid !== currentUid">
                                        <button type="button" 
                                                @click="openDelete(m)" 
                                                class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                :title="Number(m.is_active) === 0 ? 'Hapus Akun Permanen' : 'Nonaktifkan / Hapus Penghuni'">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>

            <!-- Empty State -->
            <template x-if="filteredMembers.length === 0">
                <div class="py-12 text-center text-zinc-400">
                    <i data-lucide="users" class="w-8 h-8 mx-auto mb-2 text-zinc-300"></i>
                    <p class="text-xs font-semibold">Tidak ada data penghuni yang cocok.</p>
                </div>
            </template>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: TAMBAH PENGHUNI BARU (Create)                                    -->
    <!-- ========================================================================= -->
    <div x-cloak x-show="createModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 dark:bg-black/80 backdrop-blur-xs">
        <div @click.away="createModal = false" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-2xl relative text-zinc-900 dark:text-zinc-100">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100 dark:border-zinc-800 mb-5">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center">
                        <i data-lucide="user-plus" class="w-4 h-4 text-emerald-400 dark:text-emerald-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm">Tambah Penghuni Kontrakan Baru</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Daftarkan akun penghuni baru secara manual oleh Admin.</p>
                    </div>
                </div>
                <button type="button" @click="createModal = false" class="text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 p-1 rounded-lg">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/admin/users/create" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required x-model="createForm.name" placeholder="misal: Budi Santoso"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Username *</label>
                        <input type="text" name="username" required x-model="createForm.username" placeholder="budi"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">WhatsApp / HP</label>
                        <input type="text" name="phone" x-model="createForm.phone" 
                            @blur="if(createForm.phone && window.formatWhatsApp) createForm.phone = window.formatWhatsApp(createForm.phone)"
                            placeholder="08123456789 atau 628123456789"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none">
                        <span class="text-[10px] text-zinc-400 font-mono">Otomatis diubah ke format 62xxx</span>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Email *</label>
                    <input type="email" name="email" required x-model="createForm.email" placeholder="budi@kontrakan.id"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Role Akun</label>
                        <select name="role" x-model="createForm.role"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-semibold focus:border-zinc-900 focus:outline-none cursor-pointer">
                            <option value="member">Warga Biasa</option>
                            <option value="admin">Admin Rumah</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider">Kata Sandi Awal *</label>
                            <button type="button" @click="createForm.password = generateRandomPassword()" class="text-[10px] font-mono text-zinc-500 hover:text-zinc-900 cursor-pointer">Acak</button>
                        </div>
                        <div class="relative">
                            <input :type="showCreatePassword ? 'text' : 'password'" name="password" required x-model="createForm.password"
                                class="w-full px-3 py-2 pr-9 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none">
                            <button type="button" @click="showCreatePassword = !showCreatePassword" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-zinc-400 hover:text-zinc-700 cursor-pointer">
                                <i data-lucide="eye" x-show="!showCreatePassword" class="w-3.5 h-3.5"></i>
                                <i data-lucide="eye-off" x-show="showCreatePassword" x-cloak class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-zinc-100 flex gap-2.5">
                    <button type="button" @click="createModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Simpan Penghuni Baru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 2: EDIT DATA PENGHUNI (Update)                                      -->
    <!-- ========================================================================= -->
    <div x-cloak x-show="editModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 dark:bg-black/80 backdrop-blur-xs">
        <div @click.away="editModal = false" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-2xl relative text-zinc-900 dark:text-zinc-100">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100 dark:border-zinc-800 mb-5">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center">
                        <i data-lucide="pencil" class="w-4 h-4 text-emerald-400 dark:text-emerald-600"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm">Perbarui Data Penghuni</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Ubah identitas, kontak, role, atau ganti kata sandi penghuni.</p>
                    </div>
                </div>
                <button type="button" @click="editModal = false" class="text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 p-1 rounded-lg">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/admin/users/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="uid" :value="editForm.uid">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" required x-model="editForm.name"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Username *</label>
                        <input type="text" name="username" required x-model="editForm.username"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">WhatsApp / HP</label>
                        <input type="text" name="phone" x-model="editForm.phone" 
                            @blur="if(editForm.phone && window.formatWhatsApp) editForm.phone = window.formatWhatsApp(editForm.phone)"
                            placeholder="08123456789 atau 628123456789"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none">
                        <span class="text-[10px] text-zinc-400 font-mono">Otomatis diubah ke format 62xxx</span>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Email *</label>
                    <input type="email" name="email" required x-model="editForm.email"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Role Akun</label>
                        <select name="role" x-model="editForm.role" :disabled="editForm.uid === currentUid"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-semibold focus:border-zinc-900 focus:outline-none cursor-pointer">
                            <option value="member">Warga Biasa</option>
                            <option value="admin">Admin Rumah</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider">Kata Sandi Baru</label>
                            <span class="text-[10px] font-mono text-zinc-400">Opsional</span>
                        </div>
                        <div class="relative">
                            <input :type="showEditPassword ? 'text' : 'password'" name="password" x-model="editForm.password" placeholder="Kosongkan jika tidak diganti"
                                class="w-full px-3 py-2 pr-9 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none">
                            <button type="button" @click="showEditPassword = !showEditPassword" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-zinc-400 hover:text-zinc-700 cursor-pointer">
                                <i data-lucide="eye" x-show="!showEditPassword" class="w-3.5 h-3.5"></i>
                                <i data-lucide="eye-off" x-show="showEditPassword" x-cloak class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-zinc-100 flex gap-2.5">
                    <button type="button" @click="editModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: RESET KATA SANDI (Bantuan Admin Cepat)                           -->
    <!-- ========================================================================= -->
    <div x-cloak x-show="resetModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 dark:bg-black/80 backdrop-blur-xs">
        <div @click.away="resetModal = false" class="w-full max-w-md bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-2xl relative text-zinc-900 dark:text-zinc-100">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100 dark:border-zinc-800 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <i data-lucide="key" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm">Reset Kata Sandi Penghuni</h3>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Bantu teman yang lupa kata sandi akunnya.</p>
                    </div>
                </div>
                <button type="button" @click="resetModal = false" class="text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/admin/reset-password" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="uid" :value="selectedUser ? selectedUser.uid : ''">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Akun Penghuni</label>
                    <p class="text-xs font-bold text-zinc-900 p-2.5 rounded-lg bg-zinc-50 border border-zinc-200" 
                       x-text="selectedUser ? selectedUser.name + ' (@' + selectedUser.username + ')' : ''"></p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider">Kata Sandi Baru</label>
                        <button type="button" @click="newPassword = generateRandomPassword()" class="text-[10px] font-mono text-zinc-500 hover:text-zinc-900 cursor-pointer">Acak Baru</button>
                    </div>
                    <div class="flex gap-2">
                        <input type="text" name="new_password" required x-model="newPassword"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono font-bold text-xs focus:border-zinc-900 focus:outline-none">
                        <button type="button" 
                                @click="navigator.clipboard.writeText(newPassword); alert('Sandi disalin ke clipboard!');" 
                                class="p-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 transition-colors flex-shrink-0 cursor-pointer" 
                                title="Salin Sandi">
                            <i data-lucide="copy" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-zinc-400 mt-1 font-mono">Salin dan berikan kata sandi ini kepada penghuni yang bersangkutan.</p>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="resetModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm">Simpan Sandi Baru</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 4: KONFIRMASI HAPUS / NONAKTIFKAN PENGHUNI (Delete/Deactivate)       -->
    <!-- ========================================================================= -->
    <div x-cloak x-show="deleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 dark:bg-black/80 backdrop-blur-xs">
        <div @click.away="deleteModal = false" class="w-full max-w-md bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-2xl relative text-zinc-900 dark:text-zinc-100">
            <div class="flex items-center gap-3 pb-4 border-b border-zinc-100 dark:border-zinc-800 mb-4 text-left">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 transition-colors"
                     :class="deleteMode === 'soft' ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400'">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm" x-text="deleteTarget && Number(deleteTarget.is_active) === 0 ? 'Hapus Permanen Penghuni' : 'Kelola Akses & Hapus Penghuni'"></h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Pilih apakah ingin menonaktifkan akun atau menghapus permanen.</p>
                </div>
            </div>

            <form action="/admin/users/delete" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="uid" :value="deleteTarget ? deleteTarget.uid : ''">

                <div class="p-3.5 rounded-xl bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200 dark:border-zinc-700 text-xs">
                    <span class="text-zinc-500 dark:text-zinc-400 block text-[11px]">Penghuni yang dipilih:</span>
                    <strong class="text-zinc-900 dark:text-zinc-100 text-sm block mt-0.5" x-text="deleteTarget ? deleteTarget.name + ' (@' + deleteTarget.username + ')' : ''"></strong>
                    <template x-if="deleteTarget && Number(deleteTarget.is_active) === 0">
                        <span class="inline-block mt-1.5 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 border border-rose-200 dark:border-rose-800">Status Saat Ini: Nonaktif</span>
                    </template>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-600 dark:text-zinc-400 uppercase tracking-wider mb-2">Pilihan Tindakan:</label>
                    <div class="space-y-2.5">
                        <!-- Pilihan 1: Nonaktifkan Saja (hanya jika akun saat ini masih aktif) -->
                        <template x-if="deleteTarget && Number(deleteTarget.is_active) === 1">
                            <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer text-xs transition-all duration-150 relative"
                                   :class="deleteMode === 'soft' 
                                       ? 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-400 dark:border-amber-600 ring-2 ring-amber-400/30 shadow-xs' 
                                       : 'bg-white dark:bg-zinc-800/40 border-zinc-200 dark:border-zinc-700 hover:border-amber-300 dark:hover:border-amber-700 hover:bg-amber-50/30 dark:hover:bg-amber-950/20'">
                                <input type="radio" name="mode" value="soft" x-model="deleteMode" class="mt-0.5 w-4 h-4 text-amber-600 focus:ring-amber-500 border-zinc-300 dark:border-zinc-600">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-zinc-900 dark:text-zinc-100 block">Nonaktifkan Saja</span>
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 uppercase tracking-wider">Direkomendasikan</span>
                                    </div>
                                    <span class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed block mt-1">
                                        Akses login diblokir, namun seluruh riwayat keuangan, piket, dan data kontrakan <strong class="text-zinc-800 dark:text-zinc-200">tetap aman</strong>. Bisa diaktifkan kembali kapan saja.
                                    </span>
                                </div>
                            </label>
                        </template>

                        <!-- Pilihan 2: Hapus Permanen -->
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer text-xs transition-all duration-150 relative"
                               :class="deleteMode === 'permanent' 
                                   ? 'bg-rose-50/80 dark:bg-rose-950/30 border-rose-400 dark:border-rose-600 ring-2 ring-rose-400/30 shadow-xs' 
                                   : 'bg-white dark:bg-zinc-800/40 border-zinc-200 dark:border-zinc-700 hover:border-rose-300 dark:hover:border-rose-700 hover:bg-rose-50/30 dark:hover:bg-rose-950/20'">
                            <input type="radio" name="mode" value="permanent" x-model="deleteMode" class="mt-0.5 w-4 h-4 text-rose-600 focus:ring-rose-500 border-zinc-300 dark:border-zinc-600">
                            <div class="flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-zinc-900 dark:text-zinc-100 block">Hapus Permanen</span>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300 uppercase tracking-wider">Risiko Tinggi</span>
                                </div>
                                <span class="text-[11px] text-zinc-500 dark:text-zinc-400 leading-relaxed block mt-1">
                                    Hapus total dan bersih dari database kontrakan. Akun akan hilang selamanya dan <strong class="text-zinc-800 dark:text-zinc-200">tidak dapat dipulihkan kembali</strong>.
                                </span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="pt-3 border-t border-zinc-100 dark:border-zinc-800 flex gap-2">
                    <button type="button" @click="deleteModal = false" class="flex-1 py-2.5 rounded-xl bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 font-semibold text-xs transition-colors">
                        Batal
                    </button>
                    <button type="submit" 
                            :class="deleteMode === 'soft' ? 'bg-amber-600 hover:bg-amber-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white'"
                            class="flex-1 py-2.5 rounded-xl font-semibold text-xs shadow-sm transition-all duration-150 flex items-center justify-center gap-1.5 cursor-pointer">
                        <i :data-lucide="deleteMode === 'soft' ? 'user-x' : 'trash-2'" class="w-3.5 h-3.5"></i>
                        <span x-text="deleteMode === 'soft' ? 'Nonaktifkan Akun Sekarang' : 'Ya, Hapus Permanen'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    function adminUsersManager() {
        return {
            members: <?= json_encode($members, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
            currentUid: <?= json_encode((string)$currentUid, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
            searchQuery: '',
            roleFilter: 'all',
            statusFilter: 'all',
            
            // Modals
            createModal: false,
            editModal: false,
            resetModal: false,
            deleteModal: false,
            
            selectedUser: null,
            newPassword: '',
            showCreatePassword: true,
            showEditPassword: false,
            
            createForm: {
                name: '',
                username: '',
                email: '',
                phone: '',
                role: 'member',
                password: ''
            },
            
            editForm: {
                uid: '',
                name: '',
                username: '',
                email: '',
                phone: '',
                role: 'member',
                password: ''
            },

            deleteTarget: null,
            deleteMode: 'soft',

            get filteredMembers() {
                return this.members.filter(m => {
                    const q = this.searchQuery.toLowerCase().trim();
                    const matchSearch = !q || 
                        (m.name && m.name.toLowerCase().includes(q)) ||
                        (m.username && m.username.toLowerCase().includes(q)) ||
                        (m.email && m.email.toLowerCase().includes(q)) ||
                        (m.phone && m.phone.toLowerCase().includes(q));
                    
                    const matchRole = this.roleFilter === 'all' || m.role === this.roleFilter;
                    const matchStatus = this.statusFilter === 'all' || 
                        (this.statusFilter === 'active' && Number(m.is_active) === 1) || 
                        (this.statusFilter === 'inactive' && Number(m.is_active) === 0);

                    return matchSearch && matchRole && matchStatus;
                });
            },

            openCreate() {
                this.createForm = {
                    name: '',
                    username: '',
                    email: '',
                    phone: '',
                    role: 'member',
                    password: this.generateRandomPassword()
                };
                this.showCreatePassword = true;
                this.createModal = true;
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            },

            openEdit(user) {
                this.selectedUser = user;
                this.editForm = {
                    uid: user.uid,
                    name: user.name,
                    username: user.username,
                    email: user.email,
                    phone: user.phone || '',
                    role: user.role,
                    password: ''
                };
                this.showEditPassword = false;
                this.editModal = true;
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            },

            openReset(user) {
                this.selectedUser = user;
                this.newPassword = this.generateRandomPassword();
                this.resetModal = true;
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            },

            openDelete(user) {
                this.deleteTarget = user;
                this.deleteMode = Number(user.is_active) === 0 ? 'permanent' : 'soft';
                this.deleteModal = true;
                this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
            },

            generateRandomPassword() {
                const chars = 'abcdefghjkmnpqrstuvwxyz23456789';
                let pwd = '';
                for (let i = 0; i < 8; i++) {
                    pwd += chars.charAt(Math.floor(Math.random() * chars.length));
                }
                return pwd;
            }
        };
    }
</script>
