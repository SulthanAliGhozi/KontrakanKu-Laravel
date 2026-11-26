<div class="max-w-xl mx-auto space-y-6">
    <div class="flex items-center justify-between pb-4 border-b border-zinc-200">
        <div>
            <div class="text-[11px] font-mono uppercase tracking-wider text-zinc-500 font-semibold mb-1">Konfigurasi</div>
            <h1 class="text-xl font-bold text-zinc-900 tracking-tight"><?= e($title) ?></h1>
            <p class="text-xs text-zinc-500">Atur barang kebutuhan komunal dan skema rotasi anggota.</p>
        </div>
        <a href="/needs" class="text-xs font-semibold text-zinc-600 hover:text-zinc-900 px-3 py-1.5 rounded-lg bg-white border border-zinc-200 shadow-xs">
            Kembali
        </a>
    </div>

    <div class="p-5 rounded-xl bg-white border border-zinc-200/80 shadow-xs">
        <form action="<?= e($action) ?>" method="POST" class="space-y-4">
            <?= csrf_field() ?>
            <div>
                <label for="name" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Nama Kebutuhan</label>
                <input type="text" id="name" name="name" required placeholder="misal: Air Galon Aqua / Gas LPG 3Kg"
                    class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="rotation_type" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Tipe Rotasi</label>
                    <select id="rotation_type" name="rotation_type"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                        <option value="individual">Individu (1 Orang Bergilir - Galon)</option>
                        <option value="pair">Berpasangan (2 Orang Sekaligus - Gas)</option>
                        <option value="subgroup">Sub-Kelompok (Khusus yang Masak - Minyak)</option>
                        <option value="token_group">Kelompok Token Listrik</option>
                    </select>
                </div>
                <div>
                    <label for="average_consumption_days" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Estimasi Habis (Hari)</label>
                    <input type="number" id="average_consumption_days" name="average_consumption_days" value="14" min="1"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono text-xs focus:border-zinc-900 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="color" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Warna Badge</label>
                    <input type="color" id="color" name="color" value="#0284c7"
                        class="w-full h-[36px] rounded-lg bg-white border border-zinc-300 p-1 cursor-pointer">
                </div>
                <div>
                    <label for="unit" class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1">Satuan</label>
                    <input type="text" id="unit" name="unit" value="pcs" placeholder="pcs / galon / tabung / liter"
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none">
                </div>
            </div>

            <!-- Rotation Participants Checkboxes -->
            <div>
                <label class="block text-[11px] font-mono font-semibold text-zinc-500 uppercase tracking-wider mb-1.5">Anggota yang Masuk Giliran Ini</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 p-3 rounded-lg bg-zinc-50 border border-zinc-200 max-h-48 overflow-y-auto">
                    <?php foreach ($members as $m): ?>
                    <label class="flex items-center gap-2 text-xs text-zinc-700 hover:text-zinc-900 cursor-pointer select-none">
                        <input type="checkbox" name="rotation_participants[]" value="<?= e($m['uid']) ?>" checked
                            class="rounded border-zinc-300 text-zinc-900">
                        <span><?= e($m['name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-2 flex gap-2">
                <a href="/needs" class="flex-1 py-2 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-semibold text-xs text-center">Batal</a>
                <button type="submit" class="flex-1 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs shadow-sm">Simpan Kebutuhan</button>
            </div>
        </form>
    </div>
</div>
