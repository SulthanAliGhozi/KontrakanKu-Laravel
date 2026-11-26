<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header Navigation & Filters Bar --}}
        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-4">
            {{-- Month Navigation --}}
            <div class="flex items-center gap-2 sm:gap-3">
                <button
                    type="button"
                    wire:click="previousMonth"
                    class="inline-flex items-center p-2 rounded-lg text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition"
                    title="Bulan Sebelumnya"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white min-w-[160px] text-center">
                    {{ $calendar['month_name'] }}
                </h2>

                <button
                    type="button"
                    wire:click="nextMonth"
                    class="inline-flex items-center p-2 rounded-lg text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition"
                    title="Bulan Berikutnya"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>

                <button
                    type="button"
                    wire:click="goToToday"
                    class="inline-flex items-center px-3 py-1.5 text-xs font-semibold uppercase tracking-wider rounded-lg text-primary-700 bg-primary-50 hover:bg-primary-100 dark:bg-primary-950/40 dark:text-primary-300 transition"
                >
                    Hari Ini
                </button>
            </div>

            {{-- Summary Stats & Filter Controls --}}
            <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
                {{-- Cluster Filter --}}
                <div class="flex items-center gap-2">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap">Cluster:</label>
                    <select
                        wire:model.live="clusterId"
                        class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm py-1.5 px-3 focus:ring-primary-500 focus:border-primary-500"
                    >
                        <option value="">Semua Cluster</option>
                        @foreach ($clusters as $cluster)
                            <option value="{{ $cluster->id }}">{{ $cluster->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Month Overview Pill --}}
                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg border border-gray-200 dark:border-gray-600 text-xs">
                    <span class="text-gray-500 dark:text-gray-400">Total Bulan Ini:</span>
                    <span class="font-bold text-gray-900 dark:text-white">
                        Rp {{ number_format($calendar['total_monthly_amount'], 0, ',', '.') }}
                    </span>
                    <span class="text-gray-400">({{ $calendar['total_monthly_purchases'] }} pembelian)</span>
                </div>
            </div>
        </div>

        {{-- Category Color Legend Bar --}}
        <div class="p-3.5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="font-semibold text-gray-600 dark:text-gray-300 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                Kategori Barang:
            </span>

            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                @php
                    $categories = [
                        'utilities' => ['label' => 'Utilities (Gas, Listrik, Air)', 'dot' => 'bg-blue-500', 'badge' => 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/60 dark:text-blue-300'],
                        'supplies' => ['label' => 'Supplies (Galon, Sabun)', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/60 dark:text-amber-300'],
                        'food' => ['label' => 'Food (Minyak, Beras)', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/60 dark:text-emerald-300'],
                        'repairs' => ['label' => 'Repairs (Perbaikan)', 'dot' => 'bg-rose-500', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/60 dark:text-rose-300'],
                        'general' => ['label' => 'General (Lain-lain)', 'dot' => 'bg-purple-500', 'badge' => 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-900/60 dark:text-purple-300'],
                    ];
                @endphp

                <button
                    type="button"
                    wire:click="filterCategory(null)"
                    class="px-2.5 py-1 rounded-full text-xs font-medium transition {{ $categoryFilter === null ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 font-bold' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 hover:bg-gray-200' }}"
                >
                    Semua
                </button>

                @foreach ($categories as $catKey => $catMeta)
                    <button
                        type="button"
                        wire:click="filterCategory('{{ $catKey }}')"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium transition {{ $categoryFilter === $catKey ? 'ring-2 ring-primary-500 font-bold shadow-sm' : '' }} {{ $catMeta['badge'] }}"
                    >
                        <span class="w-2 h-2 rounded-full {{ $catMeta['dot'] }}"></span>
                        {{ $catMeta['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- 7-Column Month Calendar Grid --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            {{-- Weekday Header --}}
            <div class="grid grid-cols-7 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 text-center text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">
                @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName)
                    <div class="py-3 px-1">
                        {{ $dayName }}
                    </div>
                @endforeach
            </div>

            {{-- Calendar Days Grid --}}
            <div class="grid grid-cols-7 divide-x divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($calendar['days'] as $day)
                    @php
                        $isSelected = ($day['date'] === $selectedDate);
                        $hasPurchases = ($day['purchase_count'] > 0);
                    @endphp

                    <div
                        wire:click="selectDate('{{ $day['date'] }}')"
                        class="min-h-[105px] sm:min-h-[120px] p-2 flex flex-col justify-between cursor-pointer transition relative group
                            {{ $day['is_current_month'] ? 'bg-white dark:bg-gray-800' : 'bg-gray-50/60 dark:bg-gray-900/30 opacity-60' }}
                            {{ $isSelected ? 'ring-2 ring-primary-500 dark:ring-primary-400 bg-primary-50/20 dark:bg-primary-950/30 z-10' : 'hover:bg-gray-50 dark:hover:bg-gray-700/40' }}
                        "
                    >
                        {{-- Day Number & Daily Total Sum --}}
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold
                                {{ $day['is_today'] ? 'w-6 h-6 rounded-full bg-primary-600 text-white flex items-center justify-center font-bold shadow' : ($day['is_current_month'] ? 'text-gray-900 dark:text-white' : 'text-gray-400') }}
                            ">
                                {{ $day['day'] }}
                            </span>

                            @if ($hasPurchases)
                                <span class="text-[10px] font-bold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">
                                    Rp {{ number_format($day['total_amount'], 0, ',', '.') }}
                                </span>
                            @endif
                        </div>

                        {{-- Item Pills Color-Coded by Category --}}
                        <div class="mt-1 space-y-1 overflow-hidden flex-1">
                            @foreach (array_slice($day['purchases'], 0, 2) as $purchase)
                                @php
                                    $pillLight = $purchase['color_class']['pill_light'] ?? 'bg-purple-100 text-purple-800';
                                    $dot = $purchase['color_class']['dot'] ?? 'bg-purple-500';
                                @endphp
                                <div
                                    class="text-[10px] px-1.5 py-0.5 rounded font-medium truncate flex items-center gap-1 {{ $pillLight }}"
                                    title="{{ $purchase['title'] }} (Rp {{ number_format($purchase['total_amount'], 0, ',', '.') }}) - {{ $purchase['payer_name'] }}"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $dot }}"></span>
                                    <span class="truncate">{{ $purchase['title'] }}</span>
                                </div>
                            @endforeach

                            @if (count($day['purchases']) > 2)
                                <span class="text-[9px] text-gray-500 dark:text-gray-400 block px-1">
                                    +{{ count($day['purchases']) - 2 }} lainnya
                                </span>
                            @endif
                        </div>

                        {{-- Selected Date Marker Bar --}}
                        @if ($isSelected)
                            <div class="absolute bottom-0 left-0 right-0 h-1 bg-primary-500 dark:bg-primary-400 rounded-b"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Dynamic Interactive Date Breakdown Section Below Calendar --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden" id="date-breakdown-section">
            <div class="p-5 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-primary-50 dark:bg-primary-950/50 rounded-xl text-primary-600 dark:text-primary-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            Rincian Pembelian: {{ $dateDetails['formatted_date'] ?? $selectedDate }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Detail transaksi barang komunal dan pembagian porsi patungan pada tanggal terpilih
                        </p>
                    </div>
                </div>

                @if ($dateDetails && $dateDetails['count'] > 0)
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                            {{ $dateDetails['count'] }} Pembelian
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-primary-100 text-primary-800 dark:bg-primary-900/50 dark:text-primary-200">
                            Total: Rp {{ number_format($dateDetails['total_amount'], 0, ',', '.') }}
                        </span>
                    </div>
                @endif
            </div>

            <div class="p-5">
                @if ($dateDetails && count($dateDetails['purchases']) > 0)
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach ($dateDetails['purchases'] as $purchase)
                            <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 space-y-3">
                                {{-- Card Header: Title & Category --}}
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h4 class="font-bold text-gray-900 dark:text-white text-base">
                                            {{ $purchase['title'] }}
                                        </h4>
                                        @if ($purchase['communal_item_name'])
                                            <span class="inline-flex items-center text-xs font-medium text-primary-600 dark:text-primary-400">
                                                Barang Komunal: {{ $purchase['communal_item_name'] }}
                                            </span>
                                        @endif
                                    </div>

                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $purchase['color_class']['badge'] }}">
                                        {{ $purchase['category_label'] }}
                                    </span>
                                </div>

                                {{-- Price & Payer --}}
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-between">
                                    <div>
                                        <span class="text-xs text-gray-400 block">Total Biaya Pembelian</span>
                                        <span class="text-lg font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($purchase['total_amount'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-xs text-gray-400 block">Ditalangi Oleh</span>
                                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $purchase['payer_name'] }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Notes if any --}}
                                @if ($purchase['notes'])
                                    <p class="text-xs text-gray-500 dark:text-gray-400 italic bg-gray-100/70 dark:bg-gray-800/70 p-2 rounded-lg">
                                        "{{ $purchase['notes'] }}"
                                    </p>
                                @endif

                                {{-- Split Breakdown for Each Member --}}
                                <div>
                                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 block mb-2">
                                        Porsi Patungan ({{ count($purchase['splits']) }} Penghuni):
                                    </span>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                        @foreach ($purchase['splits'] as $split)
                                            <div class="flex items-center justify-between p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 text-xs">
                                                <span class="font-medium text-gray-700 dark:text-gray-300 truncate">
                                                    {{ $split['user_name'] }}
                                                </span>
                                                <span class="font-bold text-gray-900 dark:text-white whitespace-nowrap ml-2">
                                                    Rp {{ number_format($split['amount'], 0, ',', '.') }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    {{-- Friendly Empty State --}}
                    <div class="py-12 text-center">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-400">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                        </div>
                        <h4 class="text-base font-semibold text-gray-900 dark:text-white">
                            Tidak Ada Pembelian Tercatat
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-sm mx-auto">
                            Tidak ada pengeluaran barang komunal pada tanggal {{ $dateDetails['formatted_date'] ?? $selectedDate }}. Klik tanggal lain di kalender yang memiliki penanda pengeluaran untuk melihat rinciannya.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
