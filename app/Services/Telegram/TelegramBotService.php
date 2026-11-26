<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\Cluster;
use App\Models\TelegramDispatchLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService implements TelegramDispatcherInterface
{
    protected ?string $botToken;
    protected ?string $defaultChatId;
    protected int $timeout;

    public function __construct(
        ?string $botToken = null,
        ?string $defaultChatId = null,
        int $timeout = 10
    ) {
        $this->botToken = $botToken ?? (config('services.telegram.bot_token') ?: null);
        $this->defaultChatId = $defaultChatId ?? (config('services.telegram.default_chat_id') ?: null);
        $this->timeout = $timeout;
    }

    /**
     * Check if Telegram bot is configured with an active token.
     */
    public function isConfigured(): bool
    {
        return ! empty($this->botToken);
    }

    public function getBotToken(): ?string
    {
        return $this->botToken;
    }

    public function getDefaultChatId(): ?string
    {
        return $this->defaultChatId;
    }

    /**
     * Determine chat type (group or personal) based on chatId format.
     */
    public function determineChatType(string|int $chatId): string
    {
        $strId = trim((string) $chatId);
        if (str_starts_with($strId, '-')) {
            return 'group';
        }

        return 'personal';
    }

    /**
     * Escape HTML entities to prevent Telegram parse errors in HTML mode.
     */
    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Escape MarkdownV2 special characters.
     */
    public static function escapeMarkdown(string $text): string
    {
        return preg_replace('/([_*\[\]()~`>#+\-=|{}.!])/u', '\\\\$1', $text) ?? $text;
    }

    /**
     * Core message dispatcher implementing TelegramDispatcherInterface.
     *
     * @param string|int $chatId
     * @param string $messageHtml
     * @param string $parseMode Default 'HTML'
     * @param string|null $eventType E.g. 'OnItemDepleted', 'OnSettleUpTriggered'
     * @param int|null $recipientUserId
     * @param string|null $chatType 'group' or 'personal' (auto-detected if null)
     * @return array<string, mixed>
     */
    public function sendMessage(
        string|int $chatId,
        string $messageHtml,
        string $parseMode = 'HTML',
        ?string $eventType = null,
        ?int $recipientUserId = null,
        ?string $chatType = null
    ): array {
        $chatIdStr = trim((string) $chatId);

        if ($chatIdStr === '') {
            return [
                'ok' => false,
                'status' => 'skipped',
                'description' => 'Telegram chat ID is empty or not configured',
            ];
        }

        $resolvedChatType = $chatType ?? ($recipientUserId !== null ? 'personal' : $this->determineChatType($chatIdStr));

        // Graceful degradation when token is missing/empty
        if (! $this->isConfigured()) {
            TelegramDispatchLog::create([
                'chat_id' => $chatIdStr,
                'chat_type' => $resolvedChatType,
                'event_type' => $eventType,
                'recipient_user_id' => $recipientUserId,
                'message_preview' => mb_substr($messageHtml, 0, 250),
                'message' => $messageHtml,
                'status' => 'skipped',
                'error_message' => 'Telegram bot token is not configured',
                'sent_at' => null,
            ]);

            return [
                'ok' => false,
                'status' => 'skipped',
                'description' => 'Telegram bot token is not configured',
            ];
        }

        $url = "https://api.telegram.org/bot{$this->botToken}/sendMessage";
        $payload = [
            'chat_id' => $chatIdStr,
            'text' => $messageHtml,
            'parse_mode' => $parseMode,
        ];

        try {
            $response = Http::timeout($this->timeout)->post($url, $payload);

            if ($response->successful()) {
                $data = $response->json();

                TelegramDispatchLog::create([
                    'chat_id' => $chatIdStr,
                    'chat_type' => $resolvedChatType,
                    'event_type' => $eventType,
                    'recipient_user_id' => $recipientUserId,
                    'message_preview' => mb_substr($messageHtml, 0, 250),
                    'message' => $messageHtml,
                    'status' => 'sent',
                    'response_payload' => $response->body(),
                    'response_code' => $response->status(),
                    'response_body' => $response->body(),
                    'sent_at' => now(),
                ]);

                return array_merge(
                    ['ok' => true, 'status' => 'sent'],
                    is_array($data) ? $data : []
                );
            }

            $errorDesc = is_array($response->json()) && isset($response->json()['description'])
                ? (string) $response->json('description')
                : $response->body();

            TelegramDispatchLog::create([
                'chat_id' => $chatIdStr,
                'chat_type' => $resolvedChatType,
                'event_type' => $eventType,
                'recipient_user_id' => $recipientUserId,
                'message_preview' => mb_substr($messageHtml, 0, 250),
                'message' => $messageHtml,
                'status' => 'failed',
                'response_payload' => $response->body(),
                'response_code' => $response->status(),
                'response_body' => $response->body(),
                'error_message' => $errorDesc,
                'sent_at' => null,
            ]);

            return [
                'ok' => false,
                'status' => 'failed',
                'error_code' => $response->status(),
                'description' => $errorDesc,
            ];
        } catch (\Throwable $e) {
            Log::error('TelegramBotService dispatch error: '.$e->getMessage(), [
                'chat_id' => $chatIdStr,
                'event_type' => $eventType,
            ]);

            TelegramDispatchLog::create([
                'chat_id' => $chatIdStr,
                'chat_type' => $resolvedChatType,
                'event_type' => $eventType,
                'recipient_user_id' => $recipientUserId,
                'message_preview' => mb_substr($messageHtml, 0, 250),
                'message' => $messageHtml,
                'status' => 'failed',
                'response_code' => 0,
                'error_message' => $e->getMessage(),
                'sent_at' => null,
            ]);

            return [
                'ok' => false,
                'status' => 'failed',
                'error_code' => 500,
                'description' => $e->getMessage(),
            ];
        }
    }

    /**
     * Dispatch a personal message to a specific resident.
     */
    public function sendPersonalMessage(
        User|int|string $recipient,
        string $message,
        string $parseMode = 'HTML',
        ?string $eventType = null
    ): array {
        $chatId = null;
        $userId = null;

        if ($recipient instanceof User) {
            $chatId = $recipient->telegram_chat_id;
            $userId = $recipient->id;
        } elseif (is_int($recipient) || (is_string($recipient) && ctype_digit($recipient))) {
            $user = User::find($recipient);
            if ($user && ! empty($user->telegram_chat_id)) {
                $chatId = $user->telegram_chat_id;
                $userId = $user->id;
            } else {
                $chatId = (string) $recipient;
            }
        } else {
            $chatId = (string) $recipient;
        }

        if (empty($chatId)) {
            return [
                'ok' => false,
                'status' => 'skipped',
                'description' => 'Recipient has no telegram_chat_id configured',
            ];
        }

        return $this->sendMessage($chatId, $message, $parseMode, $eventType, $userId, 'personal');
    }

    /**
     * Dispatch a group message to a cluster chat or default chat.
     */
    public function sendGroupMessage(
        Cluster|int|string $group,
        string $message,
        string $parseMode = 'HTML',
        ?string $eventType = null
    ): array {
        $chatId = null;

        if ($group instanceof Cluster) {
            $chatId = $group->telegram_chat_id ?: $this->defaultChatId;
        } elseif (is_int($group) || (is_string($group) && ctype_digit($group))) {
            $cluster = Cluster::find($group);
            $chatId = $cluster?->telegram_chat_id ?: $this->defaultChatId;
        } else {
            $chatId = (string) $group ?: $this->defaultChatId;
        }

        if (empty($chatId)) {
            return [
                'ok' => false,
                'status' => 'skipped',
                'description' => 'Group has no telegram_chat_id configured',
            ];
        }

        return $this->sendMessage($chatId, $message, $parseMode, $eventType, null, 'group');
    }
}
