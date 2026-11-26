<?php
declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentSettledEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $settlementId,
        public string $houseId,
        public string $payerName,
        public string $recipientName,
        public float $amount,
        public string $method = 'QRIS Dinamis'
    ) {}
}
