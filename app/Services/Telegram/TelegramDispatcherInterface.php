<?php

declare(strict_types=1);

namespace App\Services\Telegram;

interface TelegramDispatcherInterface
{
    /**
     * Send a message to a Telegram chat.
     *
     * @param string|int $chatId
     * @param string $messageHtml
     * @return array<string, mixed>
     */
    public function sendMessage(string|int $chatId, string $messageHtml): array;
}
