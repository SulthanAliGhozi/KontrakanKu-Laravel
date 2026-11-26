<div x-data="{ 
    buyModal: false, 
    importModal: false,
    selectedNeed: null, 
    buyAmount: 0, 
    buyNotes: '',
    editModal: false,
    deleteModal: false,
    editNeed: {
        id: '',
        name: '',
        category: 'UTILITY',
        rotation_type: 'individual',
        unit: 'pcs',
        average_consumption_days: 14,
        status: 'AVAILABLE',
        current_duty_member_ids: [],
        notes: ''
    },
    openEdit(need) {
        this.selectedNeed = need;
        let duty = need.current_duty_member_ids;
        if (typeof duty === 'string') {
            try { duty = JSON.parse(duty); } catch(e) { duty = []; }
        }
        this.editNeed = {
            id: need.id,
            name: need.name,
            category: need.category || 'UTILITY',
            rotation_type: need.rotation_type || 'individual',
            unit: need.unit || 'pcs',
            average_consumption_days: need.average_consumption_days || 14,
            status: need.status || 'AVAILABLE',
            current_duty_member_ids: Array.isArray(duty) ? [...duty] : [],
            notes: need.notes || ''
        };
        this.editModal = true;
    },
    openDelete(need) {
        this.selectedNeed = need;
        this.deleteModal = true;
    }
}" class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-zinc-200">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                <span class="text-[11px] font-mono uppercase tracking-wider text-zinc-600 font-semibold px-2 py-0.5 rounded bg-zinc-100 border border-zinc-200">
                    Katalog Kebutuhan
                </span>
                <span class="text-xs text-zinc-400 font-mono"><?= count($needs) ?> Kebutuhan Terdaftar</span>
                <?php if ($isAdmin): ?>
                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-zinc-900 text-white flex items-center gap-1">
                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                    <span>Akses Penuh Admin</span>
                </span>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Kebutuhan & Giliran Belanja</h1>
            <p class="text-xs sm:text-sm text-zinc-500 mt-0.5">
                Sistem rotasi cerdas komunal (Galon, Gas LPG, Minyak goreng, Token listrik) dengan estimasi habis dan giliran piket otomatis.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap self-start sm:self-auto">
            <a href="/needs/export" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-2xs">
                <i data-lucide="download" class="w-3.5 h-3.5 text-zinc-400"></i>
                <span>Export Rekap (CSV)</span>
            </a>
            <?php if ($isAdmin): ?>
            <button type="button" @click="importModal = true" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700/60 border border-zinc-200 dark:border-zinc-700 text-xs font-semibold text-zinc-700 dark:text-zinc-200 transition-colors shadow-2xs cursor-pointer">
                <i data-lucide="upload" class="w-3.5 h-3.5 text-zinc-400"></i>
                <span>Import CSV</span>
            </button>
            <a href="/needs/create" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-white dark:text-zinc-900 font-semibold text-xs transition-colors shadow-sm cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Kebutuhan</span>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Needs Cards Grid -->
    <?php
        $memberPhoneMap = [];
        foreach ($members as $m) {
            if (!empty($m['phone'])) {
                $memberPhoneMap[$m['uid']] = $m['phone'];
            }
        }
    ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($needs as $need): ?>
        <?php 
            $rawDuty = $need['current_duty_member_ids'] ?? [];
            $dutyIds = is_array($rawDuty) ? $rawDuty : (json_decode($rawDuty, true) ?: []);
            $dutyIds = array_values(array_unique($dutyIds));
            $dutyNames = array_map(fn($id) => $memberMap[$id] ?? $id, $dutyIds);
            $isMyDuty = in_array($currentUid, $dutyIds, true);
            $color = $need['color'] ?? '#3b82f6';
            $isBoughtRecently = !empty($need['last_purchased_at']) && (time() - strtotime($need['last_purchased_at']) < 86400 * 2);
            $isSingleResident = count($members) <= 1;
        ?>
        <div class="rounded-xl bg-white border <?= ($isMyDuty && !$isBoughtRecently) ? 'border-amber-400 ring-2 ring-amber-100' : 'border-zinc-200/80' ?> shadow-xs p-5 flex flex-col justify-between transition-all group">
            <div>
                <!-- Top Info & Admin Action Menu -->
                <div class="flex items-start justify-between gap-3 mb-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-lg flex items-center justify-center font-bold text-white border border-zinc-200 flex-shrink-0" style="background-color: <?= e($color) ?>15; color: <?= e($color) ?>;">
                            <i data-lucide="<?= e($need['icon'] ?? 'package') ?>" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-base text-zinc-900 truncate"><?= e($need['name']) ?></h3>
                            <span class="inline-block text-[11px] font-mono text-zinc-500">
                                <?php 
                                    switch($need['rotation_type']) {
                                        case 'pair': echo '👥 Pasangan (2 Orang)'; break;
                                        case 'subgroup': echo '🍳 Dapur Bersama'; break;
                                        case 'token_group': echo '⚡ Token Listrik'; break;
                                        default: echo '👤 Individu Bergilir'; break;
                                    }
                                ?>
                            </span>
                        </div>
                    </div>

                    <!-- Status Pill & Admin Buttons -->
                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <?php if ($need['status'] === 'EMPTY'): ?>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200 uppercase">Habis</span>
                        <?php elseif ($need['status'] === 'LOW'): ?>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase">Menipis</span>
                        <?php else: ?>
                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">Tersedia</span>
                        <?php endif; ?>

                        <?php if ($isAdmin): ?>
                        <!-- Admin Quick Actions (Edit & Delete) -->
                        <div class="flex items-center gap-1 ml-1 border-l border-zinc-200 pl-2">
                            <button type="button" 
                                    @click="openEdit(<?= htmlspecialchars(json_encode($need), ENT_QUOTES) ?>)"
                                    class="p-1 rounded text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 transition-colors cursor-pointer"
                                    title="Edit Kebutuhan (Admin)">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" 
                                    @click="openDelete(<?= htmlspecialchars(json_encode($need), ENT_QUOTES) ?>)"
                                    class="p-1 rounded text-zinc-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                    title="Hapus Kebutuhan (Admin)">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Purchase Confirmation Pill (if purchased recently) -->
                <?php if ($isBoughtRecently): ?>
                <div class="p-2.5 rounded-lg bg-emerald-50/80 border border-emerald-200/80 mb-3 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
                        <div class="min-w-0">
                            <span class="font-bold text-emerald-900 block truncate">Stok Tersedia (Sudah Dibeli)</span>
                            <span class="text-[10px] text-emerald-700 font-mono block truncate">
                                Oleh <?= e($need['last_purchaser_name'] ?? 'Penghuni') ?> · <?= date('d M H:i', strtotime($need['last_purchased_at'])) ?>
                            </span>
                        </div>
                    </div>
                    <?php if ($need['last_amount'] > 0): ?>
                    <span class="font-mono font-bold text-emerald-800 text-xs flex-shrink-0 ml-2"><?= formatRupiah((int)$need['last_amount']) ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Duty Assigned Box -->
                <div class="p-3 rounded-lg bg-zinc-50 border border-zinc-100 mb-4">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] font-mono uppercase text-zinc-500 tracking-wider">
                            <?= $isBoughtRecently ? 'Giliran Belanja Berikutnya:' : 'Giliran Belanja Sekarang:' ?>
                        </span>
                        <?php if ($isMyDuty): ?>
                        <span class="text-[10px] font-mono px-1.5 py-0.2 rounded font-bold <?= $isBoughtRecently ? 'bg-zinc-200/70 text-zinc-700' : 'bg-amber-100 text-amber-800' ?>">
                            <?= $isSingleResident ? 'Penghuni Tunggal' : 'Giliran Anda!' ?>
                        </span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-6 h-6 rounded bg-zinc-200 text-zinc-700 text-xs font-mono font-bold flex items-center justify-center flex-shrink-0">
                                <?= strtoupper(substr($dutyNames[0] ?? '?', 0, 1)) ?>
                            </div>
                            <p class="text-xs font-semibold truncate <?= ($isMyDuty && !$isBoughtRecently) ? 'text-amber-900 font-bold' : 'text-zinc-800' ?>">
                                <?= !empty($dutyNames) ? e(implode(' & ', $dutyNames)) : 'Belum ditentukan' ?>
                            </p>
                        </div>
                        <?php 
                            $primaryDutyUid = $dutyIds[0] ?? null;
                            $primaryDutyPhone = $primaryDutyUid ? ($memberPhoneMap[$primaryDutyUid] ?? null) : null;
                        ?>
                        <?php if ($primaryDutyPhone && !$isMyDuty && !$isBoughtRecently): ?>
                        <a href="<?= e(wa_duty_link($primaryDutyPhone, $dutyNames[0] ?? 'Kawan', $need['name'])) ?>" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition-colors flex-shrink-0"
                           title="Kirim pengingat WhatsApp ke penanggung jawab">
                            <i data-lucide="message-circle" class="w-3 h-3 text-emerald-600"></i>
                            <span>Ingatkan</span>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php if ($isSingleResident): ?>
                    <p class="text-[10px] text-zinc-400 mt-2 pt-1.5 border-t border-zinc-200/60 font-mono">
                        💡 Giliran tetap pada Anda karena hanya ada 1 penghuni. Tambah anggota di menu <a href="/admin/users" class="underline hover:text-zinc-700 font-semibold">Kelola Penghuni</a> agar giliran bergantian otomatis.
                    </p>
                    <?php endif; ?>
                </div>

                <!-- Consumption Duration & Last Purchase -->
                <div class="space-y-1.5 text-xs font-mono text-zinc-500 mb-5">
                    <div class="flex justify-between">
                        <span>Terakhir Beli:</span>
                        <span class="text-zinc-700 font-medium"><?= $need['last_purchased_at'] ? date('d M Y (H:i)', strtotime($need['last_purchased_at'])) : '-' ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span>Estimasi Habis:</span>
                        <span class="text-zinc-900 font-semibold"><?= $need['expected_depleted_at'] ? date('d M Y', strtotime($need['expected_depleted_at'])) : '14 hari lagi' ?></span>
                    </div>
                    <?php if (isset($need['days_remaining'])): ?>
                    <div class="flex justify-between">
                        <span>Sisa Pemakaian:</span>
                        <span class="font-bold <?= ($need['days_remaining'] ?? 0) <= 2 ? 'text-rose-600' : 'text-zinc-800' ?>">
                            <?= (int)$need['days_remaining'] ?> hari lagi
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action Button -->
            <?php if ($isBoughtRecently): ?>
            <button @click="selectedNeed = <?= htmlspecialchars(json_encode($need), ENT_QUOTES) ?>; buyAmount = <?= (int)($need['last_amount'] ?: 20000) ?>; buyModal = true"
                class="w-full py-2 px-3 rounded-lg text-xs font-semibold transition-all flex items-center justify-center gap-2 cursor-pointer bg-white hover:bg-zinc-50 border border-zinc-200 text-zinc-700 shadow-2xs">
                <i data-lucide="shopping-bag" class="w-3.5 h-3.5 text-zinc-400"></i>
                <span>Catat Pembelian Lagi (Opsional)</span>
            </button>
            <?php else: ?>
            <button @click="selectedNeed = <?= htmlspecialchars(json_encode($need), ENT_QUOTES) ?>; buyAmount = <?= (int)($need['last_amount'] ?: 20000) ?>; buyModal = true"
                class="w-full py-2.5 px-3 rounded-lg text-xs font-semibold transition-all flex items-center justify-center gap-2 cursor-pointer <?= $isMyDuty ? 'bg-zinc-900 hover:bg-zinc-800 text-white shadow-sm' : 'bg-zinc-50 hover:bg-zinc-100 border border-zinc-200 text-zinc-700' ?>">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Tandai Sudah Beli (Oper Giliran)</span>
            </button>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Modal Tandai Sudah Beli -->
    <div x-show="buyModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="buyModal = false" class="w-full max-w-md bg-white border border-zinc-200 rounded-xl p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <h3 class="font-bold text-zinc-900 text-sm flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                    <span>Tandai Sudah Dibeli</span>
                </h3>
                <button @click="buyModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/needs/buy" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="need_id" :value="selectedNeed ? selectedNeed.id : ''">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Barang Kebutuhan</label>
                    <p class="text-xs font-bold text-zinc-900 p-2.5 rounded-lg bg-zinc-50 border border-zinc-200" x-text="selectedNeed ? selectedNeed.name : ''"></p>
                </div>

                <div>
                    <label for="amount" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nominal Pembelian (Rp)</label>
                    <input type="number" id="amount" name="amount" x-model="buyAmount" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono font-bold text-sm focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label for="date" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tanggal Beli</label>
                    <input type="date" id="date" name="date" value="<?= date('Y-m-d') ?>" required
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label for="notes" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Catatan Tambahan (Opsional)</label>
                    <input type="text" id="notes" name="notes" x-model="buyNotes" placeholder="misal: Beli di warung Bu Joko"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div>
                    <label for="receipt_image" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Lampiran Foto Struk / Nota (Opsional)
                    </label>
                    <input type="file" id="receipt_image" name="receipt_image" accept="image/jpeg,image/png,image/webp"
                        class="w-full text-xs text-zinc-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 file:text-zinc-700 hover:file:bg-zinc-200 cursor-pointer">
                    <p class="text-[10px] text-zinc-400 font-mono mt-1">Hanya format JPG, PNG, atau WEBP (Maksimal 3MB).</p>
                </div>

                <div class="pt-2 flex gap-2">
                    <button type="button" @click="buyModal = false" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm cursor-pointer">
                        Simpan & Rotasi Giliran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($isAdmin): ?>
    <!-- ========================================================================= -->
    <!-- MODAL EDIT KEBUTUHAN (ADMIN ONLY)                                         -->
    <!-- ========================================================================= -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="editModal = false" class="w-full max-w-lg bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl overflow-y-auto max-h-[90vh]">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-zinc-100">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-zinc-900 text-white">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <h3 class="font-bold text-zinc-900 text-sm">Edit Data Kebutuhan Komunal</h3>
                        <p class="text-xs text-zinc-500">Perbarui konfigurasi rotasi, giliran piket, dan status stok.</p>
                    </div>
                </div>
                <button type="button" @click="editModal = false" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/needs/update" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="need_id" :value="editNeed.id">

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nama Kebutuhan</label>
                    <input type="text" name="name" x-model="editNeed.name" required
                           class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-semibold focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tipe Rotasi</label>
                        <select name="rotation_type" x-model="editNeed.rotation_type"
                                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                            <option value="individual">👤 Individu (1 Orang)</option>
                            <option value="pair">👥 Pasangan (2 Orang)</option>
                            <option value="subgroup">🍳 Dapur Bersama</option>
                            <option value="token_group">⚡ Token Listrik</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Status Stok</label>
                        <select name="status" x-model="editNeed.status"
                                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-semibold focus:border-zinc-900 focus:outline-none">
                            <option value="AVAILABLE">Tersedia (Aman)</option>
                            <option value="LOW">Menipis (Peringatan)</option>
                            <option value="EMPTY">Habis (Segera Beli)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Satuan</label>
                        <input type="text" name="unit" x-model="editNeed.unit" placeholder="pcs / galon / tabung"
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Estimasi Habis (Hari)</label>
                        <input type="number" name="average_consumption_days" x-model="editNeed.average_consumption_days" min="1" max="365"
                               class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono font-bold focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <!-- Admin Force Assign Duty Holder -->
                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">
                        Pegang Giliran Belanja Saat Ini (Override Admin)
                    </label>
                    <div class="space-y-1.5 p-3 rounded-xl bg-zinc-50 border border-zinc-200 max-h-36 overflow-y-auto">
                        <?php foreach ($members as $m): ?>
                        <label class="flex items-center gap-2 text-xs text-zinc-700 cursor-pointer hover:text-zinc-900">
                            <input type="checkbox" name="current_duty_member_ids[]" value="<?= e($m['uid']) ?>"
                                   :checked="editNeed.current_duty_member_ids.includes('<?= e($m['uid']) ?>')"
                                   class="rounded text-zinc-900 border-zinc-300 focus:ring-zinc-900">
                            <span><?= e($m['name']) ?> (@<?= e($m['username']) ?>)</span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Catatan</label>
                    <textarea name="notes" x-model="editNeed.notes" rows="2" placeholder="Catatan merek atau lokasi beli langganan..."
                              class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex gap-2">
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

    <!-- ========================================================================= -->
    <!-- MODAL HAPUS KEBUTUHAN (ADMIN ONLY)                                        -->
    <!-- ========================================================================= -->
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/50 backdrop-blur-xs">
        <div @click.away="deleteModal = false" class="w-full max-w-sm bg-white border border-zinc-200 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-zinc-900 text-sm">Hapus Kebutuhan?</h3>
                    <p class="text-xs text-zinc-500" x-text="'Yakin ingin menghapus ' + (selectedNeed ? selectedNeed.name : '') + '?'"></p>
                </div>
            </div>
            <p class="text-xs text-zinc-600 mb-5 bg-zinc-50 p-3 rounded-lg border border-zinc-200">
                Tindakan ini akan menghapus data kebutuhan ini beserta riwayat giliran piketnya dari sistem.
            </p>
            <form action="/needs/delete" method="POST" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="need_id" :value="selectedNeed ? selectedNeed.id : ''">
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
    <!-- MODAL IMPORT BELANJA (CSV)                                                -->
    <!-- ========================================================================= -->
    <div x-show="importModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-sm">
        <div @click.away="importModal = false" class="w-full max-w-md bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center justify-between pb-4 border-b border-zinc-100 dark:border-zinc-800">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center">
                        <i data-lucide="upload" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">Import Rekap Belanja</h3>
                        <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Unggah berkas riwayat belanja komunal (CSV).</p>
                    </div>
                </div>
                <button type="button" @click="importModal = false" class="p-1 rounded-lg text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="/needs/import" method="POST" enctype="multipart/form-data" class="space-y-4 mt-4">
                <?= csrf_field() ?>

                <div class="p-3.5 rounded-xl bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/80 dark:border-zinc-700/60 text-xs text-zinc-600 dark:text-zinc-300 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-zinc-800 dark:text-zinc-200">Format Kolom CSV:</span>
                        <a href="/needs/template" class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-bold flex items-center gap-1">
                            <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                            <span>Unduh Template CSV</span>
                        </a>
                    </div>
                    <p class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400">
                        Tanggal (YYYY-MM-DD), Nama Kebutuhan, Nominal (Rp), Catatan
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">Pilih Berkas CSV</label>
                    <input type="file" 
                           name="purchases_file" 
                           accept=".csv,.txt" 
                           required
                           class="w-full text-xs text-zinc-500 dark:text-zinc-400 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-zinc-900 file:text-white dark:file:bg-zinc-100 dark:file:text-zinc-900 hover:file:bg-zinc-800 dark:hover:file:bg-zinc-200 cursor-pointer border border-zinc-200 dark:border-zinc-700 rounded-xl p-1 bg-zinc-50 dark:bg-zinc-800/60">
                    <p class="text-[10px] text-zinc-400 dark:text-zinc-500 font-mono mt-1">Mendukung format CSV dengan pemisah koma atau titik koma (maks. 5MB).</p>
                </div>

                <div class="pt-3 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-end gap-2">
                    <button type="button" @click="importModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-white dark:text-zinc-900 text-xs font-bold shadow-xs transition-colors flex items-center gap-1.5">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Mulai Impor Belanja</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
