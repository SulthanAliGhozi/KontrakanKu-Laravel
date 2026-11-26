<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Cluster;
use App\Models\TelegramDispatchLog;
use App\Models\User;
use App\Services\Telegram\TelegramBotService;
use App\Services\Telegram\TelegramDispatcherInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramBotServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_implements_telegram_dispatcher_interface(): void
    {
        $service = new TelegramBotService('test_token');
        $this->assertInstanceOf(TelegramDispatcherInterface::class, $service);
    }

    public function test_is_configured_returns_false_when_token_is_empty(): void
    {
        $service = new TelegramBotService(null);
        $this->assertFalse($service->isConfigured());

        $service2 = new TelegramBotService('');
        $this->assertFalse($service2->isConfigured());
    }

    public function test_is_configured_returns_true_when_token_is_provided(): void
    {
        $service = new TelegramBotService('123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11');
        $this->assertTrue($service->isConfigured());
    }

    public function test_graceful_skip_when_bot_token_missing(): void
    {
        Http::fake();

        $service = new TelegramBotService(null);
        $result = $service->sendMessage('12345678', 'Hello World', 'HTML', 'TestEvent');

        $this->assertFalse($result['ok']);
        $this->assertSame('skipped', $result['status']);
        Http::assertNothingSent();

        $log = TelegramDispatchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('12345678', $log->chat_id);
        $this->assertSame('skipped', $log->status);
        $this->assertSame('TestEvent', $log->event_type);
        $this->assertSame('Telegram bot token is not configured', $log->error_message);
    }

    public function test_graceful_skip_when_chat_id_is_empty(): void
    {
        Http::fake();

        $service = new TelegramBotService('test_token');
        $result = $service->sendMessage('', 'Hello World');

        $this->assertFalse($result['ok']);
        $this->assertSame('skipped', $result['status']);
        Http::assertNothingSent();
        $this->assertSame(0, TelegramDispatchLog::count());
    }

    public function test_successful_message_dispatch_and_logging(): void
    {
        Http::fake([
            'https://api.telegram.org/botvalid_token/sendMessage' => Http::response([
                'ok' => true,
                'result' => [
                    'message_id' => 999,
                    'chat' => ['id' => 12345678],
                    'text' => 'Hello Telegram',
                ],
            ], 200),
        ]);

        $service = new TelegramBotService('valid_token');
        $result = $service->sendMessage('12345678', 'Hello Telegram', 'HTML', 'CustomEvent');

        $this->assertTrue($result['ok']);
        $this->assertSame('sent', $result['status']);
        $this->assertSame(999, $result['result']['message_id']);

        $log = TelegramDispatchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('12345678', $log->chat_id);
        $this->assertSame('sent', $log->status);
        $this->assertSame(200, $log->response_code);
        $this->assertNotNull($log->sent_at);
        $this->assertSame('CustomEvent', $log->event_type);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.telegram.org/botvalid_token/sendMessage'
                && $request['chat_id'] === '12345678'
                && $request['text'] === 'Hello Telegram'
                && $request['parse_mode'] === 'HTML';
        });
    }

    public function test_personal_message_routing_with_user_model(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'telegram_chat_id' => '87654321',
        ]);

        $service = new TelegramBotService('valid_token');
        $result = $service->sendPersonalMessage($user, 'Personal reminder', 'HTML', 'ReminderEvent');

        $this->assertTrue($result['ok']);

        $log = TelegramDispatchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('87654321', $log->chat_id);
        $this->assertSame('personal', $log->chat_type);
        $this->assertSame($user->id, $log->recipient_user_id);
    }

    public function test_personal_message_skips_when_user_has_no_chat_id(): void
    {
        Http::fake();

        $user = User::factory()->create([
            'telegram_chat_id' => null,
        ]);

        $service = new TelegramBotService('valid_token');
        $result = $service->sendPersonalMessage($user, 'Personal reminder');

        $this->assertFalse($result['ok']);
        $this->assertSame('skipped', $result['status']);
        Http::assertNothingSent();
    }

    public function test_group_message_routing_with_cluster_model(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Kamar Utama',
            'telegram_chat_id' => '-100987654321',
        ]);

        $service = new TelegramBotService('valid_token');
        $result = $service->sendGroupMessage($cluster, 'Group alert', 'HTML', 'ClusterAlert');

        $this->assertTrue($result['ok']);

        $log = TelegramDispatchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('-100987654321', $log->chat_id);
        $this->assertSame('group', $log->chat_type);
        $this->assertNull($log->recipient_user_id);
    }

    public function test_group_message_falls_back_to_default_chat_id(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $cluster = Cluster::create([
            'name' => 'Kamar Sekunder',
            'telegram_chat_id' => null,
        ]);

        $service = new TelegramBotService('valid_token', '-100999999999');
        $result = $service->sendGroupMessage($cluster, 'Fallback message');

        $this->assertTrue($result['ok']);

        $log = TelegramDispatchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('-100999999999', $log->chat_id);
    }

    public function test_api_400_error_handling_without_uncaught_exception(): void
    {
        Http::fake([
            '*' => Http::response([
                'ok' => false,
                'error_code' => 400,
                'description' => 'Bad Request: chat not found',
            ], 400),
        ]);

        $service = new TelegramBotService('valid_token');
        $result = $service->sendMessage('invalid_chat', 'Message');

        $this->assertFalse($result['ok']);
        $this->assertSame('failed', $result['status']);
        $this->assertSame(400, $result['error_code']);
        $this->assertSame('Bad Request: chat not found', $result['description']);

        $log = TelegramDispatchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('failed', $log->status);
        $this->assertSame(400, $log->response_code);
        $this->assertSame('Bad Request: chat not found', $log->error_message);
        $this->assertNull($log->sent_at);
    }

    public function test_network_connection_timeout_exception_handling(): void
    {
        Http::fake([
            '*' => function () {
                throw new ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $service = new TelegramBotService('valid_token');
        $result = $service->sendMessage('12345', 'Timeout message');

        $this->assertFalse($result['ok']);
        $this->assertSame('failed', $result['status']);
        $this->assertSame(500, $result['error_code']);
        $this->assertStringContainsString('timed out', $result['description']);

        $log = TelegramDispatchLog::first();
        $this->assertNotNull($log);
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('timed out', $log->error_message);
    }

    public function test_html_and_markdown_parse_modes(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true, 'result' => []], 200),
        ]);

        $service = new TelegramBotService('valid_token');

        $service->sendMessage('111', '<b>Bold</b>', 'HTML');
        $service->sendMessage('222', '*Bold*', 'Markdown');

        Http::assertSent(function ($request) {
            return $request['chat_id'] === '111' && $request['parse_mode'] === 'HTML';
        });

        Http::assertSent(function ($request) {
            return $request['chat_id'] === '222' && $request['parse_mode'] === 'Markdown';
        });
    }

    public function test_escape_helpers(): void
    {
        $escapedHtml = TelegramBotService::escape('<b>Tom & Jerry "Special"</b>');
        $this->assertSame('&lt;b&gt;Tom &amp; Jerry &quot;Special&quot;&lt;/b&gt;', $escapedHtml);

        $escapedMd = TelegramBotService::escapeMarkdown('Hello *world* [link]!');
        $this->assertSame('Hello \\*world\\* \\[link\\]\\!', $escapedMd);
    }

    public function test_determine_chat_type(): void
    {
        $service = new TelegramBotService('token');

        $this->assertSame('group', $service->determineChatType('-100123456789'));
        $this->assertSame('group', $service->determineChatType(-100123456789));
        $this->assertSame('personal', $service->determineChatType('123456789'));
        $this->assertSame('personal', $service->determineChatType(123456789));
    }
}
