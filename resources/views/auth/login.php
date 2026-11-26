<div class="mb-5">
    <h2 class="text-lg font-bold text-zinc-900">Masuk ke Kontrakan</h2>
    <p class="text-xs text-zinc-500 mt-0.5">Masukkan username atau email penghuni untuk melanjutkan.</p>
</div>

<?php if (!empty($error)): ?>
<div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2">
    <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0 text-rose-600"></i>
    <span><?= e($error) ?></span>
</div>
<?php endif; ?>

<?php if (!empty($success)): ?>
<div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
    <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0 text-emerald-600"></i>
    <span><?= e($success) ?></span>
</div>
<?php endif; ?>

<form action="/login" method="POST" class="space-y-4" x-data="{ showPassword: false }">
                <?= csrf_field() ?>
    <div>
        <label for="identifier" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider mb-1">Email / Username</label>
        <input type="text" id="identifier" name="identifier" required autofocus
            value="<?= e($_POST['identifier'] ?? '') ?>"
            class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none transition-colors"
            placeholder="Masukkan username atau email Anda">
    </div>

    <div>
        <div class="flex items-center justify-between mb-1">
            <label for="password" class="block text-[11px] font-mono font-semibold text-zinc-600 uppercase tracking-wider">Kata Sandi</label>
        </div>
        <div class="relative">
            <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required
                class="w-full px-3 py-2 pr-10 rounded-lg bg-white border border-zinc-300 text-zinc-900 text-xs focus:border-zinc-900 focus:outline-none transition-colors"
                placeholder="Masukkan kata sandi">
            <button type="button" 
                    @click="showPassword = !showPassword" 
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-zinc-400 hover:text-zinc-700 transition-colors cursor-pointer"
                    title="Tampilkan / Sembunyikan Sandi">
                <i data-lucide="eye" x-show="!showPassword" class="w-4 h-4"></i>
                <i data-lucide="eye-off" x-show="showPassword" x-cloak class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    <button type="submit" class="w-full mt-2 py-2.5 px-4 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors flex items-center justify-center gap-2 shadow-sm cursor-pointer">
        <span>Masuk Sekarang</span>
        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
    </button>
</form>

<div class="mt-5 pt-4 border-t border-zinc-100 text-center">
    <p class="text-xs text-zinc-500">
        Penghuni baru?
        <a href="/register" class="text-zinc-900 hover:underline font-semibold ml-1">Daftar dengan Kode Undangan</a>
    </p>
</div>
