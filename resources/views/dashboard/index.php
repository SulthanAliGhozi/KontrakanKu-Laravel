<script>
    window.dashboardApp = function() {
        return {
            buyModal: false,
            selectedNeed: null,
            buyAmount: 0,
            buyNotes: '',
            openBuy(id, name, defaultAmount = 20000) {
                this.selectedNeed = { id: id, name: name };
                this.buyAmount = Number(defaultAmount) > 0 ? Number(defaultAmount) : 20000;
                this.buyNotes = '';
                this.buyModal = true;
            },
            closeBuy() {
                this.buyModal = false;
            }
        };
    };
</script>
<div x-data="dashboardApp()" class="space-y-8">

    <!-- House Header & Fast Quick Actions -->
    <div data-aos="fade-up" data-aos-duration="500" class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-600 font-semibold px-2 py-0.5 rounded bg-zinc-100 border border-zinc-200">
                    Papan Kontrakan
                </span>
                <span class="text-xs text-zinc-500 font-mono">Kode Undangan: <span class="text-zinc-800 dark:text-zinc-200 font-semibold select-all"><?= e(\App\Core\Auth::user()['house_invite_code'] ?? 'MRKS-WRNG') ?></span></span>
                <button type="button" 
                        onclick="const base = (window.getShareBaseUrl ? window.getShareBaseUrl() : window.location.origin); const link = base + '/register?invite_code=<?= e(\App\Core\Auth::user()['house_invite_code'] ?? 'MRKS-WRNG') ?>'; navigator.clipboard.writeText(link); alert('Tautan registrasi berhasil disalin:\n' + link);"
                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 border border-emerald-200/80 dark:border-emerald-800 px-2 py-0.5 rounded cursor-pointer transition-colors"
                        title="Salin Tautan Registrasi Penghuni Baru">
                    <i data-lucide="share-2" class="w-3 h-3"></i>
                    <span>Bagikan Link</span>
                </button>
            </div>
            <div class="flex items-center gap-3.5 mt-1">
                <?php if (!empty($user['avatar_url'])): ?>
                    <img data-user-avatar="<?= e($user['uid'] ?? '') ?>" src="<?= e($user['avatar_url']) ?>" alt="<?= e($user['name'] ?? 'Avatar') ?>" class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover border-2 border-zinc-200 dark:border-zinc-700 shadow-sm flex-shrink-0">
                <?php endif; ?>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-zinc-900 dark:text-zinc-100 tracking-tight">
                        Halo, <?= e($user['name'] ?? 'Kawan') ?>
                    </h1>
                    <p class="text-xs sm:text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                        Pantauan stok kebutuhan bersama, giliran belanja aktif, dan buku kas rumah hari ini.
                    </p>
                </div>
            </div>
        </div>

        <!-- Utility Action Buttons -->
        <div class="flex items-center gap-2 flex-wrap">
            <a href="/finance" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white hover:bg-zinc-50 border border-zinc-200 text-xs font-semibold text-zinc-700 transition-colors shadow-xs">
                <i data-lucide="split" class="w-3.5 h-3.5 text-zinc-400"></i>
                <span>Split Bill</span>
            </a>
            <a href="/maintenance" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white hover:bg-zinc-50 border border-zinc-200 text-xs font-semibold text-zinc-700 transition-colors shadow-xs">
                <i data-lucide="wrench" class="w-3.5 h-3.5 text-zinc-400"></i>
                <span>Lapor Fasilitas</span>
                <?php if ($mntCount > 0): ?>
                <span class="w-4 h-4 rounded-full bg-rose-100 text-rose-700 text-[10px] font-mono flex items-center justify-center font-bold"><?= $mntCount ?></span>
                <?php endif; ?>
            </a>
            <a href="/calendar" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white hover:bg-zinc-50 border border-zinc-200 text-xs font-semibold text-zinc-700 transition-colors shadow-xs">
                <i data-lucide="calendar" class="w-3.5 h-3.5 text-zinc-400"></i>
                <span>Agenda</span>
            </a>
        </div>
    </div>

    <!-- Personal Urgent Duty Alert (Only if need is depleted/low or due and NOT already bought recently) -->
    <?php
    $myTurnNeeds = [];
    $currentUid = \App\Core\Auth::uid();
    foreach ($needs as $n) {
        $rawDuty = $n['current_duty_member_ids'] ?? [];
        $dutyUids = is_array($rawDuty) ? $rawDuty : (json_decode($rawDuty, true) ?: []);
        
        $isBoughtRecently = false;
        if (!empty($n['last_purchased_at'])) {
            $lastTime = strtotime($n['last_purchased_at']);
            $isBoughtRecently = (time() - $lastTime) < 86400; // within 24 hours
        }

        // Only alert if:
        // 1. Current user is in the duty list
        // 2. AND it has NOT been bought recently
        // 3. AND status is not AVAILABLE, or expected depletion date has arrived
        if (in_array($currentUid, $dutyUids) && !$isBoughtRecently) {
            $status = $n['status'] ?? 'AVAILABLE';
            $isDepleted = !empty($n['expected_depleted_at']) && strtotime($n['expected_depleted_at']) <= time();
            
            if ($status !== 'AVAILABLE' || $isDepleted) {
                $myTurnNeeds[] = $n;
            }
        }
    }
    ?>

    <?php if (!empty($myTurnNeeds)): ?>
    <div class="p-4 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300 flex items-center justify-center flex-shrink-0 border border-amber-200/50 dark:border-amber-800/50">
                <i data-lucide="bell-ring" class="w-4 h-4"></i>
            </div>
            <div>
                <p class="text-[11px] font-mono uppercase tracking-wider text-amber-800 dark:text-amber-400 font-bold">Giliran Belanja Anda</p>
                <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100 mt-0.5">
                    Hari ini giliran Anda membeli:
                    <span class="underline decoration-amber-500 dark:decoration-amber-400 font-bold text-amber-950 dark:text-amber-200">
                        <?= implode(', ', array_map('e', array_column($myTurnNeeds, 'name'))) ?>
                    </span>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <?php $firstMyNeed = $myTurnNeeds[0]; ?>
            <button type="button" 
                    @click="openBuy('<?= e($firstMyNeed['id']) ?>', '<?= e(addslashes($firstMyNeed['name'])) ?>', <?= (int)($firstMyNeed['last_amount'] ?: 20000) ?>)"
                    class="w-full sm:w-auto px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 dark:bg-amber-500 dark:hover:bg-amber-400 text-white dark:text-zinc-950 font-bold text-xs transition-colors flex items-center justify-center gap-1.5 shadow-sm cursor-pointer">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Tandai Sudah Beli</span>
            </button>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($myUnpaidBills)): ?>
    <!-- Actionable Split Bill Alert: Bills Waiting for Current User -->
    <div class="p-5 rounded-2xl bg-amber-50/80 dark:bg-amber-950/25 border border-amber-200 dark:border-amber-800/50 shadow-xs space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-amber-200/60 dark:border-amber-800/40">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300 flex items-center justify-center font-bold flex-shrink-0 border border-amber-200/50 dark:border-amber-800/50">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-amber-950 dark:text-amber-200">Tagihan Patungan Menunggu Pembayaran Anda</h2>
                    <p class="text-xs text-amber-700 dark:text-amber-400/90">Anda memiliki <?= count($myUnpaidBills) ?> tagihan yang ditalangi teman kontrakan. Segera lunasi agar kas tetap lancar.</p>
                </div>
            </div>
            <a href="/finance" class="text-xs font-bold text-amber-900 dark:text-amber-300 hover:text-amber-950 dark:hover:text-amber-100 flex items-center gap-1">
                <span>Buku Keuangan & QRIS</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <?php foreach ($myUnpaidBills as $bill): ?>
            <div class="p-3.5 rounded-xl bg-white dark:bg-zinc-900 border border-amber-200/90 dark:border-zinc-800 shadow-2xs flex items-center justify-between gap-3">
                <div class="overflow-hidden">
                    <div class="flex items-center gap-1.5 mb-1">
                        <span class="text-[10px] font-mono font-bold uppercase px-1.5 py-0.5 rounded bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700">
                            <?= e($bill['category']) ?>
                        </span>
                        <span class="text-[11px] font-mono text-zinc-400 dark:text-zinc-500"><?= e($bill['date']) ?></span>
                    </div>
                    <h3 class="text-xs font-bold text-zinc-900 dark:text-zinc-100 truncate"><?= e($bill['title']) ?></h3>
                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono mt-0.5">Ditalangi: <strong class="text-zinc-800 dark:text-zinc-200"><?= e($bill['payer_name']) ?></strong></p>
                </div>

                <div class="text-right flex flex-col items-end gap-1.5 flex-shrink-0">
                    <span class="text-sm font-extrabold font-mono text-zinc-900 dark:text-white"><?= formatRupiah($bill['amount']) ?></span>
                    <form action="/finance/split-bill/pay" method="POST" class="inline" onsubmit="return confirm('Tandai sudah membayar patungan ini?')">
                <?= csrf_field() ?>
                        <input type="hidden" name="expense_id" value="<?= e($bill['expense_id']) ?>">
                        <input type="hidden" name="member_id" value="<?= e($currentUid) ?>">
                        <input type="hidden" name="redirect_to" value="/">
                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-500 dark:hover:bg-emerald-600 text-white text-[10px] font-bold transition-colors shadow-2xs flex items-center gap-1 cursor-pointer">
                            <i data-lucide="check" class="w-3 h-3"></i>
                            <span>Tandai Lunas</span>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Clean Financial Health Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Kas Kontrakan (Bersama) -->
        <div data-aos="fade-up" data-aos-delay="100" class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-500 dark:text-zinc-400 font-semibold">Kas Bersama</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <p class="text-2xl sm:text-3xl font-extrabold text-zinc-900 dark:text-white font-mono tracking-tight">
                    <?= formatRupiah($wallet['balance'] ?? 0) ?>
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between text-xs font-mono text-zinc-500 dark:text-zinc-400">
                <span class="text-emerald-700 dark:text-emerald-400 font-medium">+<?= formatRupiah($wallet['total_income'] ?? 0) ?></span>
                <span class="text-zinc-300 dark:text-zinc-700">|</span>
                <span class="text-rose-700 dark:text-rose-400 font-medium">-<?= formatRupiah($wallet['total_expense'] ?? 0) ?></span>
            </div>
        </div>

        <!-- Hutang Piutang Pribadi -->
        <div data-aos="fade-up" data-aos-delay="180" class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-500 dark:text-zinc-400 font-semibold">Hutang Saya ke Teman</span>
                    <i data-lucide="arrow-up-right" class="w-4 h-4 text-rose-500"></i>
                </div>
                <p class="text-2xl sm:text-3xl font-extrabold font-mono tracking-tight <?= $myDebt > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-zinc-800 dark:text-zinc-200' ?>">
                    <?= formatRupiah($myDebt) ?>
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between text-xs">
                <span class="text-zinc-500 dark:text-zinc-400">Pelunasan net balance</span>
                <a href="/finance" class="text-zinc-900 dark:text-zinc-200 hover:underline font-semibold text-xs flex items-center gap-1">
                    <span>Bayar via QRIS</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-400"></i>
                </a>
            </div>
        </div>

        <!-- Piutang (Uang Anda di Luar) -->
        <div data-aos="fade-up" data-aos-delay="260" class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-500 dark:text-zinc-400 font-semibold">Uang Saya di Teman</span>
                    <i data-lucide="arrow-down-left" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                </div>
                <p class="text-2xl sm:text-3xl font-extrabold font-mono tracking-tight <?= $myCredit > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-zinc-800 dark:text-zinc-200' ?>">
                    <?= formatRupiah($myCredit) ?>
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between text-xs">
                <span class="text-zinc-500 dark:text-zinc-400">Menunggu ditransfer</span>
                <a href="/finance" class="text-zinc-700 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white font-medium text-xs">Detail &raquo;</a>
            </div>
        </div>
    </div>

    <!-- Giliran Belanja Kebutuhan Komunal (Matrix Papan Kebutuhan) -->
    <div data-aos="fade-up" data-aos-delay="100">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-bold text-zinc-900 dark:text-white tracking-tight">Status Kebutuhan & Giliran Belanja</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Siklus otomatis bergulir setelah tombol "Tandai Sudah Beli" ditekan.</p>
            </div>
            <a href="/needs" class="text-xs font-semibold text-zinc-700 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white flex items-center gap-1">
                <span>Kelola Kebutuhan</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-zinc-400"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($needs as $need): ?>
                <?php
                $rawDuty = $need['current_duty_member_ids'] ?? [];
                $dutyUids = is_array($rawDuty) ? $rawDuty : (json_decode($rawDuty, true) ?: []);
                $isMyTurn = in_array($currentUid, $dutyUids);
                $isBoughtRecently = !empty($need['last_purchased_at']) && (time() - strtotime($need['last_purchased_at']) < 86400 * 2);
                $dutyNames = [];
                foreach ($dutyUids as $duid) {
                    $dutyNames[] = $memberMap[$duid] ?? $duid;
                }
                $dutyText = !empty($dutyNames) ? implode(' & ', $dutyNames) : 'Belum ditentukan';
                ?>
                <div class="p-5 rounded-xl bg-white dark:bg-zinc-900 border <?= ($isMyTurn && !$isBoughtRecently) ? 'border-amber-400 ring-2 ring-amber-100 dark:border-amber-500 dark:ring-amber-950/50' : 'border-zinc-200/80 dark:border-zinc-800' ?> shadow-xs flex flex-col justify-between transition-all">
                    <div>
                        <!-- Header Card -->
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full" style="background-color: <?= e($need['color']) ?>"></span>
                                <span class="text-sm font-bold text-zinc-900 dark:text-white"><?= e($need['name']) ?></span>
                            </div>
                            
                            <?php if ($isBoughtRecently): ?>
                            <span class="text-[10px] font-mono uppercase tracking-wider font-bold px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                Stok Tersedia
                            </span>
                            <?php elseif ($isMyTurn): ?>
                            <span class="text-[10px] font-mono uppercase tracking-wider font-bold px-2 py-0.5 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60">
                                Giliranmu!
                            </span>
                            <?php else: ?>
                            <span class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500 uppercase">
                                <?= e(strtoupper($need['rotation_type'])) ?>
                            </span>
                            <?php endif; ?>
                        </div>

                        <!-- Current Holder -->
                        <div class="p-3 rounded-lg bg-zinc-50 dark:bg-zinc-800/50 border border-zinc-100 dark:border-zinc-800 mb-4">
                            <span class="text-[10px] font-mono uppercase tracking-wider text-zinc-500 dark:text-zinc-400 block mb-1">
                                <?= $isBoughtRecently ? 'Giliran Belanja Berikutnya:' : 'Penanggung Jawab Sekarang:' ?>
                            </span>
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded bg-zinc-200 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-200 text-xs font-mono font-bold flex items-center justify-center">
                                    <?= strtoupper(substr($dutyText, 0, 1)) ?>
                                </div>
                                <span class="text-xs font-semibold <?= ($isMyTurn && !$isBoughtRecently) ? 'text-amber-800 dark:text-amber-300 font-bold' : 'text-zinc-800 dark:text-zinc-200' ?>">
                                    <?= e($dutyText) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Stats: Last bought & estimate -->
                        <div class="space-y-1.5 text-xs font-mono text-zinc-500 dark:text-zinc-400 mb-4">
                            <div class="flex items-center justify-between">
                                <span>Terakhir Beli:</span>
                                <span class="text-zinc-700 dark:text-zinc-300"><?= $need['last_purchased_at'] ? date('d M Y', strtotime($need['last_purchased_at'])) : '-' ?></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span>Nominal Terakhir:</span>
                                <span class="text-zinc-700 dark:text-zinc-300"><?= $need['last_amount'] > 0 ? formatRupiah($need['last_amount']) : '-' ?></span>
                            </div>
                            <?php if (!empty($need['expected_depleted_at'])): ?>
                            <div class="flex items-center justify-between">
                                <span>Estimasi Habis:</span>
                                <span class="text-zinc-900 dark:text-zinc-100 font-semibold"><?= date('d M Y', strtotime($need['expected_depleted_at'])) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <?php if ($isBoughtRecently): ?>
                    <button type="button" 
                            @click="openBuy('<?= e($need['id']) ?>', '<?= e(addslashes($need['name'])) ?>', <?= (int)($need['last_amount'] ?: 20000) ?>)"
                            class="w-full py-2 px-3 rounded-lg text-xs font-semibold transition-all flex items-center justify-center gap-1.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 hover:bg-emerald-100 dark:hover:bg-emerald-950/60 cursor-pointer">
                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400"></i>
                        <span>Sudah Dibeli (Stok Tersedia)</span>
                    </button>
                    <?php else: ?>
                    <button type="button" 
                            @click="openBuy('<?= e($need['id']) ?>', '<?= e(addslashes($need['name'])) ?>', <?= (int)($need['last_amount'] ?: 20000) ?>)"
                            class="w-full py-2 px-3 rounded-lg text-xs font-semibold transition-all flex items-center justify-center gap-1.5 <?= $isMyTurn ? 'bg-zinc-900 hover:bg-zinc-800 dark:bg-amber-500 dark:hover:bg-amber-400 text-white dark:text-zinc-950 font-bold shadow-sm' : 'bg-zinc-50 hover:bg-zinc-100 dark:bg-zinc-800 dark:hover:bg-zinc-700 border border-zinc-200 dark:border-zinc-700 text-zinc-700 dark:text-zinc-300' ?> cursor-pointer">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Tandai Sudah Dibeli</span>
                    </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Bottom Split: Activity Feed vs Agendas -->
    <div data-aos="fade-up" data-aos-delay="150" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Riwayat Pembelian Terbaru -->
        <div class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-zinc-900 dark:text-white tracking-tight flex items-center gap-2">
                    <i data-lucide="receipt" class="w-4 h-4 text-zinc-400"></i>
                    <span>Riwayat Pembelian Terakhir</span>
                </h3>
                <a href="/needs" class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-white">Lihat Semua &raquo;</a>
            </div>

            <?php if (empty($recentPurchases)): ?>
            <p class="text-xs text-zinc-400 dark:text-zinc-500 py-6 text-center">Belum ada riwayat belanja tercatat.</p>
            <?php else: ?>
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <?php foreach ($recentPurchases as $p): ?>
                <div class="py-3 flex items-center justify-between gap-2 sm:gap-3 text-xs min-w-0">
                    <div class="min-w-0 flex-1 pr-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <p class="font-semibold text-zinc-800 dark:text-zinc-200 truncate"><?= e($p['need_name'] ?? 'Barang') ?></p>
                            <?php if (!empty($p['receipt_image'])): ?>
                            <a href="<?= e($p['receipt_image']) ?>" target="_blank" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-mono bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700 flex-shrink-0" title="Lihat Foto Struk">
                                <i data-lucide="receipt" class="w-2.5 h-2.5 text-zinc-500 dark:text-zinc-400"></i>
                                <span>Struk</span>
                            </a>
                            <?php endif; ?>
                        </div>
                        <p class="text-zinc-400 dark:text-zinc-500 text-[11px] font-mono truncate">
                            Dibeli oleh <?= e($p['purchaser_name'] ?? 'Penghuni') ?> · <?= date('d M Y', strtotime($p['date'])) ?>
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                        <span class="font-mono font-bold text-zinc-800 dark:text-zinc-200 whitespace-nowrap">
                            <?= formatRupiah((int)$p['amount']) ?>
                        </span>
                        <?php if (\App\Core\Auth::isAdmin()): ?>
                        <form action="/needs/purchases/delete" method="POST" onsubmit="return confirm('Hapus catatan pembelian ini?')" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="purchase_id" value="<?= e($p['id']) ?>">
                            <input type="hidden" name="redirect_to" value="/">
                            <button type="submit" class="p-1 rounded text-zinc-300 dark:text-zinc-600 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer" title="Hapus Riwayat (Admin)">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Agenda & Status Fasilitas -->
        <div class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-bold text-zinc-900 dark:text-white tracking-tight flex items-center gap-2">
                    <i data-lucide="calendar" class="w-4 h-4 text-zinc-400"></i>
                    <span>Agenda Rumah Terdekat</span>
                </h3>
                <a href="/calendar" class="text-xs font-semibold text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-white">Buka Kalender &raquo;</a>
            </div>

            <?php if (empty($upcomingAgendas)): ?>
            <p class="text-xs text-zinc-400 dark:text-zinc-500 py-6 text-center">Tidak ada agenda kontrakan dalam waktu dekat.</p>
            <?php else: ?>
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <?php foreach ($upcomingAgendas as $agenda): ?>
                <div class="py-3 flex items-center justify-between gap-2 sm:gap-3 text-xs min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1 pr-2">
                        <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: <?= e($agenda['color']) ?>"></span>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-zinc-800 dark:text-zinc-200 truncate"><?= e($agenda['title']) ?></p>
                            <?php if (!empty($agenda['description'])): ?>
                            <p class="text-zinc-500 dark:text-zinc-400 text-[11px] truncate max-w-xs"><?= e($agenda['description']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                        <span class="font-mono text-zinc-500 dark:text-zinc-400 text-[11px] whitespace-nowrap">
                            <?= date('d M Y', strtotime($agenda['date'])) ?>
                        </span>
                        <?php if (\App\Core\Auth::isAdmin() || ($agenda['creator_id'] ?? '') === \App\Core\Auth::uid()): ?>
                        <form action="/calendar/events/delete" method="POST" onsubmit="return confirm('Hapus agenda ini?')" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="event_id" value="<?= e($agenda['id']) ?>">
                            <input type="hidden" name="redirect_to" value="/">
                            <button type="submit" class="p-1 rounded text-zinc-300 dark:text-zinc-600 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer" title="Hapus Agenda">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Lokasi Resmi Kontrakan Bersama (API Eksternal: OpenStreetMap Nominatim & Leaflet JS) -->
    <div data-aos="fade-up" data-aos-delay="200" class="p-5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-zinc-100 dark:border-zinc-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold text-sm shadow-xs flex-shrink-0">
                    <i data-lucide="map-pin" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-zinc-900 dark:text-white flex items-center gap-2">
                        <span>Titik Lokasi Kontrakan Bersama</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 text-[10px] font-semibold">API OpenStreetMap</span>
                    </h2>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5" id="dashboard-house-address">
                        Kantor LOGIKAin — Sukapura, Dayeuhkolot / Bojongsoang, Kab. Bandung
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-shrink-0">
                <a href="https://maps.app.goo.gl/MfBitGanQ28e1Mhv6" target="_blank"
                   class="px-3 py-1.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-800 dark:text-zinc-200 font-semibold text-xs transition-colors flex items-center gap-1.5 shadow-2xs">
                    <i data-lucide="external-link" class="w-3.5 h-3.5 text-zinc-500 dark:text-zinc-400"></i>
                    <span>Buka Google Maps</span>
                </a>
            </div>
        </div>

        <!-- Leaflet Map Container -->
        <div id="dashboard-leaflet-map" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-800 overflow-hidden shadow-inner z-0" style="height: 320px; min-height: 320px;"></div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs pt-1">
            <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/70 dark:border-zinc-800">
                <span class="text-zinc-400 dark:text-zinc-500 block text-[10px] uppercase font-mono font-semibold">Koordinat GPS</span>
                <span class="font-mono font-bold text-zinc-800 dark:text-zinc-200 text-[11px]">-6.9743357, 107.656311</span>
            </div>
            <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/70 dark:border-zinc-800">
                <span class="text-zinc-400 dark:text-zinc-500 block text-[10px] uppercase font-mono font-semibold">Kecamatan / Wilayah</span>
                <span class="font-bold text-zinc-800 dark:text-zinc-200" id="dashboard-house-town">Bojongsoang, Bandung</span>
            </div>
            <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/70 dark:border-zinc-800">
                <span class="text-zinc-400 dark:text-zinc-500 block text-[10px] uppercase font-mono font-semibold">Integrasi API</span>
                <span class="font-semibold text-emerald-700 dark:text-emerald-400">Nominatim Reverse Geocoding</span>
            </div>
        </div>

        <script>
            (function initDashboardMap() {
                function run() {
                    const el = document.getElementById('dashboard-leaflet-map');
                    if (!el) return;
                    if (typeof L === 'undefined') {
                        setTimeout(run, 150);
                        return;
                    }
                    if (el._leaflet_id) return;

                    try {
                        delete L.Icon.Default.prototype._getIconUrl;
                        L.Icon.Default.mergeOptions({
                            iconRetinaUrl: '/assets/leaflet/marker-icon-2x.png',
                            iconUrl: '/assets/leaflet/marker-icon.png',
                            shadowUrl: '/assets/leaflet/marker-shadow.png',
                        });
                    } catch (e) {}

                    const lat = -6.9743357;
                    const lon = 107.656311;
                    const map = L.map('dashboard-leaflet-map', {
                        center: [lat, lon],
                        zoom: 17,
                        scrollWheelZoom: false
                    });

                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors'
                    }).addTo(map);

                    const marker = L.marker([lat, lon]).addTo(map);
                    marker.bindPopup(`
                        <div style="font-family: sans-serif; font-size: 12px; line-height: 1.4; color: #18181b;">
                            <strong style="font-size: 13px;">🏠 Kantor LOGIKAin</strong><br>
                            <span style="color: #64748b;">Rumah Kontrakan Bersama</span><br>
                            <a href="https://maps.app.goo.gl/MfBitGanQ28e1Mhv6" target="_blank" style="color: #059669; font-weight: bold; text-decoration: underline; margin-top: 4px; display: inline-block;">Buka di Google Maps ↗</a>
                        </div>
                    `).openPopup();

                    setTimeout(() => { map.invalidateSize(); }, 250);
                    window.addEventListener('resize', () => { map.invalidateSize(); });

                    fetch('/api/house/location')
                        .then(res => res.json())
                        .then(data => {
                            if (data && data.success) {
                                if (data.display_address) {
                                    const addrEl = document.getElementById('dashboard-house-address');
                                    if (addrEl) addrEl.textContent = data.display_address;
                                }
                                if (data.town) {
                                    const townEl = document.getElementById('dashboard-house-town');
                                    if (townEl) townEl.textContent = data.town + ', ' + (data.state || 'Jawa Barat');
                                }
                            }
                        })
                        .catch(() => {});
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', run);
                } else {
                    run();
                }
            })();
        </script>
    </div>

    <!-- Modal: Tandai Sudah Beli -->
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="buyModal = false" class="w-full max-w-md bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100 dark:border-zinc-800">
                <h3 class="font-bold text-zinc-900 dark:text-white text-sm flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                    <span>Catat Pembelian & Oper Giliran</span>
                </h3>
                <button @click="buyModal = false" class="text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/needs/buy" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="/">
                <input type="hidden" name="need_id" :value="selectedNeed ? selectedNeed.id : ''">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">Barang Kebutuhan</label>
                    <p class="text-xs font-bold text-zinc-900 dark:text-white p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700" x-text="selectedNeed ? selectedNeed.name : ''"></p>
                </div>

                <div>
                    <label for="amount" class="block text-[11px] font-mono font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">Nominal Pembelian (Rp)</label>
                    <input type="number" id="amount" name="amount" x-model="buyAmount" required
                        class="w-full px-3 py-2 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 text-zinc-900 dark:text-white font-mono font-bold text-sm focus:border-zinc-900 dark:focus:border-zinc-400 focus:outline-none">
                </div>

                <div>
                    <label for="date" class="block text-[11px] font-mono font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">Tanggal Beli</label>
                    <input type="date" id="date" name="date" value="<?= date('Y-m-d') ?>" required
                        class="w-full px-3 py-2 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 text-zinc-900 dark:text-white text-xs focus:border-zinc-900 dark:focus:border-zinc-400 focus:outline-none">
                </div>

                <div>
                    <label for="notes" class="block text-[11px] font-mono font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">Catatan (Opsional)</label>
                    <input type="text" id="notes" name="notes" x-model="buyNotes" placeholder="misal: Beli di warung Bu Joko"
                        class="w-full px-3 py-2 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 text-zinc-900 dark:text-white text-xs focus:border-zinc-900 dark:focus:border-zinc-400 focus:outline-none">
                </div>

                <div>
                    <label for="dash_receipt_image" class="block text-[11px] font-mono font-semibold text-zinc-500 dark:text-zinc-400 uppercase tracking-wider mb-1">
                        Lampiran Foto Struk / Nota (Opsional)
                    </label>
                    <input type="file" id="dash_receipt_image" name="receipt_image" accept="image/jpeg,image/png,image/webp"
                        class="w-full text-xs text-zinc-500 dark:text-zinc-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 dark:file:bg-zinc-800 file:text-zinc-700 dark:file:text-zinc-300 hover:file:bg-zinc-200 dark:hover:file:bg-zinc-700 cursor-pointer">
                    <p class="text-[10px] text-zinc-400 dark:text-zinc-500 font-mono mt-1">Hanya format JPG, PNG, atau WEBP (Maksimal 3MB).</p>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="buyModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan & Rotasi Giliran
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
