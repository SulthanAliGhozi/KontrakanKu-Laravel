<?php
$monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$title = "Laporan Keuangan " . $monthNames[$month] . " " . $year . " — KontrakanKu";

$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }
?>

<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Non-printable top action bar -->
    <div class="print:hidden flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-zinc-500 mb-1">
                <a href="/finance" class="hover:text-zinc-900 transition-colors flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Keuangan</span>
                </a>
                <span>/</span>
                <span class="text-zinc-800">Laporan Bulanan</span>
            </div>
            <h1 class="text-xl font-bold text-zinc-900 tracking-tight">Transparansi Keuangan Kontrakan</h1>
        </div>

        <div class="flex items-center gap-2">
            <!-- Month Selector -->
            <div class="flex items-center bg-white border border-zinc-200 rounded-lg p-1 shadow-2xs">
                <a href="/finance/report?month=<?= $prevMonth ?>&year=<?= $prevYear ?>" 
                   class="p-1.5 rounded-md hover:bg-zinc-100 text-zinc-600 transition-colors" title="Bulan Sebelumnya">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
                <span class="px-3 text-xs font-bold font-mono text-zinc-900">
                    <?= $monthNames[$month] ?> <?= $year ?>
                </span>
                <a href="/finance/report?month=<?= $nextMonth ?>&year=<?= $nextYear ?>" 
                   class="p-1.5 rounded-md hover:bg-zinc-100 text-zinc-600 transition-colors" title="Bulan Berikutnya">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>

            <!-- Print / PDF Button -->
            <button onclick="window.print()" 
                    class="px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors flex items-center gap-2 shadow-sm cursor-pointer">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <!-- Printable Report Container -->
    <div class="bg-white rounded-2xl border border-zinc-200/80 shadow-xs p-6 sm:p-8 print:p-0 print:border-none print:shadow-none space-y-8">
        
        <!-- Header Statement -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-6 border-b border-zinc-200">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-7 h-7 rounded-lg bg-zinc-900 text-white flex items-center justify-center font-bold text-sm">🏠</span>
                    <h2 class="text-lg font-bold text-zinc-900"><?= e($house['name'] ?? 'Kontrakan Bersama') ?></h2>
                </div>
                <p class="text-xs text-zinc-500 max-w-md"><?= e($house['address'] ?? 'Laporan Transparansi Keuangan & Pengeluaran Komunal') ?></p>
            </div>
            <div class="text-left sm:text-right font-mono">
                <p class="text-xs uppercase tracking-wider text-zinc-400 font-semibold">Periode Pembukuan</p>
                <p class="text-base font-bold text-zinc-900"><?= $monthNames[$month] ?> <?= $year ?></p>
                <p class="text-[11px] text-zinc-500">Dicetak: <?= date('d M Y, H:i') ?> WIB</p>
            </div>
        </div>

        <!-- 4 Summary Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200/70">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-500 font-semibold block mb-1">Kas Masuk</span>
                <p class="text-base sm:text-lg font-bold font-mono text-emerald-600"><?= formatRupiah($monthIncome) ?></p>
                <span class="text-[10px] text-zinc-400 font-mono">Iuran & Denda</span>
            </div>

            <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200/70">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-500 font-semibold block mb-1">Kas Keluar</span>
                <p class="text-base sm:text-lg font-bold font-mono text-rose-600"><?= formatRupiah($monthExpense) ?></p>
                <span class="text-[10px] text-zinc-400 font-mono">Pengeluaran Kas</span>
            </div>

            <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200/70">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-500 font-semibold block mb-1">Belanja Kebutuhan</span>
                <p class="text-base sm:text-lg font-bold font-mono text-blue-600"><?= formatRupiah($totalPurchases) ?></p>
                <span class="text-[10px] text-zinc-400 font-mono">Galon, Gas, Minyak, dll</span>
            </div>

            <div class="p-4 rounded-xl bg-zinc-900 text-white border border-zinc-800">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-400 font-semibold block mb-1">Sisa Saldo Kas</span>
                <p class="text-base sm:text-lg font-bold font-mono text-white"><?= formatRupiah($currentBalance) ?></p>
                <span class="text-[10px] text-emerald-400 font-mono">Kas Kontrakan Aktif</span>
            </div>
        </div>

        <!-- Category Breakdown -->
        <?php if (!empty($categoryBreakdown)): ?>
        <div>
            <h3 class="text-xs font-mono uppercase tracking-wider text-zinc-500 font-bold mb-3">Distribusi Kategori Tagihan</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                <?php foreach ($categoryBreakdown as $cat => $total): ?>
                <div class="p-3 rounded-lg border border-zinc-200 bg-white">
                    <span class="text-[10px] font-mono font-bold uppercase text-zinc-500"><?= e($cat) ?></span>
                    <p class="text-sm font-bold font-mono text-zinc-900 mt-0.5"><?= formatRupiah($total) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Section 1: Mutasi Kas Kontrakan -->
        <div>
            <h3 class="text-sm font-bold text-zinc-900 mb-3 flex items-center gap-2">
                <i data-lucide="wallet" class="w-4 h-4 text-zinc-500"></i>
                <span>Mutasi Uang Kas Kontrakan</span>
            </h3>
            <div class="border border-zinc-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-zinc-50 border-b border-zinc-200 text-zinc-500 font-mono uppercase text-[10px]">
                        <tr>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Keterangan</th>
                            <th class="p-3">Penanggung Jawab</th>
                            <th class="p-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/60 font-mono">
                        <?php if (empty($walletTx)): ?>
                        <tr><td colspan="4" class="p-4 text-center text-zinc-400">Tidak ada mutasi kas di bulan ini.</td></tr>
                        <?php else: foreach ($walletTx as $tx): ?>
                        <tr class="hover:bg-zinc-50/50">
                            <td class="p-3 text-zinc-600 whitespace-nowrap"><?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?></td>
                            <td class="p-3 font-sans font-semibold text-zinc-800"><?= e($tx['description']) ?></td>
                            <td class="p-3 font-sans text-zinc-600"><?= e($tx['actor_name'] ?? 'Penghuni') ?></td>
                            <td class="p-3 text-right font-bold <?= $tx['type'] === 'INCOME' ? 'text-emerald-600' : 'text-rose-600' ?>">
                                <?= $tx['type'] === 'INCOME' ? '+' : '-' ?> <?= formatRupiah($tx['amount']) ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section 2: Riwayat Belanja Kebutuhan Bersama -->
        <div>
            <h3 class="text-sm font-bold text-zinc-900 mb-3 flex items-center gap-2">
                <i data-lucide="shopping-bag" class="w-4 h-4 text-zinc-500"></i>
                <span>Riwayat Belanja Kebutuhan Komunal (Galon, Gas, dll)</span>
            </h3>
            <div class="border border-zinc-200 rounded-xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-zinc-50 border-b border-zinc-200 text-zinc-500 font-mono uppercase text-[10px]">
                        <tr>
                            <th class="p-3">Tanggal</th>
                            <th class="p-3">Barang Kebutuhan</th>
                            <th class="p-3">Pembeli</th>
                            <th class="p-3">Catatan</th>
                            <th class="p-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/60 font-mono">
                        <?php if (empty($purchases)): ?>
                        <tr><td colspan="5" class="p-4 text-center text-zinc-400">Tidak ada belanja komunal di bulan ini.</td></tr>
                        <?php else: foreach ($purchases as $p): ?>
                        <tr class="hover:bg-zinc-50/50">
                            <td class="p-3 text-zinc-600 whitespace-nowrap"><?= date('d/m/Y', strtotime($p['date'])) ?></td>
                            <td class="p-3 font-sans font-bold text-zinc-900"><?= e($p['need_name']) ?></td>
                            <td class="p-3 font-sans text-zinc-700"><?= e($p['purchaser_name']) ?></td>
                            <td class="p-3 font-sans text-zinc-500"><?= e($p['notes'] ?: '-') ?></td>
                            <td class="p-3 text-right font-bold text-zinc-900"><?= formatRupiah($p['amount']) ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Signature Footer for Print -->
        <div class="pt-8 border-t border-zinc-200 flex justify-between text-xs text-zinc-500 font-mono print:flex">
            <div>
                <p>Status: Laporan Sah Otomatis</p>
                <p class="text-[10px]">KontrakanKu Operating System</p>
            </div>
            <div class="text-right">
                <p class="mb-12">Pengurus / Admin Kontrakan</p>
                <p class="font-bold underline text-zinc-800"><?= e(\App\Core\Auth::user()['name'] ?? 'Admin') ?></p>
            </div>
        </div>

    </div>
</div>

<style>
@media print {
    body { background: white !important; color: black !important; }
    aside, header, nav, .print\:hidden { display: none !important; }
    main { padding: 0 !important; margin: 0 !important; max-width: 100% !important; }
}
</style>
