<div x-data="{ 
    activeTab: <?= (int)$todayDayOfWeek ?>, 
    addModal: false, 
    editModal: false, 
    completeModal: false, 
    skipModal: false, 
    deleteModal: false,
    photoPreviewModal: false,
    previewImageUrl: '',
    photoPreviewUrl: null,
    selectedChore: null,
    fileChosen(event) {
        const file = event.target.files[0];
        if (file) {
            this.photoPreviewUrl = URL.createObjectURL(file);
        } else {
            this.photoPreviewUrl = null;
        }
    },
    editChore: {
        id: '',
        title: '',
        area: 'Umum',
        day_of_week: 1,
        frequency: 'weekly',
        assignee_id: '',
        fine_amount: 5000,
        status: 'PENDING'
    },
    openEdit(chore) {
        this.selectedChore = chore;
        this.editChore = {
            id: chore.id,
            title: chore.title,
            area: chore.area || 'Umum',
            day_of_week: parseInt(chore.day_of_week) || 1,
            frequency: chore.frequency || 'weekly',
            assignee_id: chore.assignee_id || '',
            fine_amount: parseInt(chore.fine_amount) || 5000,
            status: chore.status || 'PENDING'
        };
        this.editModal = true;
    },
    openComplete(chore) {
        this.selectedChore = chore;
        this.photoPreviewUrl = null;
        this.completeModal = true;
    },
    openSkip(chore) {
        this.selectedChore = chore;
        this.skipModal = true;
    },
    openDelete(chore) {
        this.selectedChore = chore;
        this.deleteModal = true;
    },
    openPhoto(url) {
        this.previewImageUrl = url;
        this.photoPreviewModal = true;
    }
}" class="space-y-6">

    <!-- ========================================================================= -->
    <!-- 1. HEADER & TOP ACTIONS                                                  -->
    <!-- ========================================================================= -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="text-[11px] font-mono uppercase tracking-wider text-teal-700 font-semibold px-2 py-0.5 rounded bg-teal-50 border border-teal-200 flex items-center gap-1">
                    <i data-lucide="sparkles" class="w-3 h-3 text-teal-600"></i>
                    <span>Kebersihan Rumah</span>
                </span>
                <span class="text-xs text-zinc-400 font-mono"><?= count($allChores) ?> Tugas Terjadwal</span>
                <?php if ($isAdmin): ?>
                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-zinc-900 text-white flex items-center gap-1">
                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                    <span>Akses Penuh Admin</span>
                </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Jadwal Piket & Roster Kebersihan</h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                Bagi tugas kebersihan kontrakan (kamar mandi, dapur, buang sampah, teras), upload bukti foto kebersihan, dan denda kas otomatis bagi yang mangkir.
            </p>
        </div>

        <?php if ($isAdmin): ?>
        <button @click="addModal = true" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors shadow-sm self-start sm:self-auto cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Jadwal Piket</span>
        </button>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- 2. BANNER GILIRAN PIKET SAYA (JIKA ADA TUGAS HARI INI)                   -->
    <!-- ========================================================================= -->
    <?php if (!empty($myTodayPending)): ?>
    <div class="p-4 rounded-xl bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 text-amber-900 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="p-2.5 rounded-lg bg-amber-500 text-white flex-shrink-0 shadow-xs">
                <i data-lucide="bell-ring" class="w-5 h-5"></i>
            </div>
            <div>
                <h3 class="font-bold text-sm text-amber-900 flex items-center gap-1.5">
                    <span>Giliran Piket Kamu Hari Ini!</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200 text-amber-800">
                        <?= count($myTodayPending) ?> Tugas Pending
                    </span>
                </h3>
                <p class="text-xs text-amber-800 mt-0.5">
                    Jangan lupa bersihkan area tugasmu hari ini dan upload foto bukti kebersihannya agar bebas dari denda kas kontrakan.
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 self-end sm:self-auto flex-shrink-0">
            <?php 
                $firstPending = reset($myTodayPending);
            ?>
            <button @click="openComplete(<?= htmlspecialchars(json_encode($firstPending), ENT_QUOTES, 'UTF-8') ?>)"
                    class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs transition-colors flex items-center gap-1.5 shadow-xs cursor-pointer">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span>Selesaikan Sekarang</span>
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- 3. STATISTIK RINGKAS                                                     -->
    <!-- ========================================================================= -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-400 block mb-1">Hari Ini</span>
            <div class="flex items-baseline gap-1.5">
                <span class="text-lg font-bold text-zinc-900"><?= e($days[$todayDayOfWeek] ?? 'Hari Ini') ?></span>
                <span class="text-xs text-zinc-500 font-mono"><?= date('d/m') ?></span>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-400 block mb-1">Piket Hari Ini</span>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-bold text-zinc-900"><?= $todayTotal ?></span>
                <span class="text-xs text-zinc-500 font-mono">Tugas</span>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <span class="text-[11px] font-mono uppercase tracking-wider text-emerald-600 block mb-1">Sudah Selesai</span>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-bold text-emerald-600"><?= $todayCompleted ?></span>
                <span class="text-xs text-zinc-400 font-mono">/ <?= $todayTotal ?></span>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <span class="text-[11px] font-mono uppercase tracking-wider text-amber-600 block mb-1">Belum Selesai</span>
            <div class="flex items-baseline gap-1.5">
                <span class="text-2xl font-bold text-amber-600"><?= $todayPending ?></span>
                <span class="text-xs text-zinc-500 font-mono">Pending</span>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 4. SECTION: PIKET HARI INI                                               -->
    <!-- ========================================================================= -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-teal-500"></div>
                <h2 class="text-base font-bold text-zinc-900">Jadwal Piket Hari Ini (<?= e($days[$todayDayOfWeek] ?? '') ?>)</h2>
            </div>
            <span class="text-xs text-zinc-500 font-mono"><?= date('l, d F Y') ?></span>
        </div>

        <?php if (empty($todayChores)): ?>
        <div class="p-10 text-center rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <div class="w-12 h-12 rounded-full bg-teal-50 text-teal-600 flex items-center justify-center mx-auto mb-3">
                <i data-lucide="sparkles" class="w-6 h-6"></i>
            </div>
            <h3 class="text-sm font-bold text-zinc-900">Tidak Ada Piket Hari Ini</h3>
            <p class="text-xs text-zinc-500 mt-1 max-w-sm mx-auto">Semua area kontrakan bebas jadwal hari ini atau belum ada roster yang dijadwalkan untuk hari <?= e($days[$todayDayOfWeek] ?? '') ?>.</p>
            <?php if ($isAdmin): ?>
            <button @click="addModal = true" class="mt-4 px-3.5 py-1.5 rounded-lg bg-zinc-900 text-white font-semibold text-xs shadow-xs hover:bg-zinc-800 transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Jadwalkan Piket Hari Ini</span>
            </button>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($todayChores as $chore): ?>
            <?php 
                $isCompleted = ($chore['status'] === 'COMPLETED');
                $isSkipped = ($chore['status'] === 'SKIPPED');
                $isPending = ($chore['status'] === 'PENDING');
                $isMyTurn = ($chore['assignee_id'] === $currentUid);
                $fineAmt = (int)($chore['fine_amount'] ?? 5000);
            ?>
            <div class="rounded-xl bg-white border <?= $isMyTurn && $isPending ? 'border-amber-400 ring-2 ring-amber-100 shadow-sm' : 'border-zinc-200/80 shadow-xs' ?> p-5 flex flex-col justify-between transition-all group">
                <div>
                    <!-- Top Area Badge & Status Badge -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-50 text-teal-700 border border-teal-200 uppercase">
                                <?= e($chore['area'] ?: 'Umum') ?>
                            </span>
                            <?php if ($chore['frequency'] === 'daily'): ?>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono text-zinc-500 bg-zinc-100 border border-zinc-200">
                                Harian
                            </span>
                            <?php endif; ?>
                            <?php if ($isMyTurn): ?>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-100 text-amber-800 border border-amber-300 flex items-center gap-1">
                                <i data-lucide="star" class="w-3 h-3 fill-amber-400 text-amber-500"></i>
                                <span>Giliran Kamu</span>
                            </span>
                            <?php endif; ?>
                        </div>

                        <!-- Status Badge -->
                        <div>
                            <?php if ($isCompleted): ?>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase flex items-center gap-1">
                                <i data-lucide="check-circle" class="w-3 h-3"></i>
                                <span>Selesai</span>
                            </span>
                            <?php elseif ($isSkipped): ?>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200 uppercase flex items-center gap-1">
                                <i data-lucide="alert-octagon" class="w-3 h-3"></i>
                                <span>Dilewati</span>
                            </span>
                            <?php else: ?>
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase flex items-center gap-1">
                                <i data-lucide="clock" class="w-3 h-3"></i>
                                <span>Perlu Dikerjakan</span>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Chore Title -->
                    <h3 class="font-bold text-base text-zinc-900 leading-snug"><?= e($chore['title']) ?></h3>

                    <!-- Assignee & Fine info -->
                    <div class="mt-4 pt-3 border-t border-zinc-100 space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-zinc-400 font-mono text-[11px]">Penanggung Jawab:</span>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-zinc-800"><?= e($chore['assignee_name'] ?: 'Semua Penghuni') ?></span>
                                <?php if (!empty($chore['assignee_phone']) && !$isMyTurn && $isPending): ?>
                                <a href="<?= e(wa_chore_link($chore['assignee_phone'], $chore['assignee_name'] ?? 'Kawan', $chore['title'], $chore['area'])) ?>" 
                                   target="_blank" 
                                   title="Kirim pengingat WhatsApp"
                                   class="p-1 rounded text-emerald-600 hover:bg-emerald-50 transition-colors">
                                    <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-zinc-400 font-mono text-[11px]">Denda jika mangkir:</span>
                            <span class="font-mono font-bold text-rose-600"><?= formatRupiah($fineAmt) ?></span>
                        </div>

                        <?php if ($isCompleted && !empty($chore['last_completed_by_name'])): ?>
                        <div class="flex items-center justify-between pt-1 text-[11px] text-zinc-500 font-mono">
                            <span>Dibersihkan oleh:</span>
                            <span class="text-emerald-700 font-semibold"><?= e($chore['last_completed_by_name']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Card Bottom Actions -->
                <div class="mt-5 pt-3 border-t border-zinc-100 flex items-center justify-between gap-2">
                    <?php if ($isCompleted): ?>
                        <?php if (!empty($chore['photo_proof'])): ?>
                        <button type="button" 
                                @click="openPhoto('<?= e($chore['photo_proof']) ?>')"
                                class="w-full py-1.5 px-3 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                            <i data-lucide="image" class="w-3.5 h-3.5 text-zinc-500"></i>
                            <span>Lihat Bukti Foto</span>
                        </button>
                        <?php else: ?>
                        <span class="text-[11px] text-zinc-400 italic">Diselesaikan tanpa bukti foto</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Action Buttons for Pending or Skipped -->
                        <div class="flex items-center gap-2 w-full">
                            <button type="button" 
                                    @click="openComplete(<?= htmlspecialchars(json_encode($chore), ENT_QUOTES, 'UTF-8') ?>)"
                                    class="flex-1 py-1.5 px-3 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-xs flex items-center justify-center gap-1.5 transition-colors shadow-xs cursor-pointer">
                                <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                <span>Selesai</span>
                            </button>
                            <button type="button" 
                                    @click="openSkip(<?= htmlspecialchars(json_encode($chore), ENT_QUOTES, 'UTF-8') ?>)"
                                    class="py-1.5 px-2.5 rounded-lg bg-zinc-100 hover:bg-rose-50 text-zinc-600 hover:text-rose-700 font-semibold text-xs flex items-center justify-center gap-1 transition-colors cursor-pointer"
                                    title="Lewati piket / Izin / Denda">
                                <i data-lucide="slash" class="w-3.5 h-3.5"></i>
                                <span>Lewati</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <?php if ($isAdmin): ?>
                    <div class="flex items-center gap-1 flex-shrink-0 ml-1">
                        <button type="button" 
                                @click="openEdit(<?= htmlspecialchars(json_encode($chore), ENT_QUOTES, 'UTF-8') ?>)"
                                class="p-1 rounded text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                                title="Edit Jadwal">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                        </button>
                        <button type="button" 
                                @click="openDelete(<?= htmlspecialchars(json_encode($chore), ENT_QUOTES, 'UTF-8') ?>)"
                                class="p-1 rounded text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                title="Hapus Jadwal">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- 5. SECTION: JADWAL ROSTER MINGGUAN (SENIN s/d MINGGU)                     -->
    <!-- ========================================================================= -->
    <div class="pt-6 border-t border-zinc-200 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900">Grid Jadwal Mingguan</h2>
                <p class="text-xs text-zinc-500">Pilih hari untuk melihat seluruh penanggung jawab dan pembagian tugas kebersihan.</p>
            </div>
            <?php if ($isAdmin): ?>
            <button @click="addModal = true" class="text-xs font-semibold text-zinc-900 hover:underline flex items-center gap-1 self-start sm:self-auto cursor-pointer">
                <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                <span>Tambah Jadwal Baru</span>
            </button>
            <?php endif; ?>
        </div>

        <!-- Day Selector Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-2 scrollbar-none">
            <?php foreach ($days as $dayNum => $dayName): ?>
            <?php 
                $dayCount = count($weeklyChores[$dayNum] ?? []);
                $isToday = ($dayNum === $todayDayOfWeek);
            ?>
            <button type="button" 
                    @click="activeTab = <?= $dayNum ?>"
                    :class="activeTab === <?= $dayNum ?> ? 'bg-zinc-900 text-white font-bold shadow-xs' : 'bg-white text-zinc-600 hover:bg-zinc-100 border border-zinc-200/80'"
                    class="px-3.5 py-2 rounded-xl text-xs flex items-center gap-2 whitespace-nowrap transition-all cursor-pointer">
                <span><?= e($dayName) ?></span>
                <?php if ($isToday): ?>
                <span :class="activeTab === <?= $dayNum ?> ? 'bg-teal-400 text-zinc-900' : 'bg-teal-100 text-teal-800'" class="px-1.5 py-0.2 rounded-full text-[9px] font-bold">
                    Hari Ini
                </span>
                <?php endif; ?>
                <span :class="activeTab === <?= $dayNum ?> ? 'bg-zinc-800 text-zinc-300' : 'bg-zinc-100 text-zinc-500'" class="px-1.5 py-0.2 rounded-full text-[10px] font-mono">
                    <?= $dayCount ?>
                </span>
            </button>
            <?php endforeach; ?>
        </div>

        <!-- Day Content Panels -->
        <?php foreach ($days as $dayNum => $dayName): ?>
        <?php $choresForDay = $weeklyChores[$dayNum] ?? []; ?>
        <div x-show="activeTab === <?= $dayNum ?>" x-cloak class="space-y-3">
            <?php if (empty($choresForDay)): ?>
            <div class="p-8 text-center rounded-xl bg-white border border-zinc-200/80 shadow-xs">
                <i data-lucide="calendar" class="w-7 h-7 text-zinc-300 mx-auto mb-2"></i>
                <h4 class="text-xs font-bold text-zinc-700">Belum Ada Jadwal untuk Hari <?= e($dayName) ?></h4>
                <p class="text-[11px] text-zinc-400 mt-0.5">Admin dapat menambahkan pembagian tugas piket di hari ini.</p>
                <?php if ($isAdmin): ?>
                <button @click="editChore.day_of_week = <?= $dayNum ?>; addModal = true" class="mt-3 px-3 py-1.5 rounded-lg bg-zinc-900 text-white text-xs font-semibold inline-flex items-center gap-1 cursor-pointer">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Jadwal <?= e($dayName) ?></span>
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <?php foreach ($choresForDay as $chore): ?>
                <div class="p-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs flex flex-col justify-between transition-all group">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-zinc-100 text-zinc-700 border border-zinc-200">
                                <?= e($chore['area'] ?: 'Umum') ?>
                            </span>
                            <span class="text-[10px] font-mono text-zinc-400">
                                <?= $chore['frequency'] === 'daily' ? 'Harian' : 'Mingguan' ?>
                            </span>
                        </div>
                        <h4 class="font-bold text-sm text-zinc-900"><?= e($chore['title']) ?></h4>
                        <div class="mt-2 text-xs text-zinc-600 flex items-center justify-between">
                            <span class="text-zinc-400 font-mono text-[11px]">Penanggung Jawab:</span>
                            <div class="flex items-center gap-1.5">
                                <span class="font-semibold text-zinc-800"><?= e($chore['assignee_name'] ?: 'Semua Penghuni') ?></span>
                                <?php if (!empty($chore['assignee_phone'])): ?>
                                <a href="<?= e(wa_chore_link($chore['assignee_phone'], $chore['assignee_name'] ?? 'Kawan', $chore['title'], $chore['area'])) ?>" 
                                   target="_blank" 
                                   title="Kirim pengingat WhatsApp"
                                   class="text-emerald-600 hover:text-emerald-700 p-0.5">
                                    <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt-1 text-xs text-zinc-600 flex items-center justify-between">
                            <span class="text-zinc-400 font-mono text-[11px]">Denda Mangkir:</span>
                            <span class="font-mono text-rose-600 font-semibold"><?= formatRupiah((int)$chore['fine_amount']) ?></span>
                        </div>
                    </div>

                    <?php if ($isAdmin): ?>
                    <div class="mt-3 pt-2.5 border-t border-zinc-100 flex items-center justify-end gap-1.5">
                        <button type="button" 
                                @click="openEdit(<?= htmlspecialchars(json_encode($chore), ENT_QUOTES, 'UTF-8') ?>)"
                                class="px-2 py-1 rounded text-xs font-medium text-zinc-600 hover:text-zinc-900 hover:bg-zinc-100 transition-colors flex items-center gap-1 cursor-pointer">
                            <i data-lucide="edit-3" class="w-3 h-3"></i>
                            <span>Edit</span>
                        </button>
                        <button type="button" 
                                @click="openDelete(<?= htmlspecialchars(json_encode($chore), ENT_QUOTES, 'UTF-8') ?>)"
                                class="px-2 py-1 rounded text-xs font-medium text-rose-600 hover:bg-rose-50 transition-colors flex items-center gap-1 cursor-pointer">
                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                            <span>Hapus</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- 6. SECTION: RIWAYAT LOG AKTIVITAS KEBERSIHAN                              -->
    <!-- ========================================================================= -->
    <div class="pt-6 border-t border-zinc-200 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-zinc-900">Riwayat Log Kebersihan Rumah</h2>
                <p class="text-xs text-zinc-500">Catatan riil pelaksanaan piket, denda kas, dan bukti kebersihan.</p>
            </div>
            <span class="text-xs font-mono text-zinc-400"><?= count($logs) ?> Catatan Terakhir</span>
        </div>

        <?php if (empty($logs)): ?>
        <div class="p-8 text-center rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <i data-lucide="history" class="w-7 h-7 text-zinc-300 mx-auto mb-2"></i>
            <h4 class="text-xs font-bold text-zinc-700">Belum Ada Riwayat Aktivitas Piket</h4>
            <p class="text-[11px] text-zinc-400 mt-0.5">Riwayat akan muncul saat penghuni menyelesaikan atau melewati tugas piket.</p>
        </div>
        <?php else: ?>
        <div class="overflow-hidden rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-zinc-600">
                    <thead class="bg-zinc-50 text-[10px] font-mono uppercase tracking-wider text-zinc-400 border-b border-zinc-200">
                        <tr>
                            <th class="py-3 px-4">Waktu</th>
                            <th class="py-3 px-4">Tugas & Area</th>
                            <th class="py-3 px-4">Penghuni</th>
                            <th class="py-3 px-4">Aksi / Status</th>
                            <th class="py-3 px-4">Catatan</th>
                            <th class="py-3 px-4 text-right">Bukti Foto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <?php foreach ($logs as $log): ?>
                        <tr class="hover:bg-zinc-50/60 transition-colors">
                            <td class="py-3 px-4 font-mono text-[11px] text-zinc-500 whitespace-nowrap">
                                <?= date('d M Y, H:i', strtotime($log['created_at'])) ?>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-zinc-900"><?= e($log['chore_title'] ?: 'Tugas Piket') ?></div>
                                <div class="text-[10px] font-mono text-zinc-400"><?= e($log['chore_area'] ?: 'Umum') ?></div>
                            </td>
                            <td class="py-3 px-4 font-medium text-zinc-800 whitespace-nowrap">
                                <?= e($log['user_name'] ?: 'Penghuni') ?>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <?php if ($log['action'] === 'COMPLETED'): ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    SELESAI
                                </span>
                                <?php elseif ($log['action'] === 'FINED'): ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                    DENDA KAS
                                </span>
                                <?php else: ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-zinc-100 text-zinc-700 border border-zinc-200">
                                    DILEWATI
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-zinc-500 max-w-xs truncate">
                                <?= e($log['notes'] ?: '-') ?>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <?php if (!empty($log['photo_proof'])): ?>
                                <button type="button" 
                                        @click="openPhoto('<?= e($log['photo_proof']) ?>')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-teal-50 text-teal-700 hover:bg-teal-100 font-semibold text-[11px] transition-colors cursor-pointer">
                                    <i data-lucide="image" class="w-3 h-3"></i>
                                    <span>Lihat Foto</span>
                                </button>
                                <?php else: ?>
                                <span class="text-zinc-300 font-mono text-[11px]">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: TAMBAH JADWAL PIKET (ADMIN ONLY)                                 -->
    <!-- ========================================================================= -->
    <?php if ($isAdmin): ?>
    <div x-show="addModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="addModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="p-2 rounded-lg bg-teal-50 text-teal-700">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-bold text-zinc-900 text-sm">Tambah Jadwal Piket Baru</h3>
                </div>
                <button type="button" @click="addModal = false" class="p-1 rounded text-zinc-400 hover:text-zinc-700">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/chores/store" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Nama Tugas Piket <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" required placeholder="Contoh: Kuras Bak & Sikat Kamar Mandi Atas"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Area Kontrakan</label>
                        <select name="area" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <?php foreach ($commonAreas as $areaOption): ?>
                            <option value="<?= e($areaOption) ?>"><?= e($areaOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Hari Piket</label>
                        <select name="day_of_week" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <?php foreach ($days as $dVal => $dName): ?>
                            <option value="<?= $dVal ?>"><?= e($dName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Frekuensi</label>
                        <select name="frequency" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="weekly">Mingguan (Weekly)</option>
                            <option value="daily">Harian (Daily)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Denda Kas (Rp)</label>
                        <input type="number" name="fine_amount" value="5000" min="0" step="1000"
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono font-bold focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Penanggung Jawab (Penghuni)</label>
                    <select name="assignee_id" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                        <option value="">-- Semua Penghuni Bersama --</option>
                        <?php foreach ($members as $m): ?>
                        <option value="<?= e($m['uid']) ?>"><?= e($m['name']) ?> (@<?= e($m['username']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="pt-3 flex gap-2">
                    <button type="button" @click="addModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- MODAL 2: EDIT JADWAL PIKET (ADMIN ONLY)                                   -->
    <!-- ========================================================================= -->
    <?php if ($isAdmin): ?>
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="editModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="p-2 rounded-lg bg-zinc-100 text-zinc-800">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </div>
                    <h3 class="font-bold text-zinc-900 text-sm">Edit Jadwal Piket</h3>
                </div>
                <button type="button" @click="editModal = false" class="p-1 rounded text-zinc-400 hover:text-zinc-700">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/chores/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="chore_id" :value="editChore.id">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Nama Tugas Piket <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" x-model="editChore.title" required
                           class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Area Kontrakan</label>
                        <select name="area" x-model="editChore.area" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <?php foreach ($commonAreas as $areaOption): ?>
                            <option value="<?= e($areaOption) ?>"><?= e($areaOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Hari Piket</label>
                        <select name="day_of_week" x-model="editChore.day_of_week" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <?php foreach ($days as $dVal => $dName): ?>
                            <option value="<?= $dVal ?>"><?= e($dName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Frekuensi</label>
                        <select name="frequency" x-model="editChore.frequency" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="weekly">Mingguan (Weekly)</option>
                            <option value="daily">Harian (Daily)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Denda Kas (Rp)</label>
                        <input type="number" name="fine_amount" x-model="editChore.fine_amount" min="0" step="1000"
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono font-bold focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Penanggung Jawab</label>
                        <select name="assignee_id" x-model="editChore.assignee_id" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="">-- Semua Penghuni --</option>
                            <?php foreach ($members as $m): ?>
                            <option value="<?= e($m['uid']) ?>"><?= e($m['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Status Saat Ini</label>
                        <select name="status" x-model="editChore.status" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="PENDING">Belum Selesai (Pending)</option>
                            <option value="COMPLETED">Selesai (Completed)</option>
                            <option value="SKIPPED">Dilewati (Skipped)</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 flex gap-2">
                    <button type="button" @click="editModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- MODAL 3: SELESAIKAN PIKET (UPLOAD BUKTI FOTO)                             -->
    <!-- ========================================================================= -->
    <div x-show="completeModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="completeModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-teal-50 text-teal-600 border border-teal-200">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Konfirmasi Selesai Piket</h3>
                    <p class="text-xs text-zinc-500" x-text="selectedChore ? selectedChore.title + ' (' + selectedChore.area + ')' : ''"></p>
                </div>
            </div>

            <form action="/chores/complete" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="chore_id" :value="selectedChore ? selectedChore.id : ''">

                <div class="p-3 bg-teal-50/60 rounded-xl border border-teal-100 text-teal-900 text-xs">
                    <p class="font-medium">Terima kasih atas kontribusinya menjaga kenyamanan bersama! Silakan unggah foto bukti kebersihan area (opsional tapi sangat direkomendasikan).</p>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1.5">
                        Unggah Foto Bukti Kebersihan (Maks. 3 MB)
                    </label>
                    <input type="file" name="photo_proof" accept="image/jpeg,image/png,image/webp" @change="fileChosen($event)"
                           class="w-full text-xs text-zinc-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-zinc-900 file:text-white hover:file:bg-zinc-800 cursor-pointer">
                    <p class="text-[10px] text-zinc-400 mt-1">Format didukung: JPG, PNG, WEBP (maksimum 3 MB).</p>
                </div>

                <!-- Instant Photo Preview in Modal -->
                <template x-if="photoPreviewUrl">
                    <div class="mt-2 p-2 bg-zinc-50 rounded-xl border border-zinc-200">
                        <span class="text-[10px] font-mono text-zinc-400 block mb-1">Pratinjau Foto Bukti:</span>
                        <img :src="photoPreviewUrl" class="w-full h-44 object-cover rounded-lg border border-zinc-200">
                    </div>
                </template>

                <div class="pt-3 flex gap-2">
                    <button type="button" @click="completeModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-xs shadow-sm cursor-pointer flex items-center justify-center gap-1.5">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Tandai Selesai</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 4: LEWATI / IZIN / DENDA PIKET                                     -->
    <!-- ========================================================================= -->
    <div x-show="skipModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="skipModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-amber-50 text-amber-600 border border-amber-200">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Lewati Jadwal Piket</h3>
                    <p class="text-xs text-zinc-500" x-text="selectedChore ? selectedChore.title : ''"></p>
                </div>
            </div>

            <form action="/chores/skip" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="chore_id" :value="selectedChore ? selectedChore.id : ''">

                <div class="p-3 bg-rose-50 rounded-xl border border-rose-200 text-rose-900 text-xs">
                    <div class="font-bold mb-0.5">Ketentuan Denda Kas:</div>
                    <p>
                        Jika jadwal piket dilewati tanpa izin yang sah, denda kas sebesar 
                        <strong class="font-mono text-rose-700" x-text="'Rp ' + (selectedChore ? Number(selectedChore.fine_amount).toLocaleString('id-ID') : '0')"></strong>
                        akan otomatis dicatatkan ke kas kontrakan sebagai penerimaan kas denda.
                    </p>
                </div>

                <?php if ($isAdmin): ?>
                <div class="flex items-center gap-2 p-2.5 bg-zinc-50 rounded-lg border border-zinc-200">
                    <input type="checkbox" id="apply_fine_cb" name="apply_fine" value="1" checked
                           class="w-4 h-4 rounded text-zinc-900 border-zinc-300 focus:ring-0 cursor-pointer">
                    <label for="apply_fine_cb" class="text-xs text-zinc-700 font-medium cursor-pointer">
                        Kenakan Denda Kas Otomatis (Uncheck jika izin sakit / resmi)
                    </label>
                </div>
                <?php else: ?>
                <input type="hidden" name="apply_fine" value="1">
                <?php endif; ?>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Alasan / Keterangan (Opsional)
                    </label>
                    <textarea name="notes" rows="2.5" placeholder="Contoh: Izin pulang kampung, sakit, atau lembur kerja..."
                              class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="skipModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Konfirmasi Dilewati
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 5: HAPUS JADWAL PIKET (ADMIN ONLY)                                  -->
    <!-- ========================================================================= -->
    <?php if ($isAdmin): ?>
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="deleteModal = false" class="w-full max-w-sm bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Hapus Jadwal Piket?</h3>
                    <p class="text-xs text-zinc-500" x-text="'Yakin menghapus jadwal ' + (selectedChore ? selectedChore.title : '') + '?'"></p>
                </div>
            </div>
            <p class="text-xs text-zinc-600 mb-5 bg-zinc-50 p-3 rounded-lg border border-zinc-200">
                Jadwal piket ini beserta riwayat log terkait akan dihapus secara permanen dari sistem.
            </p>
            <form action="/chores/delete" method="POST" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="chore_id" :value="selectedChore ? selectedChore.id : ''">
                <button type="button" @click="deleteModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- MODAL 6: LIGHTBOX PREVIEW BUKTI FOTO                                      -->
    <!-- ========================================================================= -->
    <div x-show="photoPreviewModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/80 backdrop-blur-sm">
        <div @click.away="photoPreviewModal = false" class="max-w-2xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl">
            <div class="p-3 bg-zinc-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="image" class="w-4 h-4 text-teal-400"></i>
                    <span class="text-xs font-semibold">Bukti Kebersihan Area Piket</span>
                </div>
                <button type="button" @click="photoPreviewModal = false" class="text-zinc-400 hover:text-white p-1">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="p-4 bg-zinc-100 flex items-center justify-center max-h-[75vh] overflow-auto">
                <img :src="previewImageUrl" alt="Bukti Piket" class="max-h-[70vh] w-auto rounded-lg shadow-sm object-contain border border-zinc-300">
            </div>
            <div class="p-3 bg-white border-t border-zinc-200 flex justify-end">
                <button type="button" @click="photoPreviewModal = false" class="px-4 py-1.5 rounded-lg bg-zinc-900 text-white text-xs font-semibold hover:bg-zinc-800 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    });
</script>
