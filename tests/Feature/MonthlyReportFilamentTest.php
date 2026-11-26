<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\MonthlyExpenseReport;
use App\Models\Cluster;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MonthlyReportFilamentTest extends TestCase
{
    use RefreshDatabase;

    protected User $member;
    protected User $bendahara;
    protected Cluster $cluster;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cluster = Cluster::create([
            'name' => 'Cluster Melati',
        ]);

        $this->member = User::create([
            'name' => 'Doni Member',
            'email' => 'doni@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::MEMBER,
        ]);

        $this->bendahara = User::create([
            'name' => 'Eka Bendahara',
            'email' => 'eka@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::BENDAHARA,
        ]);

        $this->cluster->users()->attach([$this->member->id, $this->bendahara->id]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/monthly-expense-report');

        $response->assertRedirect('/admin/login');
    }

    public function test_member_can_access_monthly_expense_report(): void
    {
        $this->actingAs($this->member);

        $response = $this->get('/admin/monthly-expense-report');

        $response->assertStatus(200);
        $response->assertSee('Laporan Pengeluaran Bulanan');
    }

    public function test_bendahara_can_access_monthly_expense_report(): void
    {
        $this->actingAs($this->bendahara);

        $response = $this->get('/admin/monthly-expense-report');

        $response->assertStatus(200);
        $response->assertSee('Laporan Pengeluaran Bulanan');
    }

    public function test_livewire_component_mounts_and_navigates_months(): void
    {
        $this->actingAs($this->member);

        Livewire::test(MonthlyExpenseReport::class)
            ->assertStatus(200)
            ->set('year', 2026)
            ->set('month', 9)
            ->assertSet('year', 2026)
            ->assertSet('month', 9)
            ->call('previousMonth')
            ->assertSet('year', 2026)
            ->assertSet('month', 8)
            ->call('nextMonth')
            ->assertSet('year', 2026)
            ->assertSet('month', 9)
            ->call('goToCurrentMonth')
            ->assertSet('year', (int) now()->format('Y'))
            ->assertSet('month', (int) now()->format('n'));
    }

    public function test_livewire_renders_recap_and_member_breakdown_table(): void
    {
        $this->actingAs($this->bendahara);

        // Record expense: Doni fronts 90,000, split between Doni and Eka
        $exp = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->member->id,
            'total_amount' => 90000,
            'description' => 'Iuran Listrik September',
            'expense_date' => '2026-09-08',
            'category' => 'utilities',
            'status' => 'active',
        ]);

        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->member->id, 'amount' => 45000]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->bendahara->id, 'amount' => 45000]);

        Livewire::test(MonthlyExpenseReport::class)
            ->set('year', 2026)
            ->set('month', 9)
            ->set('clusterId', $this->cluster->id)
            ->assertSee('Total Pengeluaran Rumah')
            ->assertSee('90.000')
            ->assertSee('Doni Member')
            ->assertSee('Eka Bendahara')
            ->assertSee('Iuran Listrik September')
            ->assertSee('Surplus')
            ->assertSee('Tanggungan');
    }

    public function test_monthly_expense_overview_widget_renders_correct_stats(): void
    {
        $this->actingAs($this->member);

        $exp = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->member->id,
            'total_amount' => 100000,
            'description' => 'Belanja Bulan Berjalan',
            'expense_date' => now()->toDateString(),
            'category' => 'food',
            'status' => 'active',
        ]);

        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->member->id, 'amount' => 50000]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->bendahara->id, 'amount' => 50000]);

        Livewire::test(\App\Filament\Widgets\MonthlyExpenseOverviewWidget::class)
            ->assertStatus(200)
            ->assertSee('Pengeluaran Rumah Bulan Ini')
            ->assertSee('100.000')
            ->assertSee('Beban Patungan Saya')
            ->assertSee('50.000')
            ->assertSee('Total Transaksi Bulan Ini')
            ->assertSee('1 Transaksi');
    }
}

