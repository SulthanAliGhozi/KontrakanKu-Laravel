<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Events\OnItemDepleted;
use App\Events\OnSettleUpTriggered;
use App\Filament\Pages\MonthlyExpenseReport;
use App\Filament\Pages\PurchaseCalendar;
use App\Filament\Widgets\MonthlyExpenseOverviewWidget;
use App\Models\Cluster;
use App\Models\CommunalItem;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Settlement;
use App\Models\TelegramDispatchLog;
use App\Models\User;
use App\Services\Financial\MonthlyReportService;
use App\Services\Financial\PurchaseCalendarService;
use App\Services\Logistics\TurnQueueService;
use App\Services\Qris\Crc16Ccitt;
use App\Services\Qris\QrisParser;
use App\Services\Telegram\TelegramBotService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ChallengerM5M7Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => '123456:TEST_BOT_TOKEN_ABCXYZ']);
        config(['services.telegram.default_chat_id' => '-100999888777']);
    }

    private function generateValidStaticQris(string $merchantName = 'KONTRAKANKU PAY'): string
    {
        $tag26Val = '0014ID.LINKAJA.WWW011893600911002009620002150000000000000000303UMI';
        $tag26 = '26'.sprintf('%02d', strlen($tag26Val)).$tag26Val;

        $tag51Val = '0015ID.OR.GPNQR.WWW02150000000000000000303UMI';
        $tag51 = '51'.sprintf('%02d', strlen($tag51Val)).$tag51Val;

        $tag59 = '59'.sprintf('%02d', strlen($merchantName)).$merchantName;

        $payloadWithoutCrc = '000201'
            .'010211'
            .$tag26
            .$tag51
            .'52040000'
            .'5303360'
            .'5802ID'
            .$tag59
            .'6007JAKARTA'
            .'610512345'
            .'62070703A01'
            .'6304';

        $crc = Crc16Ccitt::compute($payloadWithoutCrc);

        return $payloadWithoutCrc.$crc;
    }

    // =========================================================================
    // SECTION 1: TELEGRAM BOT DISPATCHER (R5)
    // =========================================================================

    /**
     * Test personal and group message dispatching with Http::fake().
     */
    public function test_telegram_personal_and_group_dispatch_with_http_fake(): void
    {
        Http::fake([
            'https://api.telegram.org/bot123456:TEST_BOT_TOKEN_ABCXYZ/sendMessage' => Http::response([
                'ok' => true,
                'result' => [
                    'message_id' => 12345,
                    'chat' => ['id' => 778899],
                ],
            ], 200),
        ]);

        $service = app(TelegramBotService::class);

        // Personal dispatch
        $user = User::create([
            'name' => 'Adversarial Resident',
            'email' => 'adv.resident@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '778899',
        ]);

        $personalRes = $service->sendPersonalMessage($user, '<b>Test Personal</b>', 'HTML', 'CustomPersonal');
        $this->assertTrue($personalRes['ok']);
        $this->assertSame('sent', $personalRes['status']);

        // Group dispatch
        $cluster = Cluster::create([
            'name' => 'Cluster Test Suite',
            'telegram_chat_id' => '-10011223344',
        ]);

        $groupRes = $service->sendGroupMessage($cluster, '<b>Test Group</b>', 'HTML', 'CustomGroup');
        $this->assertTrue($groupRes['ok']);
        $this->assertSame('sent', $groupRes['status']);

        // Assert HTTP requests
        Http::assertSent(function ($req) {
            return $req['chat_id'] === '778899'
                && $req['text'] === '<b>Test Personal</b>'
                && $req['parse_mode'] === 'HTML';
        });

        Http::assertSent(function ($req) {
            return $req['chat_id'] === '-10011223344'
                && $req['text'] === '<b>Test Group</b>'
                && $req['parse_mode'] === 'HTML';
        });

        // Verify database audit log entries
        $logs = TelegramDispatchLog::all();
        $this->assertCount(2, $logs);

        $personalLog = $logs->firstWhere('chat_id', '778899');
        $this->assertNotNull($personalLog);
        $this->assertSame('personal', $personalLog->chat_type);
        $this->assertSame($user->id, $personalLog->recipient_user_id);
        $this->assertSame('sent', $personalLog->status);

        $groupLog = $logs->firstWhere('chat_id', '-10011223344');
        $this->assertNotNull($groupLog);
        $this->assertSame('group', $groupLog->chat_type);
        $this->assertNull($groupLog->recipient_user_id);
        $this->assertSame('sent', $groupLog->status);
    }

    /**
     * Test fallback behavior when TELEGRAM_BOT_TOKEN is unset or empty.
     */
    public function test_telegram_fallback_when_token_is_unset_or_empty(): void
    {
        Http::fake();

        // 1. When config is null
        config(['services.telegram.bot_token' => null]);
        $serviceNull = new TelegramBotService(null);
        $this->assertFalse($serviceNull->isConfigured());

        $resNull = $serviceNull->sendMessage('999999', 'Message with null token');
        $this->assertFalse($resNull['ok']);
        $this->assertSame('skipped', $resNull['status']);
        $this->assertSame('Telegram bot token is not configured', $resNull['description']);

        // 2. When config is empty string
        config(['services.telegram.bot_token' => '']);
        $serviceEmpty = new TelegramBotService('');
        $this->assertFalse($serviceEmpty->isConfigured());

        $resEmpty = $serviceEmpty->sendMessage('999999', 'Message with empty token');
        $this->assertFalse($resEmpty['ok']);
        $this->assertSame('skipped', $resEmpty['status']);

        // Ensure absolutely no external HTTP requests were dispatched
        Http::assertNothingSent();

        // Ensure logs record skipped status
        $logs = TelegramDispatchLog::where('status', 'skipped')->get();
        $this->assertCount(2, $logs);
        foreach ($logs as $log) {
            $this->assertSame('Telegram bot token is not configured', $log->error_message);
        }
    }

    /**
     * Test API error handling: 400 Bad Request and 429 Rate Limit.
     */
    public function test_telegram_dispatcher_handles_http_errors_gracefully(): void
    {
        $service = new TelegramBotService('valid_token_123');

        Http::fake([
            'https://api.telegram.org/botvalid_token_123/sendMessage' => Http::sequence()
                ->push(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)
                ->push(['ok' => false, 'description' => 'Too Many Requests: retry after 5'], 429),
        ]);

        // Test 400 Bad Request
        $res400 = $service->sendMessage('bad_chat_id', 'Hello');
        $this->assertFalse($res400['ok']);
        $this->assertSame('failed', $res400['status']);
        $this->assertSame(400, $res400['error_code']);
        $this->assertSame('Bad Request: chat not found', $res400['description']);

        // Test 429 Too Many Requests
        $res429 = $service->sendMessage('spam_chat_id', 'Spamming');
        $this->assertFalse($res429['ok']);
        $this->assertSame('failed', $res429['status']);
        $this->assertSame(429, $res429['error_code']);
    }

    /**
     * Test Network Exception (Timeout).
     */
    public function test_telegram_dispatcher_handles_network_timeout(): void
    {
        $service = new TelegramBotService('valid_token_123');

        Http::fake([
            'https://api.telegram.org/botvalid_token_123/sendMessage' => function () {
                throw new ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $resTimeout = $service->sendMessage('timeout_chat_id', 'Timeout test');
        $this->assertFalse($resTimeout['ok']);
        $this->assertSame('failed', $resTimeout['status']);
        $this->assertSame(500, $resTimeout['error_code']);
        $this->assertStringContainsString('timed out', $resTimeout['description']);
    }

    /**
     * Test HTML escape utility prevents Telegram syntax breakage.
     */
    public function test_telegram_html_escape_handles_malicious_or_broken_tags(): void
    {
        $raw = '<script>alert("XSS")</script> & "Quotes" \'Single\' <unknown_tag>';
        $escaped = TelegramBotService::escape($raw);

        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringContainsString('&lt;script&gt;', $escaped);
        $this->assertStringContainsString('&amp;', $escaped);
        $this->assertStringContainsString('&quot;Quotes&quot;', $escaped);
    }

    /**
     * Test event dispatching OnItemDepleted when TurnQueueService::markDepleted is called.
     */
    public function test_turn_queue_mark_depleted_fires_event_and_dispatches_telegram(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => ['message_id' => 9001]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Melati Depletion',
            'telegram_chat_id' => '-100888777666',
        ]);

        $u1 = User::create([
            'name' => 'Resident High Points',
            'email' => 'u1@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '1001',
        ]);

        $u2 = User::create([
            'name' => 'Resident Low Points',
            'email' => 'u2@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '1002',
        ]);

        // u1 has 10 points; u2 has 0 points
        $cluster->users()->attach($u1->id, ['turn_points' => 10, 'last_purchased_at' => now()->subDay()]);
        $cluster->users()->attach($u2->id, ['turn_points' => 0, 'last_purchased_at' => null]);

        $communalItem = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Minyak Goreng 2L',
            'default_cost' => 38000,
            'is_depleted' => false,
            'status' => 'available',
        ]);

        /** @var TurnQueueService $queueService */
        $queueService = app(TurnQueueService::class);
        $depletedItem = $queueService->markDepleted($communalItem->id);

        // Verify model state
        $this->assertTrue($depletedItem->is_depleted);
        $this->assertSame('depleted', $depletedItem->status);
        $this->assertSame($u2->id, $depletedItem->current_buyer_id);
        $this->assertNotNull($depletedItem->last_depleted_at);

        // Verify Telegram message to group
        Http::assertSent(function ($req) use ($communalItem, $u2) {
            return $req['chat_id'] === '-100888777666'
                && str_contains($req['text'], 'Minyak Goreng 2L')
                && str_contains($req['text'], 'Cluster Melati Depletion')
                && str_contains($req['text'], $u2->name)
                && str_contains($req['text'], '38.000');
        });

        // Verify Telegram personal DM to next buyer (u2)
        Http::assertSent(function ($req) use ($communalItem, $u2) {
            return $req['chat_id'] === '1002'
                && str_contains($req['text'], $u2->name)
                && str_contains($req['text'], 'Minyak Goreng 2L');
        });
    }

    /**
     * Test event dispatching OnSettleUpTriggered, settlement creation, and dynamic QRIS injection.
     */
    public function test_settle_up_event_pipeline_creates_settlements_and_injects_dynamic_qris(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => ['message_id' => 8888]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Settle Up Hardening',
            'telegram_chat_id' => '-100444333222',
        ]);

        $staticQris = $this->generateValidStaticQris('BUDI RECEIVER');

        // Creditor (Budi) has static QRIS
        $creditor = User::create([
            'name' => 'Budi Creditor',
            'email' => 'budi.creditor@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '5001',
            'qris_payload_string' => $staticQris,
        ]);

        // Debtor 1 (Cici) owes 30,000
        $debtor1 = User::create([
            'name' => 'Cici Debtor',
            'email' => 'cici.debtor@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '5002',
        ]);

        // Debtor 2 (Dodi) owes 20,000
        $debtor2 = User::create([
            'name' => 'Dodi Debtor',
            'email' => 'dodi.debtor@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '5003',
        ]);

        $cluster->users()->attach([$creditor->id, $debtor1->id, $debtor2->id]);

        // Expense 1: Budi paid 90,000 for Budi (30k), Cici (30k), Dodi (30k)
        $exp1 = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $creditor->id,
            'total_amount' => 90000,
            'description' => 'Iuran Bersama 1',
        ]);
        ExpenseSplit::create(['expense_id' => $exp1->id, 'user_id' => $creditor->id, 'amount' => 30000]);
        ExpenseSplit::create(['expense_id' => $exp1->id, 'user_id' => $debtor1->id, 'amount' => 30000]);
        ExpenseSplit::create(['expense_id' => $exp1->id, 'user_id' => $debtor2->id, 'amount' => 30000]);

        // Expense 2: Dodi paid 30,000 for Budi (10k), Cici (0k), Dodi (20k)
        // Net: Creditor Budi (+60k - 10k = +50k)
        // Net: Debtor 1 Cici (-30k)
        // Net: Debtor 2 Dodi (-30k + 10k = -20k)
        $exp2 = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $debtor2->id,
            'total_amount' => 30000,
            'description' => 'Iuran Bersama 2',
        ]);
        ExpenseSplit::create(['expense_id' => $exp2->id, 'user_id' => $creditor->id, 'amount' => 10000]);
        ExpenseSplit::create(['expense_id' => $exp2->id, 'user_id' => $debtor2->id, 'amount' => 20000]);

        // Dispatch OnSettleUpTriggered
        event(new OnSettleUpTriggered($cluster));

        // 1. Check generated settlements
        $settlements = Settlement::where('cluster_id', $cluster->id)->orderBy('amount', 'desc')->get();
        $this->assertCount(2, $settlements);

        $s1 = $settlements->firstWhere('debtor_id', $debtor1->id);
        $this->assertNotNull($s1);
        $this->assertSame($creditor->id, $s1->creditor_id);
        $this->assertEquals(30000, $s1->amount);
        $this->assertNotNull($s1->qris_payload_string);

        $s2 = $settlements->firstWhere('debtor_id', $debtor2->id);
        $this->assertNotNull($s2);
        $this->assertSame($creditor->id, $s2->creditor_id);
        $this->assertEquals(20000, $s2->amount);
        $this->assertNotNull($s2->qris_payload_string);

        // 2. Parse and verify dynamic QRIS payloads
        $parser = new QrisParser();

        // Check Cici's dynamic QRIS
        $qris1 = $parser->parse($s1->qris_payload_string);
        $this->assertSame('12', $qris1['01']['value']); // mutated to dynamic
        $this->assertSame('30000', $qris1['54']['value']); // injected 30,000

        // Check Dodi's dynamic QRIS
        $qris2 = $parser->parse($s2->qris_payload_string);
        $this->assertSame('12', $qris2['01']['value']);
        $this->assertSame('20000', $qris2['54']['value']); // injected 20,000

        // Verify CRC-16 validity on both dynamic payloads
        $payloadPrefix1 = substr($s1->qris_payload_string, 0, -4);
        $expectedCrc1 = Crc16Ccitt::compute($payloadPrefix1);
        $this->assertSame($expectedCrc1, substr($s1->qris_payload_string, -4));

        $payloadPrefix2 = substr($s2->qris_payload_string, 0, -4);
        $expectedCrc2 = Crc16Ccitt::compute($payloadPrefix2);
        $this->assertSame($expectedCrc2, substr($s2->qris_payload_string, -4));

        // 3. Verify Telegram notifications
        // Debtor 1 message contains Cici's name and dynamic QRIS
        Http::assertSent(function ($req) use ($debtor1, $s1) {
            return $req['chat_id'] === '5002'
                && str_contains($req['text'], $debtor1->name)
                && str_contains($req['text'], '30.000')
                && str_contains($req['text'], $s1->qris_payload_string);
        });

        // Debtor 2 message contains Dodi's name and dynamic QRIS
        Http::assertSent(function ($req) use ($debtor2, $s2) {
            return $req['chat_id'] === '5003'
                && str_contains($req['text'], $debtor2->name)
                && str_contains($req['text'], '20.000')
                && str_contains($req['text'], $s2->qris_payload_string);
        });

        // Group message summarizes transfers
        Http::assertSent(function ($req) use ($cluster) {
            return $req['chat_id'] === '-100444333222'
                && str_contains($req['text'], 'Cluster Settle Up Hardening')
                && str_contains($req['text'], 'Total transfer: <b>2</b> transaksi');
        });
    }

    /**
     * Test circular debt settle-up results in zero transactions and sends balanced message.
     */
    public function test_circular_debt_settle_up_results_in_zero_settlements_and_balanced_message(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Circular Cycle',
            'telegram_chat_id' => '-100777666555',
        ]);

        $uA = User::create(['name' => 'A', 'email' => 'a@circ.local', 'password' => 'secret', 'role' => UserRole::MEMBER]);
        $uB = User::create(['name' => 'B', 'email' => 'b@circ.local', 'password' => 'secret', 'role' => UserRole::MEMBER]);
        $uC = User::create(['name' => 'C', 'email' => 'c@circ.local', 'password' => 'secret', 'role' => UserRole::MEMBER]);
        $cluster->users()->attach([$uA->id, $uB->id, $uC->id]);

        // A pays 60k for B (A is +60k, B is -60k)
        $e1 = Expense::create(['cluster_id' => $cluster->id, 'payer_user_id' => $uA->id, 'total_amount' => 60000, 'description' => 'A pays for B']);
        ExpenseSplit::create(['expense_id' => $e1->id, 'user_id' => $uB->id, 'amount' => 60000]);

        // B pays 60k for C (B is -60k + 60k = 0, C is -60k)
        $e2 = Expense::create(['cluster_id' => $cluster->id, 'payer_user_id' => $uB->id, 'total_amount' => 60000, 'description' => 'B pays for C']);
        ExpenseSplit::create(['expense_id' => $e2->id, 'user_id' => $uC->id, 'amount' => 60000]);

        // C pays 60k for A (C is -60k + 60k = 0, A is +60k - 60k = 0)
        $e3 = Expense::create(['cluster_id' => $cluster->id, 'payer_user_id' => $uC->id, 'total_amount' => 60000, 'description' => 'C pays for A']);
        ExpenseSplit::create(['expense_id' => $e3->id, 'user_id' => $uA->id, 'amount' => 60000]);

        // Trigger Settle-up
        event(new OnSettleUpTriggered($cluster));

        $this->assertSame(0, Settlement::where('cluster_id', $cluster->id)->count());

        // Group message announcing balanced net-zero
        Http::assertSent(function ($req) {
            return $req['chat_id'] === '-100777666555'
                && str_contains($req['text'], 'Semua saldo pengeluaran telah seimbang (Net Balance = 0)');
        });
    }

    // =========================================================================
    // SECTION 2: MONTHLY EXPENSE REPORT & INVARIANTS (R6)
    // =========================================================================

    /**
     * Test MonthlyReportService mathematical property: sum of member net balances equals zero
     * across irregular and randomized multi-member split scenarios.
     */
    public function test_monthly_report_service_sum_of_member_net_balances_equals_zero(): void
    {
        $reportService = app(MonthlyReportService::class);

        $cluster = Cluster::create(['name' => 'Cluster Mathematical Invariants']);

        // Create 6 members
        $users = [];
        for ($i = 1; $i <= 6; $i++) {
            $u = User::create([
                'name' => "Member {$i}",
                'email' => "member{$i}@invariants.local",
                'password' => Hash::make('secret'),
                'role' => UserRole::MEMBER,
            ]);
            $cluster->users()->attach($u->id);
            $users[] = $u;
        }

        // Generate 15 diverse expenses with irregular amounts and random split subsets
        $amounts = [100001, 75500, 33333, 50000, 12000, 99999, 45000, 250000, 8000, 17500, 62000, 145000, 88000, 21000, 55555];

        foreach ($amounts as $idx => $totalAmt) {
            $payer = $users[$idx % count($users)];
            $exp = Expense::create([
                'cluster_id' => $cluster->id,
                'payer_user_id' => $payer->id,
                'total_amount' => $totalAmt,
                'description' => "Pengeluaran Invariant #{$idx}",
                'expense_date' => '2026-09-' . sprintf('%02d', ($idx % 25) + 1),
                'status' => 'active',
                'category' => match ($idx % 5) {
                    0 => 'utilities',
                    1 => 'supplies',
                    2 => 'food',
                    3 => 'repairs',
                    default => 'general',
                },
            ]);

            // Select 3 to 6 participants
            $participantCount = 3 + ($idx % 4);
            $selectedUsers = array_slice($users, 0, $participantCount);

            // Split with integer remainder distribution
            $baseShare = intdiv($totalAmt, $participantCount);
            $remainder = $totalAmt % $participantCount;

            foreach ($selectedUsers as $pIdx => $pUser) {
                $share = $baseShare + ($pIdx < $remainder ? 1 : 0);
                ExpenseSplit::create([
                    'expense_id' => $exp->id,
                    'user_id' => $pUser->id,
                    'amount' => $share,
                ]);
            }
        }

        $recap = $reportService->getMonthlyRecap($cluster->id, 2026, 9);

        $memberBreakdown = $recap['member_breakdown'];
        $this->assertCount(6, $memberBreakdown);

        // Compute sum of net balances
        $sumNetBalance = 0.0;
        $sumTotalPaid = 0.0;
        $sumTotalShare = 0.0;

        foreach ($memberBreakdown as $m) {
            $sumNetBalance += $m['net_balance'];
            $sumTotalPaid += $m['total_paid'];
            $sumTotalShare += $m['total_share'];
        }

        // Verify fundamental conservation of value:
        // Sum of all paid upfront must equal sum of all split shares
        $this->assertEquals($sumTotalPaid, $sumTotalShare);

        // Sum of net balances must equal 0 (tolerance < 0.01 for floating-point arithmetic)
        $this->assertEqualsWithDelta(0.0, $sumNetBalance, 0.01, 'Sum of member net balances must strictly equal 0');
    }

    /**
     * Test category percentage sum equals 100% in MonthlyReportService.
     */
    public function test_monthly_report_service_category_percentages(): void
    {
        $reportService = app(MonthlyReportService::class);
        $cluster = Cluster::create(['name' => 'Cluster Category Percentages']);

        $user = User::create([
            'name' => 'Solo Payer',
            'email' => 'solo@cat.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);
        $cluster->users()->attach($user->id);

        // Scenario A: Exact round allocation (4 categories, 25k each = 100k total -> 25% each)
        $categories = ['utilities', 'supplies', 'food', 'repairs'];
        foreach ($categories as $cat) {
            Expense::create([
                'cluster_id' => $cluster->id,
                'payer_user_id' => $user->id,
                'total_amount' => 25000,
                'description' => "Expense for {$cat}",
                'expense_date' => '2026-09-05',
                'category' => $cat,
                'status' => 'active',
            ]);
        }

        $recap = $reportService->getMonthlyRecap($cluster->id, 2026, 9);
        $catBreakdown = collect($recap['category_breakdown'])->filter(fn ($c) => $c['total'] > 0);

        $sumPct = $catBreakdown->sum('percentage');
        $this->assertEquals(100.0, $sumPct, 'Category percentages must sum to 100% when allocations are exact multiples');

        // Scenario B: Irregular allocation with decimal rounding (100k + 100k + 100k = 33.3% each)
        // Clean up and test irregular allocation
        Expense::query()->delete();

        foreach (['utilities', 'supplies', 'food'] as $cat) {
            Expense::create([
                'cluster_id' => $cluster->id,
                'payer_user_id' => $user->id,
                'total_amount' => 100000,
                'description' => "Irregular expense for {$cat}",
                'expense_date' => '2026-09-05',
                'category' => $cat,
                'status' => 'active',
            ]);
        }

        $recapIrregular = $reportService->getMonthlyRecap($cluster->id, 2026, 9);
        $catIrregular = collect($recapIrregular['category_breakdown'])->filter(fn ($c) => $c['total'] > 0);
        $sumPctIrregular = $catIrregular->sum('percentage');

        // With round(..., 1), 33.3 * 3 = 99.9%, within standard 0.5% rounding margin
        $this->assertEqualsWithDelta(100.0, $sumPctIrregular, 0.5, 'Category percentages sum within rounding delta of 100%');
    }

    // =========================================================================
    // SECTION 3: VISUAL INTERACTIVE CALENDAR (R7)
    // =========================================================================

    /**
     * Test PurchaseCalendarService: 7-column grid has no gaps, padding days are correctly identified,
     * and day sequence is completely continuous across different calendar topologies.
     */
    public function test_purchase_calendar_grid_has_no_gaps_and_continuous_topology(): void
    {
        $calendarService = app(PurchaseCalendarService::class);

        // Test multiple topological months:
        // 1. September 2026 (30 days, starts Tuesday)
        // 2. February 2024 (29 days, leap year, starts Thursday)
        // 3. February 2025 (28 days, non-leap year, starts Saturday)
        // 4. August 2026 (31 days, starts Saturday)
        // 5. March 2027 (31 days, starts Monday, perfect alignment)
        $testMonths = [
            ['year' => 2026, 'month' => 9, 'days_in_month' => 30],
            ['year' => 2024, 'month' => 2, 'days_in_month' => 29],
            ['year' => 2025, 'month' => 2, 'days_in_month' => 28],
            ['year' => 2026, 'month' => 8, 'days_in_month' => 31],
            ['year' => 2027, 'month' => 3, 'days_in_month' => 31],
        ];

        foreach ($testMonths as $m) {
            $grid = $calendarService->getMonthCalendarGrid(null, $m['year'], $m['month']);

            $this->assertNotEmpty($grid['weeks']);
            $this->assertSame(0, count($grid['days']) % 7, "Total grid days in {$m['year']}-{$m['month']} must be multiple of 7");

            // Verify every week has exactly 7 days
            foreach ($grid['weeks'] as $wIdx => $week) {
                $this->assertCount(7, $week, "Week {$wIdx} in {$m['year']}-{$m['month']} must have exactly 7 days");
                $this->assertSame(1, $week[0]['day_of_week'], 'First day of week must be Monday (ISO 1)');
                $this->assertSame(7, $week[6]['day_of_week'], 'Last day of week must be Sunday (ISO 7)');
            }

            // Verify unbroken chronological continuity: date[i+1] == date[i] + 1 day
            $days = $grid['days'];
            $currentMonthCount = 0;

            for ($i = 0; $i < count($days) - 1; $i++) {
                $currentCarbon = Carbon::parse($days[$i]['date']);
                $nextCarbon = Carbon::parse($days[$i + 1]['date']);
                $this->assertTrue($nextCarbon->equalTo($currentCarbon->copy()->addDay()), "Gap detected between {$days[$i]['date']} and {$days[$i+1]['date']}");

                if ($days[$i]['is_current_month']) {
                    $currentMonthCount++;
                }
            }
            if (end($days)['is_current_month']) {
                $currentMonthCount++;
            }

            // Verify total days marked as current month matches expected calendar days
            $this->assertSame($m['days_in_month'], $currentMonthCount, "Current month days count in {$m['year']}-{$m['month']} must equal {$m['days_in_month']}");

            // Verify leading and trailing padding identification
            $firstDay = $days[0];
            $firstDate = Carbon::parse($firstDay['date']);
            if ($firstDate->month !== $m['month']) {
                $this->assertFalse($firstDay['is_current_month'], 'Leading padding day must have is_current_month = false');
            }

            $lastDay = end($days);
            $lastDate = Carbon::parse($lastDay['date']);
            if ($lastDate->month !== $m['month']) {
                $this->assertFalse($lastDay['is_current_month'], 'Trailing padding day must have is_current_month = false');
            }
        }
    }

    /**
     * Test purchases on date boundaries and padding days map correctly.
     */
    public function test_purchase_calendar_boundary_and_padding_purchases(): void
    {
        $calendarService = app(PurchaseCalendarService::class);
        $cluster = Cluster::create(['name' => 'Cluster Boundary Calendar']);

        $user = User::create([
            'name' => 'Buyer Boundary',
            'email' => 'boundary@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);
        $cluster->users()->attach($user->id);

        // Expense on leading padding day: 2026-08-31 (Monday, padded into September 2026 calendar)
        Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'total_amount' => 15000,
            'description' => 'Beli di Hari Padding Agustus',
            'expense_date' => '2026-08-31',
            'category' => 'supplies',
            'status' => 'active',
        ]);

        // Expense on exact first day of September: 2026-09-01
        Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'total_amount' => 50000,
            'description' => 'Beli Awal September',
            'expense_date' => '2026-09-01',
            'category' => 'utilities',
            'status' => 'active',
        ]);

        // Expense on exact last day of September: 2026-09-30
        Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'total_amount' => 70000,
            'description' => 'Beli Akhir September',
            'expense_date' => '2026-09-30',
            'category' => 'food',
            'status' => 'active',
        ]);

        // Expense on trailing padding day: 2026-10-02 (Friday, padded into September 2026 calendar)
        Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'total_amount' => 25000,
            'description' => 'Beli di Hari Padding Oktober',
            'expense_date' => '2026-10-02',
            'category' => 'repairs',
            'status' => 'active',
        ]);

        $grid = $calendarService->getMonthCalendarGrid($cluster->id, 2026, 9);

        // 1. Check leading padding day in grid (2026-08-31):
        // Purchases should be visible on that cell in the grid
        $cellAug31 = collect($grid['days'])->firstWhere('date', '2026-08-31');
        $this->assertNotNull($cellAug31);
        $this->assertFalse($cellAug31['is_current_month']);
        $this->assertSame(1, $cellAug31['purchase_count']);
        $this->assertEquals(15000, $cellAug31['total_amount']);

        // 2. Check trailing padding day in grid (2026-10-02):
        $cellOct02 = collect($grid['days'])->firstWhere('date', '2026-10-02');
        $this->assertNotNull($cellOct02);
        $this->assertFalse($cellOct02['is_current_month']);
        $this->assertSame(1, $cellOct02['purchase_count']);
        $this->assertEquals(25000, $cellOct02['total_amount']);

        // 3. BUT total_monthly_amount and total_monthly_purchases must ONLY sum September expenses (50,000 + 70,000 = 120,000)!
        $this->assertEquals(120000.0, $grid['total_monthly_amount']);
        $this->assertSame(2, $grid['total_monthly_purchases']);

        // 4. Verify getDatePurchaseDetails for 2026-09-01 and 2026-08-31
        $detailsSept01 = $calendarService->getDatePurchaseDetails('2026-09-01', $cluster->id);
        $this->assertSame(1, $detailsSept01['count']);
        $this->assertEquals(50000, $detailsSept01['total_amount']);
        $this->assertSame('Beli Awal September', $detailsSept01['purchases'][0]['title']);

        $detailsAug31 = $calendarService->getDatePurchaseDetails('2026-08-31', $cluster->id);
        $this->assertSame(1, $detailsAug31['count']);
        $this->assertEquals(15000, $detailsAug31['total_amount']);
    }

    // =========================================================================
    // SECTION 4: LIVEWIRE COMPONENTS (R6, R7)
    // =========================================================================

    /**
     * Test MonthlyExpenseReport Livewire component interaction and rendering.
     */
    public function test_livewire_monthly_expense_report_component(): void
    {
        $user = User::create([
            'name' => 'Livewire Member',
            'email' => 'livewire.member@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster = Cluster::create(['name' => 'Cluster Livewire']);
        $cluster->users()->attach($user->id);

        $exp = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'total_amount' => 85000,
            'description' => 'Iuran Galon dan Gas',
            'expense_date' => '2026-09-11',
            'category' => 'utilities',
            'status' => 'active',
        ]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $user->id, 'amount' => 85000]);

        $this->actingAs($user);

        Livewire::test(MonthlyExpenseReport::class)
            ->assertStatus(200)
            ->set('year', 2026)
            ->set('month', 9)
            ->set('clusterId', $cluster->id)
            ->assertSee('Laporan Pengeluaran Bulanan')
            ->assertSee('Total Pengeluaran Rumah')
            ->assertSee('85.000')
            ->assertSee('Iuran Galon dan Gas')
            ->assertSee('Livewire Member')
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

    /**
     * Test PurchaseCalendar Livewire component interaction and rendering.
     */
    public function test_livewire_purchase_calendar_component(): void
    {
        $user = User::create([
            'name' => 'Calendar Resident',
            'email' => 'cal.resident@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster = Cluster::create(['name' => 'Cluster Calendar Livewire']);
        $cluster->users()->attach($user->id);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Beras 10kg',
            'default_cost' => 140000,
            'is_depleted' => false,
            'status' => 'available',
        ]);

        $exp = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $user->id,
            'communal_item_id' => $item->id,
            'total_amount' => 140000,
            'description' => 'Beli Beras Rojo Lele',
            'expense_date' => '2026-09-17',
            'category' => 'food',
            'notes' => 'Toko Sembako Berkah',
            'status' => 'active',
        ]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $user->id, 'amount' => 140000]);

        $this->actingAs($user);

        Livewire::test(PurchaseCalendar::class)
            ->assertStatus(200)
            ->set('year', 2026)
            ->set('month', 9)
            ->set('clusterId', $cluster->id)
            ->call('selectDate', '2026-09-17')
            ->assertSet('selectedDate', '2026-09-17')
            ->assertSee('Kalender Pembelian Komunal')
            ->assertSee('Beli Beras Rojo Lele')
            ->assertSee('Beras 10kg')
            ->assertSee('140.000')
            ->assertSee('Calendar Resident')
            ->assertSee('Toko Sembako Berkah')
            // Category filter toggling
            ->call('filterCategory', 'food')
            ->assertSet('categoryFilter', 'food')
            ->call('filterCategory', 'food')
            ->assertSet('categoryFilter', null);
    }

    /**
     * Test settle-up event degrades gracefully when creditor QRIS payload is corrupted.
     */
    public function test_settle_up_event_corrupted_creditor_qris_degrades_gracefully_without_exception(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Corrupted QRIS',
            'telegram_chat_id' => '-100111222333',
        ]);

        $creditor = User::create([
            'name' => 'Creditor Bad QRIS',
            'email' => 'badqris@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '9901',
            'qris_payload_string' => 'TOTAL_JUNK_CORRUPTED_STRING_NOT_TLV',
        ]);

        $debtor = User::create([
            'name' => 'Debtor Normal',
            'email' => 'debtornormal@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '9902',
        ]);

        $cluster->users()->attach([$creditor->id, $debtor->id]);

        $exp = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $creditor->id,
            'total_amount' => 50000,
            'description' => 'Makan Bersama',
        ]);
        ExpenseSplit::create(['expense_id' => $exp->id, 'user_id' => $debtor->id, 'amount' => 50000]);

        // Event should handle without throwing exception
        event(new OnSettleUpTriggered($cluster));

        $settlement = Settlement::where('cluster_id', $cluster->id)->first();
        $this->assertNotNull($settlement);
        $this->assertNull($settlement->qris_payload_string, 'Corrupted QRIS should result in null qris_payload_string');

        // Messages should still be dispatched safely
        Http::assertSent(function ($req) use ($debtor) {
            return $req['chat_id'] === '9902'
                && str_contains($req['text'], $debtor->name)
                && str_contains($req['text'], '50.000');
        });
    }

    /**
     * Test PurchaseCalendarService handles null expense_date falling back to created_at.
     */
    public function test_purchase_calendar_service_handles_nullable_expense_date_with_created_at_fallback(): void
    {
        $calendarService = app(PurchaseCalendarService::class);
        $cluster = Cluster::create(['name' => 'Cluster Null Date Test']);

        $user = User::create([
            'name' => 'User Null Date',
            'email' => 'nulldate@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);
        $cluster->users()->attach($user->id);

        $exp = new Expense();
        $exp->cluster_id = $cluster->id;
        $exp->payer_user_id = $user->id;
        $exp->total_amount = 33000;
        $exp->description = 'Expense without expense_date';
        $exp->expense_date = null;
        $exp->category = 'utilities';
        $exp->status = 'active';
        $exp->created_at = Carbon::parse('2026-09-18 10:30:00');
        $exp->updated_at = Carbon::parse('2026-09-18 10:30:00');
        $exp->save();

        $grid = $calendarService->getMonthCalendarGrid($cluster->id, 2026, 9);
        $day18 = collect($grid['days'])->firstWhere('date', '2026-09-18');

        $this->assertNotNull($day18);
        $this->assertSame(1, $day18['purchase_count']);
        $this->assertEquals(33000.0, $day18['total_amount']);

        $details = $calendarService->getDatePurchaseDetails('2026-09-18', $cluster->id);
        $this->assertSame(1, $details['count']);
        $this->assertEquals(33000.0, $details['total_amount']);
    }

    /**
     * Test role-based access: Guest redirected to /admin/login.
     */
    public function test_guest_is_redirected_to_filament_login_for_monthly_report_and_calendar(): void
    {
        $this->get('/admin/monthly-expense-report')->assertRedirect('/admin/login');
        $this->get('/admin/purchase-calendar')->assertRedirect('/admin/login');
    }

    /**
     * Test role-based access: Member has 200 OK access.
     */
    public function test_member_can_access_monthly_report_and_calendar_pages(): void
    {
        $member = User::create([
            'name' => 'Member Access Test',
            'email' => 'member.access@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $this->actingAs($member);
        $this->get('/admin/monthly-expense-report')->assertStatus(200);
        $this->get('/admin/purchase-calendar')->assertStatus(200);
    }

    /**
     * Test role-based access: Bendahara has 200 OK access.
     */
    public function test_bendahara_can_access_monthly_report_and_calendar_pages(): void
    {
        $bendahara = User::create([
            'name' => 'Bendahara Access Test',
            'email' => 'bendahara.access@kontrakanku.local',
            'password' => Hash::make('secret'),
            'role' => UserRole::BENDAHARA,
        ]);

        $this->flushSession();
        $this->actingAs($bendahara);
        $this->get('/admin/monthly-expense-report')->assertStatus(200);
        $this->get('/admin/purchase-calendar')->assertStatus(200);
    }
}
