<script>
function electricityApp() {
    return {
        newModal: false,
        deleteModal: false,
        manageMetersModal: false,
        meterModal: false,
        deleteMeterModal: false,
        deleteId: '',
        deleteMeterId: '',
        deleteMeterName: '',
        copiedId: null,
        copiedMeterId: null,
        
        // Meters data passed from backend
        metersList: <?= json_encode($meters) ?>,
        activeFilter: '<?= e($selectedMeterId ?? 'ALL') ?>',

        // Form states for token purchase
        meterInputId: '<?= e($selectedMeterId ?? ($meters[0]['id'] ?? '')) ?>',
        meterNumberInput: '<?= e($meters[0]['meter_number'] ?? '') ?>',
        tokenInput: '',
        amountInput: 100000,
        kwhInput: 69.22,

        // Form states for meter management
        editMeter: {
            id: '',
            name: '',
            meter_number: '',
            location: '',
            power_va: 1300
        },

        setAmount(val) {
            this.amountInput = val;
            this.kwhInput = (val / 1444.70).toFixed(2);
        },
        formatToken(event) {
            let val = event.target.value.replace(/[^0-9]/g, '').slice(0, 20);
            let parts = val.match(/.{1,4}/g);
            this.tokenInput = parts ? parts.join('-') : val;
        },
        copyToken(code, id) {
            const clean = code.replace(/[^0-9]/g, '');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(clean).then(() => {
                    this.copiedId = id;
                    setTimeout(() => { this.copiedId = null; }, 2000);
                });
            } else {
                const textArea = document.createElement('textarea');
                textArea.value = clean;
                textArea.style.position = 'fixed';
                textArea.style.opacity = '0';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                try {
                    document.execCommand('copy');
                    this.copiedId = id;
                    setTimeout(() => { this.copiedId = null; }, 2000);
                } catch (err) {
                    console.error('Copy failed', err);
                }
                document.body.removeChild(textArea);
            }
        },
        copyMeter(num, meterId) {
            if (!num) return;
            const clean = num.replace(/[^0-9]/g, '');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(clean).then(() => {
                    this.copiedMeterId = meterId;
                    setTimeout(() => { this.copiedMeterId = null; }, 2000);
                });
            }
        },
        openNewToken(mId = null, mNum = null) {
            if (mId) {
                this.meterInputId = mId;
            } else if (!this.meterInputId && this.metersList.length > 0) {
                this.meterInputId = this.metersList[0].id;
            }

            if (mNum) {
                this.meterNumberInput = mNum;
            } else {
                const found = this.metersList.find(m => m.id === this.meterInputId);
                if (found) this.meterNumberInput = found.meter_number;
            }

            this.setAmount(100000);
            this.tokenInput = '';
            this.newModal = true;
        },
        onMeterSelected(mId) {
            this.meterInputId = mId;
            const found = this.metersList.find(m => m.id === mId);
            if (found) {
                this.meterNumberInput = found.meter_number;
            }
        },
        openAddMeter() {
            this.editMeter = {
                id: '',
                name: '',
                meter_number: '',
                location: '',
                power_va: 1300
            };
            this.meterModal = true;
        },
        openEditMeter(m) {
            let item = typeof m === 'string' ? this.metersList.find(x => x.id === m) : m;
            if (!item) return;
            this.editMeter = {
                id: item.id,
                name: item.name,
                meter_number: item.meter_number,
                location: item.location || '',
                power_va: item.power_va || 1300
            };
            this.meterModal = true;
        },
        openDeleteMeter(id, name) {
            this.deleteMeterId = id;
            this.deleteMeterName = name;
            this.deleteMeterModal = true;
        },
        openDelete(id) {
            this.deleteId = id;
            this.deleteModal = true;
        }
    };
}
</script>
<div x-data="electricityApp()" class="space-y-6">

    <!-- Flash Notifications -->
    <?php if (!empty($success)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-800 dark:text-emerald-200 text-xs font-medium flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0"></i>
            <span><?= e($success) ?></span>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 dark:text-emerald-400 hover:text-emerald-800 dark:hover:text-emerald-200">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-rose-800 dark:text-rose-200 text-xs font-medium flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-2">
            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 dark:text-rose-400 flex-shrink-0"></i>
            <span><?= e($error) ?></span>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 dark:text-rose-400 hover:text-rose-800 dark:hover:text-rose-200">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- Header & Quick Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="text-[11px] font-mono uppercase tracking-wider text-amber-700 font-semibold px-2 py-0.5 rounded bg-amber-50 border border-amber-200 flex items-center gap-1">
                    <i data-lucide="zap" class="w-3 h-3 text-amber-600"></i>
                    <span>PLN Prabayar (Stroom)</span>
                </span>
                <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 flex items-center gap-1">
                    <i data-lucide="layers" class="w-3 h-3 text-blue-600"></i>
                    <span><?= count($meters) ?> Meteran Listrik Aktif</span>
                </span>
                <?php if ($isAdmin): ?>
                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-zinc-900 text-white flex items-center gap-1">
                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                    <span>Admin Kontrakan</span>
                </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Estimator & Token Listrik PLN</h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                Pantau kuota sisa kWh dan perkiraan hari habis untuk setiap meteran listrik kontrakan (Dual Meter / Multi-Meter).
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="/electricity/export<?= !empty($selectedMeterId) ? '?meter_id=' . urlencode($selectedMeterId) : '' ?>" 
               class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-2xs">
                <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-500 dark:text-zinc-400"></i>
                <span>Export Token (CSV)</span>
            </a>

            <?php if ($isAdmin): ?>
            <button @click="manageMetersModal = true" 
                    class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-200 font-semibold text-xs transition-colors border border-zinc-200 dark:border-zinc-700 shadow-2xs cursor-pointer">
                <i data-lucide="settings-2" class="w-4 h-4 text-zinc-500"></i>
                <span>Kelola Meteran</span>
            </button>
            <?php endif; ?>

            <button @click="openNewToken()" 
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-white dark:text-zinc-900 font-semibold text-xs transition-colors shadow-sm cursor-pointer">
                <i data-lucide="plus-circle" class="w-4 h-4 text-amber-400"></i>
                <span>Catat Beli Token Baru</span>
            </button>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- DUAL METER BOXES (Berdampingan untuk 2 Meteran Listrik Kontrakan)          -->
    <!-- ========================================================================= -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-bold text-zinc-900 flex items-center gap-2 font-mono uppercase tracking-wider">
                <i data-lucide="activity" class="w-4 h-4 text-amber-500"></i>
                <span>Status & Estimasi Meteran Listrik (<?= count($perMeterAnalytics) ?> Meteran)</span>
            </h2>
            <span class="text-[11px] font-mono text-zinc-400">Pembaruan Realtime</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <?php 
                $colorThemes = [
                    0 => ['accent' => 'text-amber-400', 'border' => 'border-zinc-800', 'badge_bg' => 'bg-amber-400/10 text-amber-400 border-amber-400/20'],
                    1 => ['accent' => 'text-cyan-400', 'border' => 'border-zinc-800', 'badge_bg' => 'bg-cyan-400/10 text-cyan-400 border-cyan-400/20'],
                    2 => ['accent' => 'text-emerald-400', 'border' => 'border-zinc-800', 'badge_bg' => 'bg-emerald-400/10 text-emerald-400 border-emerald-400/20'],
                ];
                $idx = 0;
            ?>
            <?php foreach ($perMeterAnalytics as $item): ?>
            <?php 
                $meter = $item['meter'];
                $mAnalytics = $item['analytics'];
                $theme = $colorThemes[$idx % count($colorThemes)];
                $idx++;

                $maxKwh = max(100.0, (float)($mAnalytics['last_token']['kwh'] ?? 100.0));
                $percent = min(100, max(0, round(($mAnalytics['remaining_kwh'] / $maxKwh) * 100)));
                $barColor = $mAnalytics['status'] === 'SAFE' ? 'bg-emerald-500' : ($mAnalytics['status'] === 'WARNING' ? 'bg-amber-400' : 'bg-rose-500');
            ?>
            <div class="rounded-2xl bg-zinc-950 text-white p-6 border <?= $theme['border'] ?> shadow-md flex flex-col justify-between relative overflow-hidden group">
                <!-- Background Subtle Grid Pattern -->
                <div class="absolute inset-0 opacity-5 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:16px_16px] pointer-events-none"></div>

                <div class="relative z-10">
                    <!-- Top Bar: Meter Name, Number, and Status Pill -->
                    <div class="flex items-start justify-between gap-3 pb-4 border-b border-zinc-800/80">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full <?= $mAnalytics['status'] === 'SAFE' ? 'bg-emerald-500 animate-pulse' : ($mAnalytics['status'] === 'WARNING' ? 'bg-amber-400 animate-pulse' : 'bg-rose-500 animate-pulse') ?>"></span>
                                <h3 class="text-sm font-bold text-white tracking-tight flex items-center gap-1.5">
                                    <span><?= e($meter['name']) ?></span>
                                </h3>
                            </div>
                            
                            <?php if (!empty($meter['location'])): ?>
                            <p class="text-[11px] text-zinc-400 mt-0.5"><?= e($meter['location']) ?> · <span class="font-mono text-zinc-300"><?= (int)$meter['power_va'] ?> VA</span></p>
                            <?php endif; ?>

                            <div class="flex items-center gap-2 mt-2">
                                <span class="text-xs font-mono font-bold text-zinc-200 bg-zinc-900 px-2 py-0.5 rounded border border-zinc-800">
                                    <?= e($meter['meter_number']) ?>
                                </span>
                                <button @click="copyMeter('<?= e($meter['meter_number']) ?>', '<?= e($meter['id']) ?>')" 
                                        type="button"
                                        class="px-2 py-0.5 rounded text-[10px] font-mono bg-zinc-800 hover:bg-zinc-700 text-zinc-300 transition-colors flex items-center gap-1 cursor-pointer"
                                        title="Salin Nomor Meteran">
                                    <i data-lucide="copy" class="w-3 h-3"></i>
                                    <span x-text="copiedMeterId === '<?= e($meter['id']) ?>' ? 'Tersalin!' : 'Salin'"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Status Pill -->
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider border <?= $mAnalytics['status'] === 'SAFE' ? 'bg-emerald-950/80 text-emerald-400 border-emerald-800/60' : ($mAnalytics['status'] === 'WARNING' ? 'bg-amber-950/80 text-amber-400 border-amber-800/60' : 'bg-rose-950/80 text-rose-400 border-rose-800/60') ?>">
                            <?= e($mAnalytics['status_label']) ?>
                        </span>
                    </div>

                    <!-- Digital LCD Simulation for Remaining kWh -->
                    <div class="mt-5 p-4 rounded-xl bg-zinc-900 border border-zinc-800 text-center font-mono relative">
                        <span class="text-[10px] uppercase tracking-wider text-zinc-500 font-bold block mb-1">
                            Estimasi Sisa Kuota Listrik (<?= e($meter['name']) ?>)
                        </span>
                        <div class="flex items-baseline justify-center gap-2">
                            <span class="text-4xl sm:text-5xl font-black <?= $theme['accent'] ?> tracking-tight">
                                <?= number_format($mAnalytics['remaining_kwh'], 1, ',', '.') ?>
                            </span>
                            <span class="text-lg font-bold text-zinc-400">kWh</span>
                        </div>

                        <!-- Gauge Progress Bar -->
                        <div class="mt-3 w-full bg-zinc-800 rounded-full h-2 overflow-hidden">
                            <div class="<?= $barColor ?> h-2 rounded-full transition-all duration-500" style="width: <?= $percent ?>%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[10px] text-zinc-500 font-mono mt-1.5">
                            <span>0 kWh</span>
                            <span>Kapasitas Token: <?= number_format($maxKwh, 1, ',', '.') ?> kWh</span>
                        </div>
                    </div>

                    <!-- Prediction Countdown Callout -->
                    <div class="mt-4 p-3.5 rounded-xl bg-zinc-900/60 border border-zinc-800/80 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-lg <?= $mAnalytics['status'] === 'SAFE' ? 'bg-emerald-500/10 text-emerald-400' : ($mAnalytics['status'] === 'WARNING' ? 'bg-amber-500/10 text-amber-400' : 'bg-rose-500/10 text-rose-400') ?> flex items-center justify-center flex-shrink-0">
                                <i data-lucide="<?= $mAnalytics['status'] === 'SAFE' ? 'shield-check' : ($mAnalytics['status'] === 'WARNING' ? 'alert-triangle' : 'zap-off') ?>" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 text-xs font-bold text-zinc-100">
                                    <span>Estimasi:</span>
                                    <span class="<?= $theme['accent'] ?>">~<?= (int)$mAnalytics['days_remaining'] ?> Hari Lagi</span>
                                </div>
                                <p class="text-[11px] font-mono text-zinc-400 mt-0.5 truncate">
                                    <?php if ($mAnalytics['days_remaining'] > 0 && !empty($mAnalytics['estimated_depletion_date'])): ?>
                                        Habis: <strong><?= date('d M Y', strtotime($mAnalytics['estimated_depletion_date'])) ?></strong>
                                    <?php else: ?>
                                        Stroom habis / segera beli
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>

                        <!-- Quick Buy Button for this specific meter -->
                        <button type="button" 
                                @click="openNewToken('<?= e($meter['id']) ?>', '<?= e($meter['meter_number']) ?>')"
                                class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-white font-semibold text-xs transition-colors flex items-center gap-1 flex-shrink-0 cursor-pointer border border-zinc-700 shadow-2xs">
                            <i data-lucide="plus" class="w-3.5 h-3.5 text-amber-400"></i>
                            <span>Isi Token</span>
                        </button>
                    </div>
                </div>

                <!-- Footer Info -->
                <div class="pt-3.5 mt-4 border-t border-zinc-800/80 text-[11px] font-mono text-zinc-400 flex items-center justify-between">
                    <div class="flex items-center gap-1.5">
                        <span class="text-zinc-500">Laju:</span>
                        <span class="text-zinc-300 font-bold">~<?= number_format($mAnalytics['daily_kwh'], 1, ',', '.') ?> kWh/hr</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="text-zinc-500">Terakhir:</span>
                        <span class="text-zinc-300">
                            <?php if (!empty($mAnalytics['last_token'])): ?>
                                <?= date('d M', strtotime($mAnalytics['last_token']['date'])) ?> (<?= formatRupiah($mAnalytics['last_token']['amount']) ?>)
                            <?php else: ?>
                                Belum ada isi
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- OVERALL HOUSE CONSUMPTION ANALYTICS (Akumulasi Seluruh Kontrakan)          -->
    <!-- ========================================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Total Laju Konsumsi -->
        <div class="p-5 rounded-2xl bg-white border border-zinc-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-zinc-400 mb-3">
                    <span class="text-[11px] font-mono uppercase tracking-wider font-semibold text-zinc-500">Konsumsi Total</span>
                    <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i data-lucide="activity" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold text-zinc-900 font-mono tracking-tight">
                        <?= number_format($analytics['daily_kwh'], 2, ',', '.') ?>
                    </span>
                    <span class="text-xs font-semibold text-zinc-500">kWh / hari</span>
                </div>
                <p class="text-xs text-zinc-500 mt-2">
                    Total laju pemakaian seluruh meteran kontrakan setiap 24 jam.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between text-xs font-mono">
                <span class="text-zinc-400">Proyeksi Mingguan:</span>
                <span class="font-bold text-zinc-800">~<?= number_format($analytics['weekly_kwh'], 1, ',', '.') ?> kWh</span>
            </div>
        </div>

        <!-- Beban Biaya Harian -->
        <div class="p-5 rounded-2xl bg-white border border-zinc-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-zinc-400 mb-3">
                    <span class="text-[11px] font-mono uppercase tracking-wider font-semibold text-zinc-500">Beban Biaya Listrik</span>
                    <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="receipt" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="flex items-baseline gap-1">
                    <span class="text-2xl sm:text-3xl font-extrabold text-zinc-900 font-mono tracking-tight">
                        <?= formatRupiah($analytics['daily_cost']) ?>
                    </span>
                    <span class="text-xs font-semibold text-zinc-500">/ hari</span>
                </div>
                <p class="text-xs text-zinc-500 mt-2">
                    Perkiraan pengeluaran kas yang terbakar untuk listrik per hari.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between text-xs font-mono">
                <span class="text-zinc-400">Estimasi Bulanan:</span>
                <span class="font-bold text-zinc-800">~<?= formatRupiah($analytics['monthly_cost']) ?></span>
            </div>
        </div>

        <!-- Total Akumulasi Pembelian -->
        <div class="p-5 rounded-2xl bg-white border border-zinc-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between text-zinc-400 mb-3">
                    <span class="text-[11px] font-mono uppercase tracking-wider font-semibold text-zinc-500">Akumulasi Stroom</span>
                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i data-lucide="credit-card" class="w-4 h-4"></i>
                    </div>
                </div>
                <span class="text-2xl font-extrabold text-zinc-900 font-mono tracking-tight">
                    <?= formatRupiah($analytics['total_spent']) ?>
                </span>
                <p class="text-xs text-zinc-500 mt-2">
                    Total dana yang telah dibelanjakan untuk kedua meteran.
                </p>
            </div>
            <div class="mt-4 pt-3 border-t border-zinc-100 flex items-center justify-between text-xs font-mono">
                <span class="text-zinc-400">Total Daya:</span>
                <span class="font-bold text-zinc-800"><?= number_format($analytics['total_kwh'], 1, ',', '.') ?> kWh</span>
            </div>
        </div>

        <!-- Panduan Pengisian Keypad PLN -->
        <div class="p-5 rounded-2xl bg-zinc-50 border border-zinc-200/80 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-2 text-zinc-900">
                    <i data-lucide="help-circle" class="w-4 h-4 text-zinc-500"></i>
                    <h4 class="text-xs font-bold uppercase tracking-wider font-mono">Input ke Meteran</h4>
                </div>
                <ol class="text-[11px] text-zinc-600 space-y-1 list-decimal list-inside leading-relaxed font-sans">
                    <li>Ketik <strong>20 digit</strong> nomor token di keypad.</li>
                    <li>Tekan tombol merah/biru <strong>Enter (↵)</strong>.</li>
                    <li>Layar meteran akan berbunyi & muncul <strong>BENAR</strong>.</li>
                </ol>
            </div>
            <div class="mt-3 pt-2 text-[10px] font-mono text-zinc-400 flex items-center gap-1">
                <i data-lucide="info" class="w-3 h-3 text-zinc-400 flex-shrink-0"></i>
                <span>Jika salah ketik, tekan panah kiri (Backspace).</span>
            </div>
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- RIWAYAT PEMBELIAN TOKEN (Lengkap dengan Filter Per-Meteran)                -->
    <!-- ========================================================================= -->
    <div class="rounded-2xl bg-white border border-zinc-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-zinc-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-zinc-900 tracking-tight flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4 text-zinc-500"></i>
                    <span>Riwayat Pembelian & Salin Kode Token PLN</span>
                </h3>
                <p class="text-xs text-zinc-500 mt-0.5">
                    Daftar kode 20 digit token yang pernah dibeli. Klik tombol salin untuk langsung memasukkan ke meteran.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap self-start sm:self-auto">
                <!-- Filter Switcher -->
                <div class="flex items-center gap-1.5 p-1 bg-zinc-100 dark:bg-zinc-800 rounded-lg text-xs font-medium overflow-x-auto max-w-full">
                    <a href="/electricity" 
                       class="px-3 py-1.5 rounded-md transition-all whitespace-nowrap <?= empty($selectedMeterId) ? 'bg-white dark:bg-zinc-700 text-zinc-900 dark:text-zinc-100 font-bold shadow-2xs' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white' ?>">
                        Semua Meteran
                    </a>
                    <?php foreach ($meters as $m): ?>
                    <a href="/electricity?meter_id=<?= urlencode($m['id']) ?>" 
                       class="px-3 py-1.5 rounded-md transition-all whitespace-nowrap <?= ($selectedMeterId === $m['id']) ? 'bg-white dark:bg-zinc-700 text-zinc-900 dark:text-zinc-100 font-bold shadow-2xs' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white' ?>">
                        ⚡ <?= e($m['name']) ?>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Export CSV button -->
                <a href="/electricity/export<?= !empty($selectedMeterId) ? '?meter_id=' . urlencode($selectedMeterId) : '' ?>" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-2xs">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-400"></i>
                    <span>Export CSV</span>
                </a>
            </div>
        </div>

        <?php if (empty($tokens)): ?>
        <div class="p-12 text-center">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 mx-auto mb-3 flex items-center justify-center">
                <i data-lucide="zap" class="w-6 h-6"></i>
            </div>
            <h4 class="text-sm font-bold text-zinc-900">Belum Ada Riwayat Token Listrik</h4>
            <p class="text-xs text-zinc-500 mt-1 max-w-sm mx-auto">
                Catat pembelian token listrik PLN pertama untuk mulai memantau laju konsumsi kWh dan prediksi sisa hari.
            </p>
            <button @click="openNewToken()" 
                    class="mt-4 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-xs cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Input Token Sekarang</span>
            </button>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/60 bg-zinc-50/70 text-[11px] font-mono uppercase tracking-wider text-zinc-500">
                        <th class="py-3 px-4 font-semibold">Tanggal & Pembeli</th>
                        <th class="py-3 px-4 font-semibold">Tujuan Meteran</th>
                        <th class="py-3 px-4 font-semibold">20 Digit Kode Token PLN</th>
                        <th class="py-3 px-4 font-semibold text-right">Nominal (Rp)</th>
                        <th class="py-3 px-4 font-semibold text-right">kWh</th>
                        <th class="py-3 px-4 font-semibold">Catatan</th>
                        <?php if ($isAdmin): ?>
                        <th class="py-3 px-4 font-semibold text-center w-16">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 text-xs">
                    <?php foreach ($tokens as $t): ?>
                    <?php 
                        $rawDigits = preg_replace('/[^0-9]/', '', $t['token_code']);
                        $formattedCode = strlen($rawDigits) === 20 ? implode('-', str_split($rawDigits, 4)) : $t['token_code'];
                    ?>
                    <tr class="hover:bg-zinc-50/50 transition-colors group">
                        <!-- Tanggal & Pembeli -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="font-bold text-zinc-900 block"><?= date('d M Y', strtotime($t['date'])) ?></span>
                            <span class="text-[11px] font-mono text-zinc-400">
                                oleh <?= e($t['purchaser_name'] ?? 'Penghuni') ?>
                            </span>
                        </td>

                        <!-- Tujuan Meteran -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <?php if (!empty($t['meter_name'])): ?>
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200 inline-flex items-center gap-1">
                                    <i data-lucide="zap" class="w-3 h-3 text-blue-600"></i>
                                    <span><?= e($t['meter_name']) ?></span>
                                </span>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded text-[11px] font-mono bg-zinc-100 text-zinc-600">
                                    Meteran Umum
                                </span>
                            <?php endif; ?>
                            <span class="block text-[10px] font-mono text-zinc-400 mt-0.5">
                                No: <?= e($t['meter_number'] ?? '-') ?>
                            </span>
                        </td>

                        <!-- Kode Token & Tombol Salin -->
                        <td class="py-3.5 px-4">
                            <div class="inline-flex items-center gap-2 bg-zinc-100/90 border border-zinc-200/80 px-2.5 py-1.5 rounded-lg">
                                <span class="font-mono font-extrabold text-sm text-zinc-900 tracking-wider">
                                    <?= e($formattedCode) ?>
                                </span>
                                <button type="button" 
                                        @click="copyToken('<?= e($t['token_code']) ?>', '<?= e($t['id']) ?>')"
                                        class="px-2 py-1 rounded-md text-[10px] font-mono font-bold transition-all flex items-center gap-1 cursor-pointer"
                                        :class="copiedId === '<?= e($t['id']) ?>' ? 'bg-emerald-600 text-white' : 'bg-white hover:bg-zinc-900 hover:text-white text-zinc-700 border border-zinc-200 shadow-2xs'"
                                        title="Salin 20 Digit Kode Token ke Clipboard">
                                    <i :data-lucide="copiedId === '<?= e($t['id']) ?>' ? 'check' : 'copy'" class="w-3 h-3"></i>
                                    <span x-text="copiedId === '<?= e($t['id']) ?>' ? 'Tersalin!' : 'Salin'"></span>
                                </button>
                            </div>
                        </td>

                        <!-- Nominal -->
                        <td class="py-3.5 px-4 text-right font-mono font-bold text-zinc-900 whitespace-nowrap">
                            <?= formatRupiah($t['amount']) ?>
                        </td>

                        <!-- kWh -->
                        <td class="py-3.5 px-4 text-right font-mono whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                <?= number_format((float)$t['kwh'], 2, ',', '.') ?> kWh
                            </span>
                        </td>

                        <!-- Catatan -->
                        <td class="py-3.5 px-4 text-zinc-500 max-w-xs truncate">
                            <?= !empty($t['notes']) ? e($t['notes']) : '<span class="text-zinc-300 italic">-</span>' ?>
                        </td>

                        <!-- Action (Admin only) -->
                        <?php if ($isAdmin): ?>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <button type="button" 
                                    @click="openDelete('<?= e($t['id']) ?>')"
                                    class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    title="Hapus Catatan Token">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL: Input Pembelian Token PLN Baru                                     -->
    <!-- ========================================================================= -->
    <div x-show="newModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="newModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-zinc-200 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i data-lucide="zap" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-zinc-900">Catat Pembelian Token Listrik PLN</h3>
                        <p class="text-[11px] text-zinc-400 font-mono">Pilih meteran & input 20 digit kode stroom</p>
                    </div>
                </div>
                <button type="button" @click="newModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/electricity/store" method="POST" class="space-y-4 mt-4">
                <?= csrf_field() ?>

                <!-- Pilihan Meteran Listrik -->
                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1.5">
                        Pilih Meteran yang Diisi <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <?php foreach ($meters as $m): ?>
                        <label class="p-3 rounded-xl border cursor-pointer transition-all flex flex-col justify-between"
                               :class="meterInputId === '<?= e($m['id']) ?>' ? 'bg-amber-50/60 border-amber-500 ring-2 ring-amber-500/20' : 'bg-zinc-50 border-zinc-200 hover:border-zinc-300'">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-zinc-900"><?= e($m['name']) ?></span>
                                <input type="radio" name="meter_id" value="<?= e($m['id']) ?>" 
                                       x-model="meterInputId" 
                                       @change="onMeterSelected('<?= e($m['id']) ?>')"
                                       class="text-amber-600 focus:ring-amber-500">
                            </div>
                            <span class="text-[10px] font-mono text-zinc-500 mt-1 block">
                                No. <?= e($m['meter_number']) ?>
                            </span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Nomor Meteran Listrik (Terisi Otomatis) -->
                <div>
                    <label for="meter_number" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Nomor Meteran PLN / ID Pelanggan
                    </label>
                    <input type="text" id="meter_number" name="meter_number" x-model="meterNumberInput" placeholder="Contoh: 14234567890 (11-12 digit)"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono text-xs focus:border-zinc-900 focus:outline-none">
                    <p class="text-[10px] text-zinc-400 font-mono mt-1">Terisi otomatis sesuai meteran yang dipilih.</p>
                </div>

                <!-- 20 Digit Kode Token -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="token_code" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider">
                            20 Digit Kode Token Listrik <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[10px] font-mono" 
                              :class="tokenInput.replace(/[^0-9]/g, '').length === 20 ? 'text-emerald-600 font-bold' : 'text-zinc-400'">
                            <span x-text="tokenInput.replace(/[^0-9]/g, '').length"></span> / 20 Digit
                        </span>
                    </div>
                    <input type="text" id="token_code" name="token_code" x-model="tokenInput" @input="formatToken" required
                        placeholder="Contoh: 1234-5678-9012-3456-7890" maxlength="24"
                        class="w-full px-3 py-2.5 rounded-lg bg-zinc-50 border border-zinc-300 text-zinc-900 font-mono font-bold text-sm tracking-widest focus:border-zinc-900 focus:bg-white focus:outline-none">
                    <p class="text-[10px] text-zinc-400 font-mono mt-1">Otomatis diformat 4-4-4-4-4 digit untuk kemudahan membaca ke meteran fisik.</p>
                </div>

                <!-- Nominal Pembelian -->
                <div>
                    <label for="amount" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Nominal Pembelian (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="amount" name="amount" x-model="amountInput" @input="kwhInput = (amountInput / 1444.70).toFixed(2)" required min="1000" step="1000"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono font-bold text-sm focus:border-zinc-900 focus:outline-none">
                    
                    <!-- Quick Nominal Presets -->
                    <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                        <span class="text-[10px] font-mono text-zinc-400 mr-1">Preset:</span>
                        <?php foreach ([20000, 50000, 100000, 200000, 500000] as $preset): ?>
                        <button type="button" @click="setAmount(<?= $preset ?>)"
                                class="px-2 py-0.5 rounded text-[10px] font-mono border transition-colors cursor-pointer"
                                :class="amountInput == <?= $preset ?> ? 'bg-zinc-900 text-white border-zinc-900 font-bold' : 'bg-zinc-100 hover:bg-zinc-200 text-zinc-700 border-zinc-200'">
                            <?= number_format($preset / 1000, 0) ?>rb
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Estimasi kWh yang Didapat & Tanggal -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="kwh" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                            Estimasi / kWh Tertera
                        </label>
                        <input type="number" id="kwh" name="kwh" x-model="kwhInput" step="0.01" min="0"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono text-xs focus:border-zinc-900 focus:outline-none">
                        <p class="text-[9px] text-zinc-400 font-mono mt-0.5">Sesuai struk atau tarif PLN ~Rp 1.445/kWh.</p>
                    </div>

                    <div>
                        <label for="date" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                            Tanggal Beli <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" id="date" name="date" value="<?= date('Y-m-d') ?>" required
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <!-- Pembeli (User) -->
                <div>
                    <label for="purchaser_id" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Dibeli Oleh
                    </label>
                    <select id="purchaser_id" name="purchaser_id"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                        <?php foreach ($members as $m): ?>
                        <option value="<?= e($m['uid']) ?>" <?= $m['uid'] === $currentUid ? 'selected' : '' ?>>
                            <?= e($m['name']) ?> (<?= e($m['username']) ?>)<?= $m['uid'] === $currentUid ? ' - Saya' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Catatan Tambahan -->
                <div>
                    <label for="notes" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Catatan Tambahan (Opsional)
                    </label>
                    <input type="text" id="notes" name="notes" placeholder="Contoh: Beli di m-Banking BCA / Shopee diskon Rp 5rb"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <!-- Tombol Aksi -->
                <div class="pt-3 flex gap-2 border-t border-zinc-100">
                    <button type="button" @click="newModal = false" 
                            class="flex-1 py-2.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" 
                            class="flex-1 py-2.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer flex items-center justify-center gap-1.5">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan Pembelian Token</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL: Kelola Meteran Listrik Kontrakan (Admin Only)                      -->
    <!-- ========================================================================= -->
    <?php if ($isAdmin): ?>
    <div x-show="manageMetersModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="manageMetersModal = false" class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-xl border border-zinc-200 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-zinc-900 text-white flex items-center justify-center">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-zinc-900">Kelola Meteran Listrik Kontrakan</h3>
                        <p class="text-[11px] text-zinc-400 font-mono">Atur nama, nomor meter fisik & lokasi stroom</p>
                    </div>
                </div>
                <button type="button" @click="manageMetersModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- List of existing meters -->
            <div class="mt-4 space-y-3">
                <?php foreach ($meters as $m): ?>
                <div class="p-4 rounded-xl border border-zinc-200 bg-zinc-50 flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-bold text-xs text-zinc-900"><?= e($m['name']) ?></h4>
                            <span class="text-[10px] font-mono px-2 py-0.2 rounded bg-zinc-200 text-zinc-700">
                                <?= (int)$m['power_va'] ?> VA
                            </span>
                        </div>
                        <p class="text-xs font-mono font-bold text-zinc-700 mt-1">
                            No. Meter: <?= e($m['meter_number']) ?>
                        </p>
                        <p class="text-[11px] text-zinc-500 mt-0.5">
                            Lokasi: <?= !empty($m['location']) ? e($m['location']) : 'Tidak disetel' ?>
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <button type="button" 
                                @click="openEditMeter('<?= e($m['id']) ?>')"
                                class="p-1.5 rounded-lg bg-white hover:bg-zinc-100 text-zinc-700 border border-zinc-200 text-xs flex items-center gap-1 cursor-pointer">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            <span>Edit</span>
                        </button>

                        <?php if (count($meters) > 1): ?>
                        <button type="button" 
                                @click="openDeleteMeter('<?= e($m['id']) ?>', '<?= e($m['name']) ?>')"
                                class="p-1.5 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-zinc-200 text-xs flex items-center gap-1 cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Action Add New Meter Button -->
            <div class="mt-5 pt-4 border-t border-zinc-100 flex items-center justify-between">
                <button type="button" @click="openAddMeter()" 
                        class="px-3.5 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Meteran Baru</span>
                </button>

                <button type="button" @click="manageMetersModal = false" 
                        class="px-4 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL: Form Tambah / Edit Meteran -->
    <div x-show="meterModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="meterModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-zinc-200">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
                <h3 class="text-base font-bold text-zinc-900" x-text="editMeter.id ? 'Edit Meteran Listrik' : 'Tambah Meteran Listrik Baru'"></h3>
                <button type="button" @click="meterModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/electricity/meters/store" method="POST" class="space-y-4 mt-4">
                <?= csrf_field() ?>
                <input type="hidden" name="meter_id" :value="editMeter.id">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Nama Meteran <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" x-model="editMeter.name" required placeholder="Contoh: Meteran 1 (Lantai 1)"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Nomor Meteran PLN / ID Pelanggan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="meter_number" x-model="editMeter.meter_number" required placeholder="Contoh: 14238912345"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Lokasi Fisik Meteran
                    </label>
                    <input type="text" name="location" x-model="editMeter.location" placeholder="Contoh: Lantai 1 (Dekat Pintu Depan)"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Daya Listrik (VA)
                    </label>
                    <select name="power_va" x-model="editMeter.power_va"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none font-mono">
                        <option value="900">900 VA (Subsidi / R1)</option>
                        <option value="1300">1.300 VA (Standar Rumah Tangga)</option>
                        <option value="2200">2.200 VA (Rumah Besar / AC)</option>
                        <option value="3500">3.500 VA</option>
                    </select>
                </div>

                <div class="pt-3 flex gap-2 border-t border-zinc-100">
                    <button type="button" @click="meterModal = false" 
                            class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" 
                            class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan Meteran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: Hapus Meteran -->
    <div x-show="deleteMeterModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="deleteMeterModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl border border-zinc-200 text-center">
            <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 mx-auto mb-3 flex items-center justify-center">
                <i data-lucide="alert-triangle" class="w-6 h-6"></i>
            </div>
            <h3 class="text-base font-bold text-zinc-900">Hapus Meteran Listrik?</h3>
            <p class="text-xs text-zinc-500 mt-1">
                Yakin ingin menghapus meteran <strong x-text="deleteMeterName"></strong>? Riwayat pembelian token untuk meteran ini akan tetap tersimpan.
            </p>
            <form action="/electricity/meters/delete" method="POST" class="mt-5 flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="meter_id" :value="deleteMeterId">
                <button type="button" @click="deleteMeterModal = false" 
                        class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" 
                        class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================================= -->
    <!-- MODAL: Konfirmasi Hapus Token (Admin Only)                                 -->
    <!-- ========================================================================= -->
    <?php if ($isAdmin): ?>
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="deleteModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl border border-zinc-200 text-center">
            <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 mx-auto mb-3 flex items-center justify-center">
                <i data-lucide="trash-2" class="w-6 h-6"></i>
            </div>
            <h3 class="text-base font-bold text-zinc-900">Hapus Catatan Token Listrik?</h3>
            <p class="text-xs text-zinc-500 mt-1">
                Tindakan ini tidak dapat dibatalkan. Riwayat pembelian token ini akan dihapus permanen dari basis data kontrakan.
            </p>
            <form action="/electricity/delete" method="POST" class="mt-5 flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="id" :value="deleteId">
                <button type="button" @click="deleteModal = false" 
                        class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" 
                        class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

</div>
