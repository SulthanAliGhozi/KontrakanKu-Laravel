<?php
/**
 * KontrakanKu - Profil & Riwayat Kontribusi Penghuni
 * Dapat diakses oleh SEMUA warga kontrakan (tanpa 403 / unauthorized)
 */
$u = $resident['user'];
$s = $resident['summary'];
$items = $resident['item_breakdown'];
$recentPurchases = $resident['recent_purchases'];
$activeDuties = $resident['active_duties'];
$expensesCovered = $resident['expenses_covered'];
$unpaidBills = $resident['unpaid_bills'];
$paidBills = $resident['paid_bills'];
$chores = $resident['chores'];

$phoneWa = !empty($u['phone']) ? preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', (string)$u['phone'])) : '';
?>

<div class="max-w-5xl mx-auto space-y-6" x-data="{ activeTab: 'items', qrisModal: false }">
    
    <!-- Top Breadcrumb & Actions -->
    <div class="flex items-center justify-between gap-3 text-xs">
        <a href="javascript:history.back()" class="inline-flex items-center gap-1.5 text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 font-medium transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali</span>
        </a>

        <div class="flex items-center gap-2">
            <?php if ($isAdmin): ?>
            <a href="/admin/users" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-200 font-semibold text-xs transition-colors">
                <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                <span>Kelola Penghuni (Admin)</span>
            </a>
            <?php endif; ?>

            <?php if ($isMe): ?>
            <a href="/profile" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors shadow-xs">
                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                <span>Edit Profil Saya</span>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- User Header Card -->
    <div class="p-5 sm:p-6 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs relative overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5 relative z-10">
            <div class="flex items-start sm:items-center gap-4">
                <?php if (!empty($u['avatar_url'])): ?>
                    <img src="<?= e($u['avatar_url']) ?>" alt="<?= e($u['name']) ?>" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover shadow-md border border-zinc-200 dark:border-zinc-700 flex-shrink-0">
                <?php else: ?>
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-br from-zinc-800 to-zinc-950 text-white font-mono font-bold text-xl sm:text-2xl flex items-center justify-center flex-shrink-0 shadow-md border border-zinc-700">
                        <?= strtoupper(substr($u['name'] ?: 'P', 0, 2)) ?>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 dark:text-zinc-100 tracking-tight truncate">
                            <?= e($u['name']) ?>
                        </h1>
                        <?php if ($u['role'] === 'admin'): ?>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 flex items-center gap-1">
                            <i data-lucide="shield-check" class="w-3 h-3"></i>
                            <span>ADMIN KONTRAKAN</span>
                        </span>
                        <?php else: ?>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 border border-zinc-200 dark:border-zinc-700">
                            WARGA KONTRAKAN
                        </span>
                        <?php endif; ?>

                        <?php if ($isMe): ?>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            AKUN SAYA
                        </span>
                        <?php endif; ?>
                    </div>

                    <p class="text-xs font-mono text-zinc-500 dark:text-zinc-400 mt-1 flex items-center gap-2 flex-wrap">
                        <span>@<?= e($u['username']) ?></span>
                        <span>•</span>
                        <span><?= e($u['house_name']) ?></span>
                        <span>•</span>
                        <span>Bergabung <?= e($u['joined_at']) ?></span>
                    </p>

                    <div class="flex items-center gap-2 mt-3 flex-wrap">
                        <?php if (!empty($phoneWa)): ?>
                        <a href="https://wa.me/<?= e($phoneWa) ?>" target="_blank" rel="noopener noreferrer" 
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold transition-colors">
                            <i data-lucide="message-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                            <span>Chat WhatsApp (+<?= e($phoneWa) ?>)</span>
                        </a>
                        <?php endif; ?>

                        <?php if (!empty($u['has_qris'])): ?>
                        <button type="button" @click="qrisModal = true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-zinc-800 dark:text-zinc-200 text-xs font-semibold transition-colors cursor-pointer">
                            <i data-lucide="qr-code" class="w-3.5 h-3.5 text-zinc-600 dark:text-zinc-300"></i>
                            <span>Lihat QRIS Pembayaran</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Net Balance Highlight Badge -->
            <div class="p-3.5 rounded-xl border <?= $s['net_balance'] > 0 ? 'bg-emerald-50/80 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' : ($s['net_balance'] < 0 ? 'bg-rose-50/80 border-rose-200 dark:bg-rose-950/30 dark:border-rose-800 text-rose-900 dark:text-rose-200' : 'bg-zinc-50 border-zinc-200 dark:bg-zinc-800 dark:border-zinc-700 text-zinc-700 dark:text-zinc-300') ?> text-left sm:text-right flex-shrink-0">
                <span class="text-[10px] font-mono uppercase tracking-wider block opacity-75">Posisi Saldo Patungan</span>
                <span class="text-base sm:text-lg font-mono font-bold block mt-0.5">
                    <?= $s['net_balance'] > 0 ? '+ ' . formatRupiah($s['net_balance']) : ($s['net_balance'] < 0 ? '- ' . formatRupiah(abs($s['net_balance'])) : 'Rp 0 (Impas)') ?>
                </span>
                <span class="text-[10px] font-mono block mt-0.5 opacity-80">
                    <?= $s['net_balance'] > 0 ? '🎉 Menalangi warga lain' : ($s['net_balance'] < 0 ? '⚠️ Memiliki tagihan tertunda' : 'Semua tagihan lunas') ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Quick Metrics 4-Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- Belanja Kebutuhan Komunal -->
        <div class="p-4 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-2xs">
            <div class="flex items-center justify-between text-zinc-400 mb-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider">Belanja Kebutuhan</span>
                <div class="w-6 h-6 rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-lg sm:text-xl font-bold font-mono text-zinc-900 dark:text-zinc-100">
                <?= (int)$s['purchase_count'] ?>x Beli
            </div>
            <div class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400 mt-0.5">
                Total: <span class="font-semibold text-zinc-800 dark:text-zinc-200"><?= formatRupiah($s['total_purchased']) ?></span>
            </div>
        </div>

        <!-- Tagihan Ditalangi -->
        <div class="p-4 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-2xs">
            <div class="flex items-center justify-between text-zinc-400 mb-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider">Nalangi Tagihan</span>
                <div class="w-6 h-6 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-lg sm:text-xl font-bold font-mono text-zinc-900 dark:text-zinc-100">
                <?= (int)$s['expenses_covered_count'] ?>x Tagihan
            </div>
            <div class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400 mt-0.5">
                Total: <span class="font-semibold text-zinc-800 dark:text-zinc-200"><?= formatRupiah($s['total_expenses_covered']) ?></span>
            </div>
        </div>

        <!-- Tanggungan Patungan Belum Dibayar -->
        <div class="p-4 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-2xs">
            <div class="flex items-center justify-between text-zinc-400 mb-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider">Tanggungan Belum Bayar</span>
                <div class="w-6 h-6 rounded bg-rose-50 dark:bg-rose-950/50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-lg sm:text-xl font-bold font-mono <?= $s['total_unpaid_bills'] > 0 ? 'text-rose-600' : 'text-zinc-900 dark:text-zinc-100' ?>">
                <?= (int)$s['unpaid_bills_count'] ?> Tagihan
            </div>
            <div class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400 mt-0.5">
                Sisa: <span class="font-semibold text-zinc-800 dark:text-zinc-200"><?= formatRupiah($s['total_unpaid_bills']) ?></span>
            </div>
        </div>

        <!-- Tanggungan Patungan Sudah Lunas -->
        <div class="p-4 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-2xs">
            <div class="flex items-center justify-between text-zinc-400 mb-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider">Patungan Lunas</span>
                <div class="w-6 h-6 rounded bg-teal-50 dark:bg-teal-950/50 text-teal-600 flex items-center justify-center">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-lg sm:text-xl font-bold font-mono text-zinc-900 dark:text-zinc-100">
                <?= (int)$s['paid_bills_count'] ?> Tagihan
            </div>
            <div class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400 mt-0.5">
                Total: <span class="font-semibold text-zinc-800 dark:text-zinc-200"><?= formatRupiah($s['total_paid_bills']) ?></span>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-zinc-200 dark:border-zinc-800 pb-2 overflow-x-auto scrollbar-none">
        <button type="button" @click="activeTab = 'items'"
                :class="activeTab === 'items' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold shadow-xs' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200 dark:border-zinc-800'"
                class="px-4 py-2 rounded-xl text-xs flex items-center gap-2 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>
            <span>Frekuensi Beli Barang (Gas, Galon, dll)</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-zinc-800 text-zinc-300 dark:bg-zinc-200 dark:text-zinc-800">
                <?= count($items) ?>
            </span>
        </button>

        <button type="button" @click="activeTab = 'purchases'"
                :class="activeTab === 'purchases' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold shadow-xs' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200 dark:border-zinc-800'"
                class="px-4 py-2 rounded-xl text-xs flex items-center gap-2 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="history" class="w-3.5 h-3.5"></i>
            <span>Riwayat Belanja Terakhir</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-zinc-800 text-zinc-300 dark:bg-zinc-200 dark:text-zinc-800">
                <?= count($recentPurchases) ?>
            </span>
        </button>

        <button type="button" @click="activeTab = 'splitbill'"
                :class="activeTab === 'splitbill' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold shadow-xs' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200 dark:border-zinc-800'"
                class="px-4 py-2 rounded-xl text-xs flex items-center gap-2 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
            <span>Split Bill & Patungan</span>
            <?php if ($s['unpaid_bills_count'] > 0): ?>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono font-bold bg-rose-500 text-white">
                <?= $s['unpaid_bills_count'] ?> Belum
            </span>
            <?php endif; ?>
        </button>

        <button type="button" @click="activeTab = 'duties'"
                :class="activeTab === 'duties' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold shadow-xs' : 'bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200 dark:border-zinc-800'"
                class="px-4 py-2 rounded-xl text-xs flex items-center gap-2 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
            <span>Giliran Belanja & Piket</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono bg-zinc-800 text-zinc-300 dark:bg-zinc-200 dark:text-zinc-800">
                <?= count($activeDuties) + count($chores) ?>
            </span>
        </button>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 1: BREAKDOWN FREKUENSI BELI BARANG (GAS, GALON, BERAS, DLL.)          -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'items'" x-cloak class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100">Berapa Kali Beli Barang Kebutuhan Bersama</h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Total belanja yang telah dibeli oleh <?= e($u['name']) ?> untuk tiap barang komunal.</p>
            </div>
            <a href="/needs" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300 hover:underline flex items-center gap-1">
                <span>Daftar Kebutuhan</span>
                <i data-lucide="arrow-right" class="w-3 h-3"></i>
            </a>
        </div>

        <?php if (empty($items)): ?>
        <div class="p-8 text-center rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800">
            <i data-lucide="shopping-bag" class="w-8 h-8 text-zinc-300 mx-auto mb-2"></i>
            <p class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Belum Ada Catatan Belanja</p>
            <p class="text-[11px] text-zinc-400 mt-0.5">Penghuni ini belum pernah mencatat pembelian kebutuhan bersama di sistem.</p>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <?php foreach ($items as $item): ?>
            <div class="p-4 rounded-xl bg-white dark:bg-zinc-900 border <?= $item['buy_count'] > 0 ? 'border-zinc-200 dark:border-zinc-800' : 'border-zinc-200/60 dark:border-zinc-800/60 opacity-60' ?> shadow-2xs flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs flex-shrink-0" 
                                 style="background-color: <?= e($item['need_color']) ?>15; color: <?= e($item['need_color']) ?>;">
                                <i data-lucide="<?= e($item['need_icon'] ?: 'package') ?>" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 truncate"><?= e($item['need_name']) ?></h4>
                                <span class="text-[10px] font-mono text-zinc-400 uppercase"><?= e($item['need_category']) ?></span>
                            </div>
                        </div>

                        <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold <?= $item['buy_count'] > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400' ?>">
                            <?= (int)$item['buy_count'] ?>x Beli
                        </span>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-zinc-100 dark:border-zinc-800 space-y-1.5 text-xs font-mono">
                        <div class="flex justify-between">
                            <span class="text-zinc-400">Total Dibeli:</span>
                            <span class="font-semibold text-zinc-800 dark:text-zinc-200">
                                <?= (int)$item['total_quantity'] ?> <?= e($item['need_unit'] ?: 'pcs') ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-400">Total Pengeluaran:</span>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100">
                                <?= formatRupiah((int)$item['total_amount']) ?>
                            </span>
                        </div>
                        <div class="flex justify-between text-[11px]">
                            <span class="text-zinc-400">Terakhir Beli:</span>
                            <span class="text-zinc-600 dark:text-zinc-400">
                                <?= $item['last_buy_date'] ? date('d M Y', strtotime($item['last_buy_date'])) : '-' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 2: RIWAYAT BELANJA DETAIL (STRUK & TANGGAL)                            -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'purchases'" x-cloak class="space-y-3">
        <div>
            <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100">Riwayat Pembelian Kebutuhan Rumah</h3>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">Daftar transaksi belanja barang komunal yang dicatatkan oleh <?= e($u['name']) ?>.</p>
        </div>

        <?php if (empty($recentPurchases)): ?>
        <div class="p-8 text-center rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800">
            <i data-lucide="receipt" class="w-8 h-8 text-zinc-300 mx-auto mb-2"></i>
            <p class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">Belum Ada Transaksi Belanja</p>
        </div>
        <?php else: ?>
        <div class="rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 overflow-hidden shadow-2xs">
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <?php foreach ($recentPurchases as $p): ?>
                <div class="p-3.5 sm:p-4 flex items-center justify-between gap-3 hover:bg-zinc-50/60 dark:hover:bg-zinc-800/40 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center font-bold text-xs flex-shrink-0">
                            <i data-lucide="<?= e($p['need_icon'] ?: 'shopping-bag') ?>" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="font-bold text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 block truncate">
                                <?= e($p['need_name']) ?>
                            </span>
                            <span class="text-[11px] font-mono text-zinc-400 block mt-0.5">
                                <?= date('d M Y', strtotime($p['date'])) ?> · <?= (int)$p['quantity'] ?> <?= e($p['unit'] ?: 'pcs') ?>
                                <?php if (!empty($p['notes'])): ?>
                                · <span class="italic text-zinc-500">"<?= e($p['notes']) ?>"</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>

                    <div class="text-right flex-shrink-0">
                        <span class="font-mono font-bold text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 block">
                            <?= formatRupiah((int)$p['amount']) ?>
                        </span>
                        <?php if (!empty($p['receipt_image'])): ?>
                        <a href="<?= e($p['receipt_image']) ?>" target="_blank" class="text-[10px] text-teal-600 hover:underline inline-flex items-center gap-0.5 mt-0.5 font-mono">
                            <i data-lucide="image" class="w-3 h-3"></i>
                            <span>Bukti Struk</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 3: SPLIT BILL & PATUNGAN                                             -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'splitbill'" x-cloak class="space-y-6">
        
        <!-- Sub-section: Tanggungan Patungan Belum Dibayar -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 flex items-center gap-1.5">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-500"></i>
                        <span>Tagihan Patungan Yang Belum Dibayar (Tanggungan)</span>
                    </h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Tagihan bersama yang harus dibayar oleh <?= e($u['name']) ?> ke warga penjamin.</p>
                </div>
                <span class="font-mono font-bold text-xs px-2 py-0.5 rounded <?= count($unpaidBills) > 0 ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' ?>">
                    <?= count($unpaidBills) > 0 ? count($unpaidBills) . ' Belum Lunas' : 'Semua Lunas' ?>
                </span>
            </div>

            <?php if (empty($unpaidBills)): ?>
            <div class="p-6 text-center rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800">
                <i data-lucide="check-circle-2" class="w-7 h-7 text-emerald-500 mx-auto mb-1.5"></i>
                <p class="text-xs font-bold text-zinc-800 dark:text-zinc-200">Tidak Ada Tanggungan Belum Lunas</p>
                <p class="text-[11px] text-zinc-400 mt-0.5"><?= e($u['name']) ?> tidak memiliki hutang patungan yang tertunggak.</p>
            </div>
            <?php else: ?>
            <div class="rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 divide-y divide-zinc-100 dark:divide-zinc-800 overflow-hidden shadow-2xs">
                <?php foreach ($unpaidBills as $ub): ?>
                <div class="p-3.5 sm:p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h4 class="font-bold text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 truncate"><?= e($ub['title']) ?></h4>
                        <span class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400 block mt-0.5">
                            Ditalangi oleh: <strong class="text-zinc-700 dark:text-zinc-300"><?= e($ub['payer_name']) ?></strong> · <?= date('d M Y', strtotime($ub['date'])) ?>
                        </span>
                    </div>

                    <div class="text-right flex-shrink-0">
                        <span class="font-mono font-bold text-xs sm:text-sm text-rose-600 block">
                            <?= formatRupiah((int)$ub['my_share']) ?>
                        </span>
                        <span class="text-[10px] font-mono font-bold text-rose-500 block uppercase">BELUM BAYAR</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sub-section: Tagihan Yang Pernah Ditalangi oleh User -->
        <div class="space-y-3 pt-2">
            <div>
                <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 flex items-center gap-1.5">
                    <i data-lucide="hand-coins" class="w-4 h-4 text-indigo-500"></i>
                    <span>Tagihan Bersama Yang Pernah Ditalangi (Sebagai Pembayar)</span>
                </h3>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Pengeluaran kontrakan yang dibayar terlebih dahulu oleh <?= e($u['name']) ?>.</p>
            </div>

            <?php if (empty($expensesCovered)): ?>
            <div class="p-6 text-center rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800">
                <i data-lucide="receipt" class="w-7 h-7 text-zinc-300 mx-auto mb-1.5"></i>
                <p class="text-xs text-zinc-500">Belum pernah menalangi tagihan bersama.</p>
            </div>
            <?php else: ?>
            <div class="rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 divide-y divide-zinc-100 dark:divide-zinc-800 overflow-hidden shadow-2xs">
                <?php foreach ($expensesCovered as $ec): ?>
                <div class="p-3.5 sm:p-4 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h4 class="font-bold text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 truncate"><?= e($ec['title']) ?></h4>
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold <?= $ec['status'] === 'SETTLED' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' ?>">
                                <?= $ec['status'] === 'SETTLED' ? 'LUNAS' : 'SEBAGIAN BELUM' ?>
                            </span>
                        </div>
                        <span class="text-[11px] font-mono text-zinc-400 block mt-0.5">
                            <?= date('d M Y', strtotime($ec['date'])) ?> · Kategori: <?= e($ec['category']) ?>
                        </span>
                    </div>

                    <div class="text-right flex-shrink-0">
                        <span class="font-mono font-bold text-xs sm:text-sm text-indigo-700 dark:text-indigo-400 block">
                            <?= formatRupiah((int)$ec['amount']) ?>
                        </span>
                        <a href="/finance" class="text-[10px] text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-200 hover:underline font-mono">
                            Rincian Patungan &rarr;
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sub-section: Patungan Yang Sudah Lunas Dibayar -->
        <?php if (!empty($paidBills)): ?>
        <div class="space-y-3 pt-2">
            <div>
                <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 flex items-center gap-1.5">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-500"></i>
                    <span>Riwayat Patungan Yang Sudah Lunas Dibayar</span>
                </h3>
            </div>
            <div class="rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 divide-y divide-zinc-100 dark:divide-zinc-800 overflow-hidden shadow-2xs">
                <?php foreach (array_slice($paidBills, 0, 10) as $pb): ?>
                <div class="p-3 sm:p-3.5 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <span class="font-semibold text-zinc-800 dark:text-zinc-200 block truncate"><?= e($pb['title']) ?></span>
                        <span class="text-[10px] font-mono text-zinc-400">
                            Ditalangi <?= e($pb['payer_name']) ?> · <?= date('d M Y', strtotime($pb['date'])) ?>
                        </span>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <span class="font-mono font-bold text-emerald-700 dark:text-emerald-400 block">
                            <?= formatRupiah((int)$pb['my_share']) ?>
                        </span>
                        <span class="text-[9px] font-mono text-emerald-600 uppercase font-semibold">Lunas</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- TAB 4: GILIRAN BELANJA AKTIF & JADWAL PIKET KEBERSIHAN                    -->
    <!-- ========================================================================= -->
    <div x-show="activeTab === 'duties'" x-cloak class="space-y-6">
        
        <!-- Giliran Belanja Kebutuhan Komunal Saat Ini -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 flex items-center gap-1.5">
                        <i data-lucide="shopping-cart" class="w-4 h-4 text-amber-500"></i>
                        <span>Giliran Belanja Sekarang / Terdekat</span>
                    </h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Barang kebutuhan komunal yang saat ini sedang menjadi giliran <?= e($u['name']) ?>.</p>
                </div>
                <a href="/needs" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300 hover:underline">
                    Lihat Papan Kebutuhan &rarr;
                </a>
            </div>

            <?php if (empty($activeDuties)): ?>
            <div class="p-6 text-center rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800">
                <i data-lucide="coffee" class="w-7 h-7 text-zinc-300 mx-auto mb-1.5"></i>
                <p class="text-xs font-bold text-zinc-700 dark:text-zinc-300">Tidak Ada Giliran Belanja Aktif</p>
                <p class="text-[11px] text-zinc-400 mt-0.5"><?= e($u['name']) ?> sedang tidak memiliki tugas membeli barang kebutuhan bersama saat ini.</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($activeDuties as $ad): ?>
                <div class="p-4 rounded-xl bg-white dark:bg-zinc-900 border-2 border-amber-400 dark:border-amber-600/70 shadow-xs flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-sm flex-shrink-0"
                             style="background-color: <?= e($ad['color'] ?: '#0284c7') ?>15; color: <?= e($ad['color'] ?: '#0284c7') ?>;">
                            <i data-lucide="<?= e($ad['icon'] ?: 'package') ?>" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 truncate"><?= e($ad['name']) ?></h4>
                            <span class="text-[10px] font-mono font-bold px-1.5 py-0.2 rounded uppercase <?= $ad['status'] === 'EMPTY' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800/60' : ($ad['status'] === 'LOW' ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/60' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/60') ?>">
                                <?= $ad['status'] ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($phoneWa) && !$isMe): ?>
                    <a href="<?= e(wa_duty_link($phoneWa, $u['name'], $ad['name'])) ?>" target="_blank"
                       class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-semibold flex items-center gap-1 flex-shrink-0">
                        <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                        <span>Ingatkan WA</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Tugas Piket & Kebersihan Rumah -->
        <div class="space-y-3 pt-2">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-sm text-zinc-900 dark:text-zinc-100 flex items-center gap-1.5">
                        <i data-lucide="sparkles" class="w-4 h-4 text-teal-500"></i>
                        <span>Jadwal Piket Kebersihan Rumah</span>
                    </h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Roster kebersihan rutin yang ditugaskan kepada <?= e($u['name']) ?>.</p>
                </div>
                <a href="/chores" class="text-xs font-semibold text-zinc-700 dark:text-zinc-300 hover:underline">
                    Roster Piket &rarr;
                </a>
            </div>

            <?php if (empty($chores)): ?>
            <div class="p-6 text-center rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800">
                <i data-lucide="sparkles" class="w-7 h-7 text-zinc-300 mx-auto mb-1.5"></i>
                <p class="text-xs text-zinc-500">Tidak ada jadwal piket yang terdaftar khusus untuk penghuni ini.</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <?php foreach ($chores as $c): ?>
                <div class="p-3.5 rounded-xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-teal-50 text-teal-700 dark:bg-teal-950/50 dark:text-teal-300 border border-teal-200 dark:border-teal-800">
                                <?= e($c['day_name']) ?>
                            </span>
                            <span class="text-[10px] font-mono text-zinc-400">
                                <?= $c['frequency'] === 'daily' ? 'Harian' : 'Mingguan' ?>
                            </span>
                        </div>
                        <h4 class="font-bold text-sm text-zinc-900 dark:text-zinc-100"><?= e($c['title']) ?></h4>
                        <span class="text-[11px] font-mono text-zinc-400 block mt-0.5">Area: <?= e($c['area'] ?: 'Umum') ?></span>
                    </div>

                    <div class="mt-3 pt-2 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between text-xs">
                        <span class="text-zinc-400 font-mono text-[11px]">Denda: <?= formatRupiah((int)$c['fine_amount']) ?></span>
                        <span class="font-mono font-bold text-[10px] <?= $c['status'] === 'COMPLETED' ? 'text-emerald-600' : 'text-amber-600' ?>">
                            <?= $c['status'] === 'COMPLETED' ? 'SELESAI' : 'PENDING' ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- QRIS Preview Modal -->
    <?php if (!empty($u['has_qris'])): ?>
    <div x-show="qrisModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
        <div @click.away="qrisModal = false" class="w-full max-w-sm bg-white dark:bg-zinc-900 rounded-2xl p-6 shadow-2xl border border-zinc-200 dark:border-zinc-800 text-center space-y-4">
            <div class="flex items-center justify-between">
                <h4 class="font-bold text-base text-zinc-900 dark:text-zinc-100">QRIS Pembayaran</h4>
                <button type="button" @click="qrisModal = false" class="text-zinc-400 hover:text-zinc-700 text-xs font-bold">✕</button>
            </div>
            <p class="text-xs text-zinc-500">Scan QRIS ini untuk transfer patungan / reimburs ke <?= e($u['name']) ?>.</p>
            
            <?php if (!empty($u['qris_image'])): ?>
            <img src="<?= e($u['qris_image']) ?>" alt="QRIS <?= e($u['name']) ?>" class="w-56 h-56 mx-auto object-contain rounded-xl border border-zinc-200 dark:border-zinc-700 p-2 bg-white">
            <?php elseif (!empty($u['qris_payload'])): ?>
            <div class="p-3 bg-zinc-50 dark:bg-zinc-800 rounded-xl text-left">
                <span class="text-[10px] font-mono text-zinc-400 block mb-1">Payload String QRIS:</span>
                <p class="text-[11px] font-mono text-zinc-800 dark:text-zinc-200 break-all select-all"><?= e($u['qris_payload']) ?></p>
            </div>
            <?php endif; ?>

            <button type="button" @click="qrisModal = false" class="w-full py-2 rounded-xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 text-xs font-semibold">
                Tutup
            </button>
        </div>
    </div>
    <?php endif; ?>

</div>
