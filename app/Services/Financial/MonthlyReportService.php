<?php

namespace App\Services\Financial;

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\Expense;
use App\Models\User;
use Carbon\Carbon;

class MonthlyReportService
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
     * Category definitions with color mapping.
     *
     * @var array<string, array<string, string>>
     */
    protected array $categoryDefinitions = [
        'utilities' => [
            'key' => 'utilities',
            'label' => 'Utilities (Gas, Listrik, Air)',
            'short_label' => 'Utilities',
            'color' => 'blue',
            'badge_class' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-300',
        ],
        'supplies' => [
            'key' => 'supplies',
            'label' => 'Supplies (Galon, Sabun)',
            'short_label' => 'Supplies',
            'color' => 'amber',
            'badge_class' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300',
        ],
        'food' => [
            'key' => 'food',
            'label' => 'Food & Drink (Minyak, Beras)',
            'short_label' => 'Food',
            'color' => 'emerald',
            'badge_class' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300',
        ],
        'repairs' => [
            'key' => 'repairs',
            'label' => 'Repairs (Perbaikan)',
            'short_label' => 'Repairs',
            'color' => 'rose',
            'badge_class' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-300',
        ],
        'general' => [
            'key' => 'general',
            'label' => 'General (Lain-lain)',
            'short_label' => 'General',
            'color' => 'purple',
            'badge_class' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/60 dark:text-purple-300',
        ],
    ];

    /**
     * Retrieves a comprehensive monthly expense recap for a house or specific cluster.
     *
     * @param int|null $clusterId Optional cluster ID filter
     * @param int $year Calendar year
     * @param int $month Calendar month (1-12)
     * @return array<string, mixed>
     */
    public function getMonthlyRecap(?int $clusterId, int $year, int $month): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endOfMonth = Carbon::createFromDate($year, $month, 1)->endOfMonth();
        $startDateStr = $startOfMonth->toDateString();
        $endDateStr = $endOfMonth->toDateString();

        // 1. Query active (non-cancelled) expenses in the specified month
        $query = Expense::query()
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($startDateStr, $endDateStr, $startOfMonth, $endOfMonth) {
                $q->where(function ($sub) use ($startDateStr, $endDateStr) {
                    $sub->whereNotNull('expense_date')
                        ->whereDate('expense_date', '>=', $startDateStr)
                        ->whereDate('expense_date', '<=', $endDateStr);
                })->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                    $sub->whereNull('expense_date')
                        ->whereBetween('created_at', [
                            $startOfMonth->copy()->startOfDay(),
                            $endOfMonth->copy()->endOfDay(),
                        ]);
                });
            })
            ->with(['payer', 'payerUser', 'communalItem', 'splits.user'])
            ->orderBy('expense_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        if ($clusterId !== null) {
            $query->where('cluster_id', $clusterId);
        }

        $expenses = $query->get();

        // 2. Aggregate house-wide metrics
        $totalExpense = (float) $expenses->sum(function ($e) {
            return $e->total_amount ?? $e->amount ?? 0;
        });
        $transactionCount = $expenses->count();

        // 3. Compile member breakdown (Dual-Perspective: Paid Upfront vs Consumed Split Share)
        if ($clusterId !== null) {
            $cluster = Cluster::with('users')->find($clusterId);
            $initialUsers = $cluster ? $cluster->users : collect();
        } else {
            $initialUsers = User::all();
        }

        $membersMap = [];
        foreach ($initialUsers as $user) {
            $membersMap[$user->id] = [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role instanceof UserRole ? $user->role->value : (string) $user->role,
                'total_paid' => 0.0,
                'total_share' => 0.0,
                'net_balance' => 0.0,
                'percentage_of_total' => 0.0,
                'transaction_count' => 0,
                'split_count' => 0,
            ];
        }

        foreach ($expenses as $expense) {
            $payerId = (int) ($expense->payer_user_id ?? $expense->payer_id);
            $cost = (float) ($expense->total_amount ?? $expense->amount ?? 0);

            if (!isset($membersMap[$payerId])) {
                $payer = $expense->payer ?? User::find($payerId);
                if ($payer) {
                    $membersMap[$payerId] = [
                        'user_id' => $payer->id,
                        'name' => $payer->name,
                        'email' => $payer->email,
                        'role' => $payer->role instanceof UserRole ? $payer->role->value : (string) $payer->role,
                        'total_paid' => 0.0,
                        'total_share' => 0.0,
                        'net_balance' => 0.0,
                        'percentage_of_total' => 0.0,
                        'transaction_count' => 0,
                        'split_count' => 0,
                    ];
                }
            }

            if (isset($membersMap[$payerId])) {
                $membersMap[$payerId]['total_paid'] += $cost;
                $membersMap[$payerId]['transaction_count']++;
            }

            foreach ($expense->splits as $split) {
                $splitUserId = (int) $split->user_id;
                $splitAmount = (float) $split->amount;

                if (!isset($membersMap[$splitUserId])) {
                    $splitUser = $split->user ?? User::find($splitUserId);
                    if ($splitUser) {
                        $membersMap[$splitUserId] = [
                            'user_id' => $splitUser->id,
                            'name' => $splitUser->name,
                            'email' => $splitUser->email,
                            'role' => $splitUser->role instanceof UserRole ? $splitUser->role->value : (string) $splitUser->role,
                            'total_paid' => 0.0,
                            'total_share' => 0.0,
                            'net_balance' => 0.0,
                            'percentage_of_total' => 0.0,
                            'transaction_count' => 0,
                            'split_count' => 0,
                        ];
                    }
                }

                if (isset($membersMap[$splitUserId])) {
                    $membersMap[$splitUserId]['total_share'] += $splitAmount;
                    $membersMap[$splitUserId]['split_count']++;
                }
            }
        }

        $topSpender = null;
        $maxPaid = -1.0;

        foreach ($membersMap as $id => &$member) {
            $member['total_paid'] = round($member['total_paid'], 2);
            $member['total_share'] = round($member['total_share'], 2);
            $member['net_balance'] = round($member['total_paid'] - $member['total_share'], 2);
            $member['percentage_of_total'] = $totalExpense > 0
                ? round(($member['total_share'] / $totalExpense) * 100, 1)
                : 0.0;

            if ($member['total_paid'] > $maxPaid && $member['total_paid'] > 0) {
                $maxPaid = $member['total_paid'];
                $topSpender = [
                    'user_id' => $member['user_id'],
                    'name' => $member['name'],
                    'amount' => $member['total_paid'],
                ];
            }
        }
        unset($member);

        uasort($membersMap, function ($a, $b) {
            if ($b['total_share'] != $a['total_share']) {
                return $b['total_share'] <=> $a['total_share'];
            }
            if ($b['total_paid'] != $a['total_paid']) {
                return $b['total_paid'] <=> $a['total_paid'];
            }
            return strcmp($a['name'], $b['name']);
        });

        $memberCount = count($membersMap);
        $averagePerMember = $memberCount > 0 ? round($totalExpense / $memberCount, 2) : 0.0;

        // 4. Category breakdown
        $categoryStats = [];
        foreach ($this->categoryDefinitions as $k => $def) {
            $categoryStats[$k] = array_merge($def, [
                'total' => 0.0,
                'count' => 0,
                'percentage' => 0.0,
            ]);
        }

        foreach ($expenses as $expense) {
            $catKey = strtolower($expense->category ?: 'general');
            if (!isset($categoryStats[$catKey])) {
                $categoryStats[$catKey] = [
                    'key' => $catKey,
                    'label' => ucfirst($catKey),
                    'short_label' => ucfirst($catKey),
                    'color' => 'purple',
                    'badge_class' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/60 dark:text-purple-300',
                    'total' => 0.0,
                    'count' => 0,
                    'percentage' => 0.0,
                ];
            }

            $amount = (float) ($expense->total_amount ?? $expense->amount ?? 0);
            $categoryStats[$catKey]['total'] += $amount;
            $categoryStats[$catKey]['count']++;
        }

        foreach ($categoryStats as &$cat) {
            $cat['total'] = round($cat['total'], 2);
            $cat['percentage'] = $totalExpense > 0
                ? round(($cat['total'] / $totalExpense) * 100, 1)
                : 0.0;
        }
        unset($cat);

        uasort($categoryStats, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        $clusterName = 'Semua Cluster (Seluruh Rumah)';
        if ($clusterId !== null) {
            $cluster = Cluster::find($clusterId);
            if ($cluster) {
                $clusterName = $cluster->name;
            }
        }

        $monthName = ($this->indonesianMonths[$month] ?? $startOfMonth->format('F')) . ' ' . $year;

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => $monthName,
            'cluster_id' => $clusterId,
            'cluster_name' => $clusterName,
            'total_expense' => $totalExpense,
            'transaction_count' => $transactionCount,
            'average_per_member' => $averagePerMember,
            'top_spender' => $topSpender,
            'category_breakdown' => array_values($categoryStats),
            'member_breakdown' => array_values($membersMap),
            'expenses' => $expenses,
        ];
    }
}
