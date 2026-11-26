<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunalItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cluster_id',
        'name',
        'description',
        'default_cost',
        'default_price',
        'is_depleted',
        'status',
        'current_buyer_id',
        'last_depleted_at',
        'last_purchased_at',
    ];

    protected function casts(): array
    {
        return [
            'default_cost' => 'decimal:2',
            'default_price' => 'decimal:2',
            'is_depleted' => 'boolean',
            'last_depleted_at' => 'datetime',
            'last_purchased_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CommunalItem $item) {
            // Keep default_cost and default_price synchronized
            if ($item->default_price == 0 && $item->default_cost > 0) {
                $item->default_price = $item->default_cost;
            } elseif ($item->default_cost == 0 && $item->default_price > 0) {
                $item->default_cost = $item->default_price;
            }

            // Keep is_depleted and status synchronized
            if ($item->isDirty('is_depleted')) {
                $item->status = $item->is_depleted ? 'depleted' : 'available';
            } elseif ($item->isDirty('status')) {
                $item->is_depleted = ($item->status === 'depleted');
            }
        });
    }

    /**
     * Cluster this item belongs to.
     */
    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    /**
     * User assigned as the next buyer.
     */
    public function currentBuyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_buyer_id');
    }

    /**
     * Turn points history recorded for this item.
     */
    public function turnPointsHistories(): HasMany
    {
        return $this->hasMany(TurnPointsHistory::class);
    }

    /**
     * Expenses recorded for purchasing this item.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
