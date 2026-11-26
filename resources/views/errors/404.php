<div class="py-16 text-center max-w-sm mx-auto">
    <div class="w-12 h-12 rounded-xl bg-zinc-100 border border-zinc-200 text-zinc-600 flex items-center justify-center mx-auto mb-3 shadow-xs">
        <i data-lucide="help-circle" class="w-6 h-6"></i>
    </div>
    <h1 class="text-3xl font-extrabold text-zinc-900 font-mono tracking-tight">404</h1>
    <h2 class="text-sm font-bold text-zinc-700 mt-1">Halaman Tidak Ditemukan</h2>
    <p class="text-xs text-zinc-500 mt-1 mb-5">Halaman atau rute <span class="font-mono text-zinc-800 font-semibold"><?= e($path ?? '') ?></span> tidak tersedia di KontrakanKu.</p>
    <a href="/" class="px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white font-semibold text-xs transition-colors inline-flex items-center gap-1.5 shadow-sm">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
        <span>Kembali ke Dashboard</span>
    </a>
</div>
