<?php

namespace App\Filament\Pages;

use App\Models\Cluster;
use App\Services\Financial\MonthlyReportService;
use Carbon\Carbon;
use Filament\Pages\Page;

class MonthlyExpenseReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Laporan & Kalender';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Laporan Pengeluaran Bulanan';

    protected static ?string $navigationLabel = 'Laporan Bulanan';

    protected static string $view = 'filament.pages.monthly-expense-report';

    public int $year;

    public int $month;

    public ?int $clusterId = null;

    /**
     * Accessible to both Bendahara and Member.
     */
    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public function mount(): void
    {
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('n');
        $this->clusterId = null;
    }

    public function previousMonth(): void
    {
        $target = Carbon::createFromDate($this->year, $this->month, 1)->subMonth();
        $this->year = (int) $target->format('Y');
        $this->month = (int) $target->format('n');
    }

    public function nextMonth(): void
    {
        $target = Carbon::createFromDate($this->year, $this->month, 1)->addMonth();
        $this->year = (int) $target->format('Y');
        $this->month = (int) $target->format('n');
    }

    public function goToCurrentMonth(): void
    {
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('n');
    }

    protected function getViewData(): array
    {
        $service = app(MonthlyReportService::class);
        $recap = $service->getMonthlyRecap($this->clusterId, $this->year, $this->month);
        $clusters = Cluster::orderBy('name')->get();

        return [
            'recap' => $recap,
            'clusters' => $clusters,
        ];
    }
}
