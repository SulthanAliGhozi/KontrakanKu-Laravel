<?php

declare(strict_types=1);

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
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChallengerM1Test extends TestCase
{
    use RefreshDatabase;

    /**
     * Empirical Challenge: Migration rollback must cleanly reverse without SQL errors.
     */
    public function test_migration_rollback_behavior(): void
    {
        // Rolling back all 9 custom migrations added in M1
        // All migrations roll back cleanly without QueryException
        $exitCode = Artisan::call('migrate:rollback', ['--step' => 9]);
        $this->assertSame(0, $exitCode);

        // Re-migrate so that subsequent tests in this suite have the full schema
        Artisan::call('migrate');
    }

    /**
     * Guest access stress-test across all Filament Master Data endpoints.
     */
    public function test_guest_is_strictly_redirected_from_all_master_data_routes(): void
    {
        $endpoints = [
            '/admin',
            '/admin/users',
            '/admin/users/create',
            '/admin/clusters',
            '/admin/clusters/create',
            '/admin/communal-items',
            '/admin/communal-items/create',
        ];

        foreach ($endpoints as $url) {
            $response = $this->get($url);
            $response->assertRedirect('/admin/login');
        }
    }

    /**
     * Member privilege escalation stress-test across all Filament Master Data endpoints.
     */
    public function test_member_is_forbidden_from_all_master_data_crud_routes(): void
    {
        $member = User::create([
            'name' => 'Member Bob',
            'email' => 'bob.member@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Alfa',
            'description' => 'Test Cluster',
        ]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Galon Aqua',
            'default_cost' => 20000,
        ]);

        $endpoints = [
            // List / Index routes
            '/admin/users' => 403,
            '/admin/clusters' => 403,
            '/admin/communal-items' => 403,
            // Create routes
            '/admin/users/create' => 403,
            '/admin/clusters/create' => 403,
            '/admin/communal-items/create' => 403,
            // Edit routes
            "/admin/users/{$member->id}/edit" => 403,
            "/admin/clusters/{$cluster->id}/edit" => 403,
            "/admin/communal-items/{$item->id}/edit" => 403,
        ];

        foreach ($endpoints as $url => $expectedStatus) {
            $response = $this->actingAs($member)->get($url);
            $response->assertStatus($expectedStatus);
        }
    }

    /**
     * User with null role privilege escalation test.
     * Verifies that database enforces NOT NULL on role, and in-memory null/empty role evaluates safely to false.
     */
    public function test_user_with_null_role_cannot_access_master_data(): void
    {
        // 1. Database level: NOT NULL constraint prevents null role in DB
        $this->expectException(QueryException::class);
        DB::table('users')->insert([
            'name' => 'Null Role User',
            'email' => 'nullrole@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * In-memory user with null or empty role strictly evaluates to false for Bendahara privileges.
     */
    public function test_in_memory_user_with_null_or_empty_role_evaluates_false(): void
    {
        $user = new User;
        $user->role = null;
        $this->assertFalse($user->isBendahara());
        $this->assertFalse($user->isMember());

        $this->expectException(\ValueError::class);
        $user->role = '';
    }

    /**
     * User with invalid/corrupted role in DB cannot escalate to Bendahara.
     */
    public function test_user_with_corrupted_role_cannot_escalate(): void
    {
        $corruptedRoles = ['Hacker', 'Bendahara ', 'Admin', 'Root', 'SuperAdmin', '1'];

        foreach ($corruptedRoles as $corruptedRole) {
            $userId = DB::table('users')->insertGetId([
                'name' => 'Corrupt User '.$corruptedRole,
                'email' => 'corrupt_'.md5($corruptedRole).'@kontrakanku.local',
                'password' => Hash::make('secret'),
                'role' => $corruptedRole,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Attempt to check isBendahara() or access panel
            try {
                $user = User::find($userId);
                $isBendahara = $user->isBendahara();
                $this->assertFalse($isBendahara, "Corrupted role '{$corruptedRole}' should never evaluate as Bendahara.");

                // If role access didn't throw ValueError, check HTTP response
                $response = $this->actingAs($user)->get('/admin/users');
                $response->assertForbidden();
            } catch (\ValueError $e) {
                // PHP 8 enum casting prevents invalid backing value - valid security outcome
                $this->assertStringContainsString('is not a valid backing value', $e->getMessage());
            }
        }
    }

    /**
     * Bendahara full access verification on all Master Data.
     */
    public function test_bendahara_has_access_to_master_data(): void
    {
        $bendahara = User::create([
            'name' => 'Bendahara Charlie',
            'email' => 'charlie.bendahara@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::BENDAHARA,
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Beta',
            'description' => 'Test Cluster Beta',
        ]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Gas Elpiji 3kg',
            'default_cost' => 22000,
        ]);

        $this->actingAs($bendahara)->get('/admin/users')->assertOk();
        $this->actingAs($bendahara)->get('/admin/users/create')->assertOk();
        $this->actingAs($bendahara)->get("/admin/users/{$bendahara->id}/edit")->assertOk();

        $this->actingAs($bendahara)->get('/admin/clusters')->assertOk();
        $this->actingAs($bendahara)->get('/admin/clusters/create')->assertOk();
        $this->actingAs($bendahara)->get("/admin/clusters/{$cluster->id}/edit")->assertOk();

        $this->actingAs($bendahara)->get('/admin/communal-items')->assertOk();
        $this->actingAs($bendahara)->get('/admin/communal-items/create')->assertOk();
        $this->actingAs($bendahara)->get("/admin/communal-items/{$item->id}/edit")->assertOk();
    }

    /**
     * Empirical Foreign Key Cascade Test: Deleting a Cluster cascades properly.
     */
    public function test_foreign_key_cascades_on_cluster_deletion(): void
    {
        $user = User::create([
            'name' => 'Test Resident',
            'email' => 'resident@test.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster To Delete',
        ]);

        $cluster->users()->attach($user->id, ['turn_points' => 3]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Item in Cluster',
            'default_cost' => 10000,
        ]);

        $history = TurnPointsHistory::create([
            'cluster_id' => $cluster->id,
            'communal_item_id' => $item->id,
            'user_id' => $user->id,
            'points_added' => 1,
        ]);

        $expense = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'communal_item_id' => $item->id,
            'total_amount' => 10000,
            'description' => 'Test Expense',
        ]);

        $settlement = Settlement::create([
            'cluster_id' => $cluster->id,
            'from_user_id' => $user->id,
            'to_user_id' => $user->id,
            'amount' => 5000,
            'status' => 'pending',
        ]);

        // Delete Cluster
        $cluster->delete();

        // Cascade checks:
        // 1. cluster_user pivot record should be deleted
        $this->assertDatabaseMissing('cluster_user', ['cluster_id' => $cluster->id]);
        // 2. communal_items should be deleted
        $this->assertDatabaseMissing('communal_items', ['id' => $item->id]);
        // 3. turn_points_history should be deleted
        $this->assertDatabaseMissing('turn_points_history', ['id' => $history->id]);
        // 4. expenses.cluster_id should be nullified (nullOnDelete)
        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'cluster_id' => null,
        ]);
        // 5. settlements.cluster_id should be nullified (nullOnDelete)
        $this->assertDatabaseHas('settlements', [
            'id' => $settlement->id,
            'cluster_id' => null,
        ]);
    }

    /**
     * Empirical Foreign Key Cascade Test: Deleting a User cascades properly.
     */
    public function test_foreign_key_cascades_on_user_deletion(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Test']);

        $user1 = User::create([
            'name' => 'User One',
            'email' => 'u1@test.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $user2 = User::create([
            'name' => 'User Two',
            'email' => 'u2@test.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster->users()->attach($user1->id, ['turn_points' => 2]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Sapu Ijuk',
            'default_cost' => 15000,
            'current_buyer_id' => $user1->id,
        ]);

        $expense = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user1->id,
            'total_amount' => 15000,
            'description' => 'Beli Sapu',
        ]);

        $split = ExpenseSplit::create([
            'expense_id' => $expense->id,
            'user_id' => $user1->id,
            'amount' => 7500,
        ]);

        $settlement = Settlement::create([
            'cluster_id' => $cluster->id,
            'from_user_id' => $user1->id,
            'to_user_id' => $user2->id,
            'amount' => 7500,
            'status' => 'pending',
        ]);

        $log = TelegramDispatchLog::create([
            'chat_id' => '-100123',
            'recipient_user_id' => $user1->id,
            'message' => 'Hello',
        ]);

        // Delete User 1
        $user1->delete();

        // 1. Pivot deleted
        $this->assertDatabaseMissing('cluster_user', ['user_id' => $user1->id]);
        // 2. Expense paid by User 1 cascade deleted
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
        // 3. Expense split for User 1 cascade deleted
        $this->assertDatabaseMissing('expense_splits', ['id' => $split->id]);
        // 4. Settlement involving User 1 cascade deleted
        $this->assertDatabaseMissing('settlements', ['id' => $settlement->id]);
        // 5. CommunalItem current_buyer_id nullified
        $this->assertDatabaseHas('communal_items', [
            'id' => $item->id,
            'current_buyer_id' => null,
        ]);
        // 6. Telegram log recipient nullified
        $this->assertDatabaseHas('telegram_dispatch_logs', [
            'id' => $log->id,
            'recipient_user_id' => null,
        ]);
    }

    /**
     * Unique constraints verification in database schema.
     */
    public function test_unique_constraints_prevent_duplicate_entries(): void
    {
        $cluster = Cluster::create(['name' => 'Unique Cluster']);
        $user = User::create([
            'name' => 'Unique User',
            'email' => 'unique@test.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster->users()->attach($user->id);

        // Expect QueryException on duplicate pivot attach
        $this->expectException(QueryException::class);
        DB::table('cluster_user')->insert([
            'cluster_id' => $cluster->id,
            'user_id' => $user->id,
            'turn_points' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
