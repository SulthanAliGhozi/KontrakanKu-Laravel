<?php

namespace App\Services\Financial;

use App\Models\Cluster;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Settlement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NetBalanceService
{
    /**
     * Calculates split shares with fair integer remainder distribution (T mod k)
     * to prevent rupiah leakage. Preserves zero-sum balance invariant: sum(net[u]) == 0.
     *
     * @param int $totalAmount Total expense amount in IDR
     * @param array<int, int> $participantUserIds List of user IDs sharing this expense
     * @param int $payerUserId User ID who paid the bill
     * @return array<int, int> Map of [userId => splitAmount]
     *
     * @throws InvalidArgumentException
     */
    public function calculateSplits(int $totalAmount, array $participantUserIds, int $payerUserId): array
    {
        if ($totalAmount < 0) {
            throw new InvalidArgumentException('Total amount cannot be negative.');
        }

        if (empty($participantUserIds)) {
            throw new InvalidArgumentException('Participant list cannot be empty.');
        }

        // Deduplicate and sort deterministically by user ID
        $participants = array_values(array_unique(array_map('intval', $participantUserIds)));
        sort($participants);

        $k = count($participants);
        $baseShare = intdiv($totalAmount, $k);
        $remainder = $totalAmount % $k;

        $splits = [];
        foreach ($participants as $index => $userId) {
            // Allocate remainder 1 Rupiah each to the first R participants
            $extra = ($index < $remainder) ? 1 : 0;
            $splits[$userId] = $baseShare + $extra;
        }

        return $splits;
    }

    /**
     * Computes the net balance delta for each participant given an expense.
     * Payer is credited +T, and each participant is debited -share.
     * The sum of all deltas is guaranteed to be exactly 0.
     *
     * @param int $totalAmount
     * @param array<int, int> $participantUserIds
     * @param int $payerUserId
     * @return array<int, int> Map of [userId => netDelta]
     */
    public function calculateSplitDeltas(int $totalAmount, array $participantUserIds, int $payerUserId): array
    {
        $splits = $this->calculateSplits($totalAmount, $participantUserIds, $payerUserId);
        $deltas = [];

        // Payer is credited with the total disbursed amount
        $deltas[$payerUserId] = $totalAmount;

        // Each participant is debited by their split share
        foreach ($splits as $userId => $share) {
            $deltas[$userId] = ($deltas[$userId] ?? 0) - $share;
        }

        return $deltas;
    }

    /**
     * Computes 1D net balance vector for all users in a cluster: [userId => netAmount].
     * Positive value means user is a net Creditor (is owed money).
     * Negative value means user is a net Debtor (owes money).
     * Zero value means user is settled.
     *
     * @param int $clusterId
     * @return array<int, int|float> Map of [userId => netAmount]
     */
    public function calculateNetBalances(int $clusterId): array
    {
        $balances = [];

        // 1. Initialize balances for all registered cluster members
        $cluster = Cluster::with('users')->find($clusterId);
        if ($cluster) {
            foreach ($cluster->users as $user) {
                $balances[$user->id] = 0.0;
            }
        }

        // 2. Fetch all active expenses for this cluster with splits
        $expenses = Expense::where('cluster_id', $clusterId)
            ->where('status', '!=', 'cancelled')
            ->with('splits')
            ->get();

        foreach ($expenses as $expense) {
            $payerId = (int) ($expense->payer_user_id ?? $expense->payer_id);
            if (!isset($balances[$payerId])) {
                $balances[$payerId] = 0.0;
            }

            if ($expense->splits->isNotEmpty()) {
                foreach ($expense->splits as $split) {
                    if ($split->is_settled) {
                        continue;
                    }
                    $splitUserId = (int) $split->user_id;
                    if (!isset($balances[$splitUserId])) {
                        $balances[$splitUserId] = 0.0;
                    }

                    $splitAmount = (float) $split->amount;
                    $balances[$payerId] += $splitAmount;
                    $balances[$splitUserId] -= $splitAmount;
                }
            } else {
                $balances[$payerId] += (float) $expense->total_amount;
            }
        }

        // 3. Adjust for completed/settled settlements in this cluster
        $completedSettlements = Settlement::where('cluster_id', $clusterId)
            ->whereIn('status', ['completed', 'settled'])
            ->get();

        foreach ($completedSettlements as $settlement) {
            $fromId = (int) ($settlement->from_user_id ?? $settlement->debtor_id);
            $toId = (int) ($settlement->to_user_id ?? $settlement->creditor_id);
            $amount = (float) $settlement->amount;

            if (!isset($balances[$fromId])) {
                $balances[$fromId] = 0.0;
            }
            if (!isset($balances[$toId])) {
                $balances[$toId] = 0.0;
            }

            // Debtor paid money -> debt reduced (balance increases)
            $balances[$fromId] += $amount;
            // Creditor received money -> credit reduced (balance decreases)
            $balances[$toId] -= $amount;
        }

        // 4. Format balances: clean float inaccuracies, convert integers cleanly
        $cleanBalances = [];
        foreach ($balances as $userId => $balance) {
            $rounded = round($balance, 2);
            if (abs($rounded) < 0.001) {
                $cleanBalances[$userId] = 0;
            } elseif (floor($rounded) == $rounded) {
                $cleanBalances[$userId] = (int) $rounded;
            } else {
                $cleanBalances[$userId] = $rounded;
            }
        }

        return $cleanBalances;
    }

    /**
     * Helper to compute net balance vector from arbitrary pairwise debts.
     * Each debt item should have keys: ['from' => $u1, 'to' => $u2, 'amount' => $amt]
     * or ['from_user_id' => $u1, 'to_user_id' => $u2, 'amount' => $amt].
     *
     * @param array<int, array<string, mixed>> $debts
     * @return array<int|string, int|float> Map of [userId => netAmount]
     */
    public function calculateNetBalancesFromDebts(array $debts): array
    {
        $balances = [];

        foreach ($debts as $debt) {
            $from = $debt['from'] ?? $debt['from_user_id'] ?? $debt['debtor_id'];
            $to = $debt['to'] ?? $debt['to_user_id'] ?? $debt['creditor_id'];
            $amount = (float) $debt['amount'];

            if (!isset($balances[$from])) {
                $balances[$from] = 0.0;
            }
            if (!isset($balances[$to])) {
                $balances[$to] = 0.0;
            }

            // $from owes $to -> $from is debited, $to is credited
            $balances[$from] -= $amount;
            $balances[$to] += $amount;
        }

        $cleanBalances = [];
        foreach ($balances as $userId => $balance) {
            $rounded = round($balance, 2);
            if (abs($rounded) < 0.001) {
                $cleanBalances[$userId] = 0;
            } elseif (floor($rounded) == $rounded) {
                $cleanBalances[$userId] = (int) $rounded;
            } else {
                $cleanBalances[$userId] = $rounded;
            }
        }

        return $cleanBalances;
    }

    /**
     * Creates Expense and associated ExpenseSplit records inside a database transaction.
     *
     * @param int $clusterId
     * @param int $payerUserId
     * @param int $totalAmount
     * @param string $description
     * @param array<int, int> $participantUserIds
     * @param int|null $communalItemId
     * @param string $category
     * @param string|null $notes
     * @return Expense
     *
     * @throws InvalidArgumentException
     */
    public function recordExpense(
        int $clusterId,
        int $payerUserId,
        int $totalAmount,
        string $description,
        array $participantUserIds,
        ?int $communalItemId = null,
        string $category = 'general',
        ?string $notes = null
    ): Expense {
        return DB::transaction(function () use (
            $clusterId,
            $payerUserId,
            $totalAmount,
            $description,
            $participantUserIds,
            $communalItemId,
            $category,
            $notes
        ) {
            $splits = $this->calculateSplits($totalAmount, $participantUserIds, $payerUserId);

            $expense = Expense::create([
                'cluster_id' => $clusterId,
                'payer_user_id' => $payerUserId,
                'payer_id' => $payerUserId,
                'communal_item_id' => $communalItemId,
                'total_amount' => $totalAmount,
                'amount' => $totalAmount,
                'description' => $description,
                'title' => $description,
                'expense_date' => now()->toDateString(),
                'category' => $category,
                'status' => 'active',
                'notes' => $notes,
            ]);

            foreach ($splits as $userId => $splitAmount) {
                ExpenseSplit::create([
                    'expense_id' => $expense->id,
                    'user_id' => $userId,
                    'amount' => $splitAmount,
                    'is_settled' => false,
                ]);
            }

            return $expense->load(['splits', 'payer', 'cluster', 'communalItem']);
        });
    }
}
