<div x-data="{
    activeTab: '<?= e($activeTab) ?>',
    showAnnouncementModal: false,
    showPollModal: false,
    showContactModal: false,
    showImportContactModal: false,
    deleteModal: {
        open: false,
        actionUrl: '',
        title: '',
        message: '',
        id: ''
    },
    pollOptions: ['', ''],
    addOption() {
        if (this.pollOptions.length < 10) {
            this.pollOptions.push('');
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        }
    },
    removeOption(index) {
        if (this.pollOptions.length > 2) {
            this.pollOptions.splice(index, 1);
            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
        }
    },
    setTab(tab) {
        this.activeTab = tab;
        const url = new URL(window.location);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
        this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
    },
    confirmDelete(actionUrl, id, title, message) {
        this.deleteModal = {
            open: true,
            actionUrl: actionUrl,
            id: id,
            title: title,
            message: message
        };
        this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
    }
}" x-init="$nextTick(() => { if (window.lucide) window.lucide.createIcons(); })" class="space-y-6 pb-12">

    <!-- Flash Notifications / Alert Banners -->
    <?php if (!empty($success)): ?>
    <div x-data="{ show: true }" x-show="show" x-transition class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-200 flex items-start justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center flex-shrink-0 border border-emerald-200/50 dark:border-emerald-800/50">
                <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-mono uppercase tracking-wider font-bold text-emerald-700 dark:text-emerald-400">Berhasil</p>
                <p class="text-sm font-semibold text-emerald-950 dark:text-emerald-100 mt-0.5"><?= e($success) ?></p>
            </div>
        </div>
        <button @click="show = false" type="button" class="p-1 rounded-md text-emerald-600 dark:text-emerald-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div x-data="{ show: true }" x-show="show" x-transition class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-800 dark:text-rose-200 flex items-start justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300 flex items-center justify-center flex-shrink-0 border border-rose-200/50 dark:border-rose-800/50">
                <i data-lucide="alert-octagon" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-mono uppercase tracking-wider font-bold text-rose-700 dark:text-rose-400">Perhatian</p>
                <p class="text-sm font-semibold text-rose-950 dark:text-rose-100 mt-0.5"><?= e($error) ?></p>
            </div>
        </div>
        <button @click="show = false" type="button" class="p-1 rounded-md text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/40 transition-colors">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Page Header & Action Controls -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[10px] font-mono uppercase tracking-wider text-emerald-700 font-bold px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200">
                    Pusat Informasi Kontrakan
                </span>
                <span class="text-xs text-zinc-500 font-mono">Ruang Warga</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-zinc-900 tracking-tight">
                Ruang Musyawarah, Pengumuman & Kontak
            </h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-1">
                Papan mading pengumuman, voting musyawarah rumah, dan buku kontak penting kontrakan.
            </p>
        </div>

        <!-- Quick Trigger Buttons according to active tab or admin rights -->
        <div class="flex items-center gap-2 flex-wrap">
            <?php if ($isAdmin): ?>
            <button @click="showAnnouncementModal = true; $nextTick(() => { if (window.lucide) window.lucide.createIcons(); })" 
                    type="button" 
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-semibold shadow-xs transition-colors">
                <i data-lucide="megaphone" class="w-4 h-4 text-emerald-400"></i>
                <span>Buat Pengumuman</span>
            </button>
            <?php endif; ?>

            <button @click="showPollModal = true; $nextTick(() => { if (window.lucide) window.lucide.createIcons(); })" 
                    type="button" 
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-zinc-50 text-zinc-800 border border-zinc-200 text-xs font-semibold shadow-xs transition-colors">
                <i data-lucide="vote" class="w-4 h-4 text-zinc-500"></i>
                <span>Buka Polling Baru</span>
            </button>

            <?php if ($isAdmin): ?>
            <button @click="showContactModal = true; $nextTick(() => { if (window.lucide) window.lucide.createIcons(); })" 
                    type="button" 
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white hover:bg-zinc-50 text-zinc-800 border border-zinc-200 text-xs font-semibold shadow-xs transition-colors">
                <i data-lucide="user-plus" class="w-4 h-4 text-zinc-500"></i>
                <span>Tambah Kontak</span>
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Interactive Navigation Tabs -->
    <div class="bg-zinc-100/80 p-1.5 rounded-2xl flex items-center gap-1 border border-zinc-200/80 max-w-2xl">
        <button type="button"
                @click="setTab('announcements')"
                :class="activeTab === 'announcements' 
                    ? 'bg-white text-zinc-900 shadow-sm font-bold border border-zinc-200/60' 
                    : 'text-zinc-500 hover:text-zinc-800 font-medium'"
                class="flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 transition-all">
            <i data-lucide="pin" class="w-4 h-4" :class="activeTab === 'announcements' ? 'text-amber-500' : 'text-zinc-400'"></i>
            <span>Pengumuman & Aturan</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                  :class="activeTab === 'announcements' ? 'bg-zinc-100 text-zinc-700' : 'bg-zinc-200/60 text-zinc-500'">
                <?= count($announcements) ?>
            </span>
        </button>

        <button type="button"
                @click="setTab('polls')"
                :class="activeTab === 'polls' 
                    ? 'bg-white text-zinc-900 shadow-sm font-bold border border-zinc-200/60' 
                    : 'text-zinc-500 hover:text-zinc-800 font-medium'"
                class="flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 transition-all">
            <i data-lucide="vote" class="w-4 h-4" :class="activeTab === 'polls' ? 'text-emerald-500' : 'text-zinc-400'"></i>
            <span>Musyawarah & Polling</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                  :class="activeTab === 'polls' ? 'bg-zinc-100 text-zinc-700' : 'bg-zinc-200/60 text-zinc-500'">
                <?= count($polls) ?>
            </span>
        </button>

        <button type="button"
                @click="setTab('contacts')"
                :class="activeTab === 'contacts' 
                    ? 'bg-white text-zinc-900 shadow-sm font-bold border border-zinc-200/60' 
                    : 'text-zinc-500 hover:text-zinc-800 font-medium'"
                class="flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 transition-all">
            <i data-lucide="contact-2" class="w-4 h-4" :class="activeTab === 'contacts' ? 'text-sky-500' : 'text-zinc-400'"></i>
            <span>Buku Kontak Penting</span>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold"
                  :class="activeTab === 'contacts' ? 'bg-zinc-100 text-zinc-700' : 'bg-zinc-200/60 text-zinc-500'">
                <?= count($contacts) ?>
            </span>
        </button>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 1: PENGUMUMAN & ATURAN RUMAH                                         -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'announcements'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
        
        <?php if (empty($announcements)): ?>
        <div class="p-12 text-center rounded-2xl border-2 border-dashed border-zinc-200 bg-white">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-zinc-100 text-zinc-400 flex items-center justify-center mb-3">
                <i data-lucide="megaphone-off" class="w-7 h-7"></i>
            </div>
            <h3 class="text-base font-bold text-zinc-800">Belum Ada Pengumuman</h3>
            <p class="text-xs sm:text-sm text-zinc-500 max-w-sm mx-auto mt-1">
                Papan mading masih bersih. Admin dapat mempublikasikan pengumuman penting, aturan rumah, atau info darurat di sini.
            </p>
            <?php if ($isAdmin): ?>
            <div class="mt-4">
                <button @click="showAnnouncementModal = true" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-zinc-900 text-white text-xs font-semibold hover:bg-zinc-800 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tulis Pengumuman Pertama</span>
                </button>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($announcements as $anc): ?>
            <?php 
                $isPinned = (int)($anc['is_pinned'] ?? 0) === 1;
                $cat = strtoupper((string)($anc['category'] ?? 'INFO'));
                $catBadge = match($cat) {
                    'URGENT' => ['label' => 'MENDESAK / PENTING', 'class' => 'bg-rose-50 text-rose-700 border-rose-200', 'icon' => 'alert-triangle'],
                    'RULE'   => ['label' => 'ATURAN KONTRAKAN', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'icon' => 'scale'],
                    default  => ['label' => 'INFORMASI UMUM', 'class' => 'bg-sky-50 text-sky-700 border-sky-200', 'icon' => 'info']
                };
            ?>
            <div class="p-5 rounded-2xl bg-white border transition-all hover:shadow-md flex flex-col justify-between <?= $isPinned ? 'border-amber-300 ring-2 ring-amber-100/70 shadow-xs' : 'border-zinc-200/80 shadow-xs' ?>">
                <div>
                    <!-- Card Top Meta -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="inline-flex items-center gap-1 text-[10px] font-mono font-bold px-2 py-0.5 rounded-md border <?= $catBadge['class'] ?>">
                                <i data-lucide="<?= $catBadge['icon'] ?>" class="w-3 h-3"></i>
                                <span><?= $catBadge['label'] ?></span>
                            </span>

                            <?php if ($isPinned): ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-mono font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-800 border border-amber-200">
                                <i data-lucide="pin" class="w-3 h-3 fill-current"></i>
                                <span>PIN SEMATAN</span>
                            </span>
                            <?php endif; ?>
                        </div>

                        <?php if ($isAdmin): ?>
                        <button type="button" 
                                @click="confirmDelete('/bulletin/announcements/delete', '<?= e($anc['id']) ?>', 'Hapus Pengumuman', 'Apakah Anda yakin ingin menghapus pengumuman: <?= e($anc['title']) ?>? Tindakan ini tidak dapat dibatalkan.')"
                                title="Hapus Pengumuman"
                                class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Title -->
                    <h2 class="text-base font-bold text-zinc-900 leading-snug">
                        <?= e($anc['title']) ?>
                    </h2>

                    <!-- Content -->
                    <div class="mt-2 text-xs sm:text-sm text-zinc-600 leading-relaxed space-y-2">
                        <?= nl2br(e($anc['content'])) ?>
                    </div>
                </div>

                <!-- Footer: Author & Timestamp -->
                <div class="pt-4 mt-4 border-t border-zinc-100 flex items-center justify-between text-xs text-zinc-400 font-mono">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-zinc-900 text-white font-mono font-bold text-[10px] flex items-center justify-center">
                            <?= strtoupper(substr($anc['creator_name'] ?? 'A', 0, 1)) ?>
                        </div>
                        <span class="text-zinc-700 font-semibold truncate"><?= e($anc['creator_name'] ?? 'Pengurus') ?></span>
                    </div>
                    <div class="flex items-center gap-1 text-zinc-400 text-[11px]">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                        <span><?= date('d M Y, H:i', strtotime($anc['created_at'])) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 2: MUSYAWARAH & POLLING                                              -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'polls'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
        
        <?php if (empty($polls)): ?>
        <div class="p-12 text-center rounded-2xl border-2 border-dashed border-zinc-200 bg-white">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-zinc-100 text-zinc-400 flex items-center justify-center mb-3">
                <i data-lucide="vote" class="w-7 h-7"></i>
            </div>
            <h3 class="text-base font-bold text-zinc-800">Belum Ada Topik Musyawarah / Polling</h3>
            <p class="text-xs sm:text-sm text-zinc-500 max-w-sm mx-auto mt-1">
                Ada ide beli barang bersama, renovasi, atau jadwal makan bersama? Buka polling suara untuk seluruh warga kontrakan sekarang.
            </p>
            <div class="mt-4">
                <button @click="showPollModal = true" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-zinc-900 text-white text-xs font-semibold hover:bg-zinc-800 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Buka Polling Musyawarah</span>
                </button>
            </div>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <?php foreach ($polls as $poll): ?>
            <?php 
                $isActive = (int)($poll['is_active'] ?? 1) === 1;
                $userVoted = !empty($poll['user_voted']);
                $userVoteIndex = $poll['user_vote_index'] ?? null;
                $canDelete = $isAdmin || ($poll['creator_id'] === $currentUid);
            ?>
            <div class="p-5 rounded-2xl bg-white border border-zinc-200/80 shadow-xs flex flex-col justify-between hover:shadow-md transition-all">
                <div>
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2 flex-wrap">
                            <?php if ($isActive): ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-mono font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>POLLING AKTIF</span>
                            </span>
                            <?php else: ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-mono font-bold px-2 py-0.5 rounded-md bg-zinc-100 text-zinc-600 border border-zinc-200">
                                <i data-lucide="lock" class="w-3 h-3"></i>
                                <span>POLLING SELESAI</span>
                            </span>
                            <?php endif; ?>

                            <span class="text-[11px] font-mono font-bold text-zinc-500 bg-zinc-100 px-2 py-0.5 rounded-md border border-zinc-200/60">
                                <?= (int)$poll['total_votes'] ?> Suara Masuk
                            </span>
                        </div>

                        <?php if ($canDelete): ?>
                        <button type="button" 
                                @click="confirmDelete('/bulletin/polls/delete', '<?= e($poll['id']) ?>', 'Hapus Polling', 'Hapus topik polling musyawarah ini berserta seluruh suara yang telah masuk?')"
                                title="Hapus Polling"
                                class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Title & Description -->
                    <h2 class="text-base font-bold text-zinc-900 leading-snug">
                        <?= e($poll['title']) ?>
                    </h2>
                    <?php if (!empty($poll['description'])): ?>
                    <p class="text-xs sm:text-sm text-zinc-500 mt-1 leading-relaxed">
                        <?= nl2br(e($poll['description'])) ?>
                    </p>
                    <?php endif; ?>

                    <!-- Options / Voting Section -->
                    <div class="mt-4 space-y-2.5">
                        <?php if ($userVoted || !$isActive): ?>
                            <!-- Mode Hasil (Sudah vote atau polling ditutup) -->
                            <?php foreach ($poll['options_list'] as $opt): ?>
                            <?php 
                                $isMyChoice = ($userVoted && $userVoteIndex === $opt['index']);
                            ?>
                            <div class="p-3 rounded-xl border relative overflow-hidden <?= $isMyChoice ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-400/50' : 'border-zinc-200/80 bg-zinc-50/50' ?>">
                                <!-- Progress Bar Background Fill -->
                                <div class="absolute inset-y-0 left-0 <?= $isMyChoice ? 'bg-emerald-100/70' : 'bg-zinc-200/60' ?> transition-all duration-500 rounded-l-xl"
                                     style="width: <?= min(100, max(0, $opt['percentage'])) ?>%;"></div>

                                <div class="relative z-10 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <?php if ($isMyChoice): ?>
                                        <div class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center flex-shrink-0">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        </div>
                                        <?php else: ?>
                                        <div class="w-2 h-2 rounded-full bg-zinc-400 flex-shrink-0 ml-1"></div>
                                        <?php endif; ?>
                                        <span class="text-xs sm:text-sm font-semibold <?= $isMyChoice ? 'text-emerald-950 font-bold' : 'text-zinc-800' ?>">
                                            <?= e($opt['text']) ?>
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-2 font-mono text-xs flex-shrink-0">
                                        <span class="font-bold <?= $isMyChoice ? 'text-emerald-800' : 'text-zinc-700' ?>">
                                            <?= number_format($opt['percentage'], 1) ?>%
                                        </span>
                                        <span class="text-[11px] text-zinc-400">
                                            (<?= $opt['count'] ?>)
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>

                            <?php if ($userVoted): ?>
                            <div class="flex items-center gap-1.5 text-[11px] font-mono text-emerald-700 bg-emerald-50/80 p-2 rounded-lg border border-emerald-200/80">
                                <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                                <span>Suara Anda sudah tercatat pada polling ini.</span>
                            </div>
                            <?php endif; ?>

                        <?php else: ?>
                            <!-- Mode Berikan Suara (Belum memilih & masih aktif) -->
                            <form action="/bulletin/polls/vote" method="POST" class="space-y-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="poll_id" value="<?= e($poll['id']) ?>">

                                <div class="space-y-2">
                                    <?php foreach ($poll['options_list'] as $opt): ?>
                                    <label class="flex items-center justify-between p-3 rounded-xl border border-zinc-200 hover:border-zinc-300 hover:bg-zinc-50 cursor-pointer transition-colors group">
                                        <div class="flex items-center gap-3">
                                            <input type="radio" 
                                                   name="option_index" 
                                                   value="<?= $opt['index'] ?>" 
                                                   required
                                                   class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 border-zinc-300">
                                            <span class="text-xs sm:text-sm font-medium text-zinc-800 group-hover:text-zinc-900">
                                                <?= e($opt['text']) ?>
                                            </span>
                                        </div>
                                        <span class="text-[11px] font-mono text-zinc-400">
                                            <?= $opt['count'] ?> suara
                                        </span>
                                    </label>
                                    <?php endforeach; ?>
                                </div>

                                <button type="submit" class="w-full mt-3 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors flex items-center justify-center gap-2">
                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                    <span>Kirim Suara Musyawarah</span>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Footer: Creator & Date -->
                <div class="pt-4 mt-4 border-t border-zinc-100 flex items-center justify-between text-xs text-zinc-400 font-mono">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-zinc-900 text-white font-mono font-bold text-[10px] flex items-center justify-center">
                            <?= strtoupper(substr($poll['creator_name'] ?? 'W', 0, 1)) ?>
                        </div>
                        <span class="text-zinc-700 font-semibold truncate"><?= e($poll['creator_name'] ?? 'Warga') ?></span>
                    </div>
                    <div class="flex items-center gap-1 text-zinc-400 text-[11px]">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                        <span><?= date('d M Y', strtotime($poll['created_at'])) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 3: BUKU KONTAK PENTING (EMERGENCY & VENDORS)                          -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'contacts'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
        
        <!-- Action Toolbar for Contacts (Export, Import & Add) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-white border border-zinc-200/80 shadow-xs">
            <div>
                <h3 class="text-sm font-bold text-zinc-900 flex items-center gap-2">
                    <i data-lucide="book-open" class="w-4 h-4 text-zinc-500"></i>
                    <span>Buku Kontak & Vendor Penting</span>
                </h3>
                <p class="text-xs text-zinc-500 mt-0.5">Daftar nomor kontak darurat dan vendor langganan kontrakan.</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <!-- Export Dropdown -->
                <div class="relative" x-data="{ exportOpen: false }" @click.away="exportOpen = false">
                    <button type="button" @click="exportOpen = !exportOpen" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-zinc-700 dark:text-zinc-200 text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                        <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-400"></i>
                        <span>Export Kontak</span>
                        <i data-lucide="chevron-down" class="w-3 h-3 text-zinc-400"></i>
                    </button>
                    <div x-show="exportOpen" x-cloak class="absolute right-0 mt-1 w-44 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl shadow-lg py-1 z-30 text-xs">
                        <a href="/bulletin/contacts/export?format=csv" class="flex items-center gap-2 px-3 py-2 text-zinc-700 dark:text-zinc-200 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 hover:text-zinc-900 dark:hover:text-white">
                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400"></i>
                            <span>Unduh CSV (Excel)</span>
                        </a>
                        <a href="/bulletin/contacts/export?format=json" class="flex items-center gap-2 px-3 py-2 text-zinc-700 dark:text-zinc-200 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 hover:text-zinc-900 dark:hover:text-white border-t border-zinc-100 dark:border-zinc-700">
                            <i data-lucide="file-json" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                            <span>Unduh JSON (Backup)</span>
                        </a>
                    </div>
                </div>

                <?php if ($isAdmin): ?>
                <!-- Import Button -->
                <button type="button" @click="showImportContactModal = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-zinc-700 dark:text-zinc-200 text-xs font-semibold shadow-2xs transition-colors cursor-pointer">
                    <i data-lucide="upload" class="w-3.5 h-3.5 text-zinc-400"></i>
                    <span>Import Kontak</span>
                </button>

                <!-- Add Contact Button -->
                <button type="button" @click="showContactModal = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-white dark:text-zinc-900 text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Kontak</span>
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if (empty($contacts)): ?>
        <div class="p-12 text-center rounded-2xl border-2 border-dashed border-zinc-200 bg-white">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-zinc-100 text-zinc-400 flex items-center justify-center mb-3">
                <i data-lucide="contact-2" class="w-7 h-7"></i>
            </div>
            <h3 class="text-base font-bold text-zinc-800">Buku Kontak Masih Kosong</h3>
            <p class="text-xs sm:text-sm text-zinc-500 max-w-sm mx-auto mt-1">
                Catat nomor darurat Bapak Kos, Ketua RT, Tukang Galon, Teknisi WiFi, dan Tukang Ledeng agar mudah dihubungi saat genting.
            </p>
            <?php if ($isAdmin): ?>
            <div class="mt-4">
                <button @click="showContactModal = true" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-zinc-900 text-white text-xs font-semibold hover:bg-zinc-800 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Kontak Pertama</span>
                </button>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($contacts as $c): ?>
            <?php 
                $cleanPhone = preg_replace('/[^0-9+]/', '', $c['phone']);
                $waPhone = format_phone_wa($c['phone']);
                
                // Match custom role icons
                $roleUpper = mb_strtoupper($c['role']);
                $roleIcon = 'phone';
                $roleBadgeClass = 'bg-zinc-100 text-zinc-800 border-zinc-200';
                
                if (str_contains($roleUpper, 'KOS') || str_contains($roleUpper, 'PEMILIK')) {
                    $roleIcon = 'home';
                    $roleBadgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
                } elseif (str_contains($roleUpper, 'RT') || str_contains($roleUpper, 'RW')) {
                    $roleIcon = 'building-2';
                    $roleBadgeClass = 'bg-indigo-50 text-indigo-800 border-indigo-200';
                } elseif (str_contains($roleUpper, 'GALON') || str_contains($roleUpper, 'AIR')) {
                    $roleIcon = 'droplets';
                    $roleBadgeClass = 'bg-sky-50 text-sky-800 border-sky-200';
                } elseif (str_contains($roleUpper, 'WIFI') || str_contains($roleUpper, 'INTERNET')) {
                    $roleIcon = 'wifi';
                    $roleBadgeClass = 'bg-emerald-50 text-emerald-800 border-emerald-200';
                } elseif (str_contains($roleUpper, 'LEDENG') || str_contains($roleUpper, 'PIPA')) {
                    $roleIcon = 'wrench';
                    $roleBadgeClass = 'bg-cyan-50 text-cyan-800 border-cyan-200';
                } elseif (str_contains($roleUpper, 'LISTRIK') || str_contains($roleUpper, 'PLN')) {
                    $roleIcon = 'zap';
                    $roleBadgeClass = 'bg-yellow-50 text-yellow-800 border-yellow-200';
                } elseif (str_contains($roleUpper, 'SATPAM') || str_contains($roleUpper, 'KEAMANAN')) {
                    $roleIcon = 'shield';
                    $roleBadgeClass = 'bg-rose-50 text-rose-800 border-rose-200';
                }
            ?>
            <div class="p-5 rounded-2xl bg-white border border-zinc-200/80 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
                <div>
                    <!-- Top meta -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-mono font-bold px-2 py-0.5 rounded-md border <?= $roleBadgeClass ?>">
                            <i data-lucide="<?= $roleIcon ?>" class="w-3 h-3"></i>
                            <span><?= e($c['role']) ?></span>
                        </span>

                        <?php if ($isAdmin): ?>
                        <button type="button" 
                                @click="confirmDelete('/bulletin/contacts/delete', '<?= e($c['id']) ?>', 'Hapus Kontak', 'Apakah Anda yakin ingin menghapus kontak <?= e($c['name']) ?> dari buku kontak?')"
                                title="Hapus Kontak"
                                class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Contact Name & Phone -->
                    <h3 class="text-base font-bold text-zinc-900 truncate">
                        <?= e($c['name']) ?>
                    </h3>
                    <p class="text-sm font-mono font-semibold text-zinc-600 mt-1 flex items-center gap-1.5">
                        <i data-lucide="phone-call" class="w-3.5 h-3.5 text-zinc-400"></i>
                        <span><?= e($c['phone']) ?></span>
                    </p>

                    <!-- Notes if available -->
                    <?php if (!empty($c['notes'])): ?>
                    <p class="text-xs text-zinc-500 mt-2.5 p-2 rounded-lg bg-zinc-50 border border-zinc-100 leading-relaxed">
                        <?= e($c['notes']) ?>
                    </p>
                    <?php endif; ?>
                </div>

                <!-- Instant Dial & WhatsApp Click-to-Action Buttons -->
                <div class="pt-4 mt-4 border-t border-zinc-100 grid grid-cols-2 gap-2">
                    <!-- WhatsApp Link -->
                    <a href="https://wa.me/<?= e($waPhone) ?>" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors flex items-center justify-center gap-1.5">
                        <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                        <span>WhatsApp</span>
                    </a>

                    <!-- Direct Dial Link -->
                    <a href="tel:<?= e($cleanPhone) ?>" 
                       class="py-2 px-3 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-bold transition-colors flex items-center justify-center gap-1.5 border border-zinc-200">
                        <i data-lucide="phone" class="w-3.5 h-3.5"></i>
                        <span>Telepon</span>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: BUAT PENGUMUMAN BARU (Admin Only)                                -->
    <!-- ========================================================================= -->
    <?php if ($isAdmin): ?>
    <div x-show="showAnnouncementModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog" 
         aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-sm transition-opacity" @click="showAnnouncementModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-zinc-200" @click.stop>
                <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-zinc-900 text-white flex items-center justify-center">
                            <i data-lucide="megaphone" class="w-4 h-4 text-emerald-400"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-zinc-900">Buat Pengumuman Baru</h2>
                            <p class="text-xs text-zinc-500">Akan disiarkan ke papan mading seluruh penghuni</p>
                        </div>
                    </div>
                    <button @click="showAnnouncementModal = false" type="button" class="p-1 rounded-lg text-zinc-400 hover:text-zinc-700">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form action="/bulletin/announcements/store" method="POST" class="mt-4 space-y-4">
                    <?= csrf_field() ?>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Judul Pengumuman *</label>
                        <input type="text" 
                               name="title" 
                               required 
                               maxlength="160"
                               placeholder="Contoh: Jadwal Kerja Bakti & Cuci Toren Air" 
                               class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 mb-1">Kategori *</label>
                            <select name="category" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 bg-white focus:outline-none focus:ring-2 focus:ring-zinc-900">
                                <option value="INFO">Informasi Umum (INFO)</option>
                                <option value="URGENT">Mendesak / Penting (URGENT)</option>
                                <option value="RULE">Aturan Kontrakan (RULE)</option>
                            </select>
                        </div>

                        <div class="flex items-center sm:pt-6">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_pinned" value="1" class="w-4 h-4 rounded text-zinc-900 focus:ring-zinc-900 border-zinc-300">
                                <span class="text-xs font-medium text-zinc-700">Sematkan di Atas (Pin)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Isi Pesan / Rincian Pengumuman *</label>
                        <textarea name="content" 
                                  rows="4" 
                                  required 
                                  placeholder="Tuliskan detail pengumuman secara jelas di sini..."
                                  class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900"></textarea>
                    </div>

                    <div class="pt-4 border-t border-zinc-100 flex items-center justify-end gap-2">
                        <button type="button" @click="showAnnouncementModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 hover:bg-zinc-100 transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-bold shadow-xs transition-colors">
                            Publikasikan Pengumuman
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- MODAL 2: BUKA POLLING MUSYAWARAH BARU                                     -->
    <!-- ========================================================================= -->
    <div x-show="showPollModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog" 
         aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-sm transition-opacity" @click="showPollModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-zinc-200" @click.stop>
                <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                            <i data-lucide="vote" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-zinc-900">Buka Topik Musyawarah / Polling</h2>
                            <p class="text-xs text-zinc-500">Kumpulkan voting suara dari seluruh warga rumah</p>
                        </div>
                    </div>
                    <button @click="showPollModal = false" type="button" class="p-1 rounded-lg text-zinc-400 hover:text-zinc-700">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form action="/bulletin/polls/store" method="POST" class="mt-4 space-y-4">
                    <?= csrf_field() ?>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Topik / Pertanyaan Polling *</label>
                        <input type="text" 
                               name="title" 
                               required 
                               placeholder="Contoh: Pengadaan Mesin Cuci Bersama vs Cuci Manual" 
                               class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Keterangan / Latar Belakang (Opsional)</label>
                        <textarea name="description" 
                                  rows="2" 
                                  placeholder="Jelaskan konteks masalah atau opsi perkiraan biaya..."
                                  class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900"></textarea>
                    </div>

                    <!-- Dynamic Options -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-semibold text-zinc-700">Pilihan Opsi Suara (Min. 2 Pilihan) *</label>
                            <button type="button" 
                                    @click="addOption()" 
                                    class="text-xs font-mono font-bold text-emerald-600 hover:text-emerald-700 inline-flex items-center gap-1">
                                <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                                <span>Tambah Opsi</span>
                            </button>
                        </div>

                        <div class="space-y-2">
                            <template x-for="(opt, index) in pollOptions" :key="index">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-mono font-bold text-zinc-400 w-5" x-text="(index + 1) + '.'"></span>
                                    <input type="text" 
                                           name="options[]" 
                                           x-model="pollOptions[index]" 
                                           required
                                           :placeholder="'Pilihan Opsi ' + (index + 1)" 
                                           class="flex-1 px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900">
                                    <template x-if="pollOptions.length > 2">
                                        <button type="button" 
                                                @click="removeOption(index)" 
                                                class="p-2 text-zinc-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-zinc-100 flex items-center justify-end gap-2">
                        <button type="button" @click="showPollModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 hover:bg-zinc-100 transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors">
                            Buka Polling Suara
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: TAMBAH KONTAK DARURAT / VENDOR (Admin Only)                      -->
    <!-- ========================================================================= -->
    <?php if ($isAdmin): ?>
    <div x-show="showContactModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog" 
         aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-sm transition-opacity" @click="showContactModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-zinc-200" @click.stop>
                <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center">
                            <i data-lucide="contact-2" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-zinc-900">Tambah Kontak Penting Rumah</h2>
                            <p class="text-xs text-zinc-500">Nomor vendor, bapak kos, RT, teknisi darurat</p>
                        </div>
                    </div>
                    <button @click="showContactModal = false" type="button" class="p-1 rounded-lg text-zinc-400 hover:text-zinc-700">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form action="/bulletin/contacts/store" method="POST" class="mt-4 space-y-4">
                    <?= csrf_field() ?>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Nama Kontak / Vendor *</label>
                        <input type="text" 
                               name="name" 
                               required 
                               placeholder="Contoh: Pak Slamet / Depo Galon Segar" 
                               class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 mb-1">Peran / Kategori *</label>
                            <input type="text" 
                                   name="role" 
                                   required 
                                   list="role-suggestions"
                                   placeholder="Pilih atau ketik peran..."
                                   class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 bg-white focus:outline-none focus:ring-2 focus:ring-zinc-900">
                            <datalist id="role-suggestions">
                                <option value="Bapak Kos / Pemilik"></option>
                                <option value="Ketua RT / RW"></option>
                                <option value="Tukang Galon"></option>
                                <option value="Teknisi WiFi"></option>
                                <option value="Tukang Ledeng & Pompa"></option>
                                <option value="Tukang Listrik / PLN"></option>
                                <option value="Pos Satpam / Keamanan"></option>
                                <option value="Pangkalan Gas LPG"></option>
                            </datalist>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 mb-1">Nomor Telepon / WA *</label>
                            <input type="text" 
                                   name="phone" 
                                   required 
                                   placeholder="Contoh: 081234567890 / 6281234567890" 
                                   onblur="if(this.value && window.formatWhatsApp){ this.value = window.formatWhatsApp(this.value); }"
                                   class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900 font-mono">
                            <span class="text-[10px] text-zinc-400 font-mono">Otomatis diubah ke format 62xxx</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 mb-1">Catatan Tambahan (Opsional)</label>
                        <input type="text" 
                               name="notes" 
                               placeholder="Contoh: Buka jam 08.00 - 18.00, gratis antar minimal 2 galon" 
                               class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-zinc-200 focus:outline-none focus:ring-2 focus:ring-zinc-900">
                    </div>

                    <div class="pt-4 border-t border-zinc-100 flex items-center justify-end gap-2">
                        <button type="button" @click="showContactModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 hover:bg-zinc-100 transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-bold shadow-xs transition-colors">
                            Simpan Kontak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- MODAL 4: UNIVERSAL DELETE CONFIRMATION MODAL                              -->
    <!-- ========================================================================= -->
    <div x-show="deleteModal.open" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog" 
         aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-sm transition-opacity" @click="deleteModal.open = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl border border-zinc-200 text-center" @click.stop>
                <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>

                <h2 class="text-base font-bold text-zinc-900" x-text="deleteModal.title"></h2>
                <p class="text-xs text-zinc-500 mt-1.5 leading-relaxed" x-text="deleteModal.message"></p>

                <form :action="deleteModal.actionUrl" method="POST" class="mt-5">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" :value="deleteModal.id">
                    <input type="hidden" name="poll_id" :value="deleteModal.id">

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="deleteModal.open = false" class="py-2.5 px-4 rounded-xl text-xs font-semibold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-colors">
                            Ya, Hapus
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 5: IMPORT CONTACTS MODAL (CSV & JSON)                              -->
    <!-- ========================================================================= -->
    <div x-show="showImportContactModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog" 
         aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-sm transition-opacity" @click="showImportContactModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-zinc-900 p-6 shadow-xl border border-zinc-200 dark:border-zinc-800" @click.stop>
                <div class="flex items-center justify-between pb-4 border-b border-zinc-100 dark:border-zinc-800">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center">
                            <i data-lucide="upload" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-zinc-900 dark:text-zinc-100">Import Buku Kontak</h2>
                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Unggah berkas CSV atau JSON dari komputer Anda.</p>
                        </div>
                    </div>
                    <button type="button" @click="showImportContactModal = false" class="p-1 rounded-lg text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form action="/bulletin/contacts/import" method="POST" enctype="multipart/form-data" class="space-y-4 mt-4">
                    <?= csrf_field() ?>

                    <!-- Template Download helper -->
                    <div class="p-3.5 rounded-xl bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/80 dark:border-zinc-700/60 text-xs text-zinc-600 dark:text-zinc-300 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-zinc-800 dark:text-zinc-200">Format Kolom CSV:</span>
                            <a href="/bulletin/contacts/template" class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-bold flex items-center gap-1">
                                <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                                <span>Unduh Template CSV</span>
                            </a>
                        </div>
                        <p class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400">
                            Nama Lengkap, Peran/Kategori, Nomor Telepon/WA, Catatan Tambahan
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Pilih Berkas CSV / JSON</label>
                        <input type="file" 
                               name="contacts_file" 
                               accept=".csv,.json,.txt" 
                               required
                               class="w-full text-xs text-zinc-500 dark:text-zinc-400 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-zinc-900 file:text-white dark:file:bg-zinc-100 dark:file:text-zinc-900 hover:file:bg-zinc-800 dark:hover:file:bg-zinc-200 cursor-pointer border border-zinc-200 dark:border-zinc-700 rounded-xl p-1 bg-zinc-50 dark:bg-zinc-800/60">
                        <p class="text-[10px] text-zinc-400 dark:text-zinc-500 font-mono mt-1">Mendukung file CSV (Excel) dan JSON (maks. 5MB).</p>
                    </div>

                    <div class="pt-4 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-end gap-2">
                        <button type="button" @click="showImportContactModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-white dark:text-zinc-900 text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                            <span>Mulai Impor Kontak</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
