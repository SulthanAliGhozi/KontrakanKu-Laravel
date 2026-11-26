<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\PurchaseCalendar;
use App\Models\Cluster;
use App\Models\CommunalItem;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PurchaseCalendarFilamentTest extends TestCase
{
    use RefreshDatabase;

    protected User $member;
    protected User $bendahara;
    protected Cluster $cluster;
    protected CommunalItem $galonItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cluster = Cluster::create([
            'name' => 'Cluster Anggrek',
        ]);

        $this->member = User::create([
            'name' => 'Fajar Member',
            'email' => 'fajar@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::MEMBER,
        ]);

        $this->bendahara = User::create([
            'name' => 'Gita Bendahara',
            'email' => 'gita@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::BENDAHARA,
        ]);

        $this->cluster->users()->attach([$this->member->id, $this->bendahara->id]);

        $this->galonItem = CommunalItem::create([
            'cluster_id' => $this->cluster->id,
            'name' => 'Galon Air Aqua',
            'default_cost' => 20000,
            'default_price' => 20000,
            'is_depleted' => false,
            'status' => 'available',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/purchase-calendar');

        $response->assertRedirect('/admin/login');
    }

    public function test_member_can_access_purchase_calendar(): void
    {
        $this->actingAs($this->member);

        $response = $this->get('/admin/purchase-calendar');

        $response->assertStatus(200);
        $response->assertSee('Kalender Pembelian');
    }

    public function test_bendahara_can_access_purchase_calendar(): void
    {
        $this->actingAs($this->bendahara);

        $response = $this->get('/admin/purchase-calendar');

        $response->assertStatus(200);
        $response->assertSee('Kalender Pembelian');
    }

    public function test_livewire_date_selection_updates_breakdown_below_calendar(): void
    {
        $this->actingAs($this->member);

        // Expense on 2026-09-14
        $exp = Expense::create([
            'cluster_id' => $this->cluster->id,
            'payer_user_id' => $this->member->id,
            'communal_item_id' => $this->galonItem->id,
            'total_amount' => 20000,
            'description' => 'Beli Galon Aqua 1 Galon',
            'expense_date' => '2026-09-14',
            'category' => 'supplies',
            'notes' => 'Toko Bu Siti seberang jalan',
            'status' => 'active',
        ]);

        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->member->id, 'amount' => 10000]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $this->bendahara->id, 'amount' => 10000]);

        Livewire::test(PurchaseCalendar::class)
            ->set('year', 2026)
            ->set('month', 9)
            ->set('clusterId', $this->cluster->id)
            ->call('selectDate', '2026-09-14')
            ->assertSet('selectedDate', '2026-09-14')
            ->assertSee('Rincian Pembelian:')
            ->assertSee('Beli Galon Aqua 1 Galon')
            ->assertSee('Galon Air Aqua')
            ->assertSee('20.000')
            ->assertSee('Fajar Member')
            ->assertSee('10.000')
            ->assertSee('Toko Bu Siti seberang jalan');
    }

    public function test_livewire_renders_empty_state_when_no_purchases_on_selected_date(): void
    {
        $this->actingAs($this->member);

        Livewire::test(PurchaseCalendar::class)
            ->set('year', 2026)
            ->set('month', 9)
            ->call('selectDate', '2026-09-01')
            ->assertSet('selectedDate', '2026-09-01')
            ->assertSee('Tidak Ada Pembelian Tercatat');
    }

    public function test_livewire_month_navigation_and_category_filter(): void
    {
        $this->actingAs($this->bendahara);

        Livewire::test(PurchaseCalendar::class)
            ->set('year', 2026)
            ->set('month', 9)
            ->call('previousMonth')
            ->assertSet('year', 2026)
            ->assertSet('month', 8)
            ->call('nextMonth')
            ->assertSet('year', 2026)
            ->assertSet('month', 9)
            ->call('goToToday')
            ->assertSet('year', (int) now()->format('Y'))
            ->assertSet('month', (int) now()->format('n'))
            ->assertSet('selectedDate', now()->format('Y-m-d'))
            ->call('filterCategory', 'utilities')
            ->assertSet('categoryFilter', 'utilities')
            ->call('filterCategory', 'utilities')
            ->assertSet('categoryFilter', null);
    }
}
