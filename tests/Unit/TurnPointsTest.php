<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\CommunalItem;
use App\Models\TurnPointsHistory;
use App\Models\User;
use App\Services\Logistics\TurnQueueService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TurnPointsTest extends TestCase
{
    use RefreshDatabase;

    protected TurnQueueService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TurnQueueService;
    }

    private function createUser(string $name, string $email, UserRole $role = UserRole::MEMBER): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('secret'),
            'role' => $role,
        ]);
    }

    /**
     * MANDATORY ACCEPTANCE CRITERIA:
     * Prove queue automatically shifts to resident with lowest score/purchases in the cluster.
     */
    public function test_mandatory_queue_automatically_shifts_to_resident_with_lowest_score(): void
    {
        $cluster = Cluster::create(['name' => 'Main Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Sabun Cuci',
            'default_cost' => 15000,
        ]);

        $userHigh = $this->createUser('High Points', 'high@kontrakanku.local');
        $userMid = $this->createUser('Mid Points', 'mid@kontrakanku.local');
        $userLow = $this->createUser('Low Points', 'low@kontrakanku.local');

        $cluster->users()->attach($userHigh->id, ['turn_points' => 5, 'last_purchased_at' => now()->subDays(5)]);
        $cluster->users()->attach($userMid->id, ['turn_points' => 2, 'last_purchased_at' => now()->subDays(2)]);
        $cluster->users()->attach($userLow->id, ['turn_points' => 0, 'last_purchased_at' => null]);

        // Next buyer MUST be userLow (points = 0)
        $nextBuyer = $this->service->getNextBuyer($item->id);
        $this->assertNotNull($nextBuyer);
        $this->assertSame($userLow->id, $nextBuyer->id);

        // Low points user records a purchase of 3 points (points becomes 3) at T0
        Carbon::setTestNow('2026-02-01 10:00:00');
        $this->service->recordPurchase($item->id, $userLow->id, cost: 15000, points: 3);

        // Queue must automatically shift to userMid (lowest points now = 2)
        $nextBuyer = $this->service->getNextBuyer($item->id);
        $this->assertNotNull($nextBuyer);
        $this->assertSame($userMid->id, $nextBuyer->id);

        // Mid points user records purchase of 1 point (points becomes 3) at T1 (later)
        Carbon::setTestNow('2026-02-01 11:00:00');
        $this->service->recordPurchase($item->id, $userMid->id, cost: 15000, points: 1);

        // Now: userHigh = 5 pts, userMid = 3 pts (purchased at 11:00), userLow = 3 pts (purchased at 10:00)
        // Tie-breaker between Mid and Low (both 3 pts): userLow purchased earlier (10:00 < 11:00)
        $nextBuyer = $this->service->getNextBuyer($item->id);
        $this->assertNotNull($nextBuyer);
        $this->assertSame($userLow->id, $nextBuyer->id);

        Carbon::setTestNow(); // Reset test time
    }


    /**
     * Test 4-tier deterministic tie-breaking when all members start with 0 points:
     *  Tier 1: turn_points ASC
     *  Tier 2: last_purchased_at ASC NULLS FIRST
     *  Tier 3: created_at ASC (earliest joined)
     *  Tier 4: id ASC
     */
    public function test_deterministic_four_tier_tie_breaking_when_all_start_at_zero_points(): void
    {
        $cluster = Cluster::create(['name' => 'Zero Points Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Beras 5kg',
            'default_cost' => 65000,
        ]);

        $t0 = Carbon::parse('2026-01-01 10:00:00');
        $t1 = Carbon::parse('2026-01-01 11:00:00');
        $t2 = Carbon::parse('2026-01-01 12:00:00');

        $userEarly = $this->createUser('Resident Early', 'early@test.local');
        $userMid = $this->createUser('Resident Mid', 'mid@test.local');
        $userLate = $this->createUser('Resident Late', 'late@test.local');

        // All 0 points, all last_purchased_at NULL, joined at t0, t1, t2
        $cluster->users()->attach($userEarly->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $t0]);
        $cluster->users()->attach($userMid->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $t1]);
        $cluster->users()->attach($userLate->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $t2]);

        // Earliest joined resident must be selected
        $nextBuyer = $this->service->getNextBuyer($item->id);
        $this->assertSame($userEarly->id, $nextBuyer->id);

        // Verification of Tier 2 NULLS FIRST:
        // If userEarly now has a non-null last_purchased_at but still 0 points,
        // userMid (last_purchased_at NULL) MUST be prioritized over userEarly!
        $cluster->users()->updateExistingPivot($userEarly->id, [
            'turn_points' => 0,
            'last_purchased_at' => Carbon::parse('2025-12-01 08:00:00'),
        ]);

        $nextBuyer = $this->service->getNextBuyer($item->id);
        // userMid and userLate both have NULL last_purchased_at. userMid joined earlier (t1 < t2).
        $this->assertSame($userMid->id, $nextBuyer->id);
    }

    /**
     * Test Tier 4 tie-breaker (id ASC) when points, last_purchased_at, and created_at are all identical.
     */
    public function test_deterministic_tier_four_user_id_tie_breaker(): void
    {
        $cluster = Cluster::create(['name' => 'Identical Timestamp Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Minyak Goreng',
            'default_cost' => 30000,
        ]);

        $sameTimestamp = Carbon::parse('2026-01-01 10:00:00');

        $user1 = $this->createUser('User Alpha', 'alpha@test.local');
        $user2 = $this->createUser('User Beta', 'beta@test.local');

        $minId = min($user1->id, $user2->id);
        $maxId = max($user1->id, $user2->id);

        $cluster->users()->attach($maxId, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $sameTimestamp]);
        $cluster->users()->attach($minId, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $sameTimestamp]);

        $nextBuyer = $this->service->getNextBuyer($item->id);
        $this->assertSame($minId, $nextBuyer->id);
    }

    /**
     * Test sequential multi-cycle rotation:
     * Round 1:
     *  - Start: A(0), B(0), C(0) -> Buyer A
     *  - A buys -> A(1), B(0), C(0) -> Buyer B
     *  - B buys -> A(1), B(1), C(0) -> Buyer C
     *  - C buys -> A(1), B(1), C(1)
     * Round 2:
     *  - All have 1 point. A's purchase is oldest -> Buyer A
     *  - A buys -> A(2), B(1), C(1) -> Buyer B
     *  - B buys -> A(2), B(2), C(1) -> Buyer C
     *  - C buys -> A(2), B(2), C(2)
     * Round 3:
     *  - All have 2 points. A's purchase is oldest -> Buyer A again!
     */
    public function test_sequential_multi_cycle_rotation(): void
    {
        $cluster = Cluster::create(['name' => 'Rotation Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Galon Aqua',
            'default_cost' => 20000,
        ]);

        $userA = $this->createUser('Resident A', 'a@test.local');
        $userB = $this->createUser('Resident B', 'b@test.local');
        $userC = $this->createUser('Resident C', 'c@test.local');

        $cluster->users()->attach($userA->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(30)]);
        $cluster->users()->attach($userB->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(20)]);
        $cluster->users()->attach($userC->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(10)]);

        // ================= ROUND 1 =================
        // Turn 1: A should be picked
        $buyer1 = $this->service->getNextBuyer($item->id);
        $this->assertSame($userA->id, $buyer1->id);

        Carbon::setTestNow('2026-03-01 10:00:00');
        $this->service->recordPurchase($item->id, $userA->id, cost: 20000, points: 1);

        // Turn 2: B should be picked
        $buyer2 = $this->service->getNextBuyer($item->id);
        $this->assertSame($userB->id, $buyer2->id);

        Carbon::setTestNow('2026-03-01 11:00:00');
        $this->service->recordPurchase($item->id, $userB->id, cost: 20000, points: 1);

        // Turn 3: C should be picked
        $buyer3 = $this->service->getNextBuyer($item->id);
        $this->assertSame($userC->id, $buyer3->id);

        Carbon::setTestNow('2026-03-01 12:00:00');
        $this->service->recordPurchase($item->id, $userC->id, cost: 20000, points: 1);

        // ================= ROUND 2 =================
        // All members now have 1 point.
        // Last purchased: A (10:00), B (11:00), C (12:00)
        // A's purchase was oldest, so queue rotates back to A!
        $buyer4 = $this->service->getNextBuyer($item->id);
        $this->assertSame($userA->id, $buyer4->id);

        Carbon::setTestNow('2026-03-02 10:00:00');
        $this->service->recordPurchase($item->id, $userA->id, cost: 20000, points: 1);

        // Now A has 2 points. B and C have 1 point. B's purchase (11:00) was older than C's (12:00).
        // B must be picked!
        $buyer5 = $this->service->getNextBuyer($item->id);
        $this->assertSame($userB->id, $buyer5->id);

        Carbon::setTestNow('2026-03-02 11:00:00');
        $this->service->recordPurchase($item->id, $userB->id, cost: 20000, points: 1);

        // Now A has 2 pts, B has 2 pts, C has 1 pt.
        // C must be picked!
        $buyer6 = $this->service->getNextBuyer($item->id);
        $this->assertSame($userC->id, $buyer6->id);

        Carbon::setTestNow('2026-03-02 12:00:00');
        $this->service->recordPurchase($item->id, $userC->id, cost: 20000, points: 1);

        // ================= ROUND 3 =================
        // All have 2 points.
        // Last purchased: A (March 2 10:00), B (March 2 11:00), C (March 2 12:00)
        // Queue rotates back to A!
        $buyer7 = $this->service->getNextBuyer($item->id);
        $this->assertSame($userA->id, $buyer7->id);

        Carbon::setTestNow(); // Reset Carbon
    }

    /**
     * Test Many-to-Many cluster isolation:
     * Gas Cluster (2 residents: Alice, Bob) vs Galon Cluster (6 residents: Alice, Bob, Charlie, David, Eve, Frank).
     * Points and queues must be completely independent.
     */
    public function test_many_to_many_cluster_isolation_gas_two_vs_galon_six(): void
    {
        $clusterGas = Cluster::create(['name' => 'Gas Cluster (2 orang)']);
        $clusterGalon = Cluster::create(['name' => 'Galon Cluster (6 orang)']);

        $itemGas = CommunalItem::create([
            'cluster_id' => $clusterGas->id,
            'name' => 'Gas Elpiji 3kg',
            'default_cost' => 22000,
        ]);

        $itemGalon = CommunalItem::create([
            'cluster_id' => $clusterGalon->id,
            'name' => 'Galon Aqua',
            'default_cost' => 20000,
        ]);

        $alice = $this->createUser('Alice', 'alice@cluster.test');
        $bob = $this->createUser('Bob', 'bob@cluster.test');
        $charlie = $this->createUser('Charlie', 'charlie@cluster.test');
        $david = $this->createUser('David', 'david@cluster.test');
        $eve = $this->createUser('Eve', 'eve@cluster.test');
        $frank = $this->createUser('Frank', 'frank@cluster.test');

        // Gas cluster: Alice & Bob
        $clusterGas->users()->attach($alice->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(10)]);
        $clusterGas->users()->attach($bob->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(5)]);

        // Galon cluster: All 6 residents
        $clusterGalon->users()->attach($alice->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(60)]);
        $clusterGalon->users()->attach($bob->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(50)]);
        $clusterGalon->users()->attach($charlie->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(40)]);
        $clusterGalon->users()->attach($david->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(30)]);
        $clusterGalon->users()->attach($eve->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(20)]);
        $clusterGalon->users()->attach($frank->id, ['turn_points' => 0, 'last_purchased_at' => null, 'created_at' => now()->subMinutes(10)]);

        // Alice buys Gas 5 times in Gas cluster
        for ($i = 0; $i < 5; $i++) {
            $this->service->recordPurchase($itemGas->id, $alice->id, cost: 22000, points: 1);
        }

        // Verify Gas cluster state
        $aliceGasPivot = $clusterGas->users()->where('users.id', $alice->id)->first()->pivot;
        $bobGasPivot = $clusterGas->users()->where('users.id', $bob->id)->first()->pivot;

        $this->assertSame(5, (int) $aliceGasPivot->turn_points);
        $this->assertSame(0, (int) $bobGasPivot->turn_points);

        // Next buyer for Gas MUST be Bob
        $nextGasBuyer = $this->service->getNextBuyer($itemGas->id);
        $this->assertSame($bob->id, $nextGasBuyer->id);

        // Verify Galon cluster state is COMPLETELY UNTOUCHED by Gas purchases
        $aliceGalonPivot = $clusterGalon->users()->where('users.id', $alice->id)->first()->pivot;
        $this->assertSame(0, (int) $aliceGalonPivot->turn_points, 'Alice points in Galon cluster must remain 0');

        // Next buyer for Galon should still be Alice (joined earliest at -60m, 0 points, NULL last_purchased_at)
        $nextGalonBuyer = $this->service->getNextBuyer($itemGalon->id);
        $this->assertSame($alice->id, $nextGalonBuyer->id, 'Galon queue must not be affected by Gas purchases');
    }

    /**
     * Test markDepleted updates item status, is_depleted, and assigns current_buyer_id.
     */
    public function test_mark_depleted_updates_status_and_assigns_current_buyer(): void
    {
        $cluster = Cluster::create(['name' => 'Deplete Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Gas LPG',
            'is_depleted' => false,
            'status' => 'available',
        ]);

        $user = $this->createUser('Resident Solo', 'solo@test.local');
        $cluster->users()->attach($user->id, ['turn_points' => 0]);

        $depletedItem = $this->service->markDepleted($item->id);

        $this->assertTrue($depletedItem->is_depleted);
        $this->assertSame('depleted', $depletedItem->status);
        $this->assertSame($user->id, $depletedItem->current_buyer_id);
        $this->assertNotNull($depletedItem->last_depleted_at);

        $fresh = $item->fresh();
        $this->assertTrue($fresh->is_depleted);
        $this->assertSame('depleted', $fresh->status);
        $this->assertSame($user->id, $fresh->current_buyer_id);
    }

    /**
     * Test recordPurchase creates TurnPointsHistory and updates CommunalItem status.
     */
    public function test_record_purchase_creates_turn_points_history(): void
    {
        $cluster = Cluster::create(['name' => 'History Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Galon Mineral',
            'is_depleted' => true,
            'status' => 'depleted',
        ]);

        $user = $this->createUser('Buyer Resident', 'buyer@test.local');
        $cluster->users()->attach($user->id, ['turn_points' => 0]);

        $history = $this->service->recordPurchase($item->id, $user->id, cost: 20000, points: 2, notes: 'Refill Galon');

        $this->assertInstanceOf(TurnPointsHistory::class, $history);
        $this->assertSame($cluster->id, $history->cluster_id);
        $this->assertSame($item->id, $history->communal_item_id);
        $this->assertSame($user->id, $history->user_id);
        $this->assertSame(2, $history->points_added);
        $this->assertSame('Refill Galon', $history->notes);

        $itemFresh = $item->fresh();
        $this->assertFalse($itemFresh->is_depleted);
        $this->assertSame('available', $itemFresh->status);
        $this->assertNotNull($itemFresh->last_purchased_at);
    }

    /**
     * Test getQueueRanking returns collection ordered by tie-breaking rules.
     */
    public function test_get_queue_ranking_returns_full_ordered_collection(): void
    {
        $cluster = Cluster::create(['name' => 'Ranking Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Sapu',
        ]);

        $u1 = $this->createUser('User 1', 'u1@test.local');
        $u2 = $this->createUser('User 2', 'u2@test.local');
        $u3 = $this->createUser('User 3', 'u3@test.local');

        $cluster->users()->attach($u1->id, ['turn_points' => 10]);
        $cluster->users()->attach($u2->id, ['turn_points' => 2]);
        $cluster->users()->attach($u3->id, ['turn_points' => 5]);

        $ranking = $this->service->getQueueRanking($item->id);

        $this->assertCount(3, $ranking);
        $this->assertSame($u2->id, $ranking[0]->id); // 2 pts
        $this->assertSame($u3->id, $ranking[1]->id); // 5 pts
        $this->assertSame($u1->id, $ranking[2]->id); // 10 pts
    }

    /**
     * Test edge cases: empty cluster and non-existent item return null / empty collection.
     */
    public function test_edge_cases_empty_cluster_and_non_existent_item(): void
    {
        $this->assertNull($this->service->getNextBuyer(999999));
        $this->assertCount(0, $this->service->getQueueRanking(999999));

        $emptyCluster = Cluster::create(['name' => 'Empty Cluster']);
        $item = CommunalItem::create([
            'cluster_id' => $emptyCluster->id,
            'name' => 'Item in Empty Cluster',
        ]);

        $this->assertNull($this->service->getNextBuyer($item->id));
        $this->assertCount(0, $this->service->getQueueRanking($item->id));
    }
}
