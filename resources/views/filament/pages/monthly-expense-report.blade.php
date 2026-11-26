<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Header Bar --}}
        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <button
                    type="button"
                    wire:click="previousMonth"
                    class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition"
                    title="Bulan Sebelumnya"
                >
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Bulan Lalu
                </button>

                <div class="flex items-center gap-2">
                    <select
                        wire:model.live="month"
                        class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm py-1.5 px-3 focus:ring-primary-500 focus:border-primary-500 font-medium"
                    >
                        @for ($m = 1; $m <= 12; $m++)
                            @php
                                $mNames = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
                            @endphp
                            <option value="{{ $m }}">{{ $mNames[$m] }}</option>
                        @endfor
                    </select>

                    <select
                        wire:model.live="year"
                        class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm py-1.5 px-3 focus:ring-primary-500 focus:border-primary-500 font-medium"
                    >
                        @for ($y = (int) now()->format('Y') - 3; $y <= (int) now()->format('Y') + 2; $y++)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                <button
                    type="button"
                    wire:click="nextMonth"
                    class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 transition"
                    title="Bulan Berikutnya"
                >
                    Bulan Depan
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>

                <button
                    type="button"
                    wire:click="goToCurrentMonth"
                    class="inline-flex items-center px-3 py-1.5 text-xs font-semibold uppercase tracking-wider rounded-lg text-primary-700 bg-primary-50 hover:bg-primary-100 dark:bg-primary-950/40 dark:text-primary-300 transition"
                >
                    Bulan Ini
                </button>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap">Cluster:</label>
                    <select
                        wire:model.live="clusterId"
                        class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 text-sm py-1.5 px-3 focus:ring-primary-500 focus:border-primary-500 w-full sm:w-56"
                    >
                        <option value="">Semua Cluster (Seluruh Rumah)</option>
                        @foreach ($clusters as $cluster)
                            <option value="{{ $cluster->id }}">{{ $cluster->name }}</option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="button"
                    onclick="window.print()"
                    class="hidden sm:inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-lg text-gray-600 bg-gray-50 hover:bg-gray-100 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 border border-gray-200 dark:border-gray-600 transition"
                    title="Cetak Laporan"
                >
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak
                </button>
            </div>
        </div>

        {{-- Section 1: KPI Summary Stat Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Card 1: Total House Expense --}}
            <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Pengeluaran Rumah</span>
                    <div class="p-2 bg-amber-50 dark:bg-amber-950/40 rounded-lg text-amber-600 dark:text-amber-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-2 flex items-baseline">
                    <span class="text-2xl font-bold text-gray-900 dark:text-white">
                        Rp {{ number_format($recap['total_expense'], 0, ',', '.') }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Periode {{ $recap['month_name'] }}
                </p>
            </div>

            {{-- Card 2: Total Transactions --}}
            <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Transaksi</span>
                    <div class="p-2 bg-blue-50 dark:bg-blue-950/40 rounded-lg text-blue-600 dark:text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                </div>
                <div class="mt-2 flex items-baseline">
                    <span class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ $recap['transaction_count'] }}
                    </span>
                    <span class="ml-2 text-sm text-gray-500 dark:text-gray-400">Catatan Belanja</span>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ $recap['cluster_name'] }}
                </p>
            </div>

            {{-- Card 3: Average Per Member --}}
            <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Rata-Rata per Anggota</span>
                    <div class="p-2 bg-emerald-50 dark:bg-emerald-950/40 rounded-lg text-emerald-600 dark:text-emerald-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-2 flex items-baseline">
                    <span class="text-2xl font-bold text-gray-900 dark:text-white">
                        Rp {{ number_format($recap['average_per_member'], 0, ',', '.') }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Total {{ count($recap['member_breakdown']) }} anggota terdaftar
                </p>
            </div>

            {{-- Card 4: Top Spender --}}
            <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Talangan Tertinggi</span>
                    <div class="p-2 bg-purple-50 dark:bg-purple-950/40 rounded-lg text-purple-600 dark:text-purple-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-2">
                    <span class="text-lg font-bold text-gray-900 dark:text-white truncate block">
                        {{ $recap['top_spender']['name'] ?? 'Belum ada data' }}
                    </span>
                    @if (isset($recap['top_spender']))
                        <span class="text-xs font-medium text-purple-600 dark:text-purple-400">
                            Membayarkan Rp {{ number_format($recap['top_spender']['amount'], 0, ',', '.') }}
                        </span>
                    @else
                        <span class="text-xs text-gray-400">Tidak ada pengeluaran</span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Paling banyak menalangi belanja
                </p>
            </div>
        </div>

        {{-- Section 2: Category Breakdown --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 space-y-4">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                </svg>
                Distribusi Kategori Pengeluaran
            </h3>

            {{-- Category Visual Distribution Bar --}}
            @if ($recap['total_expense'] > 0)
                <div class="w-full h-3 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden flex">
                    @foreach ($recap['category_breakdown'] as $cat)
                        @if ($cat['percentage'] > 0)
                            @php
                                $colorMap = [
                                    'blue' => 'bg-blue-500',
                                    'amber' => 'bg-amber-500',
                                    'emerald' => 'bg-emerald-500',
                                    'rose' => 'bg-rose-500',
                                    'purple' => 'bg-purple-500',
                                ];
                                $barColor = $colorMap[$cat['color']] ?? 'bg-purple-500';
                            @endphp
                            <div
                                class="{{ $barColor }} h-full transition-all duration-300"
                                style="width: {{ $cat['percentage'] }}%"
                                title="{{ $cat['label'] }}: {{ $cat['percentage'] }}% (Rp {{ number_format($cat['total'], 0, ',', '.') }})"
                            ></div>
                        @endif
                    @endforeach
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @foreach ($recap['category_breakdown'] as $cat)
                    <div class="p-3 rounded-lg border border-gray-100 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate" title="{{ $cat['label'] }}">
                                {{ $cat['short_label'] ?? $cat['label'] }}
                            </span>
                            <span class="text-xs font-bold text-gray-500 dark:text-gray-400">
                                {{ $cat['percentage'] }}%
                            </span>
                        </div>
                        <div class="mt-2">
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                Rp {{ number_format($cat['total'], 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-gray-400 block">
                                {{ $cat['count'] }} transaksi
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Section 3: Dual-Perspective Member Breakdown Table --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="p-5 border-b border-gray-200 dark:border-gray-700">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            Rincian Beban & Pengeluaran Anggota (Dual-Perspective Breakdown)
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            Menampilkan perbandingan antara dana yang ditalangi (Total Dibayarkan) dengan porsi konsumsi patungan (Beban Tanggungan), serta posisi saldo bersih bulanan.
                        </p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-3.5 px-4">Nama Anggota</th>
                            <th class="py-3.5 px-4 text-right">Total Dibayarkan (Talangan)</th>
                            <th class="py-3.5 px-4 text-right">Beban Tanggungan (Split)</th>
                            <th class="py-3.5 px-4 text-right">Posisi Saldo Bersih</th>
                            <th class="py-3.5 px-4 text-center">% Porsi Beban</th>
                            <th class="py-3.5 px-4 text-center">Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @forelse ($recap['member_breakdown'] as $member)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                                {{-- Name & Role --}}
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900/50 text-primary-700 dark:text-primary-300 flex items-center justify-center font-bold text-xs uppercase">
                                            {{ substr($member['name'], 0, 2) }}
                                        </div>
                                        <div>
                                            <span class="font-semibold text-gray-900 dark:text-white block">
                                                {{ $member['name'] }}
                                            </span>
                                            <span class="text-xs text-gray-400">
                                                {{ $member['email'] }} &bull; <span class="capitalize">{{ $member['role'] }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                {{-- Total Paid Upfront --}}
                                <td class="py-3 px-4 text-right font-medium text-gray-900 dark:text-white">
                                    Rp {{ number_format($member['total_paid'], 0, ',', '.') }}
                                </td>

                                {{-- Total Share Consumed --}}
                                <td class="py-3 px-4 text-right font-medium text-gray-700 dark:text-gray-300">
                                    Rp {{ number_format($member['total_share'], 0, ',', '.') }}
                                </td>

                                {{-- Net Position --}}
                                <td class="py-3 px-4 text-right">
                                    @if ($member['net_balance'] > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                                            +Rp {{ number_format($member['net_balance'], 0, ',', '.') }} (Surplus)
                                        </span>
                                    @elseif ($member['net_balance'] < 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-300">
                                            -Rp {{ number_format(abs($member['net_balance']), 0, ',', '.') }} (Tanggungan)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                            Rp 0 (Impas)
                                        </span>
                                    @endif
                                </td>

                                {{-- Percentage of Total --}}
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-block font-semibold text-xs px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                        {{ $member['percentage_of_total'] }}%
                                    </span>
                                </td>

                                {{-- Transaction Frequency --}}
                                <td class="py-3 px-4 text-center text-xs text-gray-500 dark:text-gray-400">
                                    <span>{{ $member['transaction_count'] }}x bayar</span> &bull; <span>{{ $member['split_count'] }}x patungan</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400">
                                    Belum ada data anggota untuk periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Section 4: Itemized Monthly Expense Ledger --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="p-5 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    Buku Pembelian & Pengeluaran Bulan Ini (Itemized Ledger)
                </h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-3.5 px-4">Tanggal</th>
                            <th class="py-3.5 px-4">Deskripsi / Barang</th>
                            <th class="py-3.5 px-4">Kategori</th>
                            <th class="py-3.5 px-4">Pembayar</th>
                            <th class="py-3.5 px-4 text-right">Total Nominal</th>
                            <th class="py-3.5 px-4">Peserta Patungan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @forelse ($recap['expenses'] as $exp)
                            @php
                                $dateDisplay = $exp->expense_date
                                    ? $exp->expense_date->format('d M Y')
                                    : $exp->created_at->format('d M Y');
                                $cost = $exp->total_amount ?? $exp->amount ?? 0;
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                                <td class="py-3 px-4 font-mono text-xs whitespace-nowrap text-gray-500 dark:text-gray-400">
                                    {{ $dateDisplay }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-gray-900 dark:text-white block">
                                        {{ $exp->description ?: ($exp->communalItem?->name ?? 'Pengeluaran') }}
                                    </span>
                                    @if ($exp->communalItem)
                                        <span class="text-xs text-primary-600 dark:text-primary-400 font-medium">
                                            Komunal: {{ $exp->communalItem->name }}
                                        </span>
                                    @endif
                                    @if ($exp->notes)
                                        <span class="text-xs text-gray-400 block italic">
                                            "{{ $exp->notes }}"
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium uppercase tracking-wider bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                        {{ $exp->category ?? 'general' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-900 dark:text-white font-medium">
                                    {{ $exp->payer?->name ?? 'User #' . $exp->payer_user_id }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                    Rp {{ number_format($cost, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap gap-1 max-w-xs">
                                        @foreach ($exp->splits as $split)
                                            <span class="inline-flex items-center text-xs px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300" title="{{ $split->user?->name }}: Rp {{ number_format($split->amount, 0, ',', '.') }}">
                                                {{ $split->user?->name ?? '#' . $split->user_id }} (Rp {{ number_format($split->amount, 0, ',', '.') }})
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400">
                                    Belum ada transaksi pembelian pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
