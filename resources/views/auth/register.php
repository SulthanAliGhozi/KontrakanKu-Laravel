<div class="mb-5">
    <h2 class="text-lg font-bold text-zinc-900">Daftar Penghuni Baru</h2>
    <p class="text-xs text-zinc-500 mt-0.5">Gabung kontrakan menggunakan kode undangan dari admin.</p>
</div>

<?php if (!empty($error)): ?>
<div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2">
    <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0 text-rose-600"></i>
    <span><?= e($error) ?></span>
</div>
<?php endif; ?>

<form action="/register" method="POST" class="space-y-3.5" x-data="{ showPassword: false }">
                <?= csrf_field() ?>
    <!-- Invite Code with Target House Info -->
    <div class="p-3.5 rounded-xl bg-zinc-50 border border-zinc-200">
        <label for="invite_code" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Kode Undangan Rumah Kontrakan</label>
        <input type="text" id="invite_code" name="invite_code" required
            value="<?= e($invite_code ?? 'KTRK-2026') ?>"
            class="w-full px-3 py-1.5 rounded-lg bg-white border border-zinc-300 text-zinc-900 font-mono font-bold tracking-widest text-center text-sm uppercase focus:border-zinc-900 focus:outline-none"
            placeholder="KTRK-XXXX">
        
        <?php if (!empty($house)): ?>
        <div class="mt-2.5 pt-2 border-t border-zinc-200/80 flex items-center gap-2 text-xs text-emerald-800">
            <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
            <div class="overflow-hidden">
                <span class="font-bold truncate block"><?= e($house['name']) ?></span>
                <span class="text-[10px] text-zinc-500 truncate block"><?= e($house['address']) ?></span>
            </div>
        </div>
        <?php else: ?>
        <p class="text-[10px] text-zinc-400 mt-1 text-center font-mono">Dapatkan kode undangan ini dari admin kontrakan Anda.</p>
        <?php endif; ?>
    </div>

    <div>
        <label for="name" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Nama Lengkap</label>
        <input type="text" id="name" name="name" required
            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"
            placeholder="misal: Rizky Ramadhan">
    </div>

    <div class="grid grid-cols-2 gap-2.5">
        <div>
            <label for="username" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Username</label>
            <input type="text" id="username" name="username" required
                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"
                placeholder="rizky">
        </div>
        <div>
            <label for="phone" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">WhatsApp</label>
            <input type="text" id="phone" name="phone"
                onblur="if(this.value){ var c = this.value.replace(/[^0-9]/g, ''); if(c.startsWith('0')) c = '62' + c.slice(1); else if(c.startsWith('8')) c = '62' + c; this.value = c; }"
                class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs font-mono focus:border-zinc-900 focus:outline-none"
                placeholder="0812xxxx / 62812xxxx">
            <span class="text-[10px] text-zinc-400 font-mono">Otomatis diubah ke 628xxx</span>
        </div>
    </div>

    <div>
        <label for="email" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Email</label>
        <input type="email" id="email" name="email" required
            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"
            placeholder="rizky@gmail.com">
    </div>

    <div>
        <label for="password" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Kata Sandi</label>
        <div class="relative">
            <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required
                class="w-full px-3 py-2 pr-10 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none"
                placeholder="Minimal 6 karakter">
            <button type="button" 
                    @click="showPassword = !showPassword" 
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-zinc-400 hover:text-zinc-700 transition-colors cursor-pointer"
                    title="Tampilkan / Sembunyikan Sandi">
                <i data-lucide="eye" x-show="!showPassword" class="w-4 h-4"></i>
                <i data-lucide="eye-off" x-show="showPassword" x-cloak class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    <button type="submit" class="w-full mt-2 py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors flex items-center justify-center gap-2 shadow-sm">
        <span>Daftar Sekarang</span>
        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
    </button>
</form>

<div class="mt-5 pt-4 border-t border-zinc-100 text-center">
    <p class="text-xs text-zinc-500">
        Sudah terdaftar?
        <a href="/login" class="text-zinc-900 hover:underline font-semibold ml-1">Masuk ke Akun</a>
    </p>
</div>
