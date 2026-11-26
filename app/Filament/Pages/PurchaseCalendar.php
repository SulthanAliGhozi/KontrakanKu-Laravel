<?php

namespace App\Filament\Pages;

use App\Models\Cluster;
use App\Services\Financial\PurchaseCalendarService;
use Carbon\Carbon;
use Filament\Pages\Page;

class PurchaseCalendar extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Laporan & Kalender';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Kalender Pembelian Komunal';

    protected static ?string $navigationLabel = 'Kalender Pembelian';

    protected static string $view = 'filament.pages.purchase-calendar';

    public int $year;

    public int $month;

    public ?string $selectedDate = null;

    public ?int $clusterId = null;

    public ?string $categoryFilter = null;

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
        $this->selectedDate = now()->format('Y-m-d');
        $this->clusterId = null;
        $this->categoryFilter = null;
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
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

    public function goToToday(): void
    {
        $this->year = (int) now()->format('Y');
        $this->month = (int) now()->format('n');
        $this->selectedDate = now()->format('Y-m-d');
    }

    public function filterCategory(?string $category = null): void
    {
        $this->categoryFilter = ($this->categoryFilter === $category) ? null : $category;
    }

    protected function getViewData(): array
    {
        $service = app(PurchaseCalendarService::class);
        $calendar = $service->getMonthCalendarGrid($this->clusterId, $this->year, $this->month, $this->categoryFilter);
        $dateDetails = $this->selectedDate ? $service->getDatePurchaseDetails($this->selectedDate, $this->clusterId) : null;
        $clusters = Cluster::orderBy('name')->get();

        return [
            'calendar' => $calendar,
            'dateDetails' => $dateDetails,
            'clusters' => $clusters,
        ];
    }
}
