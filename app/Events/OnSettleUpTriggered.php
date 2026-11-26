<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Cluster;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OnSettleUpTriggered
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Cluster $cluster;
    public ?Collection $settlements;

    /**
     * @param Cluster|int $cluster
     * @param Collection<int, \App\Models\Settlement>|null $settlements
     */
    public function __construct(Cluster|int $cluster, ?Collection $settlements = null)
    {
        $this->cluster = is_int($cluster) ? Cluster::findOrFail($cluster) : $cluster;
        $this->settlements = $settlements;
    }
}
