<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\ExpenseSplit;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MonthlyExpenseOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();
        $user = auth()->user();

        $indonesianMonths = [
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
        $monthName = ($indonesianMonths[(int) now()->format('n')] ?? now()->format('F')) . ' ' . now()->format('Y');

        // 1. Total House Expense this month
        $totalHouseExpense = (float) Expense::query()
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->where(function ($sub) use ($startOfMonth, $endOfMonth) {
                    $sub->whereNotNull('expense_date')
                        ->whereDate('expense_date', '>=', $startOfMonth)
                        ->whereDate('expense_date', '<=', $endOfMonth);
                })->orWhere(function ($sub) {
                    $sub->whereNull('expense_date')
                        ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
                });
            })
            ->sum('total_amount');

        // 2. Current user's split share consumed this month
        $userSplitShare = 0.0;
        if ($user) {
            $userSplitShare = (float) ExpenseSplit::query()
                ->where('user_id', $user->id)
                ->whereHas('expense', function ($q) use ($startOfMonth, $endOfMonth) {
                    $q->where('status', '!=', 'cancelled')
                        ->where(function ($sub) use ($startOfMonth, $endOfMonth) {
                            $sub->where(function ($s) use ($startOfMonth, $endOfMonth) {
                                $s->whereNotNull('expense_date')
                                    ->whereDate('expense_date', '>=', $startOfMonth)
                                    ->whereDate('expense_date', '<=', $endOfMonth);
                            })->orWhere(function ($s) {
                                $s->whereNull('expense_date')
                                    ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
                            });
                        });
                })
                ->sum('amount');
        }

        // 3. Total Transaction Count this month
        $transactionCount = Expense::query()
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->where(function ($sub) use ($startOfMonth, $endOfMonth) {
                    $sub->whereNotNull('expense_date')
                        ->whereDate('expense_date', '>=', $startOfMonth)
                        ->whereDate('expense_date', '<=', $endOfMonth);
                })->orWhere(function ($sub) {
                    $sub->whereNull('expense_date')
                        ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
                });
            })
            ->count();

        return [
            Stat::make('Pengeluaran Rumah Bulan Ini', 'Rp ' . number_format($totalHouseExpense, 0, ',', '.'))
                ->description('Total belanja komunal ' . $monthName)
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),

            Stat::make('Beban Patungan Saya', 'Rp ' . number_format($userSplitShare, 0, ',', '.'))
                ->description('Porsi patungan Anda bulan ini')
                ->descriptionIcon('heroicon-m-user')
                ->color('amber'),

            Stat::make('Total Transaksi Bulan Ini', $transactionCount . ' Transaksi')
                ->description('Aktivitas belanja kontrakan')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('success'),
        ];
    }
}
