<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\CommunalItem;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\User;
use App\Services\Financial\MonthlyReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MonthlyReportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected MonthlyReportService $service;
    protected User $userA;
    protected User $userB;
    protected User $userC;
    protected Cluster $cluster;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MonthlyReportService();

        $this->cluster = Cluster::create([
            'name' => 'Cluster Utama',
            'description' => 'Cluster Paviliun A',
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

        $this->userC = User::create([
            'name' => 'Citra Bendahara',
            'email' => 'citra@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::BENDAHARA,
        ]);

        $this->cluster->users()->attach([$this->userA->id, $this->userB->id, $this->userC->id]);
    }

    public function test_calculates_monthly_recap_totals_correctly(): void
    {
        // Expense 1: Utilities 60,000 paid by Ali on 2026-09-10
        $exp1 = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 60000,
            'description' => 'Gas Elpiji 3kg',
            'expense_date' => '2026-09-10',
            'category' => 'utilities',
            'status' => 'active',
        ]);
        foreach ([$this->userA->id => 20000, $this->userB->id => 20000, $this->userC->id => 20000] as $uid => $amt) {
            ExpenseSplit::create(['expense_id' => $exp1->id, 'user_id' => $uid, 'amount' => $amt]);
        }

        // Expense 2: Supplies 45,000 paid by Budi on 2026-09-15
        $exp2 = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userB->id,
            'total_amount' => 45000,
            'description' => 'Galon Aqua 2x',
            'expense_date' => '2026-09-15',
            'category' => 'supplies',
            'status' => 'active',
        ]);
        foreach ([$this->userA->id => 15000, $this->userB->id => 15000, $this->userC->id => 15000] as $uid => $amt) {
            ExpenseSplit::create(['expense_id' => $exp2->id, 'user_id' => $uid, 'amount' => $amt]);
        }

        $recap = $this->service->getMonthlyRecap($this->cluster->id, 2026, 9);

        $this->assertEquals(2026, $recap['year']);
        $this->assertEquals(9, $recap['month']);
        $this->assertEquals(105000.0, $recap['total_expense']);
        $this->assertEquals(2, $recap['transaction_count']);
        $this->assertEquals(35000.0, $recap['average_per_member']); // 105,000 / 3 members
    }

    public function test_calculates_dual_perspective_member_breakdown(): void
    {
        // Ali fronts 120,000 on 2026-09-05; splits: Ali 40k, Budi 40k, Citra 40k
        $exp1 = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 120000,
            'description' => 'Beras & Minyak Goreng',
            'expense_date' => '2026-09-05',
            'category' => 'food',
            'status' => 'active',
        ]);
        ExpenseSplit::create(['expense_id' => $exp1->id, 'user_id' => $this->userA->id, 'amount' => 40000]);
        ExpenseSplit::create(['expense_id' => $exp1->id, 'user_id' => $this->userB->id, 'amount' => 40000]);
        ExpenseSplit::create(['expense_id' => $exp1->id, 'user_id' => $this->userC->id, 'amount' => 40000]);

        $recap = $this->service->getMonthlyRecap($this->cluster->id, 2026, 9);
        $members = collect($recap['member_breakdown'])->keyBy('user_id');

        // Check Ali (Payer of 120k, consumed 40k -> Net surplus +80k)
        $this->assertEquals(120000.0, $members[$this->userA->id]['total_paid']);
        $this->assertEquals(40000.0, $members[$this->userA->id]['total_share']);
        $this->assertEquals(80000.0, $members[$this->userA->id]['net_balance']);
        $this->assertEquals(33.3, $members[$this->userA->id]['percentage_of_total']);
        $this->assertEquals(1, $members[$this->userA->id]['transaction_count']);

        // Check Budi (Paid 0k, consumed 40k -> Net debtor -40k)
        $this->assertEquals(0.0, $members[$this->userB->id]['total_paid']);
        $this->assertEquals(40000.0, $members[$this->userB->id]['total_share']);
        $this->assertEquals(-40000.0, $members[$this->userB->id]['net_balance']);
        $this->assertEquals(33.3, $members[$this->userB->id]['percentage_of_total']);

        // Check Citra (Paid 0k, consumed 40k -> Net debtor -40k)
        $this->assertEquals(0.0, $members[$this->userC->id]['total_paid']);
        $this->assertEquals(40000.0, $members[$this->userC->id]['total_share']);
        $this->assertEquals(-40000.0, $members[$this->userC->id]['net_balance']);

        // Top Spender must be Ali
        $this->assertNotNull($recap['top_spender']);
        $this->assertEquals($this->userA->id, $recap['top_spender']['user_id']);
        $this->assertEquals('Ali Payer', $recap['top_spender']['name']);
        $this->assertEquals(120000.0, $recap['top_spender']['amount']);

        // Zero-sum invariant across all members: sum(net_balance) == 0
        $sumNetBalance = collect($recap['member_breakdown'])->sum('net_balance');
        $this->assertEquals(0.0, $sumNetBalance);
    }

    public function test_calculates_category_breakdown_amounts_and_percentages(): void
    {
        // 50,000 Utilities
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 50000,
            'description' => 'Token Listrik',
            'expense_date' => '2026-09-02',
            'category' => 'utilities',
            'status' => 'active',
        ]);

        // 50,000 Food
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userB->id,
            'total_amount' => 50000,
            'description' => 'Minyak Goreng',
            'expense_date' => '2026-09-04',
            'category' => 'food',
            'status' => 'active',
        ]);

        $recap = $this->service->getMonthlyRecap($this->cluster->id, 2026, 9);
        $categories = collect($recap['category_breakdown'])->keyBy('key');

        $this->assertEquals(50000.0, $categories['utilities']['total']);
        $this->assertEquals(50.0, $categories['utilities']['percentage']);
        $this->assertEquals(1, $categories['utilities']['count']);

        $this->assertEquals(50000.0, $categories['food']['total']);
        $this->assertEquals(50.0, $categories['food']['percentage']);
        $this->assertEquals(1, $categories['food']['count']);
    }

    public function test_filters_by_year_and_month_boundaries(): void
    {
        // September 2026 (target)
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 25000,
            'description' => 'Target September',
            'expense_date' => '2026-09-30',
            'category' => 'supplies',
            'status' => 'active',
        ]);

        // August 2026 (outside)
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 99000,
            'description' => 'August Expense',
            'expense_date' => '2026-08-31',
            'category' => 'supplies',
            'status' => 'active',
        ]);

        // October 2026 (outside)
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 88000,
            'description' => 'October Expense',
            'expense_date' => '2026-10-01',
            'category' => 'supplies',
            'status' => 'active',
        ]);

        $recap = $this->service->getMonthlyRecap($this->cluster->id, 2026, 9);
        $this->assertEquals(25000.0, $recap['total_expense']);
        $this->assertEquals(1, $recap['transaction_count']);
    }

    public function test_filters_by_cluster_id(): void
    {
        $clusterOther = Cluster::create(['name' => 'Cluster Lain']);

        // Expense in cluster 1
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 30000,
            'description' => 'Expense Cluster 1',
            'expense_date' => '2026-09-12',
            'status' => 'active',
        ]);

        // Expense in cluster other
        Expense::create([
            'cluster_id' => $clusterOther->id,
            'payer_user_id' => $this->userB->id,
            'total_amount' => 70000,
            'description' => 'Expense Cluster 2',
            'expense_date' => '2026-09-12',
            'status' => 'active',
        ]);

        $recap1 = $this->service->getMonthlyRecap($this->cluster->id, 2026, 9);
        $this->assertEquals(30000.0, $recap1['total_expense']);

        $recapAll = $this->service->getMonthlyRecap(null, 2026, 9);
        $this->assertEquals(100000.0, $recapAll['total_expense']);
    }

    public function test_excludes_cancelled_expenses_from_recap(): void
    {
        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 50000,
            'description' => 'Active Expense',
            'expense_date' => '2026-09-10',
            'status' => 'active',
        ]);

        Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->userA->id,
            'total_amount' => 75000,
            'description' => 'Cancelled Expense',
            'expense_date' => '2026-09-10',
            'status' => 'cancelled',
        ]);

        $recap = $this->service->getMonthlyRecap($this->cluster->id, 2026, 9);
        $this->assertEquals(50000.0, $recap['total_expense']);
        $this->assertEquals(1, $recap['transaction_count']);
    }

    public function test_handles_nullable_expense_date_with_created_at_fallback(): void
    {
        // Null expense_date, created_at inside September 2026
        $exp = new Expense();
        $exp->cluster_id = $this->cluster->id;
        $exp->payer_user_id = $this->userA->id;
        $exp->total_amount = 35000;
        $exp->description = 'Expense without date';
        $exp->expense_date = null;
        $exp->status = 'active';
        $exp->created_at = Carbon::parse('2026-09-20 14:00:00');
        $exp->updated_at = Carbon::parse('2026-09-20 14:00:00');
        $exp->save();

        $recap = $this->service->getMonthlyRecap($this->cluster->id, 2026, 9);
        $this->assertEquals(35000.0, $recap['total_expense']);
        $this->assertEquals(1, $recap['transaction_count']);
    }

    public function test_handles_empty_month_gracefully(): void
    {
        $recap = $this->service->getMonthlyRecap($this->cluster->id, 2026, 1);

        $this->assertEquals(0.0, $recap['total_expense']);
        $this->assertEquals(0, $recap['transaction_count']);
        $this->assertEquals(0.0, $recap['average_per_member']);
        $this->assertNull($recap['top_spender']);
        $this->assertCount(3, $recap['member_breakdown']); // 3 registered members with 0 spend
    }
}
