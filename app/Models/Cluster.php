<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cluster extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'telegram_chat_id',
    ];

    /**
     * Users associated with this cluster.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cluster_user')
            ->withPivot('turn_points', 'last_purchased_at')
            ->withTimestamps();
    }

    /**
     * Communal items managed within this cluster.
     */
    public function communalItems(): HasMany
    {
        return $this->hasMany(CommunalItem::class);
    }

    /**
     * Expenses recorded in this cluster.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Settlements recorded in this cluster.
     */
    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    /**
     * Turn points history records for this cluster.
     */
    public function turnPointsHistories(): HasMany
    {
        return $this->hasMany(TurnPointsHistory::class);
    }
}
