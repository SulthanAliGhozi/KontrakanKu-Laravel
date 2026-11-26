<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\CommunalItem;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\User;
use App\Services\Financial\PurchaseCalendarService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PurchaseCalendarServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PurchaseCalendarService $service;
    protected User $userA;
    protected User $userB;
    protected Cluster $cluster;
    protected CommunalItem $gasItem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PurchaseCalendarService();

        $this->cluster = Cluster::create([
            'name' => 'Cluster Test',
        ]);

        $this->userA = User::create([
            'name' => 'Ali Payer',
            'email' => 'ali@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::MEMBER,
        ]);

        $this->userB = User::create([
            'name' => 'Budi Member',
            'email' => 'budi@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::MEMBER,
        ]);

        $this->cluster->users()->attach([$this->userA->id, $this->userB->id]);

        $this->gasItem = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Gas Elpiji 3kg',
            'default_cost' => 22000,
            'default_price' => 22000,
            'is_depleted' => false,
            'status' => 'available',
        ]);
    }

    public function test_month_calendar_grid_structure_and_alignment(): void
    {
        // Test September 2026 (September 1 is Tuesday, so Monday Aug 31 is padding)
        $grid = $this->service->getMonthCalendarGrid($this->cluster->id, 2026, 9);

        $this->assertEquals(2026, $grid['year']);
        $this->assertEquals(9, $grid['month']);
        $this->assertNotEmpty($grid['weeks']);

        // Every week must have exactly 7 days
        foreach ($grid['weeks'] as $week) {
            $this->assertCount(7, $week);
            $this->assertEquals(1, $week[0]['day_of_week']); // Monday
            $this->assertEquals(7, $week[6]['day_of_week']); // Sunday
        }

        // First day of calendar grid must be Monday August 31, 2026
        $firstDay = $grid['days'][0];
        $this->assertEquals('2026-08-31', $firstDay['date']);
        $this->assertFalse($firstDay['is_current_month']);

        // September 1 must be current month
        $secondDay = $grid['days'][1];
        $this->assertEquals('2026-09-01', $secondDay['date']);
        $this->assertTrue($secondDay['is_current_month']);

        // September 30 is Wednesday, trailing padding goes until Sunday Oct 4
        $lastDay = end($grid['days']);
        $this->assertEquals('2026-10-04', $lastDay['date']);
        $this->assertFalse($lastDay['is_current_month']);
        $this->assertEquals(7, $lastDay['day_of_week']);
    }

    public function test_maps_daily_purchases_to_calendar_dates(): void
    {
        // Purchase on 2026-09-15
        $exp = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'communal_item_id' => $this->gasItem->id,
            'total_amount' => 22000,
            'description' => 'Beli Gas Elpiji 3kg',
            'expense_date' => '2026-09-15',
            'category' => 'utilities',
            'status' => 'active',
        ]);

        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->userA->id, 'amount' => 11000]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->userB->id, 'amount' => 11000]);

        $grid = $this->service->getMonthCalendarGrid($this->cluster->id, 2026, 9);

        $day15 = collect($grid['days'])->firstWhere('date', '2026-09-15');
        $this->assertNotNull($day15);
        $this->assertEquals(1, $day15['purchase_count']);
        $this->assertEquals(22000.0, $day15['total_amount']);

        $purchase = $day15['purchases'][0];
        $this->assertEquals('Beli Gas Elpiji 3kg', $purchase['title']);
        $this->assertEquals('Gas Elpiji 3kg', $purchase['communal_item_name']);
        $this->assertEquals('utilities', $purchase['category']);
        $this->assertEquals('Ali Payer', $purchase['payer_name']);
        $this->assertStringContainsString('blue', $purchase['color_class']['badge']);

        $this->assertEquals(22000.0, $grid['total_monthly_amount']);
        $this->assertEquals(1, $grid['total_monthly_purchases']);
    }

    public function test_category_color_matrix_returns_correct_styles(): void
    {
        $utilities = $this->service->getCategoryColorClass('utilities');
        $this->assertStringContainsString('blue', $utilities['badge']);
        $this->assertStringContainsString('blue', $utilities['dot']);

        $supplies = $this->service->getCategoryColorClass('supplies');
        $this->assertStringContainsString('amber', $supplies['badge']);
        $this->assertStringContainsString('amber', $supplies['dot']);

        $food = $this->service->getCategoryColorClass('food');
        $this->assertStringContainsString('emerald', $food['badge']);
        $this->assertStringContainsString('emerald', $food['dot']);

        $repairs = $this->service->getCategoryColorClass('repairs');
        $this->assertStringContainsString('rose', $repairs['badge']);
        $this->assertStringContainsString('rose', $repairs['dot']);

        $general = $this->service->getCategoryColorClass('general');
        $this->assertStringContainsString('purple', $general['badge']);
        $this->assertStringContainsString('purple', $general['dot']);

        // Unknown fallback should resolve to purple/general
        $unknown = $this->service->getCategoryColorClass('other_unknown');
        $this->assertStringContainsString('purple', $unknown['badge']);
    }

    public function test_get_date_purchase_details_returns_itemized_splits(): void
    {
        $exp = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'communal_item_id' => $this->gasItem->id,
            'total_amount' => 50000,
            'description' => 'Servis Pompa Air',
            'expense_date' => '2026-09-20',
            'category' => 'repairs',
            'notes' => 'Perbaikan kebocoran pipa air depan',
            'status' => 'active',
        ]);

        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->userA->id, 'amount' => 25000]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->userB->id, 'amount' => 25000]);

        $details = $this->service->getDatePurchaseDetails('2026-09-20', $this->cluster->id);

        $this->assertEquals('2026-09-20', $details['date']);
        $this->assertStringContainsString('20 September 2026', $details['formatted_date']);
        $this->assertEquals(50000.0, $details['total_amount']);
        $this->assertEquals(1, $details['count']);

        $purchase = $details['purchases'][0];
        $this->assertEquals('Servis Pompa Air', $purchase['title']);
        $this->assertEquals('Ali Payer', $purchase['payer_name']);
        $this->assertEquals('ali@kontrakanku.local', $purchase['payer_email']);
        $this->assertEquals('Perbaikan kebocoran pipa air depan', $purchase['notes']);

        // Check splits
        $this->assertCount(2, $purchase['splits']);
        $splitAli = collect($purchase['splits'])->firstWhere('user_id', $this->userA->id);
        $this->assertEquals(25000.0, $splitAli['amount']);
        $this->assertEquals('Ali Payer', $splitAli['user_name']);
    }

    public function test_filters_calendar_by_category(): void
    {
        // Utilities
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 30000,
            'description' => 'Gas',
            'expense_date' => '2026-09-10',
            'category' => 'utilities',
            'status' => 'active',
        ]);

        // Food
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 40000,
            'description' => 'Minyak',
            'expense_date' => '2026-09-10',
            'category' => 'food',
            'status' => 'active',
        ]);

        // Filter utilities only
        $gridUtilities = $this->service->getMonthCalendarGrid($this->cluster->id, 2026, 9, 'utilities');
        $day10Utilities = collect($gridUtilities['days'])->firstWhere('date', '2026-09-10');
        $this->assertEquals(1, $day10Utilities['purchase_count']);
        $this->assertEquals(30000.0, $day10Utilities['total_amount']);

        // Filter all
        $gridAll = $this->service->getMonthCalendarGrid($this->cluster->id, 2026, 9, null);
        $day10All = collect($gridAll['days'])->firstWhere('date', '2026-09-10');
        $this->assertEquals(2, $day10All['purchase_count']);
        $this->assertEquals(70000.0, $day10All['total_amount']);
    }

    public function test_filters_calendar_by_cluster(): void
    {
        $clusterOther = Cluster::create(['name' => 'Cluster Sekunder']);

        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 20000,
            'description' => 'Item Cluster 1',
            'expense_date' => '2026-09-18',
            'category' => 'general',
            'status' => 'active',
        ]);

        Expense::create([
            'cluster_id' => $clusterOther->id,
            'payer_user_id' => $this->userB->id,
            'total_amount' => 60000,
            'description' => 'Item Cluster 2',
            'expense_date' => '2026-09-18',
            'category' => 'general',
            'status' => 'active',
        ]);

        $grid1 = $this->service->getMonthCalendarGrid($this->cluster->id, 2026, 9);
        $this->assertEquals(20000.0, $grid1['total_monthly_amount']);

        $gridAll = $this->service->getMonthCalendarGrid(null, 2026, 9);
        $this->assertEquals(80000.0, $gridAll['total_monthly_amount']);
    }

    public function test_get_date_purchase_details_empty_date(): void
    {
        $details = $this->service->getDatePurchaseDetails('2026-09-01', $this->cluster->id);

        $this->assertEquals('2026-09-01', $details['date']);
        $this->assertEquals(0, $details['count']);
        $this->assertEquals(0.0, $details['total_amount']);
        $this->assertEmpty($details['purchases']);
    }
}
