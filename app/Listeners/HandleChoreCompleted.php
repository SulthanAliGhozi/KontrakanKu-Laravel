<?php
declare(strict_types=1);

namespace App\Listeners;

use App\Events\ChoreCompletedEvent;
use App\Jobs\DispatchHouseNotificationJob;
use App\Jobs\ProcessAuditLogJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleChoreCompleted implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(ChoreCompletedEvent $event): void
    {
        // 1. Process Audit Log asynchronously
        ProcessAuditLogJob::dispatch(
            $event->houseId,
            'chore_completed',
            "Tugas piket '{$event->choreTitle}' telah diselesaikan oleh {$event->assigneeName}.",
            ['chore_id' => $event->choreId, 'points' => $event->pointsAwarded]
        );

        // 2. Dispatch house notification asynchronously
        DispatchHouseNotificationJob::dispatch(
            $event->houseId,
            "Piket Selesai ✨",
            "{$event->assigneeName} telah menyelesaikan piket '{$event->choreTitle}'. Terima kasih!",
            'chore'
        );
    }
}
