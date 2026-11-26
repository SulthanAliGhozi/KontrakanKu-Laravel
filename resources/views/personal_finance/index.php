<?php
/**
 * KontrakanKu - Manajemen Keuangan Pribadi (Personal Finance & Expense Tracker)
 * View: app/Views/personal_finance/index.php
 */
declare(strict_types=1);

$indonesianDays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$indonesianMonths = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];

$monthParts = explode('-', $selectedMonth);
$currentYear = $monthParts[0] ?? date('Y');
$currentMonthNum = $monthParts[1] ?? date('m');
$monthLabel = ($indonesianMonths[$currentMonthNum] ?? '') . ' ' . $currentYear;
?>

<div x-data="{
    // Modal states
    addModal: false,
    editModal: false,
    deleteModal: false,
    receiptModal: false,
    breakdownTab: 'expense', // 'expense' | 'income' | 'wallet'

    // Add Form State
    modalType: 'EXPENSE',
    amountInput: '',
    categoryInput: '',
    walletInput: 'Tunai / Cash',
    dateInput: '<?= date('Y-m-d') ?>',
    descriptionInput: '',
    notesInput: '',

    // Edit Form State
    editTx: {
        uid: '',
        type: 'EXPENSE',
        amount: 0,
        amountFormatted: '',
        category: '',
        wallet: '',
        transaction_date: '',
        description: '',
        notes: '',
        receipt_image: null
    },

    // Delete State
    deleteTx: {
        uid: '',
        description: '',
        amount: 0,
        type: 'EXPENSE',
        date: ''
    },

    // Receipt View State
    activeReceiptUrl: '',
    activeReceiptTitle: '',

    // Helpers
    formatRupiahLive(num) {
        if (!num) return 'Rp 0';
        let str = num.toString().replace(/[^0-9]/g, '');
        if (!str) return 'Rp 0';
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(parseInt(str, 10));
    },

    openAdd(type) {
        this.modalType = type;
        this.amountInput = '';
        this.descriptionInput = '';
        this.notesInput = '';
        this.walletInput = 'Tunai / Cash';
        this.dateInput = '<?= date('Y-m-d') ?>';
        this.categoryInput = (type === 'INCOME') ? 'Gaji & Honor' : 'Makanan & Minuman';
        this.addModal = true;
        this.$nextTick(() => {
            if (window.lucide) window.lucide.createIcons();
            const input = document.getElementById('add-amount-input');
            if (input) input.focus();
        });
    },

    openEdit(tx) {
        this.editTx = {
            uid: tx.uid,
            type: tx.type,
            amount: tx.amount,
            amountFormatted: this.formatRupiahLive(tx.amount),
            category: tx.category,
            wallet: tx.wallet,
            transaction_date: tx.transaction_date,
            description: tx.description,
            notes: tx.notes || '',
            receipt_image: tx.receipt_image || null
        };
        this.editModal = true;
        this.$nextTick(() => {
            if (window.lucide) window.lucide.createIcons();
        });
    },

    openDelete(tx) {
        this.deleteTx = {
            uid: tx.uid,
            description: tx.description,
            amount: tx.amount,
            type: tx.type,
            date: tx.transaction_date
        };
        this.deleteModal = true;
        this.$nextTick(() => {
            if (window.lucide) window.lucide.createIcons();
        });
    },

    openReceipt(url, title) {
        this.activeReceiptUrl = url;
        this.activeReceiptTitle = title;
        this.receiptModal = true;
        this.$nextTick(() => {
            if (window.lucide) window.lucide.createIcons();
        });
    }
}" class="space-y-6 pb-12">

    <!-- Top Action Bar & Month Selector -->
    <div data-aos="fade-up" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-zinc-900 p-4 sm:p-5 rounded-2xl border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-400">
                    <i data-lucide="piggy-bank" class="w-4 h-4"></i>
                </span>
                <h1 class="text-base sm:text-lg font-bold text-zinc-900 dark:text-white">Keuangan Pribadi Saya</h1>
            </div>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">
                Catat pengeluaran harian dan pemasukan pribadi secara mandiri tanpa tercampur dengan kas kontrakan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Month Selector Dropdown Form -->
            <form action="/personal-finance" method="GET" class="inline-flex items-center">
                <?php if (!empty($selectedType)): ?>
                    <input type="hidden" name="type" value="<?= e($selectedType) ?>">
                <?php endif; ?>
                <?php if (!empty($selectedCategory)): ?>
                    <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
                <?php endif; ?>
                <?php if (!empty($selectedWallet)): ?>
                    <input type="hidden" name="wallet" value="<?= e($selectedWallet) ?>">
                <?php endif; ?>
                <?php if (!empty($searchQuery)): ?>
                    <input type="hidden" name="search" value="<?= e($searchQuery) ?>">
                <?php endif; ?>

                <div class="relative">
                    <select name="month" onchange="this.form.submit()" class="pl-8 pr-8 py-2 text-xs font-semibold rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200/70 dark:hover:bg-zinc-700/60 text-zinc-800 dark:text-zinc-200 border-0 focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-400 cursor-pointer appearance-none transition-colors">
                        <?php foreach ($availableMonths as $m): ?>
                            <?php 
                                $p = explode('-', $m);
                                $label = ($indonesianMonths[$p[1]] ?? $p[1]) . ' ' . $p[0];
                            ?>
                            <option value="<?= e($m) ?>" <?= $m === $selectedMonth ? 'selected' : '' ?>>
                                <?= e($label) ?> <?= $m === date('Y-m') ? '(Bulan Ini)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-zinc-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <i data-lucide="chevron-down" class="w-3 h-3 text-zinc-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>
            </form>

            <!-- Export CSV Button -->
            <a href="/personal-finance/export?month=<?= urlencode($selectedMonth) ?>&type=<?= urlencode($selectedType) ?>&category=<?= urlencode($selectedCategory) ?>&wallet=<?= urlencode($selectedWallet) ?>&search=<?= urlencode($searchQuery) ?>" 
               title="Download CSV Laporan Keuangan Pribadi"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/70 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-2xs">
                <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-500 dark:text-zinc-400"></i>
                <span class="hidden sm:inline">Export CSV</span>
            </a>

            <!-- Action Buttons: Income (+) & Expense (-) -->
            <button type="button" @click="openAdd('INCOME')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs transition-colors shadow-xs">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Pemasukan</span>
            </button>

            <button type="button" @click="openAdd('EXPENSE')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition-colors shadow-xs">
                <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                <span>Pengeluaran</span>
            </button>
        </div>
    </div>

    <!-- Summary Cards Grid (4 Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Pemasukan -->
        <div data-aos="fade-up" data-aos-delay="60" class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs relative overflow-hidden group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Pemasukan</span>
                <span class="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400">
                    <i data-lucide="arrow-down-left" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono tracking-tight">
                <?= formatRupiah($summary['total_income']) ?>
            </div>
            <div class="mt-2 text-[11px] text-zinc-400 dark:text-zinc-500 flex items-center gap-1 font-mono">
                <i data-lucide="calendar" class="w-3 h-3"></i>
                <span>Periode <?= e($monthLabel) ?></span>
            </div>
        </div>

        <!-- Card 2: Total Pengeluaran -->
        <div data-aos="fade-up" data-aos-delay="120" class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs relative overflow-hidden group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Pengeluaran</span>
                <span class="p-2 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400">
                    <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="text-xl sm:text-2xl font-black text-rose-600 dark:text-rose-400 font-mono tracking-tight">
                <?= formatRupiah($summary['total_expense']) ?>
            </div>
            <div class="mt-2 text-[11px] text-zinc-400 dark:text-zinc-500 flex items-center gap-1 font-mono">
                <i data-lucide="receipt" class="w-3 h-3"></i>
                <span><?= count($transactions) ?> catatan di bulan ini</span>
            </div>
        </div>

        <!-- Card 3: Sisa Saldo / Arus Kas Bersih -->
        <div data-aos="fade-up" data-aos-delay="180" class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs relative overflow-hidden group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Arus Kas Bersih</span>
                <span class="p-2 rounded-xl <?= $summary['net_balance'] >= 0 ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400' : 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400' ?>">
                    <i data-lucide="scale" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="text-xl sm:text-2xl font-black font-mono tracking-tight <?= $summary['net_balance'] >= 0 ? 'text-zinc-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' ?>">
                <?= ($summary['net_balance'] > 0 ? '+' : '') . formatRupiah($summary['net_balance']) ?>
            </div>
            <div class="mt-2 text-[11px] font-mono flex items-center gap-1.5 <?= $summary['net_balance'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500 dark:text-rose-400' ?>">
                <span class="inline-block w-1.5 h-1.5 rounded-full <?= $summary['net_balance'] >= 0 ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                <span><?= $summary['net_balance'] >= 0 ? 'Surplus (Pemasukan > Pengeluaran)' : 'Defisit (Pengeluaran > Pemasukan)' ?></span>
            </div>
        </div>

        <!-- Card 4: Rata-rata Harian -->
        <div data-aos="fade-up" data-aos-delay="240" class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs relative overflow-hidden group">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Rata-rata Pengeluaran</span>
                <span class="p-2 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400">
                    <i data-lucide="trending-down" class="w-4 h-4"></i>
                </span>
            </div>
            <div class="text-xl sm:text-2xl font-black text-zinc-900 dark:text-white font-mono tracking-tight">
                <?= formatRupiah($summary['daily_average_expense']) ?>
                <span class="text-xs font-normal text-zinc-400 dark:text-zinc-500">/hari</span>
            </div>
            <div class="mt-2 text-[11px] text-zinc-400 dark:text-zinc-500 flex items-center gap-1 font-mono">
                <i data-lucide="clock" class="w-3 h-3"></i>
                <span>Dihitung selama <?= (int)$summary['days_considered'] ?> hari</span>
            </div>
        </div>
    </div>

    <!-- Visual Breakdown Section (Category & Wallet Progress) -->
    <div data-aos="fade-up" data-aos-delay="100" class="bg-white dark:bg-zinc-900 rounded-2xl border border-zinc-200/80 dark:border-zinc-800 p-5 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-zinc-100 dark:border-zinc-800">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="pie-chart" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                    <span>Analisis Alokasi Dana Bulan Ini</span>
                </h3>
                <p class="text-[11px] text-zinc-500 dark:text-zinc-400 mt-0.5">Pantau persentase pos pengeluaran dan distribusi dompet pembayaran Anda.</p>
            </div>

            <!-- Segmented Control Tabs for Breakdown -->
            <div class="flex items-center p-1 rounded-xl bg-zinc-100 dark:bg-zinc-800 border border-zinc-200/60 dark:border-zinc-700/60 w-fit text-xs">
                <button type="button" @click="breakdownTab = 'expense'"
                        :class="breakdownTab === 'expense' ? 'bg-white dark:bg-zinc-900 text-zinc-900 dark:text-white shadow-2xs font-semibold' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white'"
                        class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <span>Pengeluaran (<?= count($expenseCategoryBreakdown) ?>)</span>
                </button>
                <button type="button" @click="breakdownTab = 'income'"
                        :class="breakdownTab === 'income' ? 'bg-white dark:bg-zinc-900 text-zinc-900 dark:text-white shadow-2xs font-semibold' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white'"
                        class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Pemasukan (<?= count($incomeCategoryBreakdown) ?>)</span>
                </button>
                <button type="button" @click="breakdownTab = 'wallet'"
                        :class="breakdownTab === 'wallet' ? 'bg-white dark:bg-zinc-900 text-zinc-900 dark:text-white shadow-2xs font-semibold' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white'"
                        class="px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    <span>Dompet & Rekening (<?= count($walletBreakdown) ?>)</span>
                </button>
            </div>
        </div>

        <!-- 1. Expense Category Breakdown -->
        <div x-show="breakdownTab === 'expense'" class="pt-4">
            <?php if (empty($expenseCategoryBreakdown)): ?>
                <div class="py-8 text-center text-zinc-400 dark:text-zinc-500 text-xs">
                    <i data-lucide="inbox" class="w-6 h-6 mx-auto mb-2 opacity-60"></i>
                    Belum ada data pengeluaran yang tercatat pada bulan <?= e($monthLabel) ?>.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3.5">
                    <?php 
                        $palette = ['bg-rose-500', 'bg-amber-500', 'bg-blue-500', 'bg-violet-500', 'bg-emerald-500', 'bg-cyan-500', 'bg-pink-500', 'bg-zinc-500'];
                        $idx = 0;
                        foreach ($expenseCategoryBreakdown as $cat): 
                            $barColor = $palette[$idx % count($palette)];
                            $idx++;
                    ?>
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-zinc-800 dark:text-zinc-200 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full <?= $barColor ?>"></span>
                                    <span><?= e($cat['category']) ?></span>
                                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 font-mono">(<?= (int)$cat['count'] ?>x)</span>
                                </span>
                                <div class="font-mono text-right">
                                    <span class="font-bold text-zinc-900 dark:text-white"><?= formatRupiah($cat['total_amount']) ?></span>
                                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 ml-1">(<?= number_format($cat['percentage'], 1) ?>%)</span>
                                </div>
                            </div>
                            <div class="w-full bg-zinc-100 dark:bg-zinc-800 rounded-full h-2 overflow-hidden">
                                <div class="<?= $barColor ?> h-2 rounded-full transition-all duration-500" style="width: <?= min(100, max(2, $cat['percentage'])) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. Income Category Breakdown -->
        <div x-show="breakdownTab === 'income'" class="pt-4" x-cloak>
            <?php if (empty($incomeCategoryBreakdown)): ?>
                <div class="py-8 text-center text-zinc-400 dark:text-zinc-500 text-xs">
                    <i data-lucide="inbox" class="w-6 h-6 mx-auto mb-2 opacity-60"></i>
                    Belum ada data pemasukan yang tercatat pada bulan <?= e($monthLabel) ?>.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3.5">
                    <?php 
                        $paletteInc = ['bg-emerald-500', 'bg-teal-500', 'bg-cyan-500', 'bg-blue-500', 'bg-indigo-500', 'bg-violet-500'];
                        $idx = 0;
                        foreach ($incomeCategoryBreakdown as $cat): 
                            $barColor = $paletteInc[$idx % count($paletteInc)];
                            $idx++;
                    ?>
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-zinc-800 dark:text-zinc-200 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full <?= $barColor ?>"></span>
                                    <span><?= e($cat['category']) ?></span>
                                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 font-mono">(<?= (int)$cat['count'] ?>x)</span>
                                </span>
                                <div class="font-mono text-right">
                                    <span class="font-bold text-zinc-900 dark:text-white"><?= formatRupiah($cat['total_amount']) ?></span>
                                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 ml-1">(<?= number_format($cat['percentage'], 1) ?>%)</span>
                                </div>
                            </div>
                            <div class="w-full bg-zinc-100 dark:bg-zinc-800 rounded-full h-2 overflow-hidden">
                                <div class="<?= $barColor ?> h-2 rounded-full transition-all duration-500" style="width: <?= min(100, max(2, $cat['percentage'])) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 3. Wallet Breakdown -->
        <div x-show="breakdownTab === 'wallet'" class="pt-4" x-cloak>
            <?php if (empty($walletBreakdown)): ?>
                <div class="py-8 text-center text-zinc-400 dark:text-zinc-500 text-xs">
                    <i data-lucide="inbox" class="w-6 h-6 mx-auto mb-2 opacity-60"></i>
                    Belum ada data transaksi dompet di bulan <?= e($monthLabel) ?>.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <?php foreach ($walletBreakdown as $wb): ?>
                        <div class="p-3.5 rounded-xl bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/60 dark:border-zinc-700/60 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-zinc-900 dark:text-white flex items-center gap-1.5">
                                    <i data-lucide="wallet" class="w-3.5 h-3.5 text-zinc-500"></i>
                                    <span><?= e($wb['wallet']) ?></span>
                                </span>
                                <span class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500"><?= (int)$wb['count'] ?> Transaksi</span>
                            </div>
                            <div class="text-[11px] font-mono space-y-0.5 pt-1 border-t border-zinc-200/50 dark:border-zinc-700/50">
                                <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                                    <span>Masuk:</span>
                                    <span>+<?= formatRupiah($wb['total_income']) ?></span>
                                </div>
                                <div class="flex justify-between text-rose-600 dark:text-rose-400">
                                    <span>Keluar:</span>
                                    <span>-<?= formatRupiah($wb['total_expense']) ?></span>
                                </div>
                                <div class="flex justify-between font-bold pt-1 border-t border-dashed border-zinc-200 dark:border-zinc-700 text-zinc-800 dark:text-zinc-200">
                                    <span>Net:</span>
                                    <span class="<?= $wb['net'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' ?>">
                                        <?= ($wb['net'] > 0 ? '+' : '') . formatRupiah($wb['net']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Bar (Search, Type, Wallet, Category) -->
    <div data-aos="fade-up" data-aos-delay="80" class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-xs">
        <form action="/personal-finance" method="GET" class="space-y-3">
            <input type="hidden" name="month" value="<?= e($selectedMonth) ?>">

            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
                <!-- Type Filter Chips -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0 scrollbar-none">
                    <a href="/personal-finance?month=<?= urlencode($selectedMonth) ?>&wallet=<?= urlencode($selectedWallet) ?>&category=<?= urlencode($selectedCategory) ?>&search=<?= urlencode($searchQuery) ?>" 
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap <?= empty($selectedType) ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 hover:bg-zinc-200/70 dark:hover:bg-zinc-700' ?>">
                        Semua Jenis
                    </a>
                    <a href="/personal-finance?month=<?= urlencode($selectedMonth) ?>&type=EXPENSE&wallet=<?= urlencode($selectedWallet) ?>&category=<?= urlencode($selectedCategory) ?>&search=<?= urlencode($searchQuery) ?>" 
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap <?= $selectedType === 'EXPENSE' ? 'bg-rose-600 text-white' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 hover:bg-zinc-200/70 dark:hover:bg-zinc-700' ?>">
                        Pengeluaran
                    </a>
                    <a href="/personal-finance?month=<?= urlencode($selectedMonth) ?>&type=INCOME&wallet=<?= urlencode($selectedWallet) ?>&category=<?= urlencode($selectedCategory) ?>&search=<?= urlencode($searchQuery) ?>" 
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all whitespace-nowrap <?= $selectedType === 'INCOME' ? 'bg-emerald-600 text-white' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 hover:bg-zinc-200/70 dark:hover:bg-zinc-700' ?>">
                        Pemasukan
                    </a>
                </div>

                <!-- Wallet, Category, Search controls -->
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Wallet Filter -->
                    <select name="wallet" onchange="this.form.submit()" class="px-3 py-1.5 text-xs rounded-xl bg-zinc-100 dark:bg-zinc-800 border-0 text-zinc-800 dark:text-zinc-200 focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-400">
                        <option value="">Semua Dompet</option>
                        <?php foreach ($wallets as $w): ?>
                            <option value="<?= e($w) ?>" <?= $selectedWallet === $w ? 'selected' : '' ?>><?= e($w) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Category Filter -->
                    <select name="category" onchange="this.form.submit()" class="px-3 py-1.5 text-xs rounded-xl bg-zinc-100 dark:bg-zinc-800 border-0 text-zinc-800 dark:text-zinc-200 focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-400">
                        <option value="">Semua Kategori</option>
                        <optgroup label="Pengeluaran">
                            <?php foreach ($categoriesExpense as $ce): ?>
                                <option value="<?= e($ce) ?>" <?= $selectedCategory === $ce ? 'selected' : '' ?>><?= e($ce) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Pemasukan">
                            <?php foreach ($categoriesIncome as $ci): ?>
                                <option value="<?= e($ci) ?>" <?= $selectedCategory === $ci ? 'selected' : '' ?>><?= e($ci) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>

                    <!-- Search Input -->
                    <div class="relative flex-1 sm:w-48">
                        <input type="text" name="search" value="<?= e($searchQuery) ?>" placeholder="Cari transaksi..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-zinc-100 dark:bg-zinc-800 border-0 text-zinc-800 dark:text-zinc-200 placeholder-zinc-400 focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-400">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-zinc-400 absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                    </div>

                    <?php if (!empty($selectedType) || !empty($selectedCategory) || !empty($selectedWallet) || !empty($searchQuery)): ?>
                        <a href="/personal-finance?month=<?= urlencode($selectedMonth) ?>" title="Reset Filter" class="p-1.5 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-500 hover:text-zinc-900 dark:hover:text-white transition-colors">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Transaction List (Responsive Table & Card View) -->
    <div data-aos="fade-up" data-aos-delay="120" class="bg-white dark:bg-zinc-900 rounded-2xl border border-zinc-200/80 dark:border-zinc-800 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-zinc-100 dark:border-zinc-800 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="list-ordered" class="w-4 h-4 text-zinc-500 dark:text-zinc-400"></i>
                <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-900 dark:text-white">Daftar Transaksi</h3>
                <span class="px-2 py-0.5 rounded-full bg-zinc-100 dark:bg-zinc-800 text-[10px] font-mono text-zinc-600 dark:text-zinc-400">
                    <?= count($transactions) ?> data
                </span>
            </div>

            <?php if (!empty($transactions)): ?>
                <span class="text-[11px] font-mono text-zinc-400 dark:text-zinc-500">
                    Periode <?= e($monthLabel) ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if (empty($transactions)): ?>
            <!-- Empty State -->
            <div class="py-16 px-4 text-center">
                <div class="w-14 h-14 rounded-2xl bg-zinc-100 dark:bg-zinc-800/80 text-zinc-400 dark:text-zinc-500 flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="wallet-cards" class="w-7 h-7"></i>
                </div>
                <h4 class="text-sm font-bold text-zinc-900 dark:text-white">Belum Ada Transaksi Tercatat</h4>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 max-w-sm mx-auto">
                    <?php if (!empty($searchQuery) || !empty($selectedCategory) || !empty($selectedWallet) || !empty($selectedType)): ?>
                        Tidak ada transaksi yang cocok dengan filter yang dipilih. Coba reset filter atau pilih bulan lainnya.
                    <?php else: ?>
                        Mulai kelola keuangan pribadi Anda dengan mencatat pengeluaran atau pemasukan pertama di bulan <?= e($monthLabel) ?>.
                    <?php endif; ?>
                </p>
                <div class="mt-5 flex items-center justify-center gap-2.5">
                    <?php if (!empty($searchQuery) || !empty($selectedCategory) || !empty($selectedWallet) || !empty($selectedType)): ?>
                        <a href="/personal-finance?month=<?= urlencode($selectedMonth) ?>" class="px-3.5 py-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors">
                            Reset Filter
                        </a>
                    <?php endif; ?>
                    <button type="button" @click="openAdd('EXPENSE')" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-xs">
                        <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                        <span>Catat Pengeluaran</span>
                    </button>
                    <button type="button" @click="openAdd('INCOME')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-xs">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Catat Pemasukan</span>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <!-- Desktop Table View -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-zinc-50/70 dark:bg-zinc-800/40 text-zinc-500 dark:text-zinc-400 font-mono text-[11px] uppercase tracking-wider border-b border-zinc-100 dark:border-zinc-800">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Deskripsi / Keperluan</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4">Dompet / Rekening</th>
                            <th class="py-3 px-4 text-right">Nominal</th>
                            <th class="py-3 px-4 text-center">Struk</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        <?php foreach ($transactions as $tx): ?>
                            <?php 
                                $isIncome = ($tx['type'] === 'INCOME');
                                $dateObj = new DateTime($tx['transaction_date']);
                                $dayName = $indonesianDays[(int)$dateObj->format('w')];
                                $formattedDate = $dayName . ', ' . $dateObj->format('d/m/Y');
                                $jsTx = htmlspecialchars(json_encode($tx), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr class="hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition-colors group">
                                <td class="py-3.5 px-4 font-mono text-zinc-600 dark:text-zinc-400 whitespace-nowrap">
                                    <span class="block text-zinc-900 dark:text-zinc-200 font-medium"><?= e($formattedDate) ?></span>
                                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500"><?= date('H:i', strtotime($tx['created_at'])) ?> WIB</span>
                                </td>
                                <td class="py-3.5 px-4 max-w-xs">
                                    <span class="font-bold text-zinc-900 dark:text-white block truncate"><?= e($tx['description']) ?></span>
                                    <?php if (!empty($tx['notes'])): ?>
                                        <span class="text-[11px] text-zinc-500 dark:text-zinc-400 block line-clamp-1 italic"><?= e($tx['notes']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold <?= $isIncome ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' ?>">
                                        <?= e($tx['category']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-zinc-700 dark:text-zinc-300 font-medium">
                                        <i data-lucide="<?= str_contains(strtolower($tx['wallet']), 'tunai') ? 'banknote' : 'credit-card' ?>" class="w-3.5 h-3.5 text-zinc-400"></i>
                                        <span><?= e($tx['wallet']) ?></span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap font-mono font-bold text-sm">
                                    <span class="<?= $isIncome ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' ?>">
                                        <?= ($isIncome ? '+' : '-') . formatRupiah($tx['amount']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <?php if (!empty($tx['receipt_image'])): ?>
                                        <button type="button" @click='openReceipt(<?= json_encode($tx["receipt_image"]) ?>, <?= json_encode($tx["description"]) ?>)' class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 text-blue-700 dark:text-blue-400 text-[11px] font-semibold transition-colors" title="Lihat Bukti Foto">
                                            <i data-lucide="image" class="w-3 h-3"></i>
                                            <span>Foto</span>
                                        </button>
                                    <?php else: ?>
                                        <span class="text-zinc-300 dark:text-zinc-600 text-[11px]">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button" @click='openEdit(<?= $jsTx ?>)' class="p-1.5 rounded-lg hover:bg-zinc-200/80 dark:hover:bg-zinc-700 text-zinc-500 hover:text-zinc-900 dark:hover:text-white transition-colors" title="Edit Transaksi">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </button>
                                        <button type="button" @click='openDelete(<?= $jsTx ?>)' class="p-1.5 rounded-lg hover:bg-rose-100 dark:hover:bg-rose-950/60 text-zinc-400 hover:text-rose-600 dark:hover:text-rose-400 transition-colors" title="Hapus Transaksi">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="block md:hidden divide-y divide-zinc-100 dark:divide-zinc-800">
                <?php foreach ($transactions as $tx): ?>
                    <?php 
                        $isIncome = ($tx['type'] === 'INCOME');
                        $dateObj = new DateTime($tx['transaction_date']);
                        $dayName = $indonesianDays[(int)$dateObj->format('w')];
                        $formattedDate = $dayName . ', ' . $dateObj->format('d/m/Y');
                        $jsTx = htmlspecialchars(json_encode($tx), ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="font-bold text-xs text-zinc-900 dark:text-white block truncate"><?= e($tx['description']) ?></span>
                                <span class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500 block"><?= e($formattedDate) ?></span>
                            </div>
                            <div class="font-mono font-bold text-xs sm:text-sm text-right flex-shrink-0 <?= $isIncome ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' ?>">
                                <?= ($isIncome ? '+' : '-') . formatRupiah($tx['amount']) ?>
                            </div>
                        </div>

                        <?php if (!empty($tx['notes'])): ?>
                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400 italic line-clamp-2"><?= e($tx['notes']) ?></p>
                        <?php endif; ?>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-zinc-50 dark:border-zinc-800/80">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-semibold <?= $isIncome ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' ?>">
                                    <?= e($tx['category']) ?>
                                </span>
                                <span class="inline-flex items-center gap-1 text-[10px] font-medium text-zinc-600 dark:text-zinc-400">
                                    <i data-lucide="wallet" class="w-3 h-3 text-zinc-400"></i>
                                    <span><?= e($tx['wallet']) ?></span>
                                </span>
                                <?php if (!empty($tx['receipt_image'])): ?>
                                    <button type="button" @click='openReceipt(<?= json_encode($tx["receipt_image"]) ?>, <?= json_encode($tx["description"]) ?>)' class="inline-flex items-center gap-1 text-[10px] font-semibold text-blue-600 dark:text-blue-400">
                                        <i data-lucide="image" class="w-3 h-3"></i>
                                        <span>Struk</span>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="flex items-center gap-1">
                                <button type="button" @click='openEdit(<?= $jsTx ?>)' class="p-1 rounded-md text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button" @click='openDelete(<?= $jsTx ?>)' class="p-1 rounded-md text-zinc-400 hover:text-rose-600 dark:hover:text-rose-400">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: TAMBAH TRANSAKSI (PEMASUKAN / PENGELUARAN) -->
    <!-- ========================================================================= -->
    <div x-show="addModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-add-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-xs transition-opacity" @click="addModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-xl overflow-hidden p-6 space-y-5" @click.stop>
                <!-- Modal Header -->
                <div class="flex items-center justify-between pb-3 border-b border-zinc-100 dark:border-zinc-800">
                    <div class="flex items-center gap-2">
                        <span class="p-2 rounded-xl" :class="modalType === 'INCOME' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-400' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/80 dark:text-rose-400'">
                            <i data-lucide="wallet-cards" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h3 id="modal-add-title" class="text-sm font-bold text-zinc-900 dark:text-white" x-text="modalType === 'INCOME' ? 'Catat Pemasukan Baru' : 'Catat Pengeluaran Baru'"></h3>
                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Tersimpan khusus untuk akun pribadi Anda.</p>
                        </div>
                    </div>
                    <button type="button" @click="addModal = false" class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form action="/personal-finance/store" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <?= csrf_field() ?>
                    <!-- Type Selector Switch -->
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-zinc-100 dark:bg-zinc-800">
                        <button type="button" @click="modalType = 'EXPENSE'; categoryInput = 'Makanan & Minuman'"
                                :class="modalType === 'EXPENSE' ? 'bg-rose-600 text-white font-bold shadow-xs' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white'"
                                class="py-2 text-xs rounded-lg transition-all flex items-center justify-center gap-1.5">
                            <i data-lucide="minus-circle" class="w-3.5 h-3.5"></i>
                            <span>Pengeluaran</span>
                        </button>
                        <button type="button" @click="modalType = 'INCOME'; categoryInput = 'Gaji & Honor'"
                                :class="modalType === 'INCOME' ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white'"
                                class="py-2 text-xs rounded-lg transition-all flex items-center justify-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                            <span>Pemasukan</span>
                        </button>
                    </div>
                    <input type="hidden" name="type" :value="modalType">

                    <!-- Nominal Amount with Live Rupiah Format Preview -->
                    <div>
                        <label for="add-amount-input" class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                            Nominal (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-zinc-400">Rp</span>
                            <input type="text" id="add-amount-input" name="amount" x-model="amountInput"
                                   @input="amountInput = amountInput.replace(/[^0-9]/g, '')"
                                   placeholder="Contoh: 50000" required
                                   class="w-full pl-10 pr-4 py-2.5 text-sm font-mono font-bold rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                        </div>
                        <p class="text-[11px] font-mono mt-1 text-zinc-500 dark:text-zinc-400" x-text="'Pratinjau: ' + formatRupiahLive(amountInput)"></p>
                    </div>

                    <!-- Category & Wallet Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Category Selector -->
                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Kategori <span class="text-rose-500">*</span>
                            </label>
                            <select name="category" x-model="categoryInput" required
                                    class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                                <template x-if="modalType === 'EXPENSE'">
                                    <optgroup label="Pengeluaran">
                                        <?php foreach ($categoriesExpense as $ce): ?>
                                            <option value="<?= e($ce) ?>"><?= e($ce) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                </template>
                                <template x-if="modalType === 'INCOME'">
                                    <optgroup label="Pemasukan">
                                        <?php foreach ($categoriesIncome as $ci): ?>
                                            <option value="<?= e($ci) ?>"><?= e($ci) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                </template>
                            </select>
                        </div>

                        <!-- Wallet Selector -->
                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Dompet / Rekening <span class="text-rose-500">*</span>
                            </label>
                            <select name="wallet" x-model="walletInput" required
                                    class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                                <?php foreach ($wallets as $w): ?>
                                    <option value="<?= e($w) ?>"><?= e($w) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Date & Description Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <!-- Transaction Date -->
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Tanggal <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="transaction_date" x-model="dateInput" required
                                   class="w-full px-3 py-2 text-xs font-mono rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                        </div>

                        <!-- Description -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Deskripsi / Keperluan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="description" x-model="descriptionInput"
                                   placeholder="Misal: Makan Siang Nasi Padang, Gaji Kantor, dll" required
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                        </div>
                    </div>

                    <!-- Notes (Optional) -->
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                            Catatan Tambahan <span class="text-zinc-400 font-normal">(Opsional)</span>
                        </label>
                        <textarea name="notes" x-model="notesInput" rows="2" placeholder="Catatan detail atau rincian tambahan..."
                                  class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300"></textarea>
                    </div>

                    <!-- Receipt Image Upload (Optional) -->
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                            Foto Struk / Bukti Transfer <span class="text-zinc-400 font-normal">(Opsional, Maks 3MB)</span>
                        </label>
                        <input type="file" name="receipt_image" accept="image/jpeg,image/png,image/webp"
                               class="w-full text-xs text-zinc-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 dark:file:bg-zinc-800 file:text-zinc-700 dark:file:text-zinc-200 hover:file:bg-zinc-200 dark:hover:file:bg-zinc-700 cursor-pointer">
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                        <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-300 transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-white text-xs font-semibold transition-colors shadow-xs"
                                :class="modalType === 'INCOME' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'">
                            Simpan Transaksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 2: EDIT TRANSAKSI -->
    <!-- ========================================================================= -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-edit-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-xs transition-opacity" @click="editModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-xl overflow-hidden p-6 space-y-5" @click.stop>
                <div class="flex items-center justify-between pb-3 border-b border-zinc-100 dark:border-zinc-800">
                    <div class="flex items-center gap-2">
                        <span class="p-2 rounded-xl bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h3 id="modal-edit-title" class="text-sm font-bold text-zinc-900 dark:text-white">Edit Transaksi Pribadi</h3>
                            <p class="text-[11px] text-zinc-500 dark:text-zinc-400" x-text="'ID: ' + editTx.uid"></p>
                        </div>
                    </div>
                    <button type="button" @click="editModal = false" class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form action="/personal-finance/update" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="uid" :value="editTx.uid">

                    <!-- Type Switch -->
                    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-zinc-100 dark:bg-zinc-800">
                        <button type="button" @click="editTx.type = 'EXPENSE'"
                                :class="editTx.type === 'EXPENSE' ? 'bg-rose-600 text-white font-bold shadow-xs' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white'"
                                class="py-2 text-xs rounded-lg transition-all flex items-center justify-center gap-1.5">
                            <i data-lucide="minus-circle" class="w-3.5 h-3.5"></i>
                            <span>Pengeluaran</span>
                        </button>
                        <button type="button" @click="editTx.type = 'INCOME'"
                                :class="editTx.type === 'INCOME' ? 'bg-emerald-600 text-white font-bold shadow-xs' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white'"
                                class="py-2 text-xs rounded-lg transition-all flex items-center justify-center gap-1.5">
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                            <span>Pemasukan</span>
                        </button>
                    </div>
                    <input type="hidden" name="type" :value="editTx.type">

                    <!-- Amount -->
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                            Nominal (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-mono font-bold text-zinc-400">Rp</span>
                            <input type="text" name="amount" x-model="editTx.amount"
                                   @input="editTx.amount = editTx.amount.toString().replace(/[^0-9]/g, '')"
                                   required
                                   class="w-full pl-10 pr-4 py-2.5 text-sm font-mono font-bold rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                        </div>
                        <p class="text-[11px] font-mono mt-1 text-zinc-500 dark:text-zinc-400" x-text="'Pratinjau: ' + formatRupiahLive(editTx.amount)"></p>
                    </div>

                    <!-- Category & Wallet Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Kategori <span class="text-rose-500">*</span>
                            </label>
                            <select name="category" x-model="editTx.category" required
                                    class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                                <template x-if="editTx.type === 'EXPENSE'">
                                    <optgroup label="Pengeluaran">
                                        <?php foreach ($categoriesExpense as $ce): ?>
                                            <option value="<?= e($ce) ?>"><?= e($ce) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                </template>
                                <template x-if="editTx.type === 'INCOME'">
                                    <optgroup label="Pemasukan">
                                        <?php foreach ($categoriesIncome as $ci): ?>
                                            <option value="<?= e($ci) ?>"><?= e($ci) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Dompet / Rekening <span class="text-rose-500">*</span>
                            </label>
                            <select name="wallet" x-model="editTx.wallet" required
                                    class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                                <?php foreach ($wallets as $w): ?>
                                    <option value="<?= e($w) ?>"><?= e($w) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Date & Description -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Tanggal <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" name="transaction_date" x-model="editTx.transaction_date" required
                                   class="w-full px-3 py-2 text-xs font-mono rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">
                                Deskripsi <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="description" x-model="editTx.description" required
                                   class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300">
                        </div>
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1">Catatan Tambahan</label>
                        <textarea name="notes" x-model="editTx.notes" rows="2"
                                  class="w-full px-3 py-2 text-xs rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-zinc-900 dark:text-white focus:ring-2 focus:ring-zinc-900 dark:focus:ring-zinc-300"></textarea>
                    </div>

                    <!-- Receipt Upload & Delete Option -->
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300">Foto Struk / Bukti Transfer</label>
                        <template x-if="editTx.receipt_image">
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-zinc-50 dark:bg-zinc-800/80 border border-zinc-200 dark:border-zinc-700 text-xs">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="image" class="w-4 h-4 text-blue-500"></i>
                                    <span class="text-zinc-700 dark:text-zinc-300 font-medium truncate max-w-xs" x-text="editTx.receipt_image"></span>
                                </div>
                                <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 text-xs font-medium cursor-pointer">
                                    <input type="checkbox" name="delete_receipt" value="1" class="rounded text-rose-600 focus:ring-rose-500">
                                    <span>Hapus Struk</span>
                                </label>
                            </div>
                        </template>
                        <input type="file" name="receipt_image" accept="image/jpeg,image/png,image/webp"
                               class="w-full text-xs text-zinc-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 dark:file:bg-zinc-800 file:text-zinc-700 dark:file:text-zinc-200 hover:file:bg-zinc-200 dark:hover:file:bg-zinc-700 cursor-pointer">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                        <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-300 transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-zinc-900 hover:bg-zinc-800 dark:bg-white dark:hover:bg-zinc-100 text-white dark:text-zinc-900 text-xs font-semibold transition-colors shadow-xs">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: HAPUS TRANSAKSI -->
    <!-- ========================================================================= -->
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-delete-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/60 backdrop-blur-xs transition-opacity" @click="deleteModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-xl overflow-hidden p-6 space-y-4 text-center" @click.stop>
                <div class="w-12 h-12 rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto">
                    <i data-lucide="trash-2" class="w-6 h-6"></i>
                </div>

                <div class="space-y-1">
                    <h3 id="modal-delete-title" class="text-sm font-bold text-zinc-900 dark:text-white">Hapus Transaksi Ini?</h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                        Transaksi <strong class="text-zinc-900 dark:text-white" x-text="deleteTx.description"></strong> sebesar <strong class="font-mono text-zinc-900 dark:text-white" x-text="formatRupiahLive(deleteTx.amount)"></strong> akan dihapus permanen.
                    </p>
                </div>

                <form action="/personal-finance/delete" method="POST" class="pt-2 flex items-center justify-center gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="uid" :value="deleteTx.uid">
                    <button type="button" @click="deleteModal = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-300 transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition-colors shadow-xs">
                        Ya, Hapus Transaksi
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 4: LIHAT BUKTI STRUK -->
    <!-- ========================================================================= -->
    <div x-show="receiptModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-receipt-title" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-zinc-900/80 backdrop-blur-sm transition-opacity" @click="receiptModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-2xl overflow-hidden p-5 space-y-4" @click.stop>
                <div class="flex items-center justify-between pb-3 border-b border-zinc-100 dark:border-zinc-800">
                    <div class="flex items-center gap-2">
                        <i data-lucide="receipt" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                        <h3 id="modal-receipt-title" class="text-xs font-bold text-zinc-900 dark:text-white truncate max-w-xs" x-text="'Struk: ' + activeReceiptTitle"></h3>
                    </div>
                    <button type="button" @click="receiptModal = false" class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="rounded-xl overflow-hidden bg-zinc-100 dark:bg-zinc-950 flex items-center justify-center max-h-[70vh]">
                    <img :src="activeReceiptUrl" :alt="activeReceiptTitle" class="object-contain max-h-[65vh] w-auto">
                </div>

                <div class="flex items-center justify-between pt-1">
                    <a :src="activeReceiptUrl" :href="activeReceiptUrl" target="_blank" download class="inline-flex items-center gap-1.5 text-xs text-blue-600 dark:text-blue-400 hover:underline font-semibold">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        <span>Buka Ukuran Asli</span>
                    </a>
                    <button type="button" @click="receiptModal = false" class="px-4 py-1.5 rounded-xl bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
