<?php
declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DispatchHouseNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $houseId,
        public string $title,
        public string $message,
        public string $type = 'info',
        public ?string $targetUserId = null,
        public ?string $actionUrl = null
    ) {}

    public function handle(): void
    {
        try {
            // If targetUserId is set, notify that specific user, else all members of the house
            $users = $this->targetUserId 
                ? DB::table('users')->where('id', $this->targetUserId)->get()
                : DB::table('users')->where('house_id', $this->houseId)->get();

            foreach ($users as $user) {
                DB::table('notifications')->insert([
                    'id' => 'notif_' . Str::uuid()->toString(),
                    'house_id' => $this->houseId,
                    'user_id' => (string) $user->id,
                    'title' => $this->title,
                    'message' => $this->message,
                    'type' => $this->type,
                    'action_url' => $this->actionUrl,
                    'is_read' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Also broadcast to real-time events table
            DB::table('realtime_events')->insert([
                'house_id' => $this->houseId,
                'event_type' => $this->type,
                'payload' => json_encode([
                    'title' => $this->title,
                    'message' => $this->message,
                    'timestamp' => now()->toIso8601String(),
                ]),
                'created_by' => 'system',
                'created_at' => now(),
            ]);

            Log::info("House notification dispatched via event-driven queue: {$this->title}");
        } catch (\Throwable $e) {
            Log::error("Failed to dispatch house notification: " . $e->getMessage());
        }
    }
}
