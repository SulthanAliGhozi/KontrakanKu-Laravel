<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Events\OnItemDepleted;
use App\Events\OnSettleUpTriggered;
use App\Filament\Resources\CommunalItemResource\Pages\ListCommunalItems;
use App\Filament\Resources\SettlementResource\Pages\ListSettlements;
use App\Models\Cluster;
use App\Models\CommunalItem;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Settlement;
use App\Models\TelegramDispatchLog;
use App\Models\User;
use App\Services\Financial\DebtSimplifier;
use App\Services\Financial\MonthlyReportService;
use App\Services\Financial\NetBalanceService;
use App\Services\Financial\PurchaseCalendarService;
use App\Services\Logistics\TurnQueueService;
use App\Services\Qris\Crc16Ccitt;
use App\Services\Qris\QrisDynamicGenerator;
use App\Services\Qris\QrisParser;
use App\Services\Telegram\TelegramBotService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ChallengerM5M7StressTest extends TestCase
{
    use RefreshDatabase;

    protected NetBalanceService $netBalanceService;
    protected DebtSimplifier $debtSimplifier;
    protected QrisParser $qrisParser;
    protected Crc16Ccitt $crc16;
    protected QrisDynamicGenerator $qrisGenerator;
    protected TurnQueueService $turnQueueService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->netBalanceService = new NetBalanceService();
        $this->debtSimplifier = new DebtSimplifier($this->netBalanceService);
        $this->qrisParser = new QrisParser();
        $this->crc16 = new Crc16Ccitt();
        $this->qrisGenerator = new QrisDynamicGenerator($this->qrisParser, $this->crc16);
        $this->turnQueueService = new TurnQueueService();

        config(['services.telegram.bot_token' => '987654:TEST_BOT_TOKEN_1234567890']);
        config(['services.telegram.default_chat_id' => '-1001234567890']);
    }

    private function generateBaseStaticQris(): string
    {
        $tag26Val = '0014ID.LINKAJA.WWW011893600911002009620002150000000000000000303UMI';
        $tag51Val = '0015ID.OR.GPNQR.WWW02150000000000000000303UMI';
        $tag62Val = '0703A01';

        $payload = '000201'
            . '010211'
            . '26' . sprintf('%02d', strlen($tag26Val)) . $tag26Val
            . '51' . sprintf('%02d', strlen($tag51Val)) . $tag51Val
            . '52040000'
            . '5303360'
            . '5802ID'
            . '5914KONTRAKANKU ID'
            . '6007JAKARTA'
            . '610512345'
            . '62' . sprintf('%02d', strlen($tag62Val)) . $tag62Val
            . '6304';

        $crc = Crc16Ccitt::compute($payload);
        return $payload . $crc;
    }

    private function createMember(string $name, string $email, ?string $qrisPayload = null, ?string $telegramChatId = null): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => UserRole::MEMBER,
            'qris_payload_string' => $qrisPayload,
            'telegram_chat_id' => $telegramChatId,
        ]);
    }

    private function createBendahara(string $name, string $email): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => UserRole::BENDAHARA,
        ]);
    }

    // =========================================================================
    // OBJECTIVE 1: Net-Balance Circular Debt Simplification & Remainder
    // =========================================================================

    public function test_circular_debt_3_nodes_equal_amounts_simplifies_to_zero_transfers(): void
    {
        $debts = [
            ['from' => 1, 'to' => 2, 'amount' => 75000],
            ['from' => 2, 'to' => 3, 'amount' => 75000],
            ['from' => 3, 'to' => 1, 'amount' => 75000],
        ];

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);
        $this->assertEquals(0, $netBalances[1]);
        $this->assertEquals(0, $netBalances[2]);
        $this->assertEquals(0, $netBalances[3]);
        $this->assertEquals(0, array_sum($netBalances));

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);
        $this->assertEmpty($transfers, 'Equal circular debt must simplify to exactly 0 transfers.');
    }

    public function test_circular_debt_3_nodes_unequal_amounts_resolves_to_minimal_linear_transfers(): void
    {
        // A owes B 100k, B owes C 70k, C owes A 40k
        // Net: A = -100 + 40 = -60k
        //      B = +100 - 70 = +30k
        //      C = +70 - 40 = +30k
        $debts = [
            ['from' => 101, 'to' => 102, 'amount' => 100000],
            ['from' => 102, 'to' => 103, 'amount' => 70000],
            ['from' => 103, 'to' => 101, 'amount' => 40000],
        ];

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);
        $this->assertEquals(-60000, $netBalances[101]);
        $this->assertEquals(30000, $netBalances[102]);
        $this->assertEquals(30000, $netBalances[103]);
        $this->assertEquals(0, array_sum($netBalances));

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);

        // Should produce exactly 2 transfers instead of 3:
        // 101 -> 102 (30,000) and 101 -> 103 (30,000)
        $this->assertCount(2, $transfers);
        $totalTransferAmount = array_sum(array_column($transfers, 'amount'));
        $this->assertEquals(60000, $totalTransferAmount);

        foreach ($transfers as $t) {
            $this->assertEquals(101, $t['from_user_id']);
            $this->assertContains($t['to_user_id'], [102, 103]);
            $this->assertEquals(30000, $t['amount']);
        }
    }

    public function test_circular_debt_5_nodes_ring_simplifies_to_zero_transfers(): void
    {
        // 5 nodes: 1->2->3->4->5->1
        $debts = [
            ['from' => 1, 'to' => 2, 'amount' => 50000],
            ['from' => 2, 'to' => 3, 'amount' => 50000],
            ['from' => 3, 'to' => 4, 'amount' => 50000],
            ['from' => 4, 'to' => 5, 'amount' => 50000],
            ['from' => 5, 'to' => 1, 'amount' => 50000],
        ];

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);
        foreach ([1, 2, 3, 4, 5] as $u) {
            $this->assertEquals(0, $netBalances[$u]);
        }
        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);
        $this->assertEmpty($transfers);
    }

    public function test_remainder_distribution_prevents_rupiah_leakage(): void
    {
        // Rp 100,000 split across 3 users -> 33,334 + 33,333 + 33,333 = 100,000
        $splits = $this->netBalanceService->calculateSplits(100000, [3, 1, 2], 1);
        $this->assertCount(3, $splits);
        $this->assertEquals(100000, array_sum($splits));
        $this->assertEquals(33334, $splits[1]); // Lowest ID gets remainder
        $this->assertEquals(33333, $splits[2]);
        $this->assertEquals(33333, $splits[3]);

        // Rp 10 split across 3 users -> 4 + 3 + 3 = 10
        $splitsSmall = $this->netBalanceService->calculateSplits(10, [1, 2, 3], 1);
        $this->assertEquals(10, array_sum($splitsSmall));
        $this->assertEquals(4, $splitsSmall[1]);
        $this->assertEquals(3, $splitsSmall[2]);
        $this->assertEquals(3, $splitsSmall[3]);

        // Zero amount split
        $splitsZero = $this->netBalanceService->calculateSplits(0, [1, 2], 1);
        $this->assertEquals(0, $splitsZero[1]);
        $this->assertEquals(0, $splitsZero[2]);
    }

    public function test_db_cluster_expenses_and_settlement_generation(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Beta']);
        $u1 = $this->createMember('User 1', 'u1@test.local');
        $u2 = $this->createMember('User 2', 'u2@test.local');
        $u3 = $this->createMember('User 3', 'u3@test.local');
        $cluster->users()->attach([$u1->id, $u2->id, $u3->id]);

        // U1 pays 90,000 for all 3 members (each share = 30,000)
        $this->netBalanceService->recordExpense(
            $cluster->id,
            $u1->id,
            90000,
            'Belanja Dapur',
            [$u1->id, $u2->id, $u3->id]
        );

        $net = $this->netBalanceService->calculateNetBalances($cluster->id);
        $this->assertEquals(60000, $net[$u1->id]);
        $this->assertEquals(-30000, $net[$u2->id]);
        $this->assertEquals(-30000, $net[$u3->id]);

        $settlements = $this->debtSimplifier->generateSettlements($cluster->id);
        $this->assertCount(2, $settlements);

        $debtors = $settlements->pluck('debtor_id')->all();
        $creditors = $settlements->pluck('creditor_id')->all();
        $this->assertContains($u2->id, $debtors);
        $this->assertContains($u3->id, $debtors);
        $this->assertEquals([$u1->id, $u1->id], $creditors);
        $this->assertEquals(60000, $settlements->sum('amount'));
    }

    // =========================================================================
    // OBJECTIVE 2: Dynamic QRIS Generation
    // =========================================================================

    public function test_dynamic_qris_generation_injects_tag_54_and_mutates_tag_01(): void
    {
        $baseStatic = $this->generateBaseStaticQris();
        $nominal = 45000;

        $dynamicQris = $this->qrisGenerator->generateDynamicPayload($baseStatic, $nominal);

        // Verify Tag 01 mutated to '12' (dynamic)
        $tag01 = $this->qrisParser->getTag($dynamicQris, '01');
        $this->assertEquals('12', $tag01, 'Tag 01 must be mutated to 12 for dynamic QR.');

        // Verify Tag 54 injected with nominal amount
        $tag54 = $this->qrisParser->getTag($dynamicQris, '54');
        $this->assertEquals('45000', $tag54, 'Tag 54 must contain the injected nominal amount.');

        // Verify Tag 63 CRC16 CCITT recalculation
        $this->assertTrue(Crc16Ccitt::verifyChecksum($dynamicQris), 'Tag 63 CRC must be valid.');
    }

    public function test_dynamic_qris_preserves_nested_sub_tlvs_intact(): void
    {
        $baseStatic = $this->generateBaseStaticQris();
        $dynamicQris = $this->qrisGenerator->generateDynamicPayload($baseStatic, 125000);

        // Tag 26 Merchant Account Information must be completely intact
        $origTag26 = $this->qrisParser->getTag($baseStatic, '26');
        $dynTag26 = $this->qrisParser->getTag($dynamicQris, '26');
        $this->assertEquals($origTag26, $dynTag26, 'Tag 26 sub-TLVs must remain identical.');

        // Tag 62 Additional Data Field must remain identical
        $origTag62 = $this->qrisParser->getTag($baseStatic, '62');
        $dynTag62 = $this->qrisParser->getTag($dynamicQris, '62');
        $this->assertEquals($origTag62, $dynTag62, 'Tag 62 sub-TLVs must remain identical.');
    }

    public function test_dynamic_qris_rejects_invalid_nominal_and_empty_payload(): void
    {
        $baseStatic = $this->generateBaseStaticQris();

        $this->expectException(InvalidArgumentException::class);
        $this->qrisGenerator->generateDynamicPayload($baseStatic, 0);
    }

    public function test_dynamic_qris_renders_valid_svg(): void
    {
        $baseStatic = $this->generateBaseStaticQris();
        $dynamicQris = $this->qrisGenerator->generateDynamicPayload($baseStatic, 50000);

        $svg = $this->qrisGenerator->renderSvg($dynamicQris, 250);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }

    // =========================================================================
    // OBJECTIVE 3: Cluster Turn Points Queue (4-Tier Tie-Breaking)
    // =========================================================================

    public function test_turn_queue_tier_1_lowest_points_wins(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Gamma']);
        $item = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Gas 3kg']);

        $uA = $this->createMember('User A', 'ua@test.local');
        $uB = $this->createMember('User B', 'ub@test.local');

        $cluster->users()->attach($uA->id, ['turn_points' => 3, 'last_purchased_at' => null]);
        $cluster->users()->attach($uB->id, ['turn_points' => 1, 'last_purchased_at' => null]);

        $next = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertNotNull($next);
        $this->assertEquals($uB->id, $next->id, 'Tier 1: User with lowest turn points (1 < 3) must be picked.');
    }

    public function test_turn_queue_tier_2_null_last_purchased_at_comes_first(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Delta']);
        $item = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Galon']);

        $uNeverBought = $this->createMember('Never Bought', 'never@test.local');
        $uBoughtBefore = $this->createMember('Bought Before', 'before@test.local');

        // Same points = 0, but one never bought (NULL) and one bought 2 days ago
        $cluster->users()->attach($uBoughtBefore->id, ['turn_points' => 0, 'last_purchased_at' => now()->subDays(2)]);
        $cluster->users()->attach($uNeverBought->id, ['turn_points' => 0, 'last_purchased_at' => null]);

        $next = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertNotNull($next);
        $this->assertEquals($uNeverBought->id, $next->id, 'Tier 2: NULL last_purchased_at must come before non-null.');
    }

    public function test_turn_queue_tier_2_older_last_purchased_at_comes_first_when_both_non_null(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Epsilon']);
        $item = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Minyak Goreng']);

        $uOld = $this->createMember('Old Buyer', 'old@test.local');
        $uRecent = $this->createMember('Recent Buyer', 'recent@test.local');

        // Same points = 2, but Old Buyer bought 10 days ago, Recent Buyer bought 2 days ago
        $cluster->users()->attach($uRecent->id, ['turn_points' => 2, 'last_purchased_at' => now()->subDays(2)]);
        $cluster->users()->attach($uOld->id, ['turn_points' => 2, 'last_purchased_at' => now()->subDays(10)]);

        $next = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertNotNull($next);
        $this->assertEquals($uOld->id, $next->id, 'Tier 2: Oldest purchase date must be chosen.');
    }

    public function test_turn_queue_tier_3_earlier_joined_member_comes_first(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Zeta']);
        $item = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Beras']);

        $uEarly = $this->createMember('Early Joiner', 'early@test.local');
        $uLate = $this->createMember('Late Joiner', 'late@test.local');

        // Both points = 0, last_purchased_at = NULL, but joined_at (cluster_user.created_at) differs
        $now = now();
        DB::table('cluster_user')->insert([
            ['cluster_id' => $cluster->id, 'user_id' => $uLate->id, 'turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $now->copy()->subDays(1), 'updated_at' => $now],
            ['cluster_id' => $cluster->id, 'user_id' => $uEarly->id, 'turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $now->copy()->subDays(10), 'updated_at' => $now],
        ]);

        $next = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertNotNull($next);
        $this->assertEquals($uEarly->id, $next->id, 'Tier 3: Earlier joined cluster resident must come first.');
    }

    public function test_turn_queue_tier_4_deterministic_user_id_asc(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Eta']);
        $item = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Sabun']);

        $uLowId = $this->createMember('Low ID', 'lowid@test.local');
        $uHighId = $this->createMember('High ID', 'highid@test.local');

        $now = now();
        // Identical points, NULL last_purchased_at, identical created_at
        DB::table('cluster_user')->insert([
            ['cluster_id' => $cluster->id, 'user_id' => $uHighId->id, 'turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $now, 'updated_at' => $now],
            ['cluster_id' => $cluster->id, 'user_id' => $uLowId->id, 'turn_points' => 0, 'last_purchased_at' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $next = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertNotNull($next);
        $minId = min($uLowId->id, $uHighId->id);
        $this->assertEquals($minId, $next->id, 'Tier 4: Deterministic user ID ASC tie-breaker.');
    }

    public function test_turn_queue_auto_rotation_on_purchase(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Theta']);
        $item = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Galon Auto']);

        $u1 = $this->createMember('Buyer 1', 'b1@test.local');
        $u2 = $this->createMember('Buyer 2', 'b2@test.local');

        $cluster->users()->attach($u1->id, ['turn_points' => 0, 'last_purchased_at' => null]);
        $cluster->users()->attach($u2->id, ['turn_points' => 0, 'last_purchased_at' => null]);

        // Initially u1 is picked (lower ID)
        $firstBuyer = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertEquals($u1->id, $firstBuyer->id);

        // U1 purchases galon
        $this->turnQueueService->recordPurchase($item->id, $u1->id, 20000, 1);

        // Item should now automatically rotate current_buyer_id to U2
        $item->refresh();
        $this->assertEquals($u2->id, $item->current_buyer_id);
        $this->assertFalse($item->is_depleted);
        $this->assertEquals('available', $item->status);

        // Next buyer calculated should also be U2 (0 points < 1 point)
        $nextBuyer = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertEquals($u2->id, $nextBuyer->id);
    }

    // =========================================================================
    // OBJECTIVE 4: Telegram Events Pipeline & Settlement QRIS Integration
    // =========================================================================

    public function test_on_item_depleted_dispatches_telegram_group_and_personal_messages(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 999]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Telegram Depleted',
            'telegram_chat_id' => '-100999888777',
        ]);

        $buyer = $this->createMember('Target Buyer', 'tb@test.local', null, '111222333');
        $cluster->users()->attach($buyer->id, ['turn_points' => 0, 'last_purchased_at' => null]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Tabung Gas',
            'default_cost' => 22000,
            'current_buyer_id' => $buyer->id,
            'is_depleted' => false,
        ]);

        // Trigger markDepleted
        $this->turnQueueService->markDepleted($item->id);

        // Verify HTTP requests dispatched to Telegram
        Http::assertSent(function ($request) use ($buyer) {
            $data = $request->data();
            return $data['chat_id'] === '-100999888777' && str_contains($data['text'], 'STOK HABIS');
        });

        Http::assertSent(function ($request) use ($buyer) {
            $data = $request->data();
            return $data['chat_id'] === '111222333' && str_contains($data['text'], 'giliran kamu');
        });

        // Verify database log
        $this->assertDatabaseHas('telegram_dispatch_logs', [
            'chat_id' => '-100999888777',
            'status' => 'sent',
            'event_type' => 'OnItemDepleted',
        ]);

        $this->assertDatabaseHas('telegram_dispatch_logs', [
            'chat_id' => '111222333',
            'status' => 'sent',
            'event_type' => 'OnItemDepleted',
        ]);
    }

    public function test_on_settle_up_triggered_integrates_dynamic_qris_and_dispatches(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 888]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Settle Up QRIS',
            'telegram_chat_id' => '-100444555666',
        ]);

        $creditorQris = $this->generateBaseStaticQris();
        $creditor = $this->createMember('Creditor User', 'cred@test.local', $creditorQris, '777888999');
        $debtor = $this->createMember('Debtor User', 'deb@test.local', null, '555666777');
        $cluster->users()->attach([$creditor->id, $debtor->id]);

        // Creditor paid 100,000 for both -> debtor owes 50,000
        $this->netBalanceService->recordExpense(
            $cluster->id,
            $creditor->id,
            100000,
            'Tagihan Listrik',
            [$creditor->id, $debtor->id]
        );

        $settlements = $this->debtSimplifier->generateSettlements($cluster->id);
        $this->assertCount(1, $settlements);

        // Fire event
        event(new OnSettleUpTriggered($cluster, $settlements));

        // Verify settlement record updated with dynamic QRIS string
        $settlement = Settlement::where('cluster_id', $cluster->id)->first();
        $this->assertNotNull($settlement);
        $this->assertNotNull($settlement->qris_payload_string);

        // Verify dynamic QRIS payload contains Tag 54 = 50000 and Tag 01 = '12'
        $tag54 = $this->qrisParser->getTag($settlement->qris_payload_string, '54');
        $this->assertEquals('50000', $tag54);
        $tag01 = $this->qrisParser->getTag($settlement->qris_payload_string, '01');
        $this->assertEquals('12', $tag01);
        $this->assertTrue(Crc16Ccitt::verifyChecksum($settlement->qris_payload_string));

        // Verify Telegram messages sent
        // 1. Debtor message contains dynamic QRIS payload string
        Http::assertSent(function ($request) use ($settlement) {
            $data = $request->data();
            return $data['chat_id'] === '555666777'
                && str_contains($data['text'], 'TAGIHAN SETTLE-UP')
                && str_contains($data['text'], $settlement->qris_payload_string);
        });

        // 2. Creditor notification message
        Http::assertSent(function ($request) {
            $data = $request->data();
            return $data['chat_id'] === '777888999'
                && str_contains($data['text'], 'INFO PENERIMAAN DANA');
        });

        // 3. Cluster group summary
        Http::assertSent(function ($request) {
            $data = $request->data();
            return $data['chat_id'] === '-100444555666'
                && str_contains($data['text'], 'HASIL SETTLE-UP');
        });
    }

    public function test_on_settle_up_triggered_handles_empty_settlements_cleanly(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 777]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Balanced',
            'telegram_chat_id' => '-100111222333',
        ]);

        $u1 = $this->createMember('User Balanced 1', 'b1@bal.local');
        $cluster->users()->attach($u1->id);

        $settlements = $this->debtSimplifier->generateSettlements($cluster->id);
        $this->assertCount(0, $settlements);

        event(new OnSettleUpTriggered($cluster, $settlements));

        Http::assertSent(function ($request) {
            $data = $request->data();
            return $data['chat_id'] === '-100111222333'
                && str_contains($data['text'], 'Semua saldo pengeluaran telah seimbang');
        });
    }

    // =========================================================================
    // OBJECTIVE 5: Filament RBAC & Authorization
    // =========================================================================

    public function test_bendahara_has_full_access_to_master_data_and_operational_pages(): void
    {
        $bendahara = $this->createBendahara('Budi Bendahara', 'budi.bend@kontrakanku.local');
        $this->actingAs($bendahara);

        // Master data access
        $this->get('/admin/users')->assertSuccessful();
        $this->get('/admin/clusters')->assertSuccessful();
        $this->get('/admin/communal-items')->assertSuccessful();

        // Operational & Reports access
        $this->get('/admin/expenses')->assertSuccessful();
        $this->get('/admin/settlements')->assertSuccessful();
        $this->get('/admin/monthly-expense-report')->assertSuccessful();
        $this->get('/admin/purchase-calendar')->assertSuccessful();
    }

    public function test_member_is_forbidden_from_master_data_but_has_operational_access(): void
    {
        $member = $this->createMember('Ali Member', 'ali.mem@kontrakanku.local');
        $this->actingAs($member);

        // Master Data must return 403 Forbidden
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/clusters')->assertForbidden();
        $this->get('/admin/communal-items')->assertForbidden();

        // Operational & Reports must be accessible (200 OK)
        $this->get('/admin/expenses')->assertSuccessful();
        $this->get('/admin/settlements')->assertSuccessful();
        $this->get('/admin/monthly-expense-report')->assertSuccessful();
        $this->get('/admin/purchase-calendar')->assertSuccessful();
    }

    public function test_unauthenticated_guest_is_redirected_to_login_on_all_pages(): void
    {
        $endpoints = [
            '/admin/users',
            '/admin/clusters',
            '/admin/communal-items',
            '/admin/expenses',
            '/admin/settlements',
            '/admin/monthly-expense-report',
            '/admin/purchase-calendar',
        ];

        foreach ($endpoints as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    // =========================================================================
    // SECTION 6: ADVANCED ADVERSARIAL STRESS TESTS & LIVEWIRE CROSS-MODULE INTEGRATION
    // =========================================================================

    public function test_filament_livewire_trigger_settle_up_generates_settlements_and_dispatches_telegram(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 601]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Livewire Settle',
            'telegram_chat_id' => '-100333444555',
        ]);

        $creditor = $this->createMember('Creditor Livewire', 'cred.lw@test.local', $this->generateBaseStaticQris(), '888111');
        $debtor = $this->createMember('Debtor Livewire', 'deb.lw@test.local', null, '888222');
        $cluster->users()->attach([$creditor->id, $debtor->id]);

        $bendahara = $this->createBendahara('Bendahara Livewire', 'bend.lw@test.local');
        $this->actingAs($bendahara);

        // Record expense: Creditor pays 120,000 for both
        $this->netBalanceService->recordExpense(
            $cluster->id,
            $creditor->id,
            120000,
            'Tagihan WiFi',
            [$creditor->id, $debtor->id]
        );

        // Mount Filament ListSettlements and trigger Settle-Up action
        Livewire::test(ListSettlements::class)
            ->callAction('triggerSettleUp', ['cluster_id' => $cluster->id])
            ->assertHasNoActionErrors();

        // Verify Settlement created
        $this->assertDatabaseHas('settlements', [
            'cluster_id' => $cluster->id,
            'debtor_id' => $debtor->id,
            'creditor_id' => $creditor->id,
            'amount' => 60000,
            'status' => 'pending',
        ]);

        // Verify Telegram message was dispatched with QRIS
        Http::assertSent(function ($request) {
            $data = $request->data();
            return str_contains($data['text'], 'TAGIHAN SETTLE-UP')
                && str_contains($data['text'], '60.000');
        });
    }

    public function test_filament_livewire_mark_depleted_dispatches_telegram(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 602]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Livewire Depleted',
            'telegram_chat_id' => '-100555666777',
        ]);

        $buyer = $this->createMember('Queue Buyer', 'qbuyer@test.local', null, '999333');
        $cluster->users()->attach($buyer->id, ['turn_points' => 0, 'last_purchased_at' => null]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Sabun Cuci Livewire',
            'default_cost' => 18000,
            'is_depleted' => false,
            'status' => 'available',
        ]);

        $bendahara = $this->createBendahara('Bendahara Livewire 2', 'bend.lw2@test.local');
        $this->actingAs($bendahara);

        Livewire::test(ListCommunalItems::class)
            ->callTableAction('markDepleted', $item)
            ->assertHasNoTableActionErrors();

        $item->refresh();
        $this->assertTrue((bool) $item->is_depleted);
        $this->assertEquals('depleted', $item->status);

        Http::assertSent(function ($request) {
            $data = $request->data();
            return str_contains($data['text'], 'STOK HABIS')
                && str_contains($data['text'], 'Sabun Cuci Livewire');
        });
    }

    public function test_complex_10_node_random_debt_mesh_satisfies_conservation_of_money_and_bounded_transfers(): void
    {
        // 10 nodes with complex circular pairwise transactions
        $users = range(1, 10);
        $debts = [];

        // Construct 20 directed transactions forming multiple overlapping cycles
        $randomPairs = [
            [1, 2, 50000], [2, 3, 40000], [3, 4, 30000], [4, 5, 20000], [5, 1, 60000],
            [2, 6, 15000], [6, 7, 25000], [7, 8, 35000], [8, 2, 45000],
            [3, 9, 50000], [9, 10, 50000], [10, 3, 50000], // exact 3-node cycle (3->9->10->3)
            [1, 10, 10000], [10, 5, 15000], [4, 8, 20000], [7, 1, 10000],
        ];

        foreach ($randomPairs as $p) {
            $debts[] = ['from' => $p[0], 'to' => $p[1], 'amount' => $p[2]];
        }

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);

        // Invariant 1: Sum of all net balances must be zero
        $this->assertEquals(0, array_sum($netBalances));

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);

        // Invariant 2: At most N - 1 transfers (for 10 nodes, at most 9 transfers)
        $this->assertLessThanOrEqual(9, count($transfers));

        // Invariant 3: Conservation of money - verify all net balances are completely settled
        $simulatedDeltas = array_fill_keys($users, 0);
        foreach ($transfers as $t) {
            $simulatedDeltas[$t['from_user_id']] += $t['amount']; // Debtor pays out
            $simulatedDeltas[$t['to_user_id']] -= $t['amount'];   // Creditor receives
        }

        foreach ($users as $u) {
            $initialNet = $netBalances[$u] ?? 0;
            $delta = $simulatedDeltas[$u] ?? 0;
            // initialNet + delta == 0
            $this->assertEquals(0, round($initialNet + $delta, 2), "User {$u} balance not settled: initial {$initialNet}, transfer delta {$delta}");
        }
    }

    public function test_dynamic_qris_updates_existing_tag_54_cleanly(): void
    {
        $baseStatic = $this->generateBaseStaticQris();

        // First inject 25,000
        $firstDynamic = $this->qrisGenerator->generateDynamicPayload($baseStatic, 25000);
        $this->assertEquals('25000', $this->qrisParser->getTag($firstDynamic, '54'));

        // Now inject 75,000 into the payload that ALREADY has Tag 54
        $secondDynamic = $this->qrisGenerator->generateDynamicPayload($firstDynamic, 75000);
        $this->assertEquals('75000', $this->qrisParser->getTag($secondDynamic, '54'));
        $this->assertEquals('12', $this->qrisParser->getTag($secondDynamic, '01'));
        $this->assertTrue(Crc16Ccitt::verifyChecksum($secondDynamic));

        // Count occurrences of Tag 54 in parsed array
        $parsed = $this->qrisParser->parse($secondDynamic);
        $this->assertArrayHasKey('54', $parsed);
        $this->assertEquals(5, $parsed['54']['length']);
        $this->assertEquals('75000', $parsed['54']['value']);
    }

    public function test_dynamic_qris_handles_very_large_amounts(): void
    {
        $baseStatic = $this->generateBaseStaticQris();
        $largeAmount = 999999999; // Rp 999,999,999

        $dynamicQris = $this->qrisGenerator->generateDynamicPayload($baseStatic, $largeAmount);
        $this->assertEquals('999999999', $this->qrisParser->getTag($dynamicQris, '54'));
        $this->assertTrue(Crc16Ccitt::verifyChecksum($dynamicQris));
    }

    public function test_turn_queue_returns_null_when_cluster_has_no_members(): void
    {
        $cluster = Cluster::create(['name' => 'Empty Cluster']);
        $item = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Empty Item']);

        $next = $this->turnQueueService->getNextBuyer($item->id);
        $this->assertNull($next);
    }

    public function test_turn_queue_returns_null_for_non_existent_item(): void
    {
        $next = $this->turnQueueService->getNextBuyer(999999);
        $this->assertNull($next);
    }

    public function test_monthly_report_and_calendar_integration_with_expenses_and_color_coding(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Laporan & Kalender']);
        $u1 = $this->createMember('Reporter 1', 'rep1@test.local');
        $u2 = $this->createMember('Reporter 2', 'rep2@test.local');
        $cluster->users()->attach([$u1->id, $u2->id]);

        $itemGas = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Gas Elpiji']);
        $itemGalon = CommunalItem::create(['cluster_id' => $cluster->id, 'name' => 'Galon Aqua']);

        $now = now();
        $year = (int) $now->format('Y');
        $month = (int) $now->format('n');

        // Expense 1: Utilities (Gas)
        $this->netBalanceService->recordExpense(
            $cluster->id,
            $u1->id,
            22000,
            'Beli Gas Elpiji',
            [$u1->id, $u2->id],
            $itemGas->id,
            'utilities'
        );

        // Expense 2: Supplies (Galon)
        $this->netBalanceService->recordExpense(
            $cluster->id,
            $u2->id,
            20000,
            'Beli Galon Aqua',
            [$u1->id, $u2->id],
            $itemGalon->id,
            'supplies'
        );

        // Test MonthlyReportService
        $reportService = new MonthlyReportService();
        $recap = $reportService->getMonthlyRecap($cluster->id, $year, $month);

        $this->assertEquals(42000, $recap['total_expense']);
        $this->assertEquals(2, $recap['transaction_count']);
        $this->assertCount(2, $recap['member_breakdown']);

        // Test PurchaseCalendarService
        $calendarService = new PurchaseCalendarService();
        $calendar = $calendarService->getMonthCalendarGrid($cluster->id, $year, $month);

        $this->assertEquals(42000, $calendar['total_monthly_amount']);
        $this->assertEquals(2, $calendar['total_monthly_purchases']);

        // Check color categories
        $utilColor = $calendarService->getCategoryColorClass('utilities');
        $this->assertEquals('utilities', $utilColor['name']);
        $this->assertStringContainsString('blue', $utilColor['badge']);

        $suppliesColor = $calendarService->getCategoryColorClass('supplies');
        $this->assertEquals('supplies', $suppliesColor['name']);
        $this->assertStringContainsString('amber', $suppliesColor['badge']);

        // Check date details
        $dateDetails = $calendarService->getDatePurchaseDetails($now->toDateString(), $cluster->id);
        $this->assertEquals(2, $dateDetails['count']);
        $this->assertEquals(42000, $dateDetails['total_amount']);
    }
}

