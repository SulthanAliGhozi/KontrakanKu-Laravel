<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TurnPointsHistory extends Model
{
    use HasFactory;

    protected $table = 'turn_points_history';

    protected $fillable = [
        'cluster_id',
        'communal_item_id',
        'user_id',
        'points_added',
        'points_change',
        'notes',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'points_added' => 'integer',
            'points_change' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (TurnPointsHistory $history) {
            if ($history->points_change === 0 && $history->points_added !== 0) {
                $history->points_change = $history->points_added;
            } elseif ($history->points_added === 0 && $history->points_change !== 0) {
                $history->points_added = $history->points_change;
            }

            if ($history->reason === null && $history->notes !== null) {
                $history->reason = $history->notes;
            } elseif ($history->notes === null && $history->reason !== null) {
                $history->notes = $history->reason;
            }
        });
    }

    /**
     * Cluster context.
     */
    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    /**
     * Associated communal item if any.
     */
    public function communalItem(): BelongsTo
    {
        return $this->belongsTo(CommunalItem::class);
    }

    /**
     * Housemate who earned/changed turn points.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
