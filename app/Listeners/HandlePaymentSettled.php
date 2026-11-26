<?php
declare(strict_types=1);

namespace App\Listeners;

use App\Events\PaymentSettledEvent;
use App\Jobs\DispatchHouseNotificationJob;
use App\Jobs\ProcessAuditLogJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandlePaymentSettled implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(PaymentSettledEvent $event): void
    {
        $amountFormatted = 'Rp' . number_format($event->amount, 0, ',', '.');

        // 1. Process Audit Log asynchronously
        ProcessAuditLogJob::dispatch(
            $event->houseId,
            'payment_settled',
            "Pembayaran {$amountFormatted} dari {$event->payerName} ke {$event->recipientName} telah berhasil via {$event->method}.",
            ['settlement_id' => $event->settlementId, 'amount' => $event->amount, 'method' => $event->method]
        );

        // 2. Dispatch house notification asynchronously
        DispatchHouseNotificationJob::dispatch(
            $event->houseId,
            "Pembayaran Lunas 💸",
            "{$event->payerName} telah melunasi tagihan {$amountFormatted} kepada {$event->recipientName}.",
            'payment'
        );
    }
}
