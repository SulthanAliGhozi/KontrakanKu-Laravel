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
use App\Services\Logistics\TurnQueueService;
use App\Services\Qris\Crc16Ccitt;
use App\Services\Qris\QrisParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TelegramEventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => '123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11']);
        config(['services.telegram.default_chat_id' => '-100000000000']);
    }

    private function getValidStaticQrisPayload(): string
    {
        $expectedTag26Value = '0014ID.LINKAJA.WWW'.'0118936009110020096200'.'0215000000000000000'.'0303UMI';
        $tag26 = '26'.sprintf('%02d', strlen($expectedTag26Value)).$expectedTag26Value;

        $expectedTag51Value = '0015ID.OR.GPNQR.WWW'.'0215000000000000000'.'0303UMI';
        $tag51 = '51'.sprintf('%02d', strlen($expectedTag51Value)).$expectedTag51Value;

        $expectedTag62Value = '0703A01';
        $tag62 = '62'.sprintf('%02d', strlen($expectedTag62Value)).$expectedTag62Value;

        $payloadWithoutCrc = '000201'
            .'010211'
            .$tag26
            .$tag51
            .'52040000'
            .'5303360'
            .'5802ID'
            .'5914KONTRAKANKU ID'
            .'6007JAKARTA'
            .'610512345'
            .$tag62
            .'6304';

        $crc = Crc16Ccitt::compute($payloadWithoutCrc);

        return $payloadWithoutCrc.$crc;
    }

    public function test_mark_depleted_triggers_on_item_depleted_and_dispatches_messages(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => ['message_id' => 101]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Melati',
            'telegram_chat_id' => '-100123456789',
        ]);

        $residentA = User::create([
            'name' => 'Alice',
            'email' => 'alice@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '111111',
        ]);

        $residentB = User::create([
            'name' => 'Bob',
            'email' => 'bob@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '222222',
        ]);

        // Alice has purchased before (5 points), Bob has 0 points
        $cluster->users()->attach($residentA->id, ['turn_points' => 5, 'last_purchased_at' => now()->subDays(2)]);
        $cluster->users()->attach($residentB->id, ['turn_points' => 0, 'last_purchased_at' => null]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Galon Aqua',
            'default_cost' => 20000,
            'is_depleted' => false,
            'status' => 'available',
        ]);

        /** @var TurnQueueService $turnQueue */
        $turnQueue = app(TurnQueueService::class);
        $turnQueue->markDepleted($item->id);

        $refreshedItem = $item->fresh();
        $this->assertTrue($refreshedItem->is_depleted);
        $this->assertSame('depleted', $refreshedItem->status);
        $this->assertSame($residentB->id, $refreshedItem->current_buyer_id);

        // Group message sent to cluster chat
        Http::assertSent(function ($request) use ($residentB) {
            return $request['chat_id'] === '-100123456789'
                && str_contains($request['text'], 'Galon Aqua')
                && str_contains($request['text'], 'Cluster Melati')
                && str_contains($request['text'], $residentB->name);
        });

        // Personal direct message sent to Bob (next buyer)
        Http::assertSent(function ($request) use ($residentB) {
            return $request['chat_id'] === '222222'
                && str_contains($request['text'], $residentB->name)
                && str_contains($request['text'], 'Galon Aqua');
        });

        // Verify Telegram dispatch logs
        $logs = TelegramDispatchLog::where('event_type', 'OnItemDepleted')->get();
        $this->assertCount(2, $logs);

        $groupLog = $logs->firstWhere('chat_id', '-100123456789');
        $this->assertNotNull($groupLog);
        $this->assertSame('group', $groupLog->chat_type);
        $this->assertSame('sent', $groupLog->status);

        $personalLog = $logs->firstWhere('chat_id', '222222');
        $this->assertNotNull($personalLog);
        $this->assertSame('personal', $personalLog->chat_type);
        $this->assertSame($residentB->id, $personalLog->recipient_user_id);
        $this->assertSame('sent', $personalLog->status);
    }

    public function test_mark_depleted_graceful_skip_when_telegram_bot_token_is_not_configured(): void
    {
        config(['services.telegram.bot_token' => null]);
        Http::fake();

        $cluster = Cluster::create([
            'name' => 'Cluster Mawar',
            'telegram_chat_id' => '-100222333',
        ]);

        $resident = User::create([
            'name' => 'Charlie',
            'email' => 'charlie@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '333333',
        ]);

        $cluster->users()->attach($resident->id, ['turn_points' => 0]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Gas Elpiji 3kg',
            'default_cost' => 22000,
            'is_depleted' => false,
        ]);

        $turnQueue = app(TurnQueueService::class);
        $turnQueue->markDepleted($item->id);

        Http::assertNothingSent();

        $logs = TelegramDispatchLog::where('event_type', 'OnItemDepleted')->get();
        $this->assertGreaterThanOrEqual(1, $logs->count());
        foreach ($logs as $log) {
            $this->assertSame('skipped', $log->status);
            $this->assertSame('Telegram bot token is not configured', $log->error_message);
        }
    }

    public function test_settle_up_event_triggers_settlements_dynamic_qris_and_dispatches_messages(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => ['message_id' => 202]], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Anggrek',
            'telegram_chat_id' => '-100555666777',
        ]);

        $staticQris = $this->getValidStaticQrisPayload();

        // Creditor (Dave): paid 100,000 for Dave & Eve
        $creditor = User::create([
            'name' => 'Dave',
            'email' => 'dave@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '777777',
            'qris_payload_string' => $staticQris,
        ]);

        // Debtor (Eve): owes 50,000
        $debtor = User::create([
            'name' => 'Eve',
            'email' => 'eve@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '888888',
        ]);

        $cluster->users()->attach([$creditor->id, $debtor->id]);

        $expense = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $creditor->id,
            'total_amount' => 100000,
            'description' => 'Belanja Komunal',
        ]);

        ExpenseSplit::create([
            'expense_id' => $expense->id,
            'user_id' => $creditor->id,
            'amount' => 50000,
            'is_settled' => false,
        ]);

        ExpenseSplit::create([
            'expense_id' => $expense->id,
            'user_id' => $debtor->id,
            'amount' => 50000,
            'is_settled' => false,
        ]);

        // Trigger Settle-Up event
        event(new OnSettleUpTriggered($cluster));

        // 1. Verify settlement created
        $settlement = Settlement::where('cluster_id', $cluster->id)->first();
        $this->assertNotNull($settlement);
        $this->assertSame($debtor->id, $settlement->debtor_id);
        $this->assertSame($creditor->id, $settlement->creditor_id);
        $this->assertEquals(50000, $settlement->amount);

        // 2. Verify dynamic QRIS generated & saved on settlement
        $this->assertNotNull($settlement->qris_payload_string);
        $parser = new QrisParser;
        $qrisData = $parser->parse($settlement->qris_payload_string);
        $this->assertSame('12', $qrisData['01']['value']); // Dynamic
        $this->assertSame('50000', $qrisData['54']['value']); // Injected amount

        // 3. Verify HTTP personal dispatch to Debtor
        Http::assertSent(function ($request) use ($debtor, $creditor, $settlement) {
            return $request['chat_id'] === '888888'
                && str_contains($request['text'], $debtor->name)
                && str_contains($request['text'], $creditor->name)
                && str_contains($request['text'], '50.000')
                && str_contains($request['text'], $settlement->qris_payload_string);
        });

        // 4. Verify HTTP personal dispatch to Creditor
        Http::assertSent(function ($request) use ($creditor, $debtor) {
            return $request['chat_id'] === '777777'
                && str_contains($request['text'], $creditor->name)
                && str_contains($request['text'], $debtor->name)
                && str_contains($request['text'], '50.000');
        });

        // 5. Verify HTTP group dispatch to Cluster
        Http::assertSent(function ($request) use ($creditor, $debtor) {
            return $request['chat_id'] === '-100555666777'
                && str_contains($request['text'], 'Cluster Anggrek')
                && str_contains($request['text'], $debtor->name)
                && str_contains($request['text'], $creditor->name);
        });

        // 6. Verify Logs
        $logs = TelegramDispatchLog::where('event_type', 'OnSettleUpTriggered')->get();
        $this->assertSame(3, $logs->count());
    }

    public function test_settle_up_event_zero_debt_cluster_sends_balanced_message(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Kenanga',
            'telegram_chat_id' => '-100333444555',
        ]);

        $user1 = User::create([
            'name' => 'Frank',
            'email' => 'frank@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster->users()->attach($user1->id);

        // Zero expenses / zero debt
        event(new OnSettleUpTriggered($cluster));

        $this->assertSame(0, Settlement::where('cluster_id', $cluster->id)->count());

        // Group message sent announcing net balance = 0
        Http::assertSent(function ($request) {
            return $request['chat_id'] === '-100333444555'
                && str_contains($request['text'], 'Net Balance = 0');
        });

        // No personal DMs sent
        $logs = TelegramDispatchLog::where('event_type', 'OnSettleUpTriggered')->get();
        $this->assertSame(1, $logs->count());
        $this->assertSame('group', $logs->first()->chat_type);
    }

    public function test_settle_up_without_creditor_qris_dispatches_cleanly_without_error(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Dahlia',
            'telegram_chat_id' => '-100444555666',
        ]);

        $creditor = User::create([
            'name' => 'Gina',
            'email' => 'gina@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '121212',
            'qris_payload_string' => null, // No QRIS
        ]);

        $debtor = User::create([
            'name' => 'Hank',
            'email' => 'hank@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
            'telegram_chat_id' => '343434',
        ]);

        $cluster->users()->attach([$creditor->id, $debtor->id]);

        $expense = Expense::create([
            'cluster_id' => $cluster->id,
            'payer_user_id' => $creditor->id,
            'total_amount' => 40000,
            'description' => 'Makan Bersama',
        ]);

        ExpenseSplit::create([
            'expense_id' => $expense->id,
            'user_id' => $creditor->id,
            'amount' => 20000,
            'is_settled' => false,
        ]);

        ExpenseSplit::create([
            'expense_id' => $expense->id,
            'user_id' => $debtor->id,
            'amount' => 20000,
            'is_settled' => false,
        ]);

        event(new OnSettleUpTriggered($cluster));

        $settlement = Settlement::where('cluster_id', $cluster->id)->first();
        $this->assertNotNull($settlement);
        $this->assertNull($settlement->qris_payload_string);

        // Messages still sent
        Http::assertSent(function ($request) {
            return $request['chat_id'] === '343434' && str_contains($request['text'], '20.000');
        });
    }

    public function test_filament_list_settlements_action_triggers_settle_up_event(): void
    {
        Event::fake([OnSettleUpTriggered::class]);

        $bendahara = User::create([
            'name' => 'Bendahara Super',
            'email' => 'bendahara.super@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Cempaka',
            'telegram_chat_id' => '-100888999',
        ]);

        $this->actingAs($bendahara);

        Livewire::test(ListSettlements::class)
            ->callAction('triggerSettleUp', [
                'cluster_id' => $cluster->id,
            ]);

        Event::assertDispatched(OnSettleUpTriggered::class, function (OnSettleUpTriggered $event) use ($cluster) {
            return $event->cluster->id === $cluster->id;
        });
    }

    public function test_filament_communal_item_mark_depleted_action_triggers_item_depleted_event(): void
    {
        Event::fake([OnItemDepleted::class]);

        $bendahara = User::create([
            'name' => 'Bendahara Dua',
            'email' => 'bendahara.dua@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $cluster = Cluster::create([
            'name' => 'Cluster Teratai',
        ]);

        $user = User::create([
            'name' => 'Ian',
            'email' => 'ian@test.com',
            'password' => Hash::make('secret'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster->users()->attach($user->id, ['turn_points' => 0]);

        $item = CommunalItem::create([
            'cluster_id' => $cluster->id,
            'name' => 'Beras 5kg',
            'default_cost' => 75000,
            'is_depleted' => false,
            'status' => 'available',
        ]);

        $this->actingAs($bendahara);

        Livewire::test(ListCommunalItems::class)
            ->callTableAction('markDepleted', $item);

        $this->assertTrue($item->fresh()->is_depleted);

        Event::assertDispatched(OnItemDepleted::class, function (OnItemDepleted $event) use ($item) {
            return $event->communalItem->id === $item->id;
        });
    }
}
