<div x-data="{ 
    activeTab: 'split', 
    newBillModal: false, 
    walletModal: false,
    qrisModal: false,
    qrisLoading: false,
    qrisData: null,
    qrisError: '',
    selectedCreditorId: '',
    selectedCreditorName: '',
    selectedAmount: 0,
    selectedTitle: '',
    
    // Admin & Payer Edit/Delete States
    editBillModal: false,
    deleteBillModal: false,
    selectedBill: null,
    editBill: {
        id: '',
        title: '',
        amount: 0,
        payer_id: '',
        category: 'WIFI',
        date: '',
        notes: '',
        participants: []
    },
    openEditBill(exp) {
        this.selectedBill = exp;
        let parts = [];
        if (Array.isArray(exp.participants)) {
            parts = exp.participants.map(p => p.memberId);
        }
        this.editBill = {
            id: exp.id,
            title: exp.title,
            amount: exp.amount,
            payer_id: exp.payer_id,
            category: exp.category || 'WIFI',
            date: exp.date || '',
            notes: exp.notes || '',
            participants: parts
        };
        this.editBillModal = true;
    },
    openDeleteBill(exp) {
        this.selectedBill = exp;
        this.deleteBillModal = true;
    },
    
    openQRIS(creditorId, creditorName, amount, title) {
        this.qrisModal = true;
        this.qrisLoading = true;
        this.qrisData = null;
        this.qrisError = '';
        this.selectedCreditorId = creditorId;
        this.selectedCreditorName = creditorName;
        this.selectedAmount = amount;
        this.selectedTitle = title;
        
        fetch(`/api/qris/dynamic?creditor_id=${encodeURIComponent(creditorId)}&amount=${amount}&title=${encodeURIComponent(title)}`, {
            headers: { 'Accept': 'application/json' }
        })
            .then(res => res.json())
            .then(data => {
                this.qrisLoading = false;
                if (data.success) {
                    this.qrisData = data;
                    this.qrisData.creditorName = creditorName;
                    this.$nextTick(() => {
                        const container = document.getElementById('qris-code-container');
                        if (container) {
                            container.innerHTML = '';
                            new QRCode(container, {
                                text: data.dynamicPayload,
                                width: 280,
                                height: 280,
                                colorDark: '#000000',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.M,
                                quietZone: 18,
                                quietZoneColor: '#ffffff'
                            });
                        }
                        if (window.lucide) window.lucide.createIcons();
                    });
                } else {
                    this.qrisError = data.error || 'Gagal memuat QRIS dinamis.';
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                }
            })
            .catch(err => {
                this.qrisLoading = false;
                this.qrisError = 'Terjadi kesalahan koneksi saat memproses QRIS.';
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            });
    },

    downloadQRIS() {
        const container = document.getElementById('qris-code-container');
        if (!container) return;
        const canvas = container.querySelector('canvas');
        const img = container.querySelector('img');
        let url = '';
        if (canvas) {
            url = canvas.toDataURL('image/png');
        } else if (img && img.src) {
            url = img.src;
        }
        if (url) {
            const a = document.createElement('a');
            a.href = url;
            const name = (this.qrisData && this.qrisData.merchantName ? this.qrisData.merchantName : 'QRIS').replace(/[^a-zA-Z0-9]/g, '_');
            a.download = `QRIS_${name}_Rp${this.selectedAmount}.png`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }
    },

    copyQRIS() {
        if (this.qrisData && this.qrisData.dynamicPayload) {
            navigator.clipboard.writeText(this.qrisData.dynamicPayload).then(() => {
                alert('String QRIS Dinamis berhasil disalin!');
            });
        }
    }
}" class="space-y-6">

    <!-- Page Header -->
    <div data-aos="fade-up" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-600 font-semibold px-2 py-0.5 rounded bg-zinc-100 border border-zinc-200">
                    Buku Keuangan
                </span>
                <span class="text-xs text-zinc-400 font-mono">Split Bill · Net Balance · QRIS EMVCo</span>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Keuangan & Kas Kontrakan</h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                Bagi rata pengeluaran (WiFi, bumbu), penyederhanaan hutang piutang melingkar, dan kas bersama.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <!-- Export Dropdown -->
            <div class="relative" x-data="{ exportOpen: false }" @click.away="exportOpen = false">
                <button type="button" @click="exportOpen = !exportOpen" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-2xs cursor-pointer">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-500 dark:text-zinc-400"></i>
                    <span>Export Data</span>
                    <i data-lucide="chevron-down" class="w-3 h-3 text-zinc-400"></i>
                </button>
                <div x-show="exportOpen" x-cloak class="absolute right-0 mt-1 w-52 bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 rounded-xl shadow-lg py-1 z-30 text-xs">
                    <a href="/finance/export/cashflow" class="flex items-center gap-2 px-3 py-2 text-zinc-700 dark:text-zinc-200 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 hover:text-zinc-900 dark:hover:text-white">
                        <i data-lucide="wallet-cards" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400"></i>
                        <span>Export Buku Kas (CSV)</span>
                    </a>
                    <a href="/finance/export/split-bill" class="flex items-center gap-2 px-3 py-2 text-zinc-700 dark:text-zinc-200 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 hover:text-zinc-900 dark:hover:text-white border-t border-zinc-100 dark:border-zinc-700">
                        <i data-lucide="receipt" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                        <span>Export Split Bill (CSV)</span>
                    </a>
                </div>
            </div>
            <a href="/finance/report" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-2xs">
                <i data-lucide="file-text" class="w-3.5 h-3.5 text-zinc-500 dark:text-zinc-400"></i>
                <span>Laporan Bulanan</span>
            </a>
            <button @click="newBillModal = true" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-white dark:text-zinc-900 font-semibold text-xs transition-colors shadow-sm">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Buat Split Bill</span>
            </button>
            <button @click="walletModal = true" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-xs">
                <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                <span>Catat Kas</span>
            </button>
        </div>
    </div>

    <!-- Segmented Control Tabs -->
    <div class="flex items-center p-1 rounded-xl bg-zinc-200/60 border border-zinc-200/80 w-fit">
        <button @click="activeTab = 'split'" 
            :class="activeTab === 'split' ? 'bg-white text-zinc-900 shadow-xs font-semibold' : 'text-zinc-600 hover:text-zinc-900'"
            class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all flex items-center gap-2">
            <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
            <span>Split Bill (<?= count($expenses) ?>)</span>
        </button>
        <button @click="activeTab = 'settlement'" 
            :class="activeTab === 'settlement' ? 'bg-white text-zinc-900 shadow-xs font-semibold' : 'text-zinc-600 hover:text-zinc-900'"
            class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all flex items-center gap-2">
            <i data-lucide="scale" class="w-3.5 h-3.5"></i>
            <span>Net Balance & QRIS</span>
        </button>
        <button @click="activeTab = 'wallet'" 
            :class="activeTab === 'wallet' ? 'bg-white text-zinc-900 shadow-xs font-semibold' : 'text-zinc-600 hover:text-zinc-900'"
            class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-all flex items-center gap-2">
            <i data-lucide="wallet-cards" class="w-3.5 h-3.5"></i>
            <span>Kas Rumah</span>
        </button>
    </div>

    <!-- TAB 1: SPLIT BILL -->
    <div x-show="activeTab === 'split'" class="space-y-4">
        <?php
            $myUnpaidBillsInFinance = [];
            $totalMyUnpaidInFinance = 0;
            foreach ($expenses as $ex) {
                if ($ex['payer_id'] !== $currentUid) {
                    foreach ($ex['participants'] as $pt) {
                        if ($pt['memberId'] === $currentUid && empty($pt['isPaid'])) {
                            $myUnpaidBillsInFinance[] = [
                                'expense' => $ex,
                                'my_amount' => (int)$pt['amount'],
                            ];
                            $totalMyUnpaidInFinance += (int)$pt['amount'];
                            break;
                        }
                    }
                }
            }
        ?>

        <?php if (!empty($myUnpaidBillsInFinance)): ?>
        <div class="p-4 rounded-xl bg-amber-50/80 dark:bg-amber-950/25 border border-amber-200 dark:border-amber-800/50 text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300 flex items-center justify-center font-bold flex-shrink-0 border border-amber-200/50 dark:border-amber-800/50">
                    <i data-lucide="alert-circle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-amber-950 dark:text-amber-200">Tanggungan Patungan Anda: <?= count($myUnpaidBillsInFinance) ?> Tagihan Menunggu Pembayaran</h4>
                    <p class="text-[11px] text-amber-700 dark:text-amber-400">Total yang perlu Anda bayar ke teman kontrakan adalah <strong class="text-amber-900 dark:text-amber-300 font-mono"><?= formatRupiah($totalMyUnpaidInFinance) ?></strong>.</p>
                </div>
            </div>
            <div class="text-xs font-mono font-bold text-amber-900 dark:text-amber-200 bg-white dark:bg-zinc-900 px-3 py-1.5 rounded-lg border border-amber-200 dark:border-amber-800/60 shadow-2xs self-start sm:self-auto">
                Total: <?= formatRupiah($totalMyUnpaidInFinance) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($expenses)): ?>
        <div class="p-12 text-center rounded-xl bg-white border border-zinc-200/80 shadow-xs">
            <i data-lucide="receipt" class="w-8 h-8 text-zinc-400 mx-auto mb-3"></i>
            <h3 class="text-sm font-bold text-zinc-800">Belum Ada Tagihan Split Bill</h3>
            <p class="text-xs text-zinc-500 mt-1 max-w-sm mx-auto">Patungan WiFi atau belanja bahan dapur bersama dapat dicatat dengan tombol "Buat Split Bill".</p>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($expenses as $exp): ?>
            <div class="p-5 rounded-xl bg-white border border-zinc-200/80 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-3 mb-2">
                        <div>
                            <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-zinc-100 text-zinc-700 border border-zinc-200 uppercase tracking-wider">
                                    <?= e($exp['category']) ?>
                                </span>
                                <?php if (!empty($exp['receipt_image'])): ?>
                                <a href="<?= e($exp['receipt_image']) ?>" target="_blank" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-zinc-100 hover:bg-zinc-200 text-zinc-700 border border-zinc-200 transition-colors" title="Lihat Foto Struk / Nota">
                                    <i data-lucide="receipt" class="w-3 h-3 text-zinc-500"></i>
                                    <span>Lihat Struk</span>
                                </a>
                                <?php endif; ?>
                            </div>
                            <h3 class="font-bold text-base text-zinc-900"><?= e($exp['title']) ?></h3>
                            <p class="text-xs text-zinc-500 mt-0.5 font-mono">Ditalangi oleh: <strong class="text-zinc-700"><?= e($exp['payer_name']) ?></strong> · <?= e($exp['date']) ?></p>
                        </div>
                        <div class="text-right">
                            <span class="text-base font-extrabold text-zinc-900 font-mono"><?= formatRupiah($exp['amount']) ?></span>
                            <div class="flex items-center justify-end gap-1.5 mt-1">
                                <?php if ($exp['status'] === 'SETTLED'): ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">Lunas</span>
                                <?php else: ?>
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase">Belum Lunas</span>
                                <?php endif; ?>

                                <?php if (!empty($isAdmin) || $exp['payer_id'] === $currentUid): ?>
                                <button type="button" 
                                        @click="openEditBill(<?= htmlspecialchars(json_encode($exp), ENT_QUOTES) ?>)"
                                        class="p-1 rounded text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                                        title="Edit Tagihan">
                                    <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                </button>
                                <button type="button" 
                                        @click="openDeleteBill(<?= htmlspecialchars(json_encode($exp), ENT_QUOTES) ?>)"
                                        class="p-1 rounded text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                        title="Hapus Tagihan">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Participants List -->
                    <div class="mt-4 pt-3 border-t border-zinc-100">
                        <span class="text-[10px] font-mono uppercase tracking-wider text-zinc-400 block mb-2">Anggota Patungan (<?= count($exp['participants']) ?> Orang):</span>
                        <div class="space-y-1.5">
                            <?php foreach ($exp['participants'] as $p): ?>
                            <?php 
                                $pName = $memberMap[$p['memberId']]['name'] ?? $p['memberId'];
                                $isPaid = !empty($p['isPaid']);
                                $isMe = ($p['memberId'] === $currentUid);
                            ?>
                            <div class="flex items-center justify-between text-xs p-2 rounded-lg <?= $isPaid ? 'bg-zinc-50 text-zinc-400' : 'bg-zinc-50/70 text-zinc-700 border border-zinc-200/60' ?>">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="<?= $isPaid ? 'check-circle-2' : 'clock' ?>" class="w-3.5 h-3.5 <?= $isPaid ? 'text-emerald-600' : 'text-amber-600' ?>"></i>
                                    <span class="font-medium <?= $isMe ? 'text-zinc-900 font-bold' : '' ?>"><?= e($pName) ?><?= $isMe ? ' (Kamu)' : '' ?></span>
                                </div>
                                <div class="flex items-center gap-3 font-mono">
                                    <span class="font-semibold"><?= formatRupiah($p['amount']) ?></span>
                                    <?php if (!$isPaid): ?>
                                    <?php 
                                    $pMember = null;
                                    foreach ($members as $m) {
                                        if ($m['uid'] === $p['memberId']) { $pMember = $m; break; }
                                    }
                                    $waUrl = wa_bill_link($pMember['phone'] ?? '', $exp['title'], $p['amount'], $exp['payer_name']);
                                    ?>
                                    <a href="<?= e($waUrl) ?>" target="_blank"
                                       class="px-2 py-1 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-bold transition-colors inline-flex items-center gap-1"
                                       title="Kirim pengingat tagihan via WhatsApp">
                                        <i data-lucide="message-circle" class="w-3 h-3 text-emerald-600"></i>
                                        <span>WA</span>
                                    </a>
                                    <?php if ($exp['payer_id'] !== $p['memberId']): ?>
                                    <button type="button" 
                                        @click="openQRIS('<?= e($exp['payer_id']) ?>', '<?= e($exp['payer_name']) ?>', <?= (int)$p['amount'] ?>, 'Patungan <?= e($exp['title']) ?> (<?= e($pName) ?>)')"
                                        class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition-colors inline-flex items-center gap-1 shadow-2xs cursor-pointer">
                                        <i data-lucide="qr-code" class="w-3 h-3"></i>
                                        <span>Bayar QRIS</span>
                                    </button>
                                    <?php endif; ?>
                                    <form action="/finance/split-bill/pay" method="POST" class="inline">
                <?= csrf_field() ?>
                                        <input type="hidden" name="expense_id" value="<?= e($exp['id']) ?>">
                                        <input type="hidden" name="member_id" value="<?= e($p['memberId']) ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-zinc-100 hover:bg-zinc-200 text-zinc-700 border border-zinc-200 text-[10px] font-bold transition-colors inline-flex items-center gap-1">
                                            <i data-lucide="check" class="w-3 h-3 text-emerald-600"></i>
                                            <span>Tandai Lunas</span>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check" class="w-3 h-3 text-emerald-600"></i>
                                        <span>Lunas</span>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- TAB 2: SETTLEMENT & NET BALANCE WITH QRIS -->
    <div x-show="activeTab === 'settlement'" class="space-y-6">
        <!-- Settlement Explanation Card -->
        <div class="p-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-zinc-100 text-zinc-700 flex items-center justify-center flex-shrink-0 mt-0.5 border border-zinc-200">
                <i data-lucide="scale" class="w-4 h-4"></i>
            </div>
            <div>
                <h3 class="font-bold text-zinc-900 text-xs">Penyederhanaan Hutang Melingkar (Greedy Net Balance)</h3>
                <p class="text-xs text-zinc-500 mt-0.5 leading-relaxed">
                    Sistem otomatis menghitung posisi bersih tiap penghuni. Jika penghuni A hutang ke B, dan B hutang ke C, sistem menyederhanakan transaksi agar <strong>A langsung transfer ke C</strong> sehingga transaksi seminimal mungkin.
                </p>
            </div>
        </div>

        <!-- Net Position Grid -->
        <div>
            <h3 class="text-xs font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-3">Posisi Saldo Bersih Tiap Penghuni:</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <?php foreach ($netPositions as $pos): ?>
                <?php 
                    $mName = $memberMap[$pos['memberId']]['name'] ?? $pos['memberId'];
                    $amt = $pos['netAmount'];
                    $isPos = $amt > 0;
                    $isNeg = $amt < 0;
                ?>
                <div class="p-3.5 rounded-xl bg-white border border-zinc-200/80 shadow-xs text-center">
                    <p class="text-xs font-semibold text-zinc-700 truncate mb-1"><?= e($mName) ?></p>
                    <p class="text-sm font-extrabold font-mono <?= $isPos ? 'text-emerald-700' : ($isNeg ? 'text-rose-600' : 'text-zinc-400') ?>">
                        <?= $isPos ? '+' : '' ?><?= formatRupiah($amt) ?>
                    </p>
                    <span class="text-[10px] font-mono font-medium <?= $isPos ? 'text-emerald-700' : ($isNeg ? 'text-rose-600' : 'text-zinc-400') ?>">
                        <?= $isPos ? 'Berhak Terima' : ($isNeg ? 'Harus Bayar' : 'Impas (Rp 0)') ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Actionable Settlement Plan Cards -->
        <div>
            <h3 class="text-xs font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-3">Rencana Pelunasan Tercepat:</h3>
            <?php if (empty($settlementPlan)): ?>
            <div class="p-8 text-center rounded-xl bg-white border border-zinc-200/80 shadow-xs">
                <i data-lucide="check-circle-2" class="w-8 h-8 text-emerald-600 mx-auto mb-2"></i>
                <p class="text-sm font-bold text-zinc-800">Semua Hutang Selesai / Impas</p>
                <p class="text-xs text-zinc-500 mt-1">Tidak ada transfer uang yang diperlukan di kontrakan saat ini.</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php foreach ($settlementPlan as $plan): ?>
                <?php 
                    $debtorName = $memberMap[$plan['debtorId']]['name'] ?? $plan['debtorId'];
                    $creditorName = $memberMap[$plan['creditorId']]['name'] ?? $plan['creditorId'];
                    $isMeDebtor = ($plan['debtorId'] === $currentUid);
                    $isMeCreditor = ($plan['creditorId'] === $currentUid);
                    $planKey = $plan['debtorId'] . '_' . $plan['creditorId'];
                    $hasPending = isset($pendingSettlements[$planKey]);
                    $pendingItem = $hasPending ? $pendingSettlements[$planKey] : null;
                ?>
                <div class="p-4 rounded-xl bg-white border border-zinc-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-zinc-100 border border-zinc-200 flex items-center justify-center font-bold text-zinc-700 flex-shrink-0">
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5 text-xs text-zinc-500">
                                <span class="font-bold text-zinc-900"><?= e($debtorName) ?><?= $isMeDebtor ? ' (Kamu)' : '' ?></span>
                                <span>bayar ke</span>
                                <span class="font-bold text-emerald-700"><?= e($creditorName) ?><?= $isMeCreditor ? ' (Kamu)' : '' ?></span>
                            </div>
                            <p class="text-base font-extrabold text-zinc-900 font-mono mt-0.5"><?= formatRupiah($plan['amount']) ?></p>
                        </div>
                    </div>

                    <!-- Settlement Actions -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <?php if ($hasPending): ?>
                            <?php if ($isMeCreditor || !empty($isAdmin)): ?>
                                <form action="/finance/settle/confirm" method="POST" class="inline">
                <?= csrf_field() ?>
                                    <input type="hidden" name="settlement_id" value="<?= e($pendingItem['id'] ?? '') ?>">
                                    <input type="hidden" name="debtor_id" value="<?= e($plan['debtorId']) ?>">
                                    <input type="hidden" name="creditor_id" value="<?= e($plan['creditorId']) ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs flex items-center gap-1.5 transition-colors shadow-xs cursor-pointer">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                        <span>Konfirmasi Diterima (Lunas)</span>
                                    </button>
                                </form>
                            <?php elseif ($isMeDebtor): ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                    <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i>
                                    <span>Menunggu Konfirmasi <?= e($creditorName) ?></span>
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                    <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i>
                                    <span>Menunggu Konfirmasi <?= e($creditorName) ?></span>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($isMeDebtor): ?>
                                <button 
                                    @click="openQRIS('<?= e($plan['creditorId']) ?>', '<?= e($creditorName) ?>', <?= (int)$plan['amount'] ?>, 'Pelunasan <?= e($debtorName) ?> ke <?= e($creditorName) ?>')"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs flex items-center gap-1.5 transition-colors shadow-xs">
                                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i>
                                    <span>Bayar QRIS</span>
                                </button>
                                <form action="/finance/settle/create" method="POST" class="inline">
                <?= csrf_field() ?>
                                    <input type="hidden" name="debtor_id" value="<?= e($plan['debtorId']) ?>">
                                    <input type="hidden" name="creditor_id" value="<?= e($plan['creditorId']) ?>">
                                    <input type="hidden" name="amount" value="<?= (int)$plan['amount'] ?>">
                                    <input type="hidden" name="notes" value="Pelunasan hutang <?= e($debtorName) ?> ke <?= e($creditorName) ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-white hover:bg-zinc-50 border border-zinc-200 text-xs font-semibold text-zinc-700 transition-colors shadow-xs flex items-center gap-1.5">
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        <span>Tandai Sudah Dibayar</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-xs text-zinc-400 font-mono">Belum Dibayar</span>
                                <button 
                                    @click="openQRIS('<?= e($plan['creditorId']) ?>', '<?= e($creditorName) ?>', <?= (int)$plan['amount'] ?>, 'Pelunasan <?= e($debtorName) ?> ke <?= e($creditorName) ?>')"
                                    class="px-2.5 py-1.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs flex items-center gap-1.5 transition-colors">
                                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i>
                                    <span>Lihat QRIS</span>
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Riwayat Pelunasan Antar Penghuni -->
        <div>
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-mono font-semibold text-zinc-500 uppercase tracking-wider">Riwayat Pelunasan Antar Penghuni:</h3>
                <span class="text-[11px] font-mono text-zinc-400"><?= count($settlements) ?> transaksi</span>
            </div>

            <?php if (empty($settlements)): ?>
            <div class="p-8 text-center rounded-xl bg-white border border-zinc-200/80 shadow-xs">
                <i data-lucide="history" class="w-8 h-8 text-zinc-300 mx-auto mb-2"></i>
                <p class="text-sm font-bold text-zinc-800">Belum Ada Riwayat Pelunasan</p>
                <p class="text-xs text-zinc-500 mt-1">Semua konfirmasi transfer atau pembayaran QRIS antar penghuni akan tercatat di sini.</p>
            </div>
            <?php else: ?>
            <div class="bg-white border border-zinc-200/80 rounded-xl overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-zinc-50 border-b border-zinc-200 text-zinc-500 font-mono text-[11px] uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Dari (Pengirim)</th>
                                <th class="px-4 py-3">Kepada (Penerima)</th>
                                <th class="px-4 py-3">Nominal</th>
                                <th class="px-4 py-3">Catatan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            <?php foreach ($settlements as $s): ?>
                            <?php 
                                $isConfirmed = ($s['status'] === 'CONFIRMED');
                                $canConfirm = !$isConfirmed && ($s['creditor_id'] === $currentUid || !empty($isAdmin));
                            ?>
                            <tr class="hover:bg-zinc-50/50 transition-colors">
                                <td class="px-4 py-3 text-zinc-500 font-mono whitespace-nowrap">
                                    <?= date('d M Y H:i', strtotime($s['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3 font-medium text-zinc-900 whitespace-nowrap">
                                    <?= e($s['debtor_name'] ?? $s['debtor_id']) ?>
                                    <?php if ($s['debtor_id'] === $currentUid): ?>
                                        <span class="text-[10px] text-zinc-400 font-normal">(Kamu)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-medium text-zinc-900 whitespace-nowrap">
                                    <span class="text-emerald-700 font-semibold"><?= e($s['creditor_name'] ?? $s['creditor_id']) ?></span>
                                    <?php if ($s['creditor_id'] === $currentUid): ?>
                                        <span class="text-[10px] text-zinc-400 font-normal">(Kamu)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-zinc-900 whitespace-nowrap">
                                    <?= formatRupiah((int)$s['amount']) ?>
                                </td>
                                <td class="px-4 py-3 text-zinc-600 max-w-xs truncate">
                                    <?= e($s['notes'] ?: '-') ?>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <?php if ($isConfirmed): ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check-check" class="w-3 h-3 text-emerald-600"></i>
                                        <span>Lunas Terverifikasi</span>
                                    </span>
                                    <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i data-lucide="clock" class="w-3 h-3 text-amber-600"></i>
                                        <span>Menunggu Konfirmasi</span>
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <?php if ($canConfirm): ?>
                                    <form action="/finance/settle/confirm" method="POST" class="inline">
                <?= csrf_field() ?>
                                        <input type="hidden" name="settlement_id" value="<?= e($s['id']) ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition-colors shadow-xs inline-flex items-center gap-1">
                                            <i data-lucide="check" class="w-3 h-3"></i>
                                            <span>Konfirmasi Diterima</span>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <span class="text-zinc-300">-</span>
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
    </div>

    <!-- TAB 3: BUKU KAS KONTRAKAN -->
    <div x-show="activeTab === 'wallet'" class="space-y-4">
        <div class="p-5 rounded-xl bg-white dark:bg-zinc-800/80 border border-zinc-200/80 dark:border-zinc-700/80 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-zinc-900 dark:text-zinc-100 text-sm flex items-center gap-2">
                    <i data-lucide="wallet-cards" class="w-4 h-4 text-zinc-400"></i>
                    <span>Riwayat Mutasi Kas Bersama</span>
                </h3>
                <a href="/finance/export/cashflow" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-zinc-50 dark:bg-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-600 border border-zinc-200 dark:border-zinc-600 text-zinc-600 dark:text-zinc-200 text-xs font-semibold transition-colors">
                    <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-400"></i>
                    <span>Export CSV</span>
                </a>
            </div>

            <?php if (empty($walletTx)): ?>
            <p class="text-xs text-zinc-400 py-6 text-center">Belum ada catatan mutasi kas.</p>
            <?php else: ?>
            <div class="divide-y divide-zinc-100">
                <?php foreach ($walletTx as $tx): ?>
                <div class="py-2.5 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-semibold text-zinc-800"><?= e($tx['description']) ?></p>
                        <p class="text-zinc-400 text-[11px] font-mono"><?= e($tx['created_at']) ?></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-bold <?= $tx['type'] === 'INCOME' ? 'text-emerald-700' : 'text-rose-600' ?>">
                            <?= $tx['type'] === 'INCOME' ? '+' : '-' ?><?= formatRupiah($tx['amount']) ?>
                        </span>
                        <?php if (!empty($isAdmin)): ?>
                        <form action="/finance/wallet/delete" method="POST" onsubmit="return confirm('Hapus mutasi kas ini?')" class="inline">
                <?= csrf_field() ?>
                            <input type="hidden" name="transaction_id" value="<?= e($tx['id']) ?>">
                            <button type="submit" class="p-1 rounded text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer" title="Hapus Mutasi Kas (Admin)">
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

    <!-- MODAL 1: BUAT SPLIT BILL BARU -->
    <div x-cloak x-show="newBillModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="newBillModal = false" class="w-full max-w-lg bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm">Buat Patungan / Split Bill Baru</h3>
                <button @click="newBillModal = false" class="text-zinc-400 hover:text-zinc-700">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/finance/split-bill/store" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label for="bill_title" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Judul Tagihan</label>
                    <input type="text" id="bill_title" name="title" required placeholder="misal: WiFi Indihome Maret / Beli Gas Bersama"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="bill_amount" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Total Biaya (Rp)</label>
                        <input type="number" id="bill_amount" name="amount" required min="1000" placeholder="350000"
                            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono font-bold text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label for="category" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kategori</label>
                        <select id="category" name="category" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="WIFI">WiFi Internet</option>
                            <option value="ELECTRICITY">Listrik</option>
                            <option value="GROCERIES">Bahan Masak</option>
                            <option value="FOOD">Makan Bareng</option>
                            <option value="MAINTENANCE">Perbaikan Rumah</option>
                            <option value="OTHER">Lainnya</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="payer_id" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Siapa yang Nalanin Uang Dulu?</label>
                    <select id="payer_id" name="payer_id" class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                        <?php foreach ($members as $m): ?>
                        <option value="<?= e($m['uid']) ?>" <?= $m['uid'] === $currentUid ? 'selected' : '' ?>>
                            <?= e($m['name']) ?><?= $m['uid'] === $currentUid ? ' (Saya)' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1.5">Bagi Rata ke Siapa Saja?</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 p-3 rounded-lg bg-zinc-50 border border-zinc-200">
                        <?php foreach ($members as $m): ?>
                        <label class="flex items-center gap-2 text-xs text-zinc-700 cursor-pointer">
                            <input type="checkbox" name="participants[]" value="<?= e($m['uid']) ?>" checked class="rounded border-zinc-300 text-zinc-900">
                            <span><?= e($m['name']) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <label for="bill_receipt_image" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Lampiran Foto Struk / Bukti Bayar (Opsional)
                    </label>
                    <input type="file" id="bill_receipt_image" name="receipt_image" accept="image/jpeg,image/png,image/webp"
                        class="w-full text-xs text-zinc-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 file:text-zinc-700 hover:file:bg-zinc-200 cursor-pointer">
                    <p class="text-[10px] text-zinc-400 font-mono mt-1">Hanya format JPG, PNG, atau WEBP (Maksimal 3MB).</p>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="newBillModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm">Bagi Rata Tagihan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: CATAT KAS KONTRAKAN -->
    <div x-cloak x-show="walletModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="walletModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm">Catat Mutasi Kas Bersama</h3>
                <button @click="walletModal = false" class="text-zinc-400 hover:text-zinc-700">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/finance/wallet/store" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tipe Mutasi</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center justify-center gap-2 p-2 rounded-lg bg-zinc-50 border border-zinc-200 text-xs font-semibold cursor-pointer">
                            <input type="radio" name="type" value="INCOME" checked class="text-emerald-600">
                            <span class="text-emerald-700">+ Uang Masuk</span>
                        </label>
                        <label class="flex items-center justify-center gap-2 p-2 rounded-lg bg-zinc-50 border border-zinc-200 text-xs font-semibold cursor-pointer">
                            <input type="radio" name="type" value="EXPENSE" class="text-rose-600">
                            <span class="text-rose-700">- Uang Keluar</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="w_amount" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nominal (Rp)</label>
                    <input type="number" id="w_amount" name="amount" required min="1000" placeholder="50000"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono font-bold text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label for="description" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Keterangan</label>
                    <input type="text" id="description" name="description" required placeholder="misal: Iuran kas bulanan / Beli sapu & pel"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="walletModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs">Batal</button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm">Simpan Mutasi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: DYNAMIC QRIS VIEWER (EMVCo Tag 54 + CRC16) -->
    <div x-cloak x-show="qrisModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="qrisModal = false" class="w-full max-w-sm bg-white border border-zinc-200 rounded-3xl overflow-hidden shadow-2xl text-center relative">
            
            <!-- Red Official QRIS National Header -->
            <div class="bg-[#ea1c24] text-white py-3 px-5 flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2">
                    <span class="font-extrabold tracking-wider font-sans text-lg leading-none">QRIS</span>
                    <span class="text-[9px] font-mono tracking-widest uppercase bg-white/25 px-1.5 py-0.5 rounded font-bold">PEMBAYARAN NASIONAL</span>
                </div>
                <button @click="qrisModal = false" class="p-1 rounded-full text-white/80 hover:text-white hover:bg-white/20 transition-colors">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="p-5">
                <!-- Loading State -->
                <div x-show="qrisLoading" class="py-12">
                    <div class="w-10 h-10 border-3 border-zinc-900 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
                    <p class="text-xs text-zinc-600 font-mono font-semibold">Menyiapkan QRIS Dinamis & Kunci Nominal Tag 54...</p>
                </div>

                <!-- Error State -->
                <div x-show="!qrisLoading && qrisError" class="py-6">
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center mx-auto mb-3">
                        <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                    </div>
                    <h4 class="font-bold text-zinc-900 text-sm">QRIS Tidak Dapat Ditampilkan</h4>
                    <p class="text-xs text-rose-700 mt-1" x-text="qrisError"></p>
                    <p class="text-[11px] text-zinc-500 mt-3 mb-3">Jika Anda telah melakukan transfer manual melalui rekening/bank, Anda tetap dapat menandai pembayaran:</p>
                    <form action="/finance/settle/create" method="POST" class="mb-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="creditor_id" :value="selectedCreditorId">
                        <input type="hidden" name="amount" :value="selectedAmount">
                        <input type="hidden" name="notes" :value="selectedTitle">
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs flex items-center justify-center gap-2 transition-colors shadow-sm">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                            <span>Saya Sudah Bayar (Tandai Lunas)</span>
                        </button>
                    </form>
                    <button @click="qrisModal = false" class="w-full py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs transition-colors">
                        Tutup
                    </button>
                </div>

                <!-- Success State: Live Dynamic QRIS -->
                <div x-show="!qrisLoading && qrisData">
                    <!-- Merchant Info -->
                    <div class="mb-2">
                        <h3 class="text-base font-extrabold text-zinc-900 truncate" x-text="qrisData ? qrisData.merchantName : ''"></h3>
                        <p class="text-[11px] text-zinc-500 font-mono" x-text="qrisData ? (qrisData.nmid ? 'NMID: ' + qrisData.nmid + ' · ' : '') + 'Kota: ' + qrisData.merchantCity : ''"></p>
                    </div>

                    <!-- QR Container (Optimized high-contrast matrix with 18px quiet zone) -->
                    <div class="bg-white p-2 rounded-2xl inline-block border-2 border-zinc-900 shadow-md my-1 mx-auto">
                        <div id="qris-code-container" class="flex items-center justify-center"></div>
                    </div>

                    <!-- Exact Amount Badge -->
                    <div class="my-3 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
                        <span class="text-[10px] text-emerald-800 block font-mono uppercase font-bold tracking-wider">Nominal Tagihan Pas (Otomatis Terkunci)</span>
                        <p class="text-2xl font-black text-emerald-950 font-mono tracking-tight my-0.5" x-text="qrisData ? 'Rp ' + Number(qrisData.amount).toLocaleString('id-ID') : ''"></p>
                        <div class="flex items-center justify-center gap-1 text-[10px] text-emerald-700 font-mono font-medium">
                            <i data-lucide="check" class="w-3 h-3 text-emerald-600"></i>
                            <span>Tinggal scan, nominal langsung pas tanpa ketik</span>
                        </div>
                    </div>

                    <!-- Quick Tools: Download QRIS & Salin Kode -->
                    <div class="grid grid-cols-2 gap-2 mb-3">
                        <button type="button" @click="downloadQRIS()" 
                                class="py-2 px-3 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors border border-zinc-200">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Simpan Gambar</span>
                        </button>
                        <button type="button" @click="copyQRIS()" 
                                class="py-2 px-3 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-800 text-xs font-semibold flex items-center justify-center gap-1.5 transition-colors border border-zinc-200">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span>Salin Kode</span>
                        </button>
                    </div>

                    <p class="text-[10px] text-zinc-400 font-mono mb-3">
                        Dapat di-scan dengan GoPay, OVO, DANA, ShopeePay, BCA, Mandiri, BRI, BNI & seluruh m-Banking.
                    </p>

                    <!-- Form Tandai Sudah Bayar dari Modal QRIS -->
                    <form action="/finance/settle/create" method="POST" class="mb-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="creditor_id" :value="selectedCreditorId">
                        <input type="hidden" name="amount" :value="selectedAmount">
                        <input type="hidden" name="notes" :value="selectedTitle">
                        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center justify-center gap-2 transition-colors shadow-sm cursor-pointer">
                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                            <span>Konfirmasi Sudah Bayar (Tandai Lunas)</span>
                        </button>
                    </form>

                    <button @click="qrisModal = false" class="w-full py-2 rounded-xl bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL EDIT SPLIT BILL (ADMIN & PEMBUAT TAGIHAN)                           -->
    <!-- ========================================================================= -->
    <div x-show="editBillModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="editBillModal = false" class="w-full max-w-lg bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl overflow-y-auto max-h-[90vh]">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-zinc-900 text-white">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-bold text-zinc-900 text-sm">Edit Tagihan Split Bill</h3>
                        <p class="text-xs text-zinc-500">Perbarui nominal, pembayar, kategori, atau anggota patungan.</p>
                    </div>
                </div>
                <button type="button" @click="editBillModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/finance/split-bill/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="expense_id" :value="editBill.id">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Judul Tagihan</label>
                    <input type="text" name="title" x-model="editBill.title" required
                           class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-semibold focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Total Nominal (Rp)</label>
                        <input type="number" name="amount" x-model="editBill.amount" required min="1000"
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono font-bold focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Kategori</label>
                        <select name="category" x-model="editBill.category"
                                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="WIFI">📶 Tagihan WiFi</option>
                            <option value="LISTRIK">⚡ Token Listrik</option>
                            <option value="AIR">💧 Air Bersih / PDAM</option>
                            <option value="MAKANAN">🍳 Belanja Makanan Bersama</option>
                            <option value="KEBUTUHAN">🛒 Kebutuhan Komunal</option>
                            <option value="LAINNYA">📦 Lain-lain</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Yang Menalangi (Payer)</label>
                        <select name="payer_id" x-model="editBill.payer_id"
                                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <?php foreach ($members as $m): ?>
                            <option value="<?= e($m['uid']) ?>"><?= e($m['name']) ?> (@<?= e($m['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tanggal Tagihan</label>
                        <input type="date" name="date" x-model="editBill.date" required
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Anggota yang Ikut Patungan
                    </label>
                    <div class="space-y-1.5 p-3 rounded-xl bg-zinc-50 border border-zinc-200 max-h-36 overflow-y-auto">
                        <?php foreach ($members as $m): ?>
                        <label class="flex items-center gap-2 text-xs text-zinc-700 cursor-pointer hover:text-zinc-900">
                            <input type="checkbox" name="participants[]" value="<?= e($m['uid']) ?>"
                                   :checked="editBill.participants.includes('<?= e($m['uid']) ?>')"
                                   class="rounded text-zinc-900 border-zinc-300 focus:ring-zinc-900">
                            <span><?= e($m['name']) ?> (@<?= e($m['username']) ?>)</span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Catatan Tambahan (Opsional)</label>
                    <input type="text" name="notes" x-model="editBill.notes" placeholder="Catatan tagihan..."
                           class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="editBillModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL HAPUS SPLIT BILL (ADMIN & PEMBUAT TAGIHAN)                          -->
    <!-- ========================================================================= -->
    <div x-show="deleteBillModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="deleteBillModal = false" class="w-full max-w-sm bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Hapus Tagihan?</h3>
                    <p class="text-xs text-zinc-500" x-text="'Yakin menghapus ' + (selectedBill ? selectedBill.title : '') + '?'"></p>
                </div>
            </div>
            <p class="text-xs text-zinc-600 mb-5 bg-zinc-50 p-3 rounded-lg border border-zinc-200">
                Tagihan ini akan dihapus permanen dan pembagian porsi hutang antar penghuni akan otomatis dikalkulasi ulang.
            </p>
            <form action="/finance/split-bill/delete" method="POST" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="expense_id" :value="selectedBill ? selectedBill.id : ''">
                <button type="button" @click="deleteBillModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm cursor-pointer">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>

</div>
