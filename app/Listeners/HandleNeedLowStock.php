<?php
declare(strict_types=1);

namespace App\Listeners;

use App\Events\NeedLowStockEvent;
use App\Jobs\DispatchHouseNotificationJob;
use App\Jobs\ProcessAuditLogJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleNeedLowStock implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(NeedLowStockEvent $event): void
    {
        $duties = !empty($event->dutyMemberNames) ? implode(', ', $event->dutyMemberNames) : 'Semua Penghuni';

        // 1. Process Audit Log asynchronously
        ProcessAuditLogJob::dispatch(
            $event->houseId,
            'need_low_stock',
            "Stok '{$event->itemName}' berstatus {$event->status}. Giliran beli: {$duties}.",
            ['need_id' => $event->needId, 'status' => $event->status]
        );

        // 2. Dispatch house notification asynchronously
        DispatchHouseNotificationJob::dispatch(
            $event->houseId,
            "Perhatian Stok Menipis ⚠️",
            "Stok '{$event->itemName}' hampir habis ({$event->status})! Giliran beli berikutnya: {$duties}.",
            'warning'
        );
    }
}
