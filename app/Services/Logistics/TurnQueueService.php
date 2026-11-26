<?php

declare(strict_types=1);

namespace App\Services\Logistics;

use App\Models\CommunalItem;
use App\Models\TurnPointsHistory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TurnQueueService
{
    /**
     * Determine which cluster resident is next in turn to purchase/replenish the communal item.
     *
     * Implements deterministic 4-tier tie-breaking:
     *  1. turn_points ASC (lowest accumulated points)
     *  2. last_purchased_at ASC NULLS FIRST (residents who never purchased come first, then oldest purchase)
     *  3. created_at ASC (earliest joined resident in the cluster)
     *  4. id ASC (deterministic final tie-breaker on user id)
     */
    public function getNextBuyer(int $communalItemId): ?User
    {
        $communalItem = CommunalItem::with('cluster')->find($communalItemId);

        if (! $communalItem || ! $communalItem->cluster) {
            return null;
        }

        return $communalItem->cluster->users()
            ->orderBy('cluster_user.turn_points', 'asc')
            ->orderByRaw('CASE WHEN cluster_user.last_purchased_at IS NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('cluster_user.last_purchased_at', 'asc')
            ->orderBy('cluster_user.created_at', 'asc')
            ->orderBy('users.id', 'asc')
            ->first();
    }

    /**
     * Get the full deterministic turn queue ranking for all members in the item's cluster.
     *
     * @return Collection<int, User>
     */
    public function getQueueRanking(int $communalItemId): Collection
    {
        $communalItem = CommunalItem::with('cluster')->find($communalItemId);

        if (! $communalItem || ! $communalItem->cluster) {
            return collect();
        }

        return $communalItem->cluster->users()
            ->orderBy('cluster_user.turn_points', 'asc')
            ->orderByRaw('CASE WHEN cluster_user.last_purchased_at IS NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('cluster_user.last_purchased_at', 'asc')
            ->orderBy('cluster_user.created_at', 'asc')
            ->orderBy('users.id', 'asc')
            ->get();
    }

    /**
     * Record a purchase of a communal item by a resident.
     *
     * - Increments cluster_user.turn_points for the buyer.
     * - Updates cluster_user.last_purchased_at = now().
     * - Marks communal_items.is_depleted = false, status = 'available'.
     * - Logs entry into turn_points_history.
     * - Shifts queue by updating communal_items.current_buyer_id to next buyer.
     */
    public function recordPurchase(
        int $communalItemId,
        int $buyerUserId,
        int|float $cost = 0,
        int $points = 1,
        ?string $notes = null
    ): TurnPointsHistory {
        return DB::transaction(function () use ($communalItemId, $buyerUserId, $cost, $points, $notes) {
            $communalItem = CommunalItem::findOrFail($communalItemId);
            $clusterId = $communalItem->cluster_id;

            // Ensure buyer exists
            $buyer = User::findOrFail($buyerUserId);

            $now = now();

            $pivot = DB::table('cluster_user')
                ->where('cluster_id', $clusterId)
                ->where('user_id', $buyerUserId)
                ->first();

            if (! $pivot) {
                DB::table('cluster_user')->insert([
                    'cluster_id' => $clusterId,
                    'user_id' => $buyerUserId,
                    'turn_points' => $points,
                    'last_purchased_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('cluster_user')
                    ->where('cluster_id', $clusterId)
                    ->where('user_id', $buyerUserId)
                    ->update([
                        'turn_points' => $pivot->turn_points + $points,
                        'last_purchased_at' => $now,
                        'updated_at' => $now,
                    ]);
            }

            // Mark item available
            $communalItem->is_depleted = false;
            $communalItem->status = 'available';
            $communalItem->last_purchased_at = $now;

            // Shift queue: calculate next buyer now that points/history are updated
            $nextBuyer = $this->getNextBuyer($communalItemId);
            $communalItem->current_buyer_id = $nextBuyer?->id;
            $communalItem->save();

            // Prepare history description
            if ($notes === null || trim($notes) === '') {
                $costStr = $cost > 0 ? ' (Biaya: Rp ' . number_format((float) $cost, 0, ',', '.') . ')' : '';
                $notes = sprintf('Pembelian %s%s', $communalItem->name, $costStr);
            }

            return TurnPointsHistory::create([
                'cluster_id' => $clusterId,
                'communal_item_id' => $communalItemId,
                'user_id' => $buyerUserId,
                'points_added' => $points,
                'points_change' => $points,
                'reason' => $notes,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Mark a communal item as depleted and assign the current_buyer_id to the next buyer in turn.
     */
    public function markDepleted(int $communalItemId): CommunalItem
    {
        $communalItem = CommunalItem::findOrFail($communalItemId);

        $nextBuyer = $this->getNextBuyer($communalItemId);

        $communalItem->is_depleted = true;
        $communalItem->status = 'depleted';
        $communalItem->current_buyer_id = $nextBuyer?->id;
        $communalItem->last_depleted_at = now();
        $communalItem->save();

        if (class_exists('App\\Events\\OnItemDepleted')) {
            event(new \App\Events\OnItemDepleted($communalItem));
        }

        return $communalItem;
    }
}
