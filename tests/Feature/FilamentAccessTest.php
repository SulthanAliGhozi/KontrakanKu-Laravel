<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\CommunalItem;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Settlement;
use App\Models\TelegramDispatchLog;
use App\Models\TurnPointsHistory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FilamentAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test 1: Verify database migrations run cleanly and tables exist.
     */
    public function test_database_migrations_run_cleanly(): void
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@kontrakanku.local',
            'password' => Hash::make('secret123'),
            'role' => UserRole::BENDAHARA,
            'phone' => '081234567890',
            'telegram_chat_id' => '123456789',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@kontrakanku.local',
            'role' => 'Bendahara',
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Test',
            'description' => 'Test cluster description',
            'telegram_chat_id' => '-100987654321',
        ]);

        $this->assertDatabaseHas('clusters', [
            'name' => 'Cluster Test',
        ]);

        $cluster->users()->attach($user->id, [
            'turn_points' => 5,
            'last_purchased_at' => now(),
        ]);

        $this->assertDatabaseHas('cluster_user', [
            'cluster_id' => $cluster->id,
            'user_id' => $user->id,
            'turn_points' => 5,
        ]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Sabun Cuci Piring',
            'default_cost' => 15000.00,
            'is_depleted' => false,
            'current_buyer_id' => $user->id,
        ]);

        $this->assertDatabaseHas('communal_items', [
            'name' => 'Sabun Cuci Piring',
            'cluster_id' => $cluster->id,
        ]);

        $history = TurnPointsHistory::create([
            'cluster_id' => $cluster->id,
            'communal_item_id' => $item->id,
            'user_id' => $user->id,
            'points_added' => 1,
            'notes' => 'Membeli sabun cuci',
        ]);

        $this->assertDatabaseHas('turn_points_history', [
            'cluster_id' => $cluster->id,
            'points_added' => 1,
        ]);

        $expense = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'communal_item_id' => $item->id,
            'total_amount' => 15000.00,
            'description' => 'Beli Sabun Cuci Piring',
        ]);

        $this->assertDatabaseHas('expenses', [
            'payer_user_id' => $user->id,
            'total_amount' => 15000.00,
        ]);

        $split = ExpenseSplit::create([
            'expense_id' => $expense->id,
            'user_id' => $user->id,
            'amount' => 15000.00,
            'is_settled' => false,
        ]);

        $this->assertDatabaseHas('expense_splits', [
            'expense_id' => $expense->id,
            'user_id' => $user->id,
            'amount' => 15000.00,
        ]);

        $settlement = Settlement::create([
            'cluster_id' => $cluster->id,
            'from_user_id' => $user->id,
            'to_user_id' => $user->id,
            'amount' => 15000.00,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('settlements', [
            'from_user_id' => $user->id,
            'amount' => 15000.00,
            'status' => 'pending',
        ]);

        $log = TelegramDispatchLog::create([
            'chat_id' => '-100987654321',
            'message_preview' => 'Test notification message',
            'status' => 'sent',
            'response_payload' => '{"ok":true}',
        ]);

        $this->assertDatabaseHas('telegram_dispatch_logs', [
            'chat_id' => '-100987654321',
            'status' => 'sent',
        ]);
    }

    /**
     * Test 2: Verify DatabaseSeeder runs cleanly and creates required test accounts and data.
     */
    public function test_database_seeder_creates_bendahara_and_member(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'bendahara@kontrakanku.local',
            'role' => 'Bendahara',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'member@kontrakanku.local',
            'role' => 'Member',
        ]);

        $this->assertDatabaseHas('clusters', [
            'name' => 'Cluster Utama',
        ]);

        $this->assertDatabaseHas('communal_items', [
            'name' => 'Gas Elpiji 3kg',
        ]);

        $this->assertDatabaseHas('communal_items', [
            'name' => 'Galon Air Aqua',
        ]);
    }

    /**
     * Test 3: Verify User model helper methods and role enum casting.
     */
    public function test_user_model_role_helpers_and_casting(): void
    {
        $bendahara = User::create([
            'name' => 'Budi Bendahara',
            'email' => 'budi@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $member = User::create([
            'name' => 'Andi Member',
            'email' => 'andi@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $this->assertInstanceOf(UserRole::class, $bendahara->role);
        $this->assertTrue($bendahara->isBendahara());
        $this->assertFalse($bendahara->isMember());

        $this->assertInstanceOf(UserRole::class, $member->role);
        $this->assertTrue($member->isMember());
        $this->assertFalse($member->isBendahara());
    }

    /**
     * Test 4: Verify unauthenticated guests are redirected to login.
     */
    public function test_guest_is_redirected_to_filament_login(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
    }

    /**
     * Test 5: Verify Bendahara can log in and access admin dashboard.
     */
    public function test_bendahara_can_access_admin_dashboard(): void
    {
        $bendahara = User::create([
            'name' => 'Bendahara',
            'email' => 'bendahara@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $response = $this->actingAs($bendahara)->get('/admin');

        $response->assertSuccessful();
    }

    /**
     * Test 6: Verify Member can log in and access admin dashboard.
     */
    public function test_member_can_access_admin_dashboard(): void
    {
        $member = User::create([
            'name' => 'Member',
            'email' => 'member@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $response = $this->actingAs($member)->get('/admin');

        $response->assertSuccessful();
    }

    /**
     * Test 7: Verify Bendahara can view Master Data User resource.
     */
    public function test_bendahara_can_access_user_resource(): void
    {
        $bendahara = User::create([
            'name' => 'Bendahara',
            'email' => 'bendahara@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $response = $this->actingAs($bendahara)->get('/admin/users');

        $response->assertSuccessful();
    }

    /**
     * Test 8: Verify Bendahara can view Master Data Cluster resource.
     */
    public function test_bendahara_can_access_cluster_resource(): void
    {
        $bendahara = User::create([
            'name' => 'Bendahara',
            'email' => 'bendahara@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $response = $this->actingAs($bendahara)->get('/admin/clusters');

        $response->assertSuccessful();
    }

    /**
     * Test 9: Verify Bendahara can view Master Data CommunalItem resource.
     */
    public function test_bendahara_can_access_communal_item_resource(): void
    {
        $bendahara = User::create([
            'name' => 'Bendahara',
            'email' => 'bendahara@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $response = $this->actingAs($bendahara)->get('/admin/communal-items');

        $response->assertSuccessful();
    }

    /**
     * Test 10: Verify Member is forbidden from accessing Master Data User resource.
     */
    public function test_member_cannot_access_user_resource(): void
    {
        $member = User::create([
            'name' => 'Member',
            'email' => 'member@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $response = $this->actingAs($member)->get('/admin/users');

        $response->assertForbidden();
    }

    /**
     * Test 11: Verify Member is forbidden from accessing Master Data Cluster resource.
     */
    public function test_member_cannot_access_cluster_resource(): void
    {
        $member = User::create([
            'name' => 'Member',
            'email' => 'member@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $response = $this->actingAs($member)->get('/admin/clusters');

        $response->assertForbidden();
    }

    /**
     * Test 12: Verify Member is forbidden from accessing Master Data CommunalItem resource.
     */
    public function test_member_cannot_access_communal_item_resource(): void
    {
        $member = User::create([
            'name' => 'Member',
            'email' => 'member@test.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $response = $this->actingAs($member)->get('/admin/communal-items');

        $response->assertForbidden();
    }
}
