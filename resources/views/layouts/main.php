<!DOCTYPE html>
<html lang="id" class="h-full bg-[#f8f9fa] dark:bg-zinc-950 text-zinc-800 dark:text-zinc-200">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($title ?? 'KontrakanKu — Manajemen Rumah & Keuangan Bersama') ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='26' fill='%2318181b'/><g transform='translate(19, 19) scale(2.58)' fill='none' stroke='%23ffffff' stroke-width='2.3' stroke-linecap='round' stroke-linejoin='round'><path d='M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'/><path d='M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8'/></g></svg>">
    
    <!-- PWA (Progressive Web App) Manifest & Mobile Meta -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#18181b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="KontrakanKu">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    
    <!-- Dark Mode Initializer (Zero-flicker sync before render) -->
    <script>
        (function() {
            var saved = localStorage.getItem('kontrakan_theme');
            if (saved === 'dark' || (!saved && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();

        // Proactive PWA Cache Management & Fast Invalidation
        const CURRENT_APP_VERSION = 'v8';
        if (window.localStorage) {
            const lastVer = localStorage.getItem('kontrakan_pwa_version');
            if (lastVer && lastVer !== CURRENT_APP_VERSION) {
                localStorage.setItem('kontrakan_pwa_version', CURRENT_APP_VERSION);
                if ('caches' in window) {
                    caches.keys().then(function(names) {
                        return Promise.all(names.map(function(n) { return caches.delete(n); }));
                    });
                }
            } else if (!lastVer) {
                localStorage.setItem('kontrakan_pwa_version', CURRENT_APP_VERSION);
            }
        }

        // Register Service Worker for Offline Shell & PWA Performance
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js?v=8').then(function(reg) {
                    if (reg) {
                        reg.update();
                        reg.addEventListener('updatefound', function() {
                            var newWorker = reg.installing;
                            if (newWorker) {
                                newWorker.addEventListener('statechange', function() {
                                    if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                        window.location.reload();
                                    }
                                });
                            }
                        });
                    }
                }).catch(function(err) {
                    console.log('[PWA SW] Registration failed:', err);
                });
            });

            // Automatically reload when a new service worker takes over to apply instant updates
            var refreshing = false;
            navigator.serviceWorker.addEventListener('controllerchange', function() {
                if (!refreshing) {
                    refreshing = true;
                    window.location.reload();
                }
            });

            navigator.serviceWorker.addEventListener('message', function(event) {
                if (event.data && event.data.type === 'KONTRAKAN_SW_ACTIVATED') {
                    if (!refreshing) {
                        refreshing = true;
                        window.location.reload();
                    }
                }
            });
        }
    </script>

    <!-- Fonts: Plus Jakarta Sans & JetBrains Mono for numbers -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (CDN Standalone - Zero NPM needed) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            500: '#16a34a',
                            600: '#15803d',
                            700: '#166534',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Leaflet Maps Assets (Local with CDN Fallback) -->
    <link rel="stylesheet" href="/assets/leaflet/leaflet.css">
    <script src="/assets/leaflet/leaflet.js"></script>

    <!-- Global WhatsApp Phone Normalizer (628xxx format) -->
    <script>
        window.formatWhatsApp = function(phone) {
            if (!phone) return '';
            var clean = String(phone).replace(/[^0-9]/g, '');
            if (clean.indexOf('00') === 0) clean = clean.substring(2);
            if (clean.indexOf('0') === 0) return '62' + clean.substring(1);
            if (clean.indexOf('8') === 0) return '62' + clean;
            return clean;
        };
    </script>
    
    <!-- Alpine.js (Reactive UI without build step) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- AOS / SOA (Scroll Of Animation) Engine -->
    <link rel="stylesheet" href="/css/aos.css">
    <script src="/js/aos.js"></script>

    <!-- Client-side QRCode & Barcode Libraries (Local High-Performance Engine) -->
    <script src="/js/easy.qrcode.min.js"></script>
    <script src="/js/jsQR.min.js"></script>

    <!-- KontrakanKu Real-time Live Engine (Zero-Refresh BroadcastChannel & SSE Sync) -->
    <script src="/js/realtime-engine.js?v=8"></script>

    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
            padding-top: env(safe-area-inset-top, 0px);
            padding-bottom: env(safe-area-inset-bottom, 0px);
            padding-left: env(safe-area-inset-left, 0px);
            padding-right: env(safe-area-inset-right, 0px);
        }
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #f1f3f5; }
        ::-webkit-scrollbar-thumb { background: #d0d7de; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #adb5bd; }

        /* SOA (Scroll Of Animation) High-Performance Hardware Transitions */
        [data-aos], [data-soa] {
            pointer-events: auto;
            transition-property: opacity, transform !important;
            transition-duration: 520ms !important;
            transition-timing-function: cubic-bezier(0.16, 1, 0.3, 1) !important;
            will-change: opacity, transform;
        }
        @media (prefers-reduced-motion: reduce) {
            [data-aos], [data-soa] {
                transition: none !important;
                transform: none !important;
                opacity: 1 !important;
            }
        }
        
        /* Dark Mode Scrollbars & Smart Theme Adaptation */
        html.dark {
            color-scheme: dark;
            background-color: #09090b !important;
        }
        html.dark body {
            background-color: #09090b !important;
            color: #e4e4e7 !important;
        }
        html.dark ::-webkit-scrollbar-track { background: #18181b; }
        html.dark ::-webkit-scrollbar-thumb { background: #3f3f46; border-radius: 4px; }
        html.dark ::-webkit-scrollbar-thumb:hover { background: #52525b; }

        /* Surfaces & Header */
        html.dark aside,
        html.dark .bg-white {
            background-color: #18181b !important;
        }
        html.dark header,
        html.dark .bg-white\/90,
        html.dark .bg-white\/95,
        html.dark .bg-white\/80,
        html.dark .bg-white\/70 {
            background-color: rgba(24, 24, 27, 0.95) !important;
            border-color: #27272a !important;
        }
        html.dark .bg-zinc-50, 
        html.dark .bg-zinc-50\/50, 
        html.dark .bg-zinc-50\/60, 
        html.dark .bg-zinc-50\/70, 
        html.dark .bg-zinc-50\/80 {
            background-color: #121215 !important;
        }
        html.dark .bg-zinc-100, 
        html.dark .bg-zinc-100\/80, 
        html.dark .bg-zinc-100\/90 {
            background-color: #27272a !important;
        }
        html.dark .border-zinc-200, 
        html.dark .border-zinc-200\/60, 
        html.dark .border-zinc-200\/80, 
        html.dark .border-zinc-200\/90, 
        html.dark .border-zinc-100 {
            border-color: #27272a !important;
        }
        html.dark .border-zinc-300 {
            border-color: #3f3f46 !important;
        }

        /* Base Typography */
        html.dark .text-zinc-900 {
            color: #fafafa !important;
        }
        html.dark .text-zinc-800 {
            color: #f4f4f5 !important;
        }
        html.dark .text-zinc-700 {
            color: #e4e4e7 !important;
        }
        html.dark .text-zinc-600 {
            color: #d4d4d8 !important;
        }
        html.dark .text-zinc-500 {
            color: #a1a1aa !important;
        }

        /* 
         * CRITICAL HOVER FIXES FOR DARK MODE:
         * Prevents white/light hover backgrounds from drowning out text.
         */
        html.dark .hover\:bg-zinc-50:hover,
        html.dark .hover\:bg-zinc-50\/50:hover,
        html.dark .hover\:bg-zinc-50\/70:hover,
        html.dark .hover\:bg-zinc-50\/80:hover,
        html.dark .hover\:bg-zinc-100:hover,
        html.dark .hover\:bg-zinc-100\/80:hover,
        html.dark .hover\:bg-zinc-100\/90:hover,
        html.dark .hover\:bg-zinc-200:hover,
        html.dark .hover\:bg-zinc-200\/60:hover,
        html.dark .hover\:bg-white:hover {
            background-color: #27272a !important;
        }

        html.dark .hover\:text-zinc-900:hover,
        html.dark .hover\:text-zinc-800:hover,
        html.dark .hover\:text-zinc-700:hover,
        html.dark .hover\:text-white:hover {
            color: #ffffff !important;
        }

        /* Ensure text inside hovered item turns bright white */
        html.dark .hover\:bg-zinc-50:hover .text-zinc-600,
        html.dark .hover\:bg-zinc-50:hover .text-zinc-500,
        html.dark .hover\:bg-zinc-50:hover .text-zinc-400,
        html.dark .hover\:bg-zinc-100:hover .text-zinc-600,
        html.dark .hover\:bg-zinc-100:hover .text-zinc-500,
        html.dark .hover\:bg-zinc-100:hover .text-zinc-400,
        html.dark .hover\:bg-zinc-100\/80:hover .text-zinc-600,
        html.dark .hover\:bg-zinc-100\/80:hover .text-zinc-500,
        html.dark .hover\:bg-zinc-100\/80:hover .text-zinc-400,
        html.dark .hover\:bg-zinc-200:hover .text-zinc-600,
        html.dark .hover\:bg-zinc-200:hover .text-zinc-500,
        html.dark .hover\:bg-zinc-200:hover .text-zinc-400 {
            color: #ffffff !important;
        }

        html.dark .group:hover .group-hover\:text-zinc-700,
        html.dark .group:hover .group-hover\:text-zinc-800,
        html.dark .group:hover .group-hover\:text-zinc-900 {
            color: #ffffff !important;
        }

        /* Status Badges & Alerts */
        html.dark .bg-amber-50, html.dark .bg-amber-50\/40 {
            background-color: rgba(245, 158, 11, 0.12) !important;
            border-color: rgba(245, 158, 11, 0.3) !important;
            color: #fcd34d !important;
        }
        html.dark .bg-emerald-50 {
            background-color: rgba(16, 185, 129, 0.12) !important;
            border-color: rgba(16, 185, 129, 0.3) !important;
            color: #6ee7b7 !important;
        }
        html.dark .bg-rose-50 {
            background-color: rgba(244, 63, 94, 0.12) !important;
            border-color: rgba(244, 63, 94, 0.3) !important;
            color: #fda4af !important;
        }
        html.dark .bg-blue-50, html.dark .bg-sky-50 {
            background-color: rgba(59, 130, 246, 0.12) !important;
            border-color: rgba(59, 130, 246, 0.3) !important;
            color: #93c5fd !important;
        }

        html.dark .divide-zinc-100 > :not([hidden]) ~ :not([hidden]),
        html.dark .divide-zinc-200 > :not([hidden]) ~ :not([hidden]) {
            border-color: #27272a !important;
        }

        /* Form elements */
        html.dark input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]),
        html.dark select,
        html.dark textarea {
            background-color: #18181b !important;
            border-color: #3f3f46 !important;
            color: #fafafa !important;
        }
        html.dark input::placeholder,
        html.dark textarea::placeholder {
            color: #71717a !important;
        }
        html.dark .shadow-xs, html.dark .shadow-sm, html.dark .shadow-md, html.dark .shadow-lg, html.dark .shadow-xl {
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.5) !important;
        }

        /* Thin line icon stroke override */
        .lucide { stroke-width: 1.5px !important; }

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

        /* View Transition Cross-Fade Animation */
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: 320ms;
            animation-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>
<body class="min-h-full bg-[#f8f9fa] dark:bg-zinc-950 text-zinc-800 dark:text-zinc-200 antialiased selection:bg-zinc-200 selection:text-zinc-900" 
      data-user-uid="<?= e(\App\Core\Auth::uid() ?? '') ?>"
      data-house-id="<?= e(\App\Core\Auth::houseId() ?? '') ?>"
      x-data="{ 
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('kontrakan_sidebar_collapsed') === 'true',
          theme: localStorage.getItem('kontrakan_theme') || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'),
          get isDark() { return this.theme === 'dark'; },
          toggleTheme(event) {
              const nextTheme = this.theme === 'dark' ? 'light' : 'dark';
              const applyTheme = () => {
                  this.theme = nextTheme;
                  localStorage.setItem('kontrakan_theme', this.theme);
                  if (this.theme === 'dark') {
                      document.documentElement.classList.add('dark');
                  } else {
                      document.documentElement.classList.remove('dark');
                  }
                  this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
              };

              // Use modern View Transitions API if supported, with smooth CSS fallback
              if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                  document.documentElement.classList.add('theme-transitioning');
                  document.startViewTransition(() => {
                      applyTheme();
                  }).finished.finally(() => {
                      setTimeout(() => {
                          document.documentElement.classList.remove('theme-transitioning');
                      }, 100);
                  });
              } else {
                  document.documentElement.classList.add('theme-transitioning');
                  applyTheme();
                  setTimeout(() => {
                      document.documentElement.classList.remove('theme-transitioning');
                  }, 350);
              }
          },
          toggleSidebar() {
              if (window.innerWidth >= 1024) {
                  this.sidebarCollapsed = !this.sidebarCollapsed;
                  localStorage.setItem('kontrakan_sidebar_collapsed', this.sidebarCollapsed);
              } else {
                  this.sidebarOpen = !this.sidebarOpen;
              }
          }
      }"
      @close-mobile-sidebar.window="sidebarOpen = false"
      @keydown.window.ctrl.b.prevent="toggleSidebar()">

    <!-- SPA Top Progress Bar (GitHub / Filament style) -->
    <div id="spa-progress-bar" 
         class="fixed top-0 left-0 h-[2.5px] bg-gradient-to-r from-emerald-500 via-teal-400 to-emerald-300 z-[9999] pointer-events-none transition-all duration-300 ease-out opacity-0 w-0 shadow-[0_0_10px_rgba(16,185,129,0.9)]">
    </div>

    <?php 
        $currentUser = \App\Core\Auth::user(); 
        $currentUri = $_SERVER['REQUEST_URI'] ?? '/';
    ?>

    <!-- ========================================================================= -->
    <!-- 1. LEFT SIDEBAR (Clean Modern Light - Collapsible Desktop & Drawer Mobile) -->
    <!-- ========================================================================= -->
    
    <!-- Mobile Backdrop Overlay -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" 
         class="fixed inset-0 z-40 bg-zinc-900/40 backdrop-blur-sm lg:hidden transition-opacity"></div>

    <!-- The Sidebar Shell -->
    <aside :class="[
             sidebarOpen ? 'translate-x-0' : '-translate-x-full',
             sidebarCollapsed ? 'lg:-translate-x-full' : 'lg:translate-x-0'
           ]"
           class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-zinc-900 border-r border-zinc-200/80 dark:border-zinc-800 flex flex-col justify-between transition-transform duration-300 ease-in-out shadow-sm lg:shadow-none">
        
        <!-- Top Section: Brand & House Context -->
        <div class="flex-shrink-0">
            <!-- Brand Bar -->
            <div class="h-16 px-5 border-b border-zinc-100 dark:border-zinc-800 flex items-center justify-between">
                <a href="/" class="flex items-center gap-2.5 group">
                    <div class="w-8 h-8 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center font-bold text-sm tracking-tighter">
                        <i data-lucide="home" class="w-4 h-4 text-white dark:text-zinc-900"></i>
                    </div>
                    <div>
                        <span class="font-extrabold text-base tracking-tight text-zinc-900 dark:text-zinc-100">KontrakanKu</span>
                    </div>
                </a>

                <!-- Toggle/Close Button -->
                <button @click="toggleSidebar()" 
                        type="button"
                        title="Tutup Sidebar" 
                        class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors cursor-pointer">
                    <i data-lucide="panel-left-close" class="w-4 h-4 hidden lg:block"></i>
                    <i data-lucide="x" class="w-4 h-4 lg:hidden"></i>
                </button>
            </div>

            <!-- Active House Context Capsule -->
            <div class="px-4 py-3 border-b border-zinc-100 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-800/40">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 overflow-hidden">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                        <div class="overflow-hidden">
                            <p class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 truncate"><?= e($currentUser['house_name'] ?? 'Rumah Kontrakan') ?></p>
                            <p class="text-[10px] font-mono text-zinc-400 truncate">Kode: <?= e($currentUser['house_invite_code'] ?? 'KTRK-2026') ?></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 flex-shrink-0">
                        <button onclick="navigator.clipboard.writeText('<?= e($currentUser['house_invite_code'] ?? 'MRKS-WRNG') ?>'); alert('Kode kontrakan disalin: <?= e($currentUser['house_invite_code'] ?? 'MRKS-WRNG') ?>');" 
                                title="Salin Kode Undangan Kontrakan" class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 hover:bg-zinc-200/60 dark:hover:bg-zinc-700 transition-colors cursor-pointer">
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        </button>
                        <button onclick="const base = (window.getShareBaseUrl ? window.getShareBaseUrl() : window.location.origin); const link = base + '/register?invite_code=<?= e($currentUser['house_invite_code'] ?? 'MRKS-WRNG') ?>'; navigator.clipboard.writeText(link); alert('Tautan registrasi berhasil disalin:\n' + link);" 
                                title="Salin Tautan Registrasi Penghuni Baru" class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 hover:bg-zinc-200/60 dark:hover:bg-zinc-700 transition-colors cursor-pointer">
                            <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Middle Section: Scrollable Grouped Navigation Links (Collapsible Accordion Dropdowns) -->
        <?php
            $isGroupActiveIkhtisar = ($currentUri === '/');
            $isGroupActiveKeuangan = (str_starts_with($currentUri, '/finance') || str_starts_with($currentUri, '/personal-finance') || str_starts_with($currentUri, '/electricity'));
            $isGroupActiveAktivitas = (str_starts_with($currentUri, '/needs') || str_starts_with($currentUri, '/chores') || str_starts_with($currentUri, '/calendar'));
            $isGroupActiveKomunitas = (str_starts_with($currentUri, '/bulletin') || str_starts_with($currentUri, '/maintenance'));
            $isGroupActiveAkun = (str_starts_with($currentUri, '/profile'));
            $isGroupActiveAdmin = (str_starts_with($currentUri, '/admin/users') || str_starts_with($currentUri, '/admin/backup'));
        ?>
        <div class="flex-1 overflow-y-auto px-3 py-2.5 space-y-2.5 scrollbar-thin pb-8">
            <!-- Group 1: Ikhtisar -->
            <div x-data="{ 
                     open: <?= $isGroupActiveIkhtisar ? 'true' : "(localStorage.getItem('kontrakan_group_ikhtisar') === 'true')" ?>,
                     toggle() {
                         this.open = !this.open;
                         localStorage.setItem('kontrakan_group_ikhtisar', this.open);
                     }
                 }" 
                 data-nav-group="ikhtisar"
                 class="space-y-1">
                <button @click="toggle()" 
                        type="button"
                        title="Buka / Tutup Ikhtisar"
                        class="w-full flex items-center justify-between px-2.5 py-1 text-[10px] font-mono uppercase tracking-wider text-zinc-400 dark:text-zinc-500 font-bold hover:text-zinc-700 dark:hover:text-zinc-300 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/60 rounded-md transition-colors cursor-pointer select-none group">
                    <span class="flex items-center gap-1.5">
                        <span>Ikhtisar</span>
                        <?php if ($isGroupActiveIkhtisar): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0 animate-pulse" title="Halaman aktif di grup ini"></span>
                        <?php endif; ?>
                    </span>
                    <i data-lucide="chevron-down" 
                       class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300 transition-transform duration-200" 
                       :class="open ? 'rotate-0' : '-rotate-90'"></i>
                </button>

                <div :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'" 
                     class="grid transition-all duration-200 ease-in-out">
                    <div class="overflow-hidden">
                        <nav class="space-y-0.5 pt-0.5">
                            <a href="/" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= ($currentUri === '/' ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="layout-grid" class="w-4 h-4 <?= ($currentUri === '/' ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Dashboard</span>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Group 2: Keuangan & Kas -->
            <div x-data="{ 
                     open: <?= $isGroupActiveKeuangan ? 'true' : "(localStorage.getItem('kontrakan_group_keuangan') === 'true')" ?>,
                     toggle() {
                         this.open = !this.open;
                         localStorage.setItem('kontrakan_group_keuangan', this.open);
                     }
                 }" 
                 data-nav-group="keuangan"
                 class="space-y-1">
                <button @click="toggle()" 
                        type="button"
                        title="Buka / Tutup Keuangan & Kas"
                        class="w-full flex items-center justify-between px-2.5 py-1 text-[10px] font-mono uppercase tracking-wider text-zinc-400 dark:text-zinc-500 font-bold hover:text-zinc-700 dark:hover:text-zinc-300 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/60 rounded-md transition-colors cursor-pointer select-none group">
                    <span class="flex items-center gap-1.5">
                        <span>Keuangan & Kas</span>
                        <?php if ($isGroupActiveKeuangan): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0 animate-pulse" title="Halaman aktif di grup ini"></span>
                        <?php endif; ?>
                    </span>
                    <i data-lucide="chevron-down" 
                       class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300 transition-transform duration-200" 
                       :class="open ? 'rotate-0' : '-rotate-90'"></i>
                </button>

                <div :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'" 
                     class="grid transition-all duration-200 ease-in-out">
                    <div class="overflow-hidden">
                        <nav class="space-y-0.5 pt-0.5">
                            <a href="/finance" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/finance') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="wallet-cards" class="w-4 h-4 <?= (str_starts_with($currentUri, '/finance') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Keuangan & QRIS</span>
                            </a>

                            <a href="/personal-finance" class="group flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/personal-finance') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <div class="flex items-center gap-2.5">
                                    <i data-lucide="piggy-bank" class="w-4 h-4 <?= (str_starts_with($currentUri, '/personal-finance') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                    <span>Keuangan Pribadi</span>
                                </div>
                                <span class="text-[9px] font-mono font-medium px-1.5 py-0.5 rounded <?= (str_starts_with($currentUri, '/personal-finance') ? 'bg-white/20 text-white' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400') ?>">Privat</span>
                            </a>

                            <a href="/electricity" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/electricity') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="zap" class="w-4 h-4 <?= (str_starts_with($currentUri, '/electricity') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Token Listrik PLN</span>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Group 3: Aktivitas Rumah -->
            <div x-data="{ 
                     open: <?= $isGroupActiveAktivitas ? 'true' : "(localStorage.getItem('kontrakan_group_aktivitas') === 'true')" ?>,
                     toggle() {
                         this.open = !this.open;
                         localStorage.setItem('kontrakan_group_aktivitas', this.open);
                     }
                 }" 
                 data-nav-group="aktivitas"
                 class="space-y-1">
                <button @click="toggle()" 
                        type="button"
                        title="Buka / Tutup Aktivitas Rumah"
                        class="w-full flex items-center justify-between px-2.5 py-1 text-[10px] font-mono uppercase tracking-wider text-zinc-400 dark:text-zinc-500 font-bold hover:text-zinc-700 dark:hover:text-zinc-300 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/60 rounded-md transition-colors cursor-pointer select-none group">
                    <span class="flex items-center gap-1.5">
                        <span>Aktivitas Rumah</span>
                        <?php if ($isGroupActiveAktivitas): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0 animate-pulse" title="Halaman aktif di grup ini"></span>
                        <?php endif; ?>
                    </span>
                    <i data-lucide="chevron-down" 
                       class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300 transition-transform duration-200" 
                       :class="open ? 'rotate-0' : '-rotate-90'"></i>
                </button>

                <div :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'" 
                     class="grid transition-all duration-200 ease-in-out">
                    <div class="overflow-hidden">
                        <nav class="space-y-0.5 pt-0.5">
                            <a href="/needs" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/needs') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="repeat" class="w-4 h-4 <?= (str_starts_with($currentUri, '/needs') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Giliran Belanja</span>
                            </a>

                            <a href="/chores" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/chores') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="sparkles" class="w-4 h-4 <?= (str_starts_with($currentUri, '/chores') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Piket & Kebersihan</span>
                            </a>

                            <a href="/calendar" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/calendar') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="calendar" class="w-4 h-4 <?= (str_starts_with($currentUri, '/calendar') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Kalender Rumah</span>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Group 4: Komunitas & Fasilitas -->
            <div x-data="{ 
                     open: <?= $isGroupActiveKomunitas ? 'true' : "(localStorage.getItem('kontrakan_group_komunitas') === 'true')" ?>,
                     toggle() {
                         this.open = !this.open;
                         localStorage.setItem('kontrakan_group_komunitas', this.open);
                     }
                 }" 
                 data-nav-group="komunitas"
                 class="space-y-1">
                <button @click="toggle()" 
                        type="button"
                        title="Buka / Tutup Komunitas & Fasilitas"
                        class="w-full flex items-center justify-between px-2.5 py-1 text-[10px] font-mono uppercase tracking-wider text-zinc-400 dark:text-zinc-500 font-bold hover:text-zinc-700 dark:hover:text-zinc-300 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/60 rounded-md transition-colors cursor-pointer select-none group">
                    <span class="flex items-center gap-1.5">
                        <span>Komunitas & Fasilitas</span>
                        <?php if ($isGroupActiveKomunitas): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0 animate-pulse" title="Halaman aktif di grup ini"></span>
                        <?php endif; ?>
                    </span>
                    <i data-lucide="chevron-down" 
                       class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300 transition-transform duration-200" 
                       :class="open ? 'rotate-0' : '-rotate-90'"></i>
                </button>

                <div :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'" 
                     class="grid transition-all duration-200 ease-in-out">
                    <div class="overflow-hidden">
                        <nav class="space-y-0.5 pt-0.5">
                            <a href="/bulletin" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/bulletin') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="megaphone" class="w-4 h-4 <?= (str_starts_with($currentUri, '/bulletin') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Musyawarah & Warga</span>
                            </a>

                            <a href="/maintenance" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/maintenance') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="wrench" class="w-4 h-4 <?= (str_starts_with($currentUri, '/maintenance') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Lapor Fasilitas</span>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Group 5: Akun Saya -->
            <div x-data="{ 
                     open: <?= $isGroupActiveAkun ? 'true' : "(localStorage.getItem('kontrakan_group_akun') === 'true')" ?>,
                     toggle() {
                         this.open = !this.open;
                         localStorage.setItem('kontrakan_group_akun', this.open);
                     }
                 }" 
                 data-nav-group="akun"
                 class="space-y-1">
                <button @click="toggle()" 
                        type="button"
                        title="Buka / Tutup Akun Saya"
                        class="w-full flex items-center justify-between px-2.5 py-1 text-[10px] font-mono uppercase tracking-wider text-zinc-400 dark:text-zinc-500 font-bold hover:text-zinc-700 dark:hover:text-zinc-300 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/60 rounded-md transition-colors cursor-pointer select-none group">
                    <span class="flex items-center gap-1.5">
                        <span>Akun Saya</span>
                        <?php if ($isGroupActiveAkun): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0 animate-pulse" title="Halaman aktif di grup ini"></span>
                        <?php endif; ?>
                    </span>
                    <i data-lucide="chevron-down" 
                       class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300 transition-transform duration-200" 
                       :class="open ? 'rotate-0' : '-rotate-90'"></i>
                </button>

                <div :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'" 
                     class="grid transition-all duration-200 ease-in-out">
                    <div class="overflow-hidden">
                        <nav class="space-y-0.5 pt-0.5">
                            <a href="/profile" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/profile') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="qr-code" class="w-4 h-4 <?= (str_starts_with($currentUri, '/profile') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Profil & QRIS Saya</span>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Group 6: Administrasi -->
            <?php if (\App\Core\Auth::isAdmin()): ?>
            <div x-data="{ 
                     open: <?= $isGroupActiveAdmin ? 'true' : "(localStorage.getItem('kontrakan_group_admin') === 'true')" ?>,
                     toggle() {
                         this.open = !this.open;
                         localStorage.setItem('kontrakan_group_admin', this.open);
                     }
                 }" 
                 data-nav-group="admin"
                 class="space-y-1">
                <button @click="toggle()" 
                        type="button"
                        title="Buka / Tutup Administrasi"
                        class="w-full flex items-center justify-between px-2.5 py-1 text-[10px] font-mono uppercase tracking-wider text-zinc-400 dark:text-zinc-500 font-bold hover:text-zinc-700 dark:hover:text-zinc-300 hover:bg-zinc-100/70 dark:hover:bg-zinc-800/60 rounded-md transition-colors cursor-pointer select-none group">
                    <span class="flex items-center gap-1.5">
                        <span>Administrasi</span>
                        <?php if ($isGroupActiveAdmin): ?>
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0 animate-pulse" title="Halaman aktif di grup ini"></span>
                        <?php endif; ?>
                    </span>
                    <i data-lucide="chevron-down" 
                       class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300 transition-transform duration-200" 
                       :class="open ? 'rotate-0' : '-rotate-90'"></i>
                </button>

                <div :class="open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'" 
                     class="grid transition-all duration-200 ease-in-out">
                    <div class="overflow-hidden">
                        <nav class="space-y-0.5 pt-0.5">
                            <a href="/admin/users" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/admin/users') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="shield" class="w-4 h-4 <?= (str_starts_with($currentUri, '/admin/users') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Kelola Penghuni</span>
                            </a>
                            <a href="/admin/backup" class="group flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium transition-all <?= (str_starts_with($currentUri, '/admin/backup') ? 'bg-zinc-900 text-white shadow-sm font-semibold dark:bg-zinc-800 dark:text-white dark:ring-1 dark:ring-zinc-700' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100/80 dark:hover:bg-zinc-800/70') ?>">
                                <i data-lucide="database" class="w-4 h-4 <?= (str_starts_with($currentUri, '/admin/backup') ? 'text-white' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300') ?>"></i>
                                <span>Backup & Restore DB</span>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Bottom User Profile Card -->
        <div class="flex-shrink-0 p-3 border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50">
            <div class="p-2.5 rounded-xl bg-white dark:bg-zinc-800/90 border border-zinc-200/80 dark:border-zinc-700 flex items-center justify-between gap-2 shadow-xs">
                <a href="/profile" title="Kelola Profil & QRIS Saya" class="flex items-center gap-2.5 overflow-hidden group flex-1">
                    <?php if (!empty($currentUser['avatar_url'])): ?>
                        <img data-user-avatar="<?= e($currentUser['uid'] ?? '') ?>" src="<?= e($currentUser['avatar_url']) ?>" alt="<?= e($currentUser['name'] ?? 'Avatar') ?>" class="w-8 h-8 rounded-lg object-cover border border-zinc-200 dark:border-zinc-700 flex-shrink-0">
                    <?php else: ?>
                        <div class="w-8 h-8 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 font-mono font-bold text-xs flex items-center justify-center flex-shrink-0 group-hover:bg-emerald-600 dark:group-hover:bg-emerald-500 transition-colors">
                            <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 2)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="overflow-hidden">
                        <div class="flex items-center gap-1.5">
                            <p class="text-xs font-bold text-zinc-800 dark:text-zinc-200 truncate group-hover:text-zinc-900 dark:group-hover:text-white transition-colors"><?= e($currentUser['name'] ?? 'User') ?></p>
                            <?php if (\App\Core\Auth::isAdmin()): ?>
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900">ADMIN</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-[10px] font-mono text-zinc-500 dark:text-zinc-400 truncate"><?= \App\Core\Auth::isAdmin() ? 'Super Admin' : 'Warga' ?> · Profil & QRIS</p>
                    </div>
                </a>

                <a href="/logout" title="Keluar Akun" class="p-1.5 rounded-lg text-zinc-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors flex-shrink-0">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- ========================================================================= -->
    <!-- 2. MAIN CONTENT WRAPPER (Dynamic offset when sidebar is collapsed/expanded) -->
    <!-- ========================================================================= -->
    <div class="flex flex-col min-h-screen transition-all duration-300 ease-in-out" 
         :class="sidebarCollapsed ? 'lg:pl-0' : 'lg:pl-64'">
        
        <!-- Contextual Homebar / Header -->
        <header class="sticky top-0 z-30 h-16 bg-white/90 dark:bg-zinc-900/90 backdrop-blur border-b border-zinc-200/80 dark:border-zinc-800 px-3 sm:px-4 lg:px-5 xl:px-6 flex items-center justify-between gap-2 sm:gap-3 transition-colors">
            <!-- Left: Sidebar Toggle & Context Breadcrumb -->
            <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0 min-w-0">
                <!-- Sidebar Toggle Trigger (Both Desktop and Mobile) -->
                <button @click="toggleSidebar()" 
                        type="button"
                        title="Buka / Tutup Sidebar (Ctrl+B)" 
                        class="p-2 rounded-lg text-zinc-600 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200/80 dark:border-zinc-700 transition-colors flex items-center justify-center flex-shrink-0 cursor-pointer">
                    <i data-lucide="panel-left" class="w-4 h-4 hidden lg:block"></i>
                    <i data-lucide="menu" class="w-4 h-4 lg:hidden"></i>
                </button>

                <!-- Structured Semantic Breadcrumbs -->
                <nav class="flex items-center gap-1.5 text-xs text-zinc-500 overflow-hidden py-1 flex-shrink-0 max-w-[110px] xs:max-w-[150px] sm:max-w-[200px] md:max-w-xs xl:max-w-none" aria-label="Breadcrumb">
                    <a href="/" class="flex items-center gap-1 text-zinc-400 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-100 transition-colors font-medium flex-shrink-0">
                        <i data-lucide="home" class="w-3.5 h-3.5"></i>
                        <span class="hidden xl:inline">Beranda</span>
                    </a>

                    <?php if ($currentUri !== '/'): ?>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-300 dark:text-zinc-600 flex-shrink-0"></i>

                        <?php if (str_starts_with($currentUri, '/needs')): ?>
                            <?php if ($currentUri === '/needs/create'): ?>
                                <a href="/needs" class="text-zinc-400 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-100 transition-colors font-medium flex-shrink-0">Giliran Belanja</a>
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-300 dark:text-zinc-600 flex-shrink-0"></i>
                                <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Tambah Kebutuhan</span>
                            <?php else: ?>
                                <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Giliran Belanja & Stok</span>
                            <?php endif; ?>

                        <?php elseif (str_starts_with($currentUri, '/chores')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Piket & Kebersihan Rumah</span>

                        <?php elseif ($currentUri === '/finance/report'): ?>
                            <a href="/finance" class="text-zinc-400 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-100 transition-colors font-medium flex-shrink-0">Keuangan</a>
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-300 dark:text-zinc-600 flex-shrink-0"></i>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Laporan Keuangan Bulanan & Kas</span>

                        <?php elseif (str_starts_with($currentUri, '/finance')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Buku Kas, Split Bill & QRIS</span>

                        <?php elseif (str_starts_with($currentUri, '/personal-finance')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Manajemen Keuangan Pribadi</span>

                        <?php elseif (str_starts_with($currentUri, '/electricity')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Estimator & Token Listrik PLN</span>

                        <?php elseif (str_starts_with($currentUri, '/calendar')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Kalender Rumah & Agenda</span>

                        <?php elseif (str_starts_with($currentUri, '/bulletin')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Musyawarah, Pengumuman & Kontak Warga</span>

                        <?php elseif (str_starts_with($currentUri, '/maintenance')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Lapor & Perbaikan Fasilitas</span>

                        <?php elseif (str_starts_with($currentUri, '/profile')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Profil Saya & QRIS</span>

                        <?php elseif (str_starts_with($currentUri, '/admin/backup')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Backup & Restore Database</span>

                        <?php elseif (str_starts_with($currentUri, '/admin')): ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Kelola Penghuni (Admin)</span>

                        <?php else: ?>
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate"><?= e($title ?? 'KontrakanKu') ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-300 dark:text-zinc-600 flex-shrink-0 sm:hidden"></i>
                        <span class="font-bold text-zinc-900 dark:text-zinc-100 truncate">Dashboard Utama</span>
                    <?php endif; ?>
                </nav>
            </div>

            <!-- Center: Universal Global Search Bar / Command Palette Trigger -->
            <div class="flex-1 min-w-0 max-w-[220px] md:max-w-xs xl:max-w-md mx-1.5 sm:mx-3 hidden sm:block">
                <button type="button" 
                        @click="window.dispatchEvent(new CustomEvent('open-global-search'))"
                        class="w-full flex items-center justify-between px-3 py-1.5 rounded-lg bg-zinc-100/90 dark:bg-zinc-800/80 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200 border border-zinc-200/80 dark:border-zinc-700 text-xs transition-all shadow-2xs group cursor-pointer">
                    <div class="flex items-center gap-2 overflow-hidden">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-700 dark:text-zinc-500 dark:group-hover:text-zinc-300"></i>
                        <span class="truncate">Cari penghuni, menu, tagihan...</span>
                    </div>
                    <kbd class="hidden md:inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[10px] font-mono font-semibold text-zinc-400 dark:text-zinc-300 bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 rounded shadow-2xs">Ctrl K</kbd>
                </button>
            </div>

            <!-- Real-time Live Clock & Date Widget (Ticking continuously across SPA navigations) -->
            <div x-data="liveClock()" x-init="start()" class="hidden md:flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-zinc-100/80 dark:bg-zinc-800/70 border border-zinc-200/80 dark:border-zinc-700/80 text-xs shadow-2xs select-none flex-shrink-0">
                <div class="hidden 2xl:flex items-center gap-1.5 text-zinc-600 dark:text-zinc-400">
                    <i data-lucide="calendar" class="w-3.5 h-3.5 text-zinc-400 dark:text-zinc-500"></i>
                    <span class="font-medium text-[11px] whitespace-nowrap" x-text="dateStr"></span>
                </div>
                <div class="hidden 2xl:block h-3.5 w-px bg-zinc-300 dark:bg-zinc-700"></div>
                <div class="flex items-center gap-1.5 font-mono font-bold text-zinc-800 dark:text-zinc-200 text-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" title="Sistem Aktif & Terhubung Realtime"></span>
                    <span x-text="timeStr" class="tabular-nums"></span>
                    <span class="text-[10px] text-zinc-400 dark:text-zinc-500 font-normal">WIB</span>
                </div>
            </div>

            <!-- Right: Notifications & Quick Actions -->
            <div class="flex items-center gap-1.5 sm:gap-2 flex-shrink-0">
                <!-- Mobile Search Trigger Button -->
                <button type="button" 
                        @click="window.dispatchEvent(new CustomEvent('open-global-search'))"
                        class="sm:hidden p-2 rounded-lg text-zinc-600 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200/80 dark:border-zinc-700 transition-colors flex items-center justify-center cursor-pointer"
                        title="Pencarian Global (Ctrl+K)">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </button>

                <!-- Real-time Notification Bell Dropdown -->
                <div class="relative" x-data="notificationSystem()" @click.away="open = false">
                    <button @click="toggle()" 
                            type="button"
                            class="p-2 rounded-lg text-zinc-600 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200/80 dark:border-zinc-700 transition-colors relative flex items-center justify-center cursor-pointer"
                            title="Notifikasi Rumah">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        <span x-show="unreadCount > 0" x-cloak
                              class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 bg-rose-600 text-white rounded-full text-[9px] font-bold font-mono flex items-center justify-center ring-2 ring-white dark:ring-zinc-900"
                              x-text="unreadCount > 9 ? '9+' : unreadCount"></span>
                    </button>

                    <!-- Notification Panel Drawer -->
                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                         class="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-2xl z-50 overflow-hidden text-zinc-800 dark:text-zinc-200">
                        
                        <!-- Panel Header -->
                        <div class="p-3.5 border-b border-zinc-100 dark:border-zinc-800 flex items-center justify-between bg-zinc-50/90 dark:bg-zinc-800/80 backdrop-blur-xs">
                            <div class="flex items-center gap-2">
                                <i data-lucide="bell" class="w-4 h-4 text-zinc-700 dark:text-zinc-300"></i>
                                <span class="text-xs font-bold text-zinc-900 dark:text-white">Notifikasi Rumah</span>
                                <span x-show="unreadCount > 0" 
                                      class="px-2 py-0.5 rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border border-rose-200/80 dark:border-rose-800/60 font-mono text-[10px] font-bold" 
                                      x-text="unreadCount + ' Baru'"></span>
                            </div>
                            <button x-show="unreadCount > 0" 
                                    @click="markAllRead()" 
                                    class="text-[11px] text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-white font-medium transition-colors cursor-pointer flex items-center gap-1">
                                <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                                <span>Tandai Dibaca</span>
                            </button>
                        </div>

                        <!-- Notification Items List -->
                        <div class="max-h-80 overflow-y-auto overscroll-contain divide-y divide-zinc-100 dark:divide-zinc-800/80">
                            <template x-if="notifications.length === 0">
                                <div class="p-8 text-center text-xs text-zinc-400 dark:text-zinc-500">
                                     <i data-lucide="bell-off" class="w-7 h-7 mx-auto mb-2 opacity-40 text-zinc-400 dark:text-zinc-500"></i>
                                     <p class="font-medium text-zinc-700 dark:text-zinc-300">Belum ada notifikasi baru</p>
                                     <p class="text-[11px] text-zinc-400 dark:text-zinc-500 mt-0.5">Tagihan patungan atau giliran beli akan muncul di sini.</p>
                                </div>
                            </template>

                            <template x-for="item in notifications" :key="item.id">
                                <div role="button"
                                     tabindex="0"
                                     @click="openItem(item)" 
                                     @keydown.enter="openItem(item)"
                                     class="p-3 text-xs transition-colors cursor-pointer flex items-start gap-2.5 border-l-2 select-none active:opacity-80"
                                     :class="item.is_read == 0 
                                         ? 'bg-amber-50/60 hover:bg-amber-100/60 dark:bg-zinc-800/70 dark:hover:bg-zinc-800 border-amber-500 dark:border-amber-400' 
                                         : 'bg-white hover:bg-zinc-50 dark:bg-zinc-900 dark:hover:bg-zinc-800/50 border-transparent'">
                                    
                                    <!-- Indicator Dot -->
                                    <span class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0"
                                          :class="item.is_read == 0 
                                              ? 'bg-amber-500 dark:bg-amber-400 ring-2 ring-amber-400/20' 
                                              : 'bg-zinc-200 dark:bg-zinc-700'"></span>

                                    <div class="flex-1 overflow-hidden">
                                        <div class="flex items-center justify-between gap-1 mb-0.5">
                                            <p class="text-xs truncate"
                                               :class="item.is_read == 0 
                                                   ? 'font-bold text-zinc-900 dark:text-white' 
                                                   : 'font-semibold text-zinc-700 dark:text-zinc-300'"
                                               x-text="item.title"></p>
                                            <span x-show="item.is_read == 0" 
                                                  class="text-[9px] font-mono font-bold uppercase px-1 py-0.2 rounded bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 flex-shrink-0">
                                                Baru
                                            </span>
                                        </div>
                                        <p class="text-[11px] leading-snug mt-0.5" 
                                           :class="item.is_read == 0 
                                               ? 'text-zinc-700 dark:text-zinc-200' 
                                               : 'text-zinc-500 dark:text-zinc-400'" 
                                           x-text="item.message"></p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500" x-text="item.created_at"></span>
                                            <span x-show="item.action_url" class="text-[10px] text-zinc-400 dark:text-zinc-500 group-hover:text-zinc-900 dark:group-hover:text-white flex items-center gap-0.5">
                                                <span>Buka</span>
                                                <i data-lucide="arrow-right" class="w-2.5 h-2.5"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- PWA Install Button (Header Trigger) -->
                <div x-data="{
                        deferredPrompt: null,
                        canInstall: false,
                        isInstalled: window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
                        showIosGuide: false,
                        init() {
                            window.addEventListener('beforeinstallprompt', (e) => {
                                e.preventDefault();
                                this.deferredPrompt = e;
                                this.canInstall = true;
                            });
                            window.addEventListener('appinstalled', () => {
                                this.isInstalled = true;
                                this.canInstall = false;
                                this.deferredPrompt = null;
                            });
                        },
                        async triggerInstall() {
                            if (this.deferredPrompt) {
                                this.deferredPrompt.prompt();
                                const { outcome } = await this.deferredPrompt.userChoice;
                                if (outcome === 'accepted') {
                                    this.canInstall = false;
                                }
                                this.deferredPrompt = null;
                            } else {
                                const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                                if (isIos) {
                                    this.showIosGuide = true;
                                } else {
                                    alert('Untuk memasang KontrakanKu di Desktop / Laptop:\n1. Klik ikon Install di address bar browser Anda (atau menu ⋮ -> Pasang KontrakanKu).\n2. Konfirmasi Pasang / Install.');
                                }
                            }
                        }
                     }"
                     x-show="!isInstalled"
                     x-cloak
                     class="relative">
                    
                    <button type="button" 
                            @click="triggerInstall()" 
                            title="Install Aplikasi KontrakanKu (PWA)"
                            class="inline-flex items-center gap-1.5 px-2 sm:px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800 transition-all duration-200 shadow-2xs cursor-pointer group">
                        <i data-lucide="download" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 group-hover:translate-y-0.5 transition-transform"></i>
                        <span class="hidden 2xl:inline">Install App</span>
                    </button>

                    <!-- iOS Safari Step-by-Step Tooltip -->
                    <div x-show="showIosGuide" 
                         x-cloak 
                         @click.away="showIosGuide = false"
                         class="absolute right-0 mt-2 w-72 p-4 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-xl z-50 text-xs">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-zinc-100 dark:border-zinc-800">
                            <span class="font-bold text-zinc-900 dark:text-zinc-100 flex items-center gap-1.5">
                                <i data-lucide="smartphone" class="w-4 h-4 text-emerald-600"></i>
                                <span>Pasang di iPhone / iPad</span>
                            </span>
                            <button @click="showIosGuide = false" class="text-zinc-400 hover:text-zinc-600">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <ol class="space-y-2 text-zinc-600 dark:text-zinc-400 list-decimal list-inside leading-relaxed">
                            <li>Tap tombol <strong>Share</strong> (ikon kotak dengan panah ke atas <span class="text-zinc-800 dark:text-zinc-200 font-mono">⎋</span>) di Safari.</li>
                            <li>Pilih <strong>"Add to Home Screen"</strong> (Tambah ke Layar Utama ➕).</li>
                            <li>Tap <strong>"Add"</strong> di pojok kanan atas. Selesai!</li>
                        </ol>
                    </div>
                </div>

                <!-- Theme Switcher (Dark / Light Mode Toggle with Smooth Transition) -->
                <button type="button" 
                        @click="toggleTheme($event)" 
                        class="relative w-9 h-9 rounded-xl text-zinc-600 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200/80 dark:border-zinc-700 transition-all duration-300 flex items-center justify-center cursor-pointer shadow-2xs overflow-hidden group"
                        :title="isDark ? 'Ganti ke Mode Terang (Light Mode)' : 'Ganti ke Mode Gelap (Dark Mode)'">
                    <span x-show="isDark" x-cloak 
                          x-transition:enter="transition ease-out duration-300 transform"
                          x-transition:enter-start="opacity-0 rotate-90 scale-50"
                          x-transition:enter-end="opacity-100 rotate-0 scale-100"
                          x-transition:leave="transition ease-in duration-200 transform"
                          x-transition:leave-start="opacity-100 rotate-0 scale-100"
                          x-transition:leave-end="opacity-0 -rotate-90 scale-50"
                          class="absolute flex items-center text-amber-400 group-hover:rotate-45 transition-transform duration-300">
                        <i data-lucide="sun" class="w-4 h-4"></i>
                    </span>
                    <span x-show="!isDark" 
                          x-transition:enter="transition ease-out duration-300 transform"
                          x-transition:enter-start="opacity-0 -rotate-90 scale-50"
                          x-transition:enter-end="opacity-100 rotate-0 scale-100"
                          x-transition:leave="transition ease-in duration-200 transform"
                          x-transition:leave-start="opacity-100 rotate-0 scale-100"
                          x-transition:leave-end="opacity-0 rotate-90 scale-50"
                          class="absolute flex items-center text-zinc-600 group-hover:-rotate-12 transition-transform duration-300">
                        <i data-lucide="moon" class="w-4 h-4"></i>
                    </span>
                </button>

                <a href="/finance" title="Buku Kas & Split Bill" class="hidden 2xl:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-800 hover:bg-zinc-50 dark:hover:bg-zinc-700 border border-zinc-200 dark:border-zinc-700 text-zinc-700 dark:text-zinc-200 text-xs font-semibold transition-colors shadow-2xs">
                    <i data-lucide="split" class="w-3.5 h-3.5 text-zinc-400"></i>
                    <span>Split Bill</span>
                </a>
                <button type="button" 
                        @click="window.dispatchEvent(new CustomEvent('open-header-qris-modal'))" 
                        title="Tampilkan QRIS Saya"
                        class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-white text-white dark:text-zinc-900 text-xs font-semibold transition-colors shadow-xs cursor-pointer">
                    <i data-lucide="qr-code" class="w-3.5 h-3.5 text-emerald-400 dark:text-emerald-600"></i>
                    <span class="hidden xl:inline">QRIS Saya</span>
                </button>

                <a href="/profile" title="Profil & Foto Saya (<?= e($currentUser['name'] ?? 'User') ?>)" class="inline-flex items-center gap-1.5 p-1 sm:px-2 sm:py-1 rounded-lg hover:bg-zinc-100 dark:hover:bg-zinc-800 border border-zinc-200/80 dark:border-zinc-700 transition-colors flex-shrink-0">
                    <?php if (!empty($currentUser['avatar_url'])): ?>
                        <img data-user-avatar="<?= e($currentUser['uid'] ?? '') ?>" src="<?= e($currentUser['avatar_url']) ?>" alt="<?= e($currentUser['name'] ?? 'Avatar') ?>" class="w-7 h-7 rounded-lg object-cover border border-zinc-200 dark:border-zinc-700">
                    <?php else: ?>
                        <div class="w-7 h-7 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 font-mono font-bold text-[10px] flex items-center justify-center">
                            <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 2)) ?>
                        </div>
                    <?php endif; ?>
                    <span class="hidden 2xl:inline font-bold text-xs text-zinc-800 dark:text-zinc-200 truncate max-w-[80px]"><?= e(explode(' ', $currentUser['name'] ?? 'Profil')[0]) ?></span>
                </a>
            </div>
        </header>

        <!-- Dynamic Page View Container -->
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <!-- Toast Alerts -->
            <?php if (!empty($_GET['success'])): ?>
            <div class="mb-6 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 flex items-center justify-between text-xs font-medium" x-data="{ show: true }" x-show="show">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 dark:text-emerald-400 flex-shrink-0"></i>
                    <span><?= e($_GET['success']) ?></span>
                </div>
                <button @click="show = false" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-800 dark:hover:text-emerald-200">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            </div>
            <?php endif; ?>

            <?php if (!empty($_GET['error'])): ?>
            <div class="mb-6 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 flex items-center justify-between text-xs font-medium" x-data="{ show: true }" x-show="show">
                <div class="flex items-center gap-2.5">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 dark:text-rose-400 flex-shrink-0"></i>
                    <span><?= e($_GET['error']) ?></span>
                </div>
                <button @click="show = false" class="text-rose-600 dark:text-rose-400 hover:text-rose-800 dark:hover:text-rose-200">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            </div>
            <?php endif; ?>

            <!-- Rendered Inner View -->
            <?= $content ?>
        </main>

        <!-- Footer -->
        <footer class="mt-auto border-t border-zinc-200/80 dark:border-zinc-800 py-4 px-6 text-center text-xs text-zinc-400 dark:text-zinc-500 font-mono bg-white dark:bg-zinc-950 transition-colors">
            &copy; <?= date('Y') ?> KontrakanKu · Sistem Manajemen Rumah Kontrakan
        </footer>
    </div>

    <!-- ========================================================================= -->
    <!-- GLOBAL POPUP MODAL: UNIVERSAL SEARCH & COMMAND PALETTE (Header Trigger)   -->
    <!-- ========================================================================= -->
    <div x-data="universalSearchModal()" 
         @open-global-search.window="openSearch()"
         @keydown.window.prevent.cmd.k="openSearch()"
         @keydown.window.prevent.ctrl.k="openSearch()"
         @keydown.window="if ($event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) { $event.preventDefault(); openSearch(); }"
         x-cloak 
         x-show="isOpen" 
         class="fixed inset-0 z-50 flex items-start justify-center p-3 sm:p-6 md:p-16 bg-zinc-900/60 backdrop-blur-xs">
        
        <div @click.away="closeSearch()" 
             class="w-full max-w-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
            
            <!-- Top Search Input Bar -->
            <div class="p-3.5 sm:p-4 border-b border-zinc-100 dark:border-zinc-800 flex items-center gap-3 bg-white dark:bg-zinc-900">
                <i data-lucide="search" class="w-5 h-5 text-zinc-400 dark:text-zinc-500 flex-shrink-0" x-show="!loading"></i>
                <i data-lucide="loader-2" class="w-5 h-5 text-zinc-900 dark:text-zinc-100 animate-spin flex-shrink-0" x-show="loading" x-cloak></i>
                
                <input type="text" 
                       x-ref="searchInput"
                       x-model="query" 
                       @input.debounce.200ms="performSearch()"
                       @keydown.escape="closeSearch()"
                       placeholder="Cari penghuni, menu, tagihan patungan, kebutuhan..." 
                       class="w-full bg-transparent text-sm sm:text-base font-medium text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none">
                
                <button type="button" @click="closeSearch()" class="p-1 rounded-md text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-xs font-mono cursor-pointer">
                    <kbd class="px-1.5 py-0.5 bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 text-zinc-500 dark:text-zinc-400 rounded text-[10px]">ESC</kbd>
                </button>
            </div>

            <!-- Results Scrollable Container -->
            <div class="overflow-y-auto p-3 sm:p-4 space-y-4 max-h-[60vh]">
                
                <!-- 1. CATEGORY: PENGHUNI KONTRAKAN (USERS & PURCHASE STATS) -->
                <template x-if="results.users && results.users.length > 0">
                    <div>
                        <div class="flex items-center justify-between text-[11px] font-mono font-semibold text-zinc-400 uppercase tracking-wider mb-2 px-1">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="users" class="w-3.5 h-3.5 text-zinc-500"></i>
                                <span>Penghuni Kontrakan</span>
                            </span>
                            <span x-text="results.users.length + ' Orang'"></span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="user in results.users" :key="user.uid">
                                <div class="p-2.5 rounded-xl bg-zinc-50/80 hover:bg-zinc-100/90 dark:bg-zinc-800/60 dark:hover:bg-zinc-800 border border-zinc-200/60 dark:border-zinc-700/60 transition-all flex items-center justify-between gap-3 group">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-lg bg-zinc-900 text-white font-mono font-bold text-xs flex items-center justify-center flex-shrink-0"
                                             x-text="(user.name || 'P').substring(0, 2).toUpperCase()">
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-xs text-zinc-900 dark:text-white truncate" x-text="user.name"></span>
                                                <span class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500" x-text="'@' + user.username"></span>
                                                <template x-if="user.role === 'admin' || user.role === 'super_admin'">
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold bg-zinc-900 text-white">ADMIN</span>
                                                </template>
                                            </div>
                                            <!-- Purchase Stats -->
                                            <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[10px] font-mono text-zinc-500 dark:text-zinc-400">
                                                <span class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 px-1.5 py-0.5 rounded border border-emerald-200/60 dark:border-emerald-800/60">
                                                    <i data-lucide="shopping-bag" class="w-2.5 h-2.5"></i>
                                                    <span x-text="'Beli Kebutuhan: ' + user.purchase_count + 'x (' + formatRupiah(user.total_purchased_amount) + ')'"></span>
                                                </span>
                                                <template x-if="user.split_count > 0">
                                                    <span class="inline-flex items-center gap-1 text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/60 px-1.5 py-0.5 rounded border border-indigo-200/60 dark:border-indigo-800/60">
                                                        <i data-lucide="receipt" class="w-2.5 h-2.5"></i>
                                                        <span x-text="'Nalangi: ' + user.split_count + 'x (' + formatRupiah(user.total_split_amount) + ')'"></span>
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 flex-shrink-0">
                                        <template x-if="user.phone">
                                            <a :href="'https://wa.me/' + (window.formatWhatsApp ? window.formatWhatsApp(user.phone) : user.phone.replace(/^0/, '62').replace(/[^0-9]/g, ''))" 
                                               target="_blank" 
                                               title="Chat WhatsApp"
                                               class="p-1.5 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 hover:text-emerald-700 dark:hover:text-emerald-300 text-zinc-500 dark:text-zinc-400 transition-colors">
                                                <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                            </a>
                                        </template>
                                        <button type="button" 
                                                @click="closeSearch(); window.dispatchEvent(new CustomEvent('open-resident-modal', { detail: { uid: user.uid } }))"
                                                title="Lihat riwayat beli kebutuhan & split bill penghuni ini"
                                                class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-900 hover:text-white dark:hover:bg-zinc-700 dark:hover:text-white text-zinc-700 dark:text-zinc-300 text-[11px] font-semibold transition-colors cursor-pointer flex items-center gap-1">
                                            <i data-lucide="user" class="w-3 h-3"></i>
                                            <span>Lihat</span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- 2. CATEGORY: KEBUTUHAN KOMUNAL (NEEDS) -->
                <template x-if="results.needs && results.needs.length > 0">
                    <div class="pt-2">
                        <div class="flex items-center justify-between text-[11px] font-mono font-semibold text-zinc-400 uppercase tracking-wider mb-2 px-1">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="shopping-cart" class="w-3.5 h-3.5 text-zinc-500"></i>
                                <span>Kebutuhan Komunal</span>
                            </span>
                            <span x-text="results.needs.length + ' Item'"></span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="item in results.needs" :key="item.id">
                                <a href="/needs" 
                                   @click="closeSearch()"
                                   class="p-2.5 rounded-xl bg-zinc-50/80 hover:bg-zinc-100/90 dark:bg-zinc-800/60 dark:hover:bg-zinc-800 border border-zinc-200/60 dark:border-zinc-700/60 transition-all flex items-center justify-between gap-3 text-left group">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-lg bg-white dark:bg-zinc-700 border border-zinc-200 dark:border-zinc-600 text-zinc-700 dark:text-zinc-200 flex items-center justify-center flex-shrink-0 group-hover:border-zinc-900 dark:group-hover:border-zinc-400">
                                            <i data-lucide="package" class="w-4 h-4 text-zinc-600 dark:text-zinc-300"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-xs text-zinc-900 dark:text-white truncate" x-text="item.name"></span>
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-mono uppercase bg-zinc-200/70 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-300" x-text="item.category"></span>
                                            </div>
                                            <p class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500 mt-0.5 truncate">
                                                <span x-text="item.last_purchaser_name ? 'Terakhir dibeli: ' + item.last_purchaser_name : 'Belum pernah dibeli'"></span>
                                                <span x-show="item.last_amount > 0" x-text="' (' + formatRupiah(item.last_amount) + ')'"></span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold"
                                              :class="item.status === 'AVAILABLE' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60' : (item.status === 'LOW' ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60' : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60')"
                                              x-text="item.status === 'AVAILABLE' ? 'Tersedia' : (item.status === 'LOW' ? 'Menipis' : 'Habis')"></span>
                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-900 dark:group-hover:text-white"></i>
                                    </div>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- 3. CATEGORY: SPLIT BILL & TAGIHAN PATUNGAN -->
                <template x-if="results.expenses && results.expenses.length > 0">
                    <div class="pt-2">
                        <div class="flex items-center justify-between text-[11px] font-mono font-semibold text-zinc-400 uppercase tracking-wider mb-2 px-1">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="receipt" class="w-3.5 h-3.5 text-zinc-500"></i>
                                <span>Tagihan & Split Bill</span>
                            </span>
                            <span x-text="results.expenses.length + ' Tagihan'"></span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="exp in results.expenses" :key="exp.id">
                                <a href="/finance" 
                                   @click="closeSearch()"
                                   class="p-2.5 rounded-xl bg-zinc-50/80 hover:bg-zinc-100/90 dark:bg-zinc-800/60 dark:hover:bg-zinc-800 border border-zinc-200/60 dark:border-zinc-700/60 transition-all flex items-center justify-between gap-3 text-left group">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-xs text-zinc-900 dark:text-white truncate" x-text="exp.title"></span>
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-mono uppercase bg-zinc-200/70 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-300" x-text="exp.category"></span>
                                        </div>
                                        <p class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500 mt-0.5 truncate" x-text="'Ditalangi oleh: ' + (exp.payer_name || 'Penghuni') + ' · ' + exp.date"></p>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0 font-mono">
                                        <span class="font-bold text-xs text-zinc-900 dark:text-white" x-text="formatRupiah(exp.amount)"></span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                              :class="exp.status === 'SETTLED' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60'"
                                              x-text="exp.status === 'SETTLED' ? 'Lunas' : 'Belum Lunas'"></span>
                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-900 dark:group-hover:text-white"></i>
                                    </div>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- 4. CATEGORY: FASILITAS & KERUSAKAN -->
                <template x-if="results.maintenance && results.maintenance.length > 0">
                    <div class="pt-2">
                        <div class="flex items-center justify-between text-[11px] font-mono font-semibold text-zinc-400 uppercase tracking-wider mb-2 px-1">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="wrench" class="w-3.5 h-3.5 text-zinc-500"></i>
                                <span>Laporan Fasilitas</span>
                            </span>
                            <span x-text="results.maintenance.length + ' Laporan'"></span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="task in results.maintenance" :key="task.id">
                                <a href="/maintenance" 
                                   @click="closeSearch()"
                                   class="p-2.5 rounded-xl bg-zinc-50/80 hover:bg-zinc-100/90 dark:bg-zinc-800/60 dark:hover:bg-zinc-800 border border-zinc-200/60 dark:border-zinc-700/60 transition-all flex items-center justify-between gap-3 text-left group">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-xs text-zinc-900 dark:text-white truncate" x-text="task.title"></span>
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-mono uppercase bg-zinc-200/70 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-300" x-text="task.category"></span>
                                        </div>
                                        <p class="text-[10px] font-mono text-zinc-400 dark:text-zinc-500 mt-0.5 truncate" x-text="'Pelapor: ' + (task.reporter_name || 'Warga') + ' · ' + task.date"></p>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold"
                                              :class="task.status === 'RESOLVED' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60'"
                                              x-text="task.status === 'RESOLVED' ? 'Selesai' : 'Dalam Proses'"></span>
                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-zinc-400 group-hover:text-zinc-900 dark:group-hover:text-white"></i>
                                    </div>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- 5. CATEGORY: MENU & NAVIGASI CEPAT -->
                <template x-if="results.menus && results.menus.length > 0">
                    <div class="pt-2">
                        <div class="flex items-center justify-between text-[11px] font-mono font-semibold text-zinc-400 uppercase tracking-wider mb-2 px-1">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="compass" class="w-3.5 h-3.5 text-zinc-500"></i>
                                <span>Menu & Navigasi Cepat</span>
                            </span>
                            <span x-text="results.menus.length + ' Menu'"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <template x-for="menu in results.menus" :key="menu.url">
                                <a :href="menu.url" 
                                   @click="closeSearch()"
                                   class="p-2.5 rounded-xl bg-zinc-50/80 hover:bg-zinc-100/90 border border-zinc-200/60 transition-all flex items-center gap-2.5 text-left group">
                                    <div class="w-8 h-8 rounded-lg bg-white border border-zinc-200 text-zinc-700 flex items-center justify-center flex-shrink-0 group-hover:bg-zinc-900 group-hover:text-white transition-colors">
                                        <i :data-lucide="menu.icon" class="w-4 h-4"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="font-bold text-xs text-zinc-900 block truncate group-hover:text-zinc-950" x-text="menu.title"></span>
                                        <span class="text-[10px] text-zinc-400 block truncate" x-text="menu.description"></span>
                                    </div>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- Empty State -->
                <template x-if="results.total === 0 && !loading">
                    <div class="py-12 text-center text-zinc-400">
                        <i data-lucide="search-x" class="w-8 h-8 mx-auto mb-2 text-zinc-300"></i>
                        <p class="text-xs font-semibold text-zinc-600">Tidak ada hasil ditemukan</p>
                        <p class="text-[11px] text-zinc-400 mt-0.5">Coba gunakan kata kunci nama penghuni, judul tagihan, atau nama barang kebutuhan.</p>
                    </div>
                </template>

            </div>

            <!-- Footer Keyboard Navigation Hints -->
            <div class="p-2.5 px-4 bg-zinc-50 border-t border-zinc-100 flex items-center justify-between text-[11px] font-mono text-zinc-400">
                <div class="flex items-center gap-3">
                    <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-white border border-zinc-200 rounded text-[9px] text-zinc-600">↑↓</kbd> Navigasi
                    </span>
                    <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-white border border-zinc-200 rounded text-[9px] text-zinc-600">Enter</kbd> Buka
                    </span>
                    <span class="flex items-center gap-1">
                        <kbd class="px-1.5 py-0.5 bg-white border border-zinc-200 rounded text-[9px] text-zinc-600">ESC</kbd> Tutup
                    </span>
                </div>
                <span class="text-zinc-500 font-semibold">Pencarian Universal KontrakanKu</span>
            </div>
        </div>
    </div>
    <!-- ========================================================================= -->
    <?php 
        $currentUserHeader = \App\Core\Auth::user();
        $userHeaderPayload = $currentUserHeader['qris_payload'] ?? '';
        $userHeaderName = $currentUserHeader['name'] ?? 'Penghuni Kontrakan';
        $userHeaderUid = $currentUserHeader['uid'] ?? '';
    ?>
    <div x-data="headerQrisModal()" 
         @open-header-qris-modal.window="openModal()" 
         x-cloak 
         x-show="isOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-900/60 backdrop-blur-xs">
        <div @click.away="closeModal()" 
             class="w-full max-w-sm bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-2xl relative text-center">
            
            <button @click="closeModal()" 
                    class="absolute top-4 right-4 p-1.5 rounded-lg text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>

            <!-- Header Badge -->
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-[11px] font-mono font-semibold mb-3">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>QRIS EMVCo Nasional</span>
            </div>

            <h3 class="font-extrabold text-base text-zinc-900 dark:text-zinc-100">QRIS Saya</h3>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 truncate"><?= e($userHeaderName) ?></p>

            <?php if (empty($userHeaderPayload)): ?>
            <div class="my-6 p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-left">
                <div class="flex items-center gap-2 font-bold text-xs mb-1 text-amber-950 dark:text-amber-100">
                    <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 dark:text-amber-400"></i>
                    <span>QRIS Belum Terdaftar</span>
                </div>
                <p class="text-[11px] text-amber-800 dark:text-amber-300 leading-relaxed">
                    Anda belum mengupload gambar atau string QRIS statis di profil akun Anda.
                </p>
                <a href="/profile" class="mt-3 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 text-xs font-semibold hover:bg-zinc-800 dark:hover:bg-zinc-200 transition-colors">
                    <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                    <span>Atur QRIS di Profil</span>
                </a>
            </div>
            <?php else: ?>

            <!-- Mode Selector: Statis vs Dinamis -->
            <div class="mt-4 p-1 rounded-xl bg-zinc-100 dark:bg-zinc-800 flex gap-1 text-xs font-semibold">
                <button type="button" 
                        @click="switchMode('static')" 
                        :class="mode === 'static' ? 'bg-white dark:bg-zinc-700 text-zinc-900 dark:text-zinc-100 shadow-xs' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200'"
                        class="flex-1 py-1.5 rounded-lg transition-all flex items-center justify-center gap-1 cursor-pointer">
                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i>
                    <span>Nominal Bebas</span>
                </button>
                <button type="button" 
                        @click="switchMode('dynamic')" 
                        :class="mode === 'dynamic' ? 'bg-white dark:bg-zinc-700 text-zinc-900 dark:text-zinc-100 shadow-xs' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200'"
                        class="flex-1 py-1.5 rounded-lg transition-all flex items-center justify-center gap-1 cursor-pointer">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-500"></i>
                    <span>Kunci Nominal</span>
                </button>
            </div>

            <!-- Dynamic Amount Input (Only when mode === 'dynamic') -->
            <div x-show="mode === 'dynamic'" x-cloak class="mt-3 text-left p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/80 dark:border-zinc-700">
                <label class="block text-[10px] font-mono font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 mb-1">
                    Nominal yang Harus Dibayar (Rp):
                </label>
                <div class="flex gap-2">
                    <input type="number" 
                           x-model.number="nominalAmount" 
                           @input.debounce.400ms="applyDynamicQR()"
                           placeholder="50000" 
                           min="1000" 
                           step="1000"
                           class="w-full px-3 py-1.5 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 text-xs font-mono font-bold text-zinc-900 dark:text-zinc-100 focus:border-zinc-900 dark:focus:border-zinc-400 focus:outline-none">
                    <button type="button" 
                            @click="applyDynamicQR()" 
                            class="px-3 py-1.5 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 text-xs font-semibold hover:bg-zinc-800 dark:hover:bg-zinc-200 transition-colors flex-shrink-0">
                        Update
                    </button>
                </div>
                <div class="mt-2 flex gap-1.5">
                    <button type="button" @click="setPreset(15000)" class="px-2 py-0.5 rounded text-[10px] font-mono bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300">15rb</button>
                    <button type="button" @click="setPreset(25000)" class="px-2 py-0.5 rounded text-[10px] font-mono bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300">25rb</button>
                    <button type="button" @click="setPreset(50000)" class="px-2 py-0.5 rounded text-[10px] font-mono bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300">50rb</button>
                    <button type="button" @click="setPreset(100000)" class="px-2 py-0.5 rounded text-[10px] font-mono bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300">100rb</button>
                </div>
            </div>

            <!-- QR Code Canvas Display -->
            <div class="mt-4 p-4 rounded-2xl bg-white border border-zinc-200 dark:border-zinc-700 shadow-inner flex flex-col items-center justify-center min-h-[240px]">
                <!-- Loading State -->
                <div x-show="loading" class="py-12 text-center text-zinc-400">
                    <i data-lucide="loader-2" class="w-8 h-8 mx-auto animate-spin mb-2"></i>
                    <p class="text-xs">Mengenerate QRIS Dinamis...</p>
                </div>

                <!-- QR Display Container -->
                <div x-show="!loading" id="header-qris-container" class="flex items-center justify-center"></div>

                <!-- Nominal Badge -->
                <div x-show="!loading && mode === 'dynamic' && activeAmount > 0" class="mt-3 px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 font-mono font-bold text-xs">
                    Nominal Pas: <span x-text="'Rp ' + Number(activeAmount).toLocaleString('id-ID')"></span>
                </div>
                <div x-show="!loading && mode === 'static'" class="mt-2 text-[10px] font-mono text-zinc-400 dark:text-zinc-500">
                    Nominal bebas (diisi oleh teman saat scan)
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-4 flex gap-2">
                <button type="button" 
                        @click="copyPayload()" 
                        class="flex-1 py-2 px-3 rounded-lg bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-200 font-semibold text-xs flex items-center justify-center gap-1.5 transition-colors">
                    <i data-lucide="copy" class="w-3.5 h-3.5" x-show="!copied"></i>
                    <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600" x-show="copied"></i>
                    <span x-text="copied ? 'Tersalin!' : 'Salin String'"></span>
                </button>
                <button type="button" 
                        @click="downloadQR()" 
                        class="flex-1 py-2 px-3 rounded-lg bg-zinc-900 dark:bg-zinc-100 hover:bg-zinc-800 dark:hover:bg-zinc-200 text-white dark:text-zinc-900 font-semibold text-xs flex items-center justify-center gap-1.5 transition-colors shadow-xs">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    <span>Unduh QR</span>
                </button>
            </div>

            <div class="mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between text-[11px] text-zinc-500 dark:text-zinc-400">
                <span class="font-mono text-[10px] text-zinc-400 dark:text-zinc-500">Standard EMVCo 000201</span>
                <a href="/profile" class="text-zinc-900 dark:text-zinc-100 hover:underline font-semibold flex items-center gap-1">
                    <span>Ganti QRIS</span>
                    <i data-lucide="chevron-right" class="w-3 h-3"></i>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- GLOBAL POPUP MODAL: RESIDENT PROFILE & ACTIVITY BREAKDOWN                 -->
    <!-- (Accessible to ALL members, shows Gas/Galon frequency & split bill stats) -->
    <!-- ========================================================================= -->
    <div x-data="residentDetailModal()"
         @open-resident-modal.window="open($event.detail.uid)"
         @keydown.escape.window="close()"
         x-cloak
         x-show="isOpen"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-zinc-900/60 dark:bg-black/80 backdrop-blur-xs">
        
        <div @click.away="close()"
             class="w-full max-w-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            
            <!-- Modal Header -->
            <div class="p-3.5 sm:p-4 border-b border-zinc-100 dark:border-zinc-800 flex items-center justify-between gap-3 bg-zinc-50/70 dark:bg-zinc-900/70">
                <div class="flex items-center gap-2 min-w-0">
                    <template x-if="r && r.user && r.user.avatar_url">
                        <img :src="r.user.avatar_url" class="w-7 h-7 rounded-lg object-cover border border-zinc-200 dark:border-zinc-700 flex-shrink-0">
                    </template>
                    <template x-if="!r || !r.user || !r.user.avatar_url">
                        <div class="w-7 h-7 rounded-lg bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center font-mono font-bold text-xs flex-shrink-0">
                            <i data-lucide="user" class="w-3.5 h-3.5"></i>
                        </div>
                    </template>
                    <div class="min-w-0">
                        <h3 class="font-bold text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 truncate" x-text="r ? r.user.name : 'Profil Penghuni'">Profil Penghuni</h3>
                        <span class="text-[10px] font-mono text-zinc-400 block" x-text="r ? '@' + r.user.username : 'Memuat data...'"></span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 flex-shrink-0">
                    <template x-if="r && r.user">
                        <button type="button" 
                                @click="goToPage(r.user.uid)"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 text-[11px] font-semibold transition-colors cursor-pointer"
                                title="Buka Halaman Lengkap">
                            <i data-lucide="external-link" class="w-3 h-3"></i>
                            <span class="hidden sm:inline">Halaman Penuh</span>
                        </button>
                    </template>
                    <button type="button" @click="close()" class="p-1.5 rounded-lg text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-xs font-bold transition-colors cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Modal Body Container -->
            <div class="overflow-y-auto p-4 sm:p-5 space-y-4 max-h-[75vh]">
                
                <!-- Loading State -->
                <div x-show="loading" class="py-16 text-center text-zinc-400">
                    <i data-lucide="loader-2" class="w-8 h-8 mx-auto animate-spin mb-2 text-zinc-600 dark:text-zinc-300"></i>
                    <p class="text-xs font-semibold text-zinc-600 dark:text-zinc-400">Memuat rincian kontribusi & aktivitas...</p>
                </div>

                <!-- Error State -->
                <div x-show="!loading && error" class="p-6 text-center text-rose-600">
                    <i data-lucide="alert-triangle" class="w-8 h-8 mx-auto mb-2"></i>
                    <p class="text-xs font-semibold" x-text="error"></p>
                </div>

                <!-- Content State -->
                <template x-if="!loading && r">
                    <div class="space-y-4">
                        
                        <!-- User Card Banner -->
                        <div class="p-4 rounded-xl bg-zinc-50 dark:bg-zinc-800/60 border border-zinc-200/80 dark:border-zinc-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <template x-if="r.user.avatar_url">
                                    <img :src="r.user.avatar_url" class="w-12 h-12 rounded-xl object-cover border border-zinc-200 dark:border-zinc-700 flex-shrink-0 shadow-xs">
                                </template>
                                <template x-if="!r.user.avatar_url">
                                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-zinc-800 to-zinc-950 text-white font-mono font-bold text-lg flex items-center justify-center flex-shrink-0 shadow-xs"
                                         x-text="(r.user.name || 'P').substring(0, 2).toUpperCase()">
                                    </div>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="font-bold text-sm sm:text-base text-zinc-900 dark:text-zinc-100 truncate" x-text="r.user.name"></h4>
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold uppercase"
                                              :class="r.user.role === 'admin' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'bg-zinc-200 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-300'"
                                              x-text="r.user.role === 'admin' ? 'ADMIN' : 'WARGA'"></span>
                                    </div>
                                    <p class="text-[11px] font-mono text-zinc-400 mt-0.5">
                                        <span x-text="'@' + r.user.username"></span> · Bergabung <span x-text="r.user.joined_at"></span>
                                    </p>
                                    
                                    <!-- WhatsApp & QRIS Quick Action -->
                                    <div class="flex items-center gap-2 mt-2 flex-wrap">
                                        <template x-if="r.user.phone">
                                            <a :href="'https://wa.me/' + (r.user.phone.replace(/^0/, '62').replace(/[^0-9]/g, ''))"
                                               target="_blank"
                                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-semibold transition-colors">
                                                <i data-lucide="message-circle" class="w-3 h-3 text-emerald-600"></i>
                                                <span>WhatsApp</span>
                                            </a>
                                        </template>
                                        <template x-if="r.user.has_qris">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-zinc-200/80 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-300">
                                                <i data-lucide="qr-code" class="w-3 h-3"></i>
                                                <span>QRIS Siap</span>
                                            </span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <!-- Net Balance Position -->
                            <div class="p-2.5 rounded-lg border text-left sm:text-right flex-shrink-0"
                                 :class="r.summary.net_balance > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-200' : (r.summary.net_balance < 0 ? 'bg-rose-50 border-rose-200 text-rose-900 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-200' : 'bg-white border-zinc-200 text-zinc-700 dark:bg-zinc-800 dark:border-zinc-700 dark:text-zinc-300')">
                                <span class="text-[9px] font-mono uppercase tracking-wider block opacity-75">Status Saldo Patungan</span>
                                <span class="text-sm font-mono font-bold block" 
                                      x-text="r.summary.net_balance > 0 ? '+ ' + formatRupiah(r.summary.net_balance) : (r.summary.net_balance < 0 ? '- ' + formatRupiah(Math.abs(r.summary.net_balance)) : 'Rp 0 (Impas)')"></span>
                                <span class="text-[9px] font-mono block opacity-80"
                                      x-text="r.summary.net_balance > 0 ? 'Menalangi warga' : (r.summary.net_balance < 0 ? 'Ada tagihan tertunda' : 'Semua tagihan lunas')"></span>
                            </div>
                        </div>

                        <!-- 4 Quick Stats -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                            <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200/70 dark:border-zinc-700">
                                <span class="text-[10px] font-mono text-zinc-400 block uppercase">Belanja Bersama</span>
                                <span class="font-bold font-mono text-zinc-900 dark:text-zinc-100 block mt-0.5" x-text="r.summary.purchase_count + 'x Beli'"></span>
                                <span class="text-[10px] font-mono text-zinc-500 block truncate" x-text="formatRupiah(r.summary.total_purchased)"></span>
                            </div>

                            <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200/70 dark:border-zinc-700">
                                <span class="text-[10px] font-mono text-zinc-400 block uppercase">Nalangi Tagihan</span>
                                <span class="font-bold font-mono text-zinc-900 dark:text-zinc-100 block mt-0.5" x-text="r.summary.expenses_covered_count + 'x Tagihan'"></span>
                                <span class="text-[10px] font-mono text-zinc-500 block truncate" x-text="formatRupiah(r.summary.total_expenses_covered)"></span>
                            </div>

                            <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200/70 dark:border-zinc-700">
                                <span class="text-[10px] font-mono text-zinc-400 block uppercase">Tanggungan Belum</span>
                                <span class="font-bold font-mono block mt-0.5" 
                                      :class="r.summary.unpaid_bills_count > 0 ? 'text-rose-600' : 'text-zinc-900 dark:text-zinc-100'"
                                      x-text="r.summary.unpaid_bills_count + ' Tagihan'"></span>
                                <span class="text-[10px] font-mono text-zinc-500 block truncate" x-text="formatRupiah(r.summary.total_unpaid_bills)"></span>
                            </div>

                            <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200/70 dark:border-zinc-700">
                                <span class="text-[10px] font-mono text-zinc-400 block uppercase">Patungan Lunas</span>
                                <span class="font-bold font-mono text-zinc-900 dark:text-zinc-100 block mt-0.5" x-text="r.summary.paid_bills_count + ' Lunas'"></span>
                                <span class="text-[10px] font-mono text-zinc-500 block truncate" x-text="formatRupiah(r.summary.total_paid_bills)"></span>
                            </div>
                        </div>

                        <!-- Modal Tabs -->
                        <div class="flex items-center gap-1.5 border-b border-zinc-200 dark:border-zinc-800 pb-1.5 overflow-x-auto scrollbar-none text-xs">
                            <button type="button" @click="activeTab = 'items'"
                                    :class="activeTab === 'items' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold' : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer flex items-center gap-1.5 whitespace-nowrap">
                                <i data-lucide="shopping-bag" class="w-3 h-3"></i>
                                <span>Beli Barang (Gas, Galon, dll)</span>
                            </button>

                            <button type="button" @click="activeTab = 'split'"
                                    :class="activeTab === 'split' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold' : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer flex items-center gap-1.5 whitespace-nowrap">
                                <i data-lucide="receipt" class="w-3 h-3"></i>
                                <span>Split Bill & Patungan</span>
                            </button>

                            <button type="button" @click="activeTab = 'duties'"
                                    :class="activeTab === 'duties' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900 font-bold' : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                                    class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer flex items-center gap-1.5 whitespace-nowrap">
                                <i data-lucide="sparkles" class="w-3 h-3"></i>
                                <span>Giliran & Piket</span>
                            </button>
                        </div>

                        <!-- Tab 1: Item Breakdown (Gas berapa kali, Galon berapa kali, dll.) -->
                        <div x-show="activeTab === 'items'" class="space-y-2">
                            <p class="text-[11px] text-zinc-500 font-mono">Frekuensi dan total pengeluaran per jenis barang komunal:</p>
                            
                            <template x-if="r.item_breakdown.length === 0">
                                <div class="py-8 text-center text-zinc-400 text-xs">
                                    Belum ada data barang komunal yang dibeli.
                                </div>
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <template x-for="item in r.item_breakdown" :key="item.need_id">
                                    <div class="p-3 rounded-xl border transition-all flex items-center justify-between gap-2.5"
                                         :class="item.buy_count > 0 ? 'bg-white dark:bg-zinc-800/80 border-zinc-200 dark:border-zinc-700' : 'bg-zinc-50/60 dark:bg-zinc-800/30 border-zinc-200/50 dark:border-zinc-700/50 opacity-60'">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs flex-shrink-0"
                                                 :style="'background-color: ' + (item.need_color || '#0284c7') + '15; color: ' + (item.need_color || '#0284c7') + ';'">
                                                <i data-lucide="package" class="w-3.5 h-3.5"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="font-bold text-xs text-zinc-900 dark:text-zinc-100 block truncate" x-text="item.need_name"></span>
                                                <span class="text-[10px] font-mono text-zinc-400 block"
                                                      x-text="item.buy_count > 0 ? (item.total_quantity + ' ' + (item.need_unit || 'pcs') + ' · ' + formatRupiah(item.total_amount)) : 'Belum pernah beli'"></span>
                                            </div>
                                        </div>

                                        <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold flex-shrink-0"
                                              :class="item.buy_count > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-zinc-100 text-zinc-400 dark:bg-zinc-700 dark:text-zinc-400'"
                                              x-text="item.buy_count + 'x Beli'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Tab 2: Split Bill & Patungan -->
                        <div x-show="activeTab === 'split'" class="space-y-3 text-xs">
                            <!-- Unpaid Bills -->
                            <div>
                                <span class="font-bold text-zinc-800 dark:text-zinc-200 text-xs block mb-1.5 flex items-center gap-1 text-rose-600">
                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                    <span>Tanggungan Patungan Belum Dibayar:</span>
                                </span>
                                <template x-if="r.unpaid_bills.length === 0">
                                    <div class="p-3 rounded-lg bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-[11px]">
                                        🎉 Hebat! Tidak ada tagihan tertunggak. Semua tagihan patungan sudah lunas.
                                    </div>
                                </template>
                                <div class="space-y-1.5">
                                    <template x-for="ub in r.unpaid_bills" :key="ub.expense_id">
                                        <div class="p-2.5 rounded-lg bg-rose-50/60 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800 flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="font-bold text-zinc-900 dark:text-zinc-100 block truncate" x-text="ub.title"></span>
                                                <span class="text-[10px] font-mono text-zinc-500" x-text="'Ditalangi oleh ' + ub.payer_name + ' · ' + ub.date"></span>
                                            </div>
                                            <div class="text-right flex-shrink-0">
                                                <span class="font-mono font-bold text-rose-600 block" x-text="formatRupiah(ub.my_share)"></span>
                                                <span class="text-[9px] font-mono uppercase font-bold text-rose-500">BELUM BAYAR</span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Expenses Covered -->
                            <div class="pt-2">
                                <span class="font-bold text-zinc-800 dark:text-zinc-200 text-xs block mb-1.5 flex items-center gap-1">
                                    <i data-lucide="receipt" class="w-3.5 h-3.5 text-indigo-500"></i>
                                    <span>Tagihan Bersama Yang Ditalangi (Sebagai Pembayar):</span>
                                </span>
                                <template x-if="r.expenses_covered.length === 0">
                                    <div class="p-3 text-center text-zinc-400 text-[11px] rounded-lg bg-zinc-50 dark:bg-zinc-800">
                                        Belum pernah menalangi tagihan bersama.
                                    </div>
                                </template>
                                <div class="space-y-1.5 max-h-40 overflow-y-auto">
                                    <template x-for="ec in r.expenses_covered" :key="ec.id">
                                        <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200/70 dark:border-zinc-700 flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="font-bold text-zinc-900 dark:text-zinc-100 block truncate" x-text="ec.title"></span>
                                                <span class="text-[10px] font-mono text-zinc-400" x-text="ec.date + ' · ' + ec.category"></span>
                                            </div>
                                            <div class="text-right flex-shrink-0">
                                                <span class="font-mono font-bold text-indigo-700 dark:text-indigo-400 block" x-text="formatRupiah(ec.amount)"></span>
                                                <span class="text-[9px] font-mono font-semibold"
                                                      :class="ec.status === 'SETTLED' ? 'text-emerald-600' : 'text-amber-600'"
                                                      x-text="ec.status === 'SETTLED' ? 'Lunas' : 'Sebagian Belum'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Tab 3: Duties & Chores -->
                        <div x-show="activeTab === 'duties'" class="space-y-3 text-xs">
                            <!-- Active Shopping Duties -->
                            <div>
                                <span class="font-bold text-zinc-800 dark:text-zinc-200 text-xs block mb-1.5 flex items-center gap-1 text-amber-600">
                                    <i data-lucide="shopping-cart" class="w-3.5 h-3.5"></i>
                                    <span>Giliran Belanja Aktif Saat Ini:</span>
                                </span>
                                <template x-if="r.active_duties.length === 0">
                                    <div class="p-3 rounded-lg bg-zinc-50 dark:bg-zinc-800 text-zinc-400 text-[11px] text-center">
                                        Tidak ada barang belanjaan yang sedang jadi giliran penghuni ini.
                                    </div>
                                </template>
                                <div class="space-y-1.5">
                                    <template x-for="ad in r.active_duties" :key="ad.id">
                                        <div class="p-2.5 rounded-lg bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800 flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="font-bold text-zinc-900 dark:text-zinc-100 block truncate" x-text="ad.name"></span>
                                                <span class="text-[10px] font-mono font-bold uppercase"
                                                      :class="ad.status === 'EMPTY' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-700 dark:text-amber-400'"
                                                      x-text="'Status: ' + ad.status"></span>
                                            </div>
                                            <a href="/needs" @click="close()" class="px-2 py-1 rounded bg-amber-600 text-white font-semibold text-[10px]">
                                                Cek Kebutuhan
                                            </a>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Assigned Chores -->
                            <div class="pt-2">
                                <span class="font-bold text-zinc-800 dark:text-zinc-200 text-xs block mb-1.5 flex items-center gap-1 text-teal-600">
                                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                    <span>Jadwal Piket Kebersihan:</span>
                                </span>
                                <template x-if="r.chores.length === 0">
                                    <div class="p-3 rounded-lg bg-zinc-50 dark:bg-zinc-800 text-zinc-400 text-[11px] text-center">
                                        Tidak ada jadwal piket khusus untuk penghuni ini.
                                    </div>
                                </template>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <template x-for="c in r.chores" :key="c.id">
                                        <div class="p-2.5 rounded-lg bg-zinc-50 dark:bg-zinc-800 border border-zinc-200/70 dark:border-zinc-700 flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <span class="font-bold text-zinc-900 dark:text-zinc-100 block truncate" x-text="c.title"></span>
                                                <span class="text-[10px] font-mono text-zinc-400" x-text="c.day_name + ' · ' + c.area"></span>
                                            </div>
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold"
                                                  :class="c.status === 'COMPLETED' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'"
                                                  x-text="c.status"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                    </div>
                </template>
            </div>

            <!-- Modal Footer -->
            <div class="p-3 sm:p-4 border-t border-zinc-100 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-900/50 flex items-center justify-between gap-3 text-xs">
                <template x-if="r && r.user">
                    <span class="text-zinc-400 font-mono text-[11px]">
                        ID: <strong class="text-zinc-600 dark:text-zinc-300" x-text="r.user.uid"></strong>
                    </span>
                </template>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" @click="close()" class="px-3 py-1.5 rounded-lg bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 font-semibold text-xs cursor-pointer">
                        Tutup
                    </button>
                    <template x-if="r && r.user">
                        <button type="button" 
                                @click="goToPage(r.user.uid)"
                                class="px-3.5 py-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 dark:bg-zinc-100 dark:hover:bg-zinc-200 text-white dark:text-zinc-900 font-semibold text-xs transition-colors shadow-2xs cursor-pointer flex items-center gap-1.5">
                            <span>Lihat Halaman Lengkap</span>
                            <span>&rarr;</span>
                        </button>
                    </template>
                </div>
            </div>

        </div>
    </div>

    <script>
        function universalSearchModal() {
            return {
                isOpen: false,
                query: '',
                loading: false,
                results: {
                    menus: [],
                    users: [],
                    needs: [],
                    expenses: [],
                    maintenance: [],
                    calendar: [],
                    total: 0
                },

                openSearch() {
                    this.isOpen = true;
                    this.$nextTick(() => {
                        if (this.$refs.searchInput) {
                            this.$refs.searchInput.focus();
                            this.$refs.searchInput.select();
                        }
                        this.performSearch();
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                closeSearch() {
                    this.isOpen = false;
                },

                performSearch() {
                    this.loading = true;
                    fetch('/api/search?q=' + encodeURIComponent(this.query))
                        .then(res => res.json())
                        .then(data => {
                            this.loading = false;
                            this.results = data;
                            this.$nextTick(() => {
                                if (window.lucide) window.lucide.createIcons();
                            });
                        })
                        .catch(() => {
                            this.loading = false;
                        });
                },

                formatRupiah(num) {
                    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
                }
            };
        }

        function headerQrisModal() {
            return {
                isOpen: false,
                mode: 'static',
                loading: false,
                nominalAmount: 50000,
                activeAmount: 0,
                activePayload: <?= json_encode((string)$userHeaderPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
                staticPayload: <?= json_encode((string)$userHeaderPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
                userId: <?= json_encode((string)$userHeaderUid, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
                copied: false,
                qrInstance: null,

                openModal() {
                    this.isOpen = true;
                    this.mode = 'static';
                    this.activePayload = this.staticPayload;
                    this.activeAmount = 0;
                    this.$nextTick(() => {
                        this.renderQR(this.activePayload);
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                closeModal() {
                    this.isOpen = false;
                },

                switchMode(newMode) {
                    this.mode = newMode;
                    if (newMode === 'static') {
                        this.activePayload = this.staticPayload;
                        this.activeAmount = 0;
                        this.renderQR(this.activePayload);
                    } else {
                        this.applyDynamicQR();
                    }
                    this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
                },

                setPreset(amount) {
                    this.nominalAmount = amount;
                    this.applyDynamicQR();
                },

                applyDynamicQR() {
                    if (!this.nominalAmount || this.nominalAmount <= 0) return;
                    this.loading = true;
                    fetch(`/api/qris/dynamic?creditor_id=${encodeURIComponent(this.userId)}&amount=${this.nominalAmount}&title=${encodeURIComponent('Patungan Kontrakan')}`)
                        .then(res => res.json())
                        .then(data => {
                            this.loading = false;
                            if (data.success && data.dynamicPayload) {
                                this.activePayload = data.dynamicPayload;
                                this.activeAmount = data.amount;
                                this.$nextTick(() => {
                                    this.renderQR(this.activePayload);
                                    if (window.lucide) window.lucide.createIcons();
                                });
                            }
                        })
                        .catch(() => {
                            this.loading = false;
                        });
                },

                renderQR(text) {
                    const container = document.getElementById('header-qris-container');
                    if (!container || !text) return;
                    container.innerHTML = '';
                    try {
                        if (window.QRCode) {
                            this.qrInstance = new QRCode(container, {
                                text: text,
                                width: 200,
                                height: 200,
                                colorDark: "#000000",
                                colorLight: "#ffffff",
                                correctLevel: QRCode.CorrectLevel.M,
                                quietZone: 8
                            });
                        }
                    } catch (e) {
                        console.error('QR Render Error:', e);
                    }
                },

                copyPayload() {
                    if (!this.activePayload) return;
                    navigator.clipboard.writeText(this.activePayload).then(() => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    });
                },

                downloadQR() {
                    if (this.qrInstance && typeof this.qrInstance.download === 'function') {
                        this.qrInstance.download('QRIS-' + (this.mode === 'dynamic' ? 'Dinamis-' + this.activeAmount : 'Statis'));
                        return;
                    }
                    const canvas = document.querySelector('#header-qris-container canvas');
                    if (canvas) {
                        const a = document.createElement('a');
                        a.download = 'QRIS-' + (this.mode === 'dynamic' ? 'Dinamis-' + this.activeAmount : 'Statis') + '.png';
                        a.href = canvas.toDataURL('image/png');
                        a.click();
                    }
                }
            };
        }

        // =========================================================================
        // RESIDENT PROFILE & ACTIVITY MODAL COMPONENT (ALPINE JS)
        // =========================================================================
        function residentDetailModal() {
            return {
                isOpen: false,
                loading: true,
                activeTab: 'items',
                r: null,
                error: null,

                open(uid) {
                    if (!uid) return;
                    this.isOpen = true;
                    this.loading = true;
                    this.error = null;
                    this.activeTab = 'items';
                    this.r = null;

                    fetch('/api/residents/' + encodeURIComponent(uid))
                        .then(res => {
                            if (!res.ok) throw new Error('Gagal memuat profil penghuni');
                            return res.json();
                        })
                        .then(data => {
                            this.loading = false;
                            if (data.success && data.data) {
                                this.r = data.data;
                                this.$nextTick(() => {
                                    if (window.lucide) window.lucide.createIcons();
                                });
                            } else {
                                this.error = data.error || 'Penghuni tidak ditemukan';
                            }
                        })
                        .catch(err => {
                            this.loading = false;
                            this.error = err.message || 'Terjadi gangguan jaringan';
                        });
                },

                close() {
                    this.isOpen = false;
                },

                goToPage(uid) {
                    const targetUid = uid || (this.r && this.r.user ? this.r.user.uid : '');
                    if (!targetUid) return;
                    this.close();
                    window.location.href = '/resident/' + encodeURIComponent(targetUid);
                },

                formatRupiah(amount) {
                    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
                }
            };
        }

        // Helper: Always provide production website domain for shareable links
        window.getShareBaseUrl = function() {
            const h = window.location.hostname;
            if (h.endsWith('.test') || h === 'localhost' || h === '127.0.0.1') {
                return 'https://kontrakan.logikain.xyz';
            }
            return window.location.origin;
        };

        // Helper: Format phone numbers into standard 628xxx format for WhatsApp
        window.formatWhatsApp = function(phone) {
            if (!phone) return '';
            let clean = String(phone).replace(/[^0-9]/g, '');
            if (clean.startsWith('00')) clean = clean.substring(2);
            if (clean.startsWith('0')) clean = '62' + clean.substring(1);
            if (clean.startsWith('8')) clean = '62' + clean;
            return clean;
        };
        function notificationSystem() {
            return {
                open: false,
                unreadCount: 0,
                notifications: [],
                init() {
                    this.poll();
                    setInterval(() => this.poll(), 12000);
                },
                toggle() {
                    this.open = !this.open;
                    if (this.open) this.poll();
                },
                poll() {
                    fetch('/api/notifications/poll')
                        .then(res => res.json())
                        .then(data => {
                            this.unreadCount = data.unreadCount || 0;
                            this.notifications = data.notifications || [];
                            this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); });
                        })
                        .catch(() => {});
                },
                markAllRead() {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '<?= csrf_token() ?>';
                    fetch('/api/notifications/read-all', { 
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': token }
                    })
                        .then(() => {
                            this.unreadCount = 0;
                            this.notifications.forEach(n => n.is_read = 1);
                        });
                },
                openItem(item) {
                    if (item.action_url) {
                        window.location.href = '/api/notifications/read?id=' + encodeURIComponent(item.id) + '&redirect=' + encodeURIComponent(item.action_url);
                    } else {
                        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '<?= csrf_token() ?>';
                        fetch('/api/notifications/read?id=' + encodeURIComponent(item.id), { 
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': token }
                        })
                            .then(() => {
                                item.is_read = 1;
                                if (this.unreadCount > 0) this.unreadCount--;
                            });
                    }
                }
            }
        }

        // =====================================================================
        // Real-time Live Clock & Date Component (Indonesian Locale & WIB)
        // =====================================================================
        function liveClock() {
            const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

            return {
                timeStr: '--:--:--',
                dateStr: '...',
                start() {
                    this.update();
                    setInterval(() => this.update(), 1000);
                },
                update() {
                    const now = new Date();
                    const h = String(now.getHours()).padStart(2, '0');
                    const m = String(now.getMinutes()).padStart(2, '0');
                    const s = String(now.getSeconds()).padStart(2, '0');
                    this.timeStr = `${h}:${m}:${s}`;

                    const dayName = hari[now.getDay()];
                    const dateNum = now.getDate();
                    const monthName = bulan[now.getMonth()];
                    const yearNum = now.getFullYear();
                    this.dateStr = `${dayName}, ${dateNum} ${monthName} ${yearNum}`;
                }
            };
        }

        // =====================================================================
        // SPA Engine & Top Progress Bar (Native PJAX / Turbo Style)
        // Zero NPM, Zero Composer dependency. Seamless, persistent state.
        // =====================================================================
        const SpaEngine = {
            progressBar: null,
            isNavigating: false,

            getBar() {
                if (!this.progressBar) {
                    this.progressBar = document.getElementById('spa-progress-bar');
                }
                return this.progressBar;
            },

            startProgress() {
                const bar = this.getBar();
                if (!bar) return;
                bar.style.transition = 'width 300ms cubic-bezier(0.4, 0, 0.2, 1), opacity 150ms ease';
                bar.style.opacity = '1';
                bar.style.width = '35%';
                setTimeout(() => {
                    if (bar && bar.style.opacity === '1') {
                        bar.style.width = '75%';
                    }
                }, 180);
            },

            finishProgress() {
                const bar = this.getBar();
                if (!bar) return;
                bar.style.transition = 'width 150ms ease-out, opacity 250ms ease 120ms';
                bar.style.width = '100%';
                bar.style.opacity = '0';
                setTimeout(() => {
                    if (bar) {
                        bar.style.transition = 'none';
                        bar.style.width = '0%';
                    }
                }, 400);
            },

            init() {
                // Standalone PWA mode and mobile touch environments:
                // Use native browser navigation so Alpine.js, Lucide, and DOM listeners always initialize 100% cleanly!
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
                const isMobile = window.innerWidth < 1024 || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
                if (isStandalone || isMobile) {
                    return;
                }

                // Intercept link clicks
                document.addEventListener('click', (e) => {
                    const link = e.target.closest('a');
                    if (!link) return;

                    const href = link.getAttribute('href');
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
                        return;
                    }

                    if (link.target === '_blank' || link.hasAttribute('download') || link.dataset.noSpa !== undefined) {
                        return;
                    }

                    // Check origin
                    const targetUrl = new URL(link.href, window.location.origin);
                    if (targetUrl.origin !== window.location.origin) {
                        return;
                    }

                    // Skip file downloads, exports, templates, and logout
                    const pathname = targetUrl.pathname;
                    if (pathname === '/logout' || 
                        pathname.includes('/export') || 
                        pathname.includes('/template') || 
                        pathname.match(/\.(csv|pdf|png|jpg|jpeg|zip|xlsx)$/i)) {
                        return;
                    }

                    // Ignore click if already on same exact URL
                    if (targetUrl.href === window.location.href) {
                        e.preventDefault();
                        return;
                    }

                    e.preventDefault();
                    this.navigate(targetUrl.href, true);
                });

                // Handle browser back/forward buttons
                window.addEventListener('popstate', () => {
                    this.navigate(window.location.href, false);
                });
            },

            async navigate(url, pushState = true) {
                if (this.isNavigating) return;
                this.isNavigating = true;
                this.startProgress();

                try {
                    const res = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-SPA-Request': 'true'
                        }
                    });

                    // Follow redirects if returned (e.g. redirected to /login)
                    if (res.redirected) {
                        window.location.href = res.url;
                        return;
                    }

                    if (!res.ok) {
                        window.location.href = url;
                        return;
                    }

                    const htmlText = await res.text();
                    const parser = new DOMParser();
                    const newDoc = parser.parseFromString(htmlText, 'text/html');

                    const newMain = newDoc.querySelector('main');
                    const currentMain = document.querySelector('main');

                    if (!newMain || !currentMain) {
                        window.location.href = url;
                        return;
                    }

                    // 1. Update Document Title
                    if (newDoc.title) {
                        document.title = newDoc.title;
                    }

                    // 2. Update Breadcrumbs in Header
                    const newBreadcrumbs = newDoc.querySelector('nav[aria-label="Breadcrumb"]');
                    const currentBreadcrumbs = document.querySelector('nav[aria-label="Breadcrumb"]');
                    if (newBreadcrumbs && currentBreadcrumbs) {
                        currentBreadcrumbs.innerHTML = newBreadcrumbs.innerHTML;
                    }

                    // 3. Update History State
                    if (pushState) {
                        window.history.pushState({ spa: true, url }, '', url);
                    }

                    // Update CSRF token in head
                    const newCsrf = newDoc.querySelector('meta[name="csrf-token"]');
                    const curCsrf = document.querySelector('meta[name="csrf-token"]');
                    if (newCsrf && curCsrf) {
                        curCsrf.setAttribute('content', newCsrf.getAttribute('content'));
                    }

                    // Cleanly destroy Alpine tree on current DOM before replacing
                    if (window.Alpine && typeof window.Alpine.destroyTree === 'function') {
                        try { window.Alpine.destroyTree(currentMain); } catch (e) {}
                    }

                    // 4. Update Main with smooth transition
                    currentMain.style.opacity = '0.4';
                    currentMain.innerHTML = newMain.innerHTML;

                    // 5. Execute view-specific script tags (rebuilding scripts in global scope)
                    const scripts = Array.from(currentMain.querySelectorAll('script'));
                    scripts.forEach(oldScript => {
                        const newScript = document.createElement('script');
                        Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                        newScript.textContent = oldScript.textContent;
                        oldScript.parentNode.replaceChild(newScript, oldScript);
                    });

                    // 6. Initialize Alpine on the newly swapped DOM
                    if (window.Alpine) {
                        window.Alpine.initTree(currentMain);
                    }

                    // 7. Render all Lucide Icons in new content and breadcrumb
                    if (window.lucide) {
                        window.lucide.createIcons();
                    }

                    // 8. Update Sidebar active menu highlights
                    this.updateSidebar(url);

                    // 9. Scroll to top
                    window.scrollTo({ top: 0, behavior: 'instant' });

                    currentMain.style.opacity = '1';

                    // 10. Close mobile sidebar & notify listeners
                    window.dispatchEvent(new CustomEvent('close-mobile-sidebar'));
                    window.dispatchEvent(new CustomEvent('spa:navigated', { detail: { url } }));

                    // 11. Trigger SOA (Scroll Of Animation) / AOS on the newly swapped DOM
                    if (window.initSoa) {
                        window.initSoa(currentMain);
                    }

                } catch (err) {
                    console.error('[SPA Navigation Error] Falling back to full page load:', err);
                    window.location.href = url;
                } finally {
                    this.finishProgress();
                    this.isNavigating = false;
                }
            },

            updateSidebar(url) {
                const parsedUrl = new URL(url, window.location.origin);
                const currentPath = parsedUrl.pathname;

                const activeClasses = ['bg-zinc-900', 'text-white', 'shadow-sm', 'font-semibold', 'dark:bg-zinc-800', 'dark:text-white', 'dark:ring-1', 'dark:ring-zinc-700'];
                const inactiveClasses = ['text-zinc-600', 'dark:text-zinc-400', 'hover:text-zinc-900', 'dark:hover:text-white', 'hover:bg-zinc-100/80', 'dark:hover:bg-zinc-800/70', 'font-medium'];

                const navLinks = document.querySelectorAll('aside nav a[href]');
                navLinks.forEach(link => {
                    const linkHref = link.getAttribute('href');
                    if (!linkHref) return;

                    const isActive = linkHref === '/' ? currentPath === '/' : currentPath.startsWith(linkHref);

                    if (isActive) {
                        inactiveClasses.forEach(c => link.classList.remove(c));
                        activeClasses.forEach(c => link.classList.add(c));
                        const icon = link.querySelector('[data-lucide], svg');
                        if (icon) {
                            icon.classList.remove('text-zinc-400');
                            icon.classList.add('text-white');
                        }

                        // Auto-expand group if it was closed
                        const groupEl = link.closest('[data-nav-group]');
                        if (groupEl && window.Alpine) {
                            try {
                                const data = window.Alpine.$data(groupEl);
                                if (data && !data.open) {
                                    data.open = true;
                                    const groupKey = groupEl.getAttribute('data-nav-group');
                                    if (groupKey) {
                                        localStorage.setItem('kontrakan_group_' + groupKey, 'true');
                                    }
                                }
                            } catch (e) {}
                        }
                    } else {
                        activeClasses.forEach(c => link.classList.remove(c));
                        inactiveClasses.forEach(c => link.classList.add(c));
                        const icon = link.querySelector('[data-lucide], svg');
                        if (icon) {
                            icon.classList.remove('text-white');
                            icon.classList.add('text-zinc-400');
                        }
                    }
                });
            }
        };

        // =========================================================================
        // SOA (Scroll Of Animation) & AOS High-Performance Engine
        // =========================================================================
        window.initSoa = function(container = document) {
            // 1. Normalize data-soa to data-aos if present
            const soaElements = container.querySelectorAll('[data-soa]');
            soaElements.forEach(el => {
                if (!el.hasAttribute('data-aos')) {
                    el.setAttribute('data-aos', el.getAttribute('data-soa') || 'fade-up');
                }
                if (el.hasAttribute('data-soa-delay') && !el.hasAttribute('data-aos-delay')) {
                    el.setAttribute('data-aos-delay', el.getAttribute('data-soa-delay'));
                }
                if (el.hasAttribute('data-soa-duration') && !el.hasAttribute('data-aos-duration')) {
                    el.setAttribute('data-aos-duration', el.getAttribute('data-soa-duration'));
                }
            });

            // 2. If AOS library is loaded, initialize or refresh it
            if (window.AOS) {
                if (!window._aosInitialized) {
                    window.AOS.init({
                        duration: 520,
                        easing: 'ease-out-cubic',
                        once: true,
                        offset: 30,
                        disableMutationObserver: false
                    });
                    window._aosInitialized = true;
                } else {
                    window.AOS.refreshHard();
                }
            }

            // 3. Native IntersectionObserver Fallback / Enhancer (Guarantees zero-failure animation)
            const animatable = container.querySelectorAll('[data-aos]:not(.aos-animate), [data-soa]:not(.soa-in)');
            if (!animatable.length) return;

            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries, obs) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const el = entry.target;
                            const delay = parseInt(el.getAttribute('data-aos-delay') || el.getAttribute('data-soa-delay') || '0', 10);
                            if (delay > 0) {
                                setTimeout(() => {
                                    el.classList.add('aos-animate', 'soa-in');
                                }, delay);
                            } else {
                                el.classList.add('aos-animate', 'soa-in');
                            }
                            obs.unobserve(el);
                        }
                    });
                }, {
                    root: null,
                    rootMargin: '0px 0px -20px 0px',
                    threshold: 0.05
                });

                animatable.forEach(el => observer.observe(el));
            } else {
                animatable.forEach(el => el.classList.add('aos-animate', 'soa-in'));
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                SpaEngine.init();
                if (window.lucide) window.lucide.createIcons();
                if (window.initSoa) window.initSoa();
            });
        } else {
            SpaEngine.init();
            if (window.lucide) window.lucide.createIcons();
            if (window.initSoa) window.initSoa();
        }
    </script>
    <!-- AI Chatbot Floating Assistant Widget -->
    <?php if (file_exists(resource_path('views/components/ai-chat-widget.php'))): ?>
        <?php include resource_path('views/components/ai-chat-widget.php'); ?>
    <?php endif; ?>

    <!-- Real-time Live Toast Container -->
    <div id="realtime-toast-container" class="fixed top-4 right-4 z-[9999] pointer-events-none space-y-2.5 max-w-sm w-full px-3"></div>
</body>
</html>
