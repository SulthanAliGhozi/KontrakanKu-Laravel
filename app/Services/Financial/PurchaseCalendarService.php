<?php

namespace App\Services\Financial;

use App\Models\Expense;
use Carbon\Carbon;

class PurchaseCalendarService
{
    /**
     * Indonesian month names mapping.
     *
     * @var array<int, string>
     */
    protected array $indonesianMonths = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Indonesian day names mapping (ISO-8601: 1 = Senin, 7 = Minggu).
     *
     * @var array<int, string>
     */
    protected array $indonesianDays = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Generates a 7-column month calendar grid (Monday to Sunday) with leading/trailing padding days,
     * attaching daily purchases, daily amounts, and category color badges.
     *
     * @param int|null $clusterId Optional cluster ID filter
     * @param int $year Calendar year
     * @param int $month Calendar month (1-12)
     * @param string|null $category Optional category filter
     * @return array<string, mixed>
     */
    public function getMonthCalendarGrid(?int $clusterId, int $year, int $month, ?string $category = null): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth()->startOfDay();

        // Deterministic ISO Monday-start padding
        $startPaddingDays = $startOfMonth->dayOfWeekIso - 1;
        $startOfCalendar = $startOfMonth->copy()->subDays($startPaddingDays)->startOfDay();

        $endPaddingDays = 7 - $endOfMonth->dayOfWeekIso;
        $endOfCalendar = $endOfMonth->copy()->addDays($endPaddingDays)->endOfDay();

