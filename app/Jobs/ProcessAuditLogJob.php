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

class ProcessAuditLogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $houseId,
        public string $actionType,
        public string $description,
        public array $metadata = []
    ) {}

    public function handle(): void
    {
        try {
            DB::table('activities')->insert([
                'id' => 'act_' . Str::uuid()->toString(),
                'house_id' => $this->houseId,
                'actor_id' => $this->metadata['actor_id'] ?? $this->metadata['user_id'] ?? 'system',
                'action' => $this->actionType,
                'entity_type' => $this->metadata['entity_type'] ?? null,
                'entity_id' => $this->metadata['entity_id'] ?? null,
                'metadata' => json_encode(array_merge($this->metadata, ['description' => $this->description])),
                'created_at' => now(),
            ]);

            Log::info("Audit log queued event processed: [{$this->actionType}] {$this->description}");
        } catch (\Throwable $e) {
            Log::error("Failed to process audit log: " . $e->getMessage());
        }
    }
}
