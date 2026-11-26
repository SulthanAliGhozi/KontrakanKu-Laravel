<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramDispatchLog extends Model
{
    use HasFactory;

    protected $table = 'telegram_dispatch_logs';

    protected $fillable = [
        'chat_id',
        'chat_type',
        'event_type',
        'recipient_user_id',
        'message_preview',
        'message',
        'status',
        'response_payload',
        'response_code',
        'response_body',
        'error_message',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (TelegramDispatchLog $log) {
            // Keep message_preview and message in sync
            if ($log->message === null && $log->message_preview !== null) {
                $log->message = $log->message_preview;
            } elseif ($log->message_preview === null && $log->message !== null) {
                $log->message_preview = $log->message;
            }

            // Keep response_body and response_payload in sync
            if ($log->response_body === null && $log->response_payload !== null) {
                $log->response_body = $log->response_payload;
            } elseif ($log->response_payload === null && $log->response_body !== null) {
                $log->response_payload = $log->response_body;
            }
        });
    }

    /**
     * Recipient user if this log represents a personal direct dispatch.
     */
    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }
}