        // Query active expenses in the calendar range
        $query = Expense::query()
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($startOfCalendar, $endOfCalendar) {
                $q->where(function ($sub) use ($startOfCalendar, $endOfCalendar) {
                    $sub->whereNotNull('expense_date')
                        ->whereDate('expense_date', '>=', $startOfCalendar->toDateString())
                        ->whereDate('expense_date', '<=', $endOfCalendar->toDateString());
                })->orWhere(function ($sub) use ($startOfCalendar, $endOfCalendar) {
                    $sub->whereNull('expense_date')
                        ->whereBetween('created_at', [
                            $startOfCalendar->copy()->startOfDay(),
                            $endOfCalendar->copy()->endOfDay(),
                        ]);
                });
            })
            ->with(['payer', 'communalItem', 'splits.user']);

        if ($clusterId !== null) {
            $query->where('cluster_id', $clusterId);
        }

        if ($category !== null && $category !== '' && $category !== 'all') {
            $query->where('category', $category);
        }

        $expenses = $query->get();

        // Group expenses by resolved date (YYYY-MM-DD)
        $expensesByDate = [];
        foreach ($expenses as $expense) {
            $dateKey = $expense->expense_date
                ? $expense->expense_date->format('Y-m-d')
                : $expense->created_at->format('Y-m-d');

            $expensesByDate[$dateKey][] = $expense;
        }

        $days = [];
        $currentDay = $startOfCalendar->copy();
        $todayStr = now()->format('Y-m-d');
        $totalMonthlyAmount = 0.0;
        $totalMonthlyPurchases = 0;

        while ($currentDay->lte($endOfCalendar)) {
            $dateStr = $currentDay->format('Y-m-d');
            $isCurrentMonth = ($currentDay->month === $month && $currentDay->year === $year);
            $dayExpenses = $expensesByDate[$dateStr] ?? [];

            $dayPurchases = [];
            $dayTotal = 0.0;

            foreach ($dayExpenses as $exp) {
                $amount = (float) ($exp->total_amount ?? $exp->amount ?? 0);
                $dayTotal += $amount;

                if ($isCurrentMonth) {
                    $totalMonthlyAmount += $amount;
                    $totalMonthlyPurchases++;
                }

                $colorInfo = $this->getCategoryColorClass($exp->category ?? 'general');
                $title = $exp->description ?: ($exp->communalItem?->name ?? 'Pengeluaran');

                $dayPurchases[] = [
                    'id' => $exp->id,
                    'title' => $title,
                    'communal_item_name' => $exp->communalItem?->name,
                    'category' => $exp->category ?? 'general',
                    'category_label' => $colorInfo['short_label'] ?? ucfirst($exp->category ?? 'general'),
                    'color_class' => $colorInfo,
                    'total_amount' => $amount,
                    'payer_name' => $exp->payer?->name ?? 'User #' . $exp->payer_user_id,
                ];
            }

            $days[] = [
                'date' => $dateStr,
                'day' => (int) $currentDay->format('j'),
                'day_of_week' => (int) $currentDay->dayOfWeekIso,
                'day_name' => $this->indonesianDays[$currentDay->dayOfWeekIso] ?? $currentDay->format('D'),
                'is_current_month' => $isCurrentMonth,
                'is_today' => ($dateStr === $todayStr),
                'purchases' => $dayPurchases,
                'total_amount' => round($dayTotal, 2),
                'purchase_count' => count($dayPurchases),
            ];

            $currentDay->addDay();
        }

        $weeks = array_chunk($days, 7);
        $monthName = ($this->indonesianMonths[$month] ?? $startOfMonth->format('F')) . ' ' . $year;

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => $monthName,
            'weeks' => $weeks,
            'days' => $days,
            'total_monthly_amount' => round($totalMonthlyAmount, 2),
            'total_monthly_purchases' => $totalMonthlyPurchases,
        ];
    }

    /**
     * Retrieves detailed purchase records for a specific date, including payers,
     * individual participant split shares, communal item reference, and category styling.
     *
     * @param string $date Date formatted as 'YYYY-MM-DD'
     * @param int|null $clusterId Optional cluster ID filter
     * @return array<string, mixed>
     */
    public function getDatePurchaseDetails(string $date, ?int $clusterId = null): array
    {
        $targetDate = Carbon::parse($date);
        $targetDateStr = $targetDate->format('Y-m-d');

        $query = Expense::query()
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($targetDateStr, $targetDate) {
                $q->whereDate('expense_date', '=', $targetDateStr)
                    ->orWhere(function ($sub) use ($targetDate) {
                        $sub->whereNull('expense_date')
                            ->whereBetween('created_at', [
                                $targetDate->copy()->startOfDay(),
                                $targetDate->copy()->endOfDay(),
                            ]);
                    });
            })
            ->with(['payer', 'communalItem', 'splits.user'])
            ->orderBy('id', 'desc');

        if ($clusterId !== null) {
            $query->where('cluster_id', $clusterId);
        }

        $expenses = $query->get();

        $purchases = [];
        $totalDayAmount = 0.0;

        foreach ($expenses as $expense) {
            $amount = (float) ($expense->total_amount ?? $expense->amount ?? 0);
            $totalDayAmount += $amount;
            $colorInfo = $this->getCategoryColorClass($expense->category ?? 'general');

            $splitsList = [];
            foreach ($expense->splits as $split) {
                $splitsList[] = [
                    'user_id' => $split->user_id,
                    'user_name' => $split->user?->name ?? 'User #' . $split->user_id,
                    'user_email' => $split->user?->email,
                    'amount' => (float) $split->amount,
                    'is_settled' => (bool) $split->is_settled,
                ];
            }

            $purchases[] = [
                'id' => $expense->id,
                'title' => $expense->description ?: ($expense->communalItem?->name ?? 'Pengeluaran'),
                'communal_item_name' => $expense->communalItem?->name,
                'communal_item_id' => $expense->communal_item_id,
                'category' => $expense->category ?? 'general',
                'category_label' => $colorInfo['label'] ?? ucfirst($expense->category ?? 'general'),
                'color_class' => $colorInfo,
                'total_amount' => $amount,
                'payer_id' => $expense->payer_user_id ?? $expense->payer_id,
                'payer_name' => $expense->payer?->name ?? 'User #' . ($expense->payer_user_id ?? $expense->payer_id),
                'payer_email' => $expense->payer?->email,
                'notes' => $expense->notes,
                'created_at' => $expense->created_at?->toDateTimeString(),
                'splits' => $splitsList,
            ];
        }

        $dayName = $this->indonesianDays[$targetDate->dayOfWeekIso] ?? $targetDate->format('l');
        $monthName = $this->indonesianMonths[(int) $targetDate->format('n')] ?? $targetDate->format('F');
        $formattedDate = $dayName . ', ' . $targetDate->format('j') . ' ' . $monthName . ' ' . $targetDate->format('Y');

        return [
            'date' => $targetDateStr,
            'formatted_date' => $formattedDate,
            'purchases' => $purchases,
            'total_amount' => round($totalDayAmount, 2),
            'count' => count($purchases),
        ];
    }

    /**
     * Resolves category color classes and style tokens according to the project matrix:
     * - Utilities (Gas, Listrik, Air) -> Blue
     * - Supplies (Galon, Sabun, Kebersihan) -> Amber
     * - Food (Minyak Goreng, Beras) -> Emerald
     * - Repairs (Perbaikan, Servis) -> Rose
     * - General (Lain-lain) -> Purple
     *
     * @param string $category
     * @return array<string, string>
     */
    public function getCategoryColorClass(string $category): array
    {
        return match (strtolower(trim($category))) {
            'utilities' => [
                'name' => 'utilities',
                'label' => 'Utilities (Gas, Listrik, Air)',
                'short_label' => 'Utilities',
                'badge' => 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/60 dark:text-blue-300 dark:border-blue-800',
                'pill' => 'bg-blue-600 text-white',
                'pill_light' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-200',
                'dot' => 'bg-blue-500',
                'border' => 'border-blue-400',
                'text' => 'text-blue-600 dark:text-blue-400',
                'bg' => 'bg-blue-50 dark:bg-blue-950/40',
            ],
            'supplies' => [
                'name' => 'supplies',
                'label' => 'Supplies (Galon, Sabun)',
                'short_label' => 'Supplies',
                'badge' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/60 dark:text-amber-300 dark:border-amber-800',
                'pill' => 'bg-amber-600 text-white',
                'pill_light' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200',
                'dot' => 'bg-amber-500',
                'border' => 'border-amber-400',
                'text' => 'text-amber-600 dark:text-amber-400',
                'bg' => 'bg-amber-50 dark:bg-amber-950/40',
            ],
            'food' => [
                'name' => 'food',
                'label' => 'Food & Drink (Minyak, Beras)',
                'short_label' => 'Food',
                'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/60 dark:text-emerald-300 dark:border-emerald-800',
                'pill' => 'bg-emerald-600 text-white',
                'pill_light' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200',
                'dot' => 'bg-emerald-500',
                'border' => 'border-emerald-400',
                'text' => 'text-emerald-600 dark:text-emerald-400',
                'bg' => 'bg-emerald-50 dark:bg-emerald-950/40',
            ],
            'repairs' => [
                'name' => 'repairs',
                'label' => 'Repairs (Perbaikan)',
                'short_label' => 'Repairs',
                'badge' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/60 dark:text-rose-300 dark:border-rose-800',
                'pill' => 'bg-rose-600 text-white',
                'pill_light' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200',
                'dot' => 'bg-rose-500',
                'border' => 'border-rose-400',
                'text' => 'text-rose-600 dark:text-rose-400',
                'bg' => 'bg-rose-50 dark:bg-rose-950/40',
            ],
            default => [
                'name' => 'general',
                'label' => 'General (Lain-lain)',
                'short_label' => 'General',
                'badge' => 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-900/60 dark:text-purple-300 dark:border-purple-800',
                'pill' => 'bg-purple-600 text-white',
                'pill_light' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-200',
                'dot' => 'bg-purple-500',
                'border' => 'border-purple-400',
                'text' => 'text-purple-600 dark:text-purple-400',
                'bg' => 'bg-purple-50 dark:bg-purple-950/40',
            ],
        };
    }
}
