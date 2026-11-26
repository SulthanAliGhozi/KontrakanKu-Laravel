<!DOCTYPE html>
<html lang="id" class="h-full bg-[#f8f9fa] dark:bg-zinc-950 text-zinc-800 dark:text-zinc-200">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= e($title ?? 'Masuk — KontrakanKu') ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='26' fill='%2318181b'/><g transform='translate(19, 19) scale(2.58)' fill='none' stroke='%23ffffff' stroke-width='2.3' stroke-linecap='round' stroke-linejoin='round'><path d='M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'/><path d='M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8'/></g></svg>">
    
    <!-- PWA Manifest & Icons -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#18181b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="KontrakanKu">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    
    <!-- Dark Mode Initializer -->
    <script>
        (function() {
            var saved = localStorage.getItem('kontrakan_theme');
            if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (CDN Standalone - Zero NPM needed) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class'
        }
    </script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .lucide { stroke-width: 1.5px !important; }
        [x-cloak] { display: none !important; }

        html.dark {
            color-scheme: dark;
            background-color: #09090b !important;
        }
        html.dark body {
            background-color: #09090b !important;
            color: #e4e4e7 !important;
        }
        html.dark .bg-white {
            background-color: #18181b !important;
        }
        html.dark .border-zinc-200, html.dark .border-zinc-200\/90, html.dark .border-zinc-100 {
            border-color: #27272a !important;
        }
        html.dark .text-zinc-900 {
            color: #fafafa !important;
        }
        html.dark .text-zinc-800 {
            color: #f4f4f5 !important;
        }
        html.dark .text-zinc-700 {
            color: #e4e4e7 !important;
        }
        html.dark .text-zinc-500 {
            color: #a1a1aa !important;
        }
        html.dark .hover\:bg-zinc-50:hover,
        html.dark .hover\:bg-zinc-100:hover,
        html.dark .hover\:bg-zinc-200:hover {
            background-color: #27272a !important;
            color: #ffffff !important;
        }
        html.dark .hover\:text-zinc-900:hover,
        html.dark .hover\:text-zinc-800:hover {
            color: #ffffff !important;
        }
        html.dark input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]),
        html.dark select,
        html.dark textarea {
            background-color: #18181b !important;
            border-color: #3f3f46 !important;
            color: #fafafa !important;
        }

        /* Silky-Smooth Dark / Light Mode Transition */
        html.theme-transitioning,
        html.theme-transitioning *,
        html.theme-transitioning *::before,
        html.theme-transitioning *::after {
            transition: background-color 320ms cubic-bezier(0.4, 0, 0.2, 1),
                        border-color 320ms cubic-bezier(0.4, 0, 0.2, 1),
                        color 260ms cubic-bezier(0.4, 0, 0.2, 1),
                        fill 260ms cubic-bezier(0.4, 0, 0.2, 1),
                        stroke 260ms cubic-bezier(0.4, 0, 0.2, 1),
                        box-shadow 320ms cubic-bezier(0.4, 0, 0.2, 1) !important;
            transition-delay: 0s !important;
        }

        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: 320ms;
            animation-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>
<body class="min-h-full flex items-center justify-center p-4 bg-[#f8f9fa] dark:bg-zinc-950 relative"
      x-data="{
          theme: localStorage.getItem('kontrakan_theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'),
          get isDark() { return this.theme === 'dark'; },
          toggleTheme() {
              this.theme = this.theme === 'dark' ? 'light' : 'dark';
              localStorage.setItem('kontrakan_theme', this.theme);
              document.documentElement.classList.add('theme-transitioning');
              if (this.theme === 'dark') {
                  document.documentElement.classList.add('dark');
              } else {
                  document.documentElement.classList.remove('dark');
              }
              this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
              setTimeout(() => {
                  document.documentElement.classList.remove('theme-transitioning');
              }, 350);
          }
      }">
    <!-- Floating Dark/Light Toggle -->
    <div class="fixed top-4 right-4 z-50">
        <button type="button" 
                @click="toggleTheme()" 
                class="relative w-9 h-9 rounded-xl bg-white dark:bg-zinc-900 text-zinc-600 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white border border-zinc-200 dark:border-zinc-800 transition-all duration-300 flex items-center justify-center cursor-pointer shadow-xs overflow-hidden"
                :title="isDark ? 'Mode Terang' : 'Mode Gelap'">
            <span x-show="isDark" x-cloak class="text-amber-400">
                <i data-lucide="sun" class="w-4 h-4"></i>
            </span>
            <span x-show="!isDark" class="text-zinc-600">
                <i data-lucide="moon" class="w-4 h-4"></i>
            </span>
        </button>
    </div>

    <div class="w-full max-w-sm">
        <!-- Logo & Header -->
        <div class="text-center mb-8">
            <div class="inline-flex w-10 h-10 rounded-xl bg-zinc-900 text-white items-center justify-center mb-3 shadow-sm">
                <i data-lucide="home" class="w-5 h-5 text-white"></i>
            </div>
            <h1 class="text-xl font-extrabold tracking-tight text-zinc-900">KontrakanKu</h1>
            <p class="text-xs text-zinc-500 mt-0.5">Manajemen Rumah & Keuangan Bersama</p>
        </div>

        <!-- Auth Card -->
        <div class="bg-white border border-zinc-200/90 rounded-2xl p-6 sm:p-7 shadow-xs">
            <?= $content ?>
        </div>

        <p class="text-center text-[11px] font-mono text-zinc-400 mt-6">
            &copy; <?= date('Y') ?> KontrakanKu · Sistem Manajemen Rumah Kontrakan
        </p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>
