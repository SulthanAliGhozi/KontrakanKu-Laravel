<?php

namespace App\Services\Financial;

use App\Models\Settlement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DebtSimplifier
{
    public function __construct(
        protected ?NetBalanceService $netBalanceService = null
    ) {
        $this->netBalanceService = $netBalanceService ?? app(NetBalanceService::class);
    }

    /**
     * Linear net settlement algorithm using greedy bipartite balance matching.
     * Iteratively pairs the largest debtor with the largest creditor:
     * transfer = min(|debtor|, creditor).
     *
     * Eliminates all circular debts (e.g. A->B, B->C, C->A resolves to 0 transactions).
     * Guarantees at most N - 1 transactions for N non-zero balance nodes.
     *
     * @param array<int|string, int|float> $netBalances Map of [userId => netAmount]
     * @return array<int, array{from_user_id: int|string, to_user_id: int|string, amount: int|float}>
     */
    public function simplifyDebts(array $netBalances): array
    {
        $debtors = [];
        $creditors = [];

        foreach ($netBalances as $userId => $balance) {
            $val = (float) $balance;
            // Ignore near-zero settled balances
            if ($val < -0.001) {
                $debtors[] = [
                    'user_id' => $userId,
                    'amount' => abs($val),
                ];
            } elseif ($val > 0.001) {
                $creditors[] = [
                    'user_id' => $userId,
                    'amount' => $val,
                ];
            }
        }

        // If either party is empty, no transfers can/need to occur
        if (empty($debtors) || empty($creditors)) {
            return [];
        }

        $transfers = [];

        // Greedy bipartite matching: pair largest debtor with largest creditor
        while (!empty($debtors) && !empty($creditors)) {
            // Sort debtors descending by amount; tie-break deterministically by user_id ASC
            usort($debtors, function ($a, $b) {
                if (abs($a['amount'] - $b['amount']) > 0.0001) {
                    return $b['amount'] <=> $a['amount'];
                }
                return strcmp((string) $a['user_id'], (string) $b['user_id']);
            });

            // Sort creditors descending by amount; tie-break deterministically by user_id ASC
            usort($creditors, function ($a, $b) {
                if (abs($a['amount'] - $b['amount']) > 0.0001) {
                    return $b['amount'] <=> $a['amount'];
                }
                return strcmp((string) $a['user_id'], (string) $b['user_id']);
            });

            $debtor = &$debtors[0];
            $creditor = &$creditors[0];

            $transferAmount = min($debtor['amount'], $creditor['amount']);

            if ($transferAmount > 0.001) {
                $roundedAmount = round($transferAmount, 2);
                $cleanAmount = (floor($roundedAmount) == $roundedAmount) ? (int) $roundedAmount : $roundedAmount;

                $fromId = is_numeric($debtor['user_id']) ? (int) $debtor['user_id'] : $debtor['user_id'];
                $toId = is_numeric($creditor['user_id']) ? (int) $creditor['user_id'] : $creditor['user_id'];

                $transfers[] = [
                    'from_user_id' => $fromId,
                    'to_user_id' => $toId,
                    'amount' => $cleanAmount,
                ];
            }

            $debtor['amount'] -= $transferAmount;
            $creditor['amount'] -= $transferAmount;

            if ($debtor['amount'] < 0.001) {
                array_shift($debtors);
            }

            if ($creditor['amount'] < 0.001) {
                array_shift($creditors);
            }
        }

        return $transfers;
    }

    /**
     * Executes simplifyDebts() on cluster's net balances, writes/updates settlements
     * records with status 'pending' inside a DB transaction.
     *
     * @param int $clusterId
     * @return Collection<int, Settlement>
     */
    public function generateSettlements(int $clusterId): Collection
    {
        return DB::transaction(function () use ($clusterId) {
            $netBalances = $this->netBalanceService->calculateNetBalances($clusterId);
            $transfers = $this->simplifyDebts($netBalances);

            // Remove previous pending settlements for this cluster to avoid duplicates
            Settlement::where('cluster_id', $clusterId)
                ->where('status', 'pending')
                ->delete();

            $created = new Collection();

            foreach ($transfers as $transfer) {
                $fromId = (int) $transfer['from_user_id'];
                $toId = (int) $transfer['to_user_id'];

                $settlement = Settlement::create([
                    'cluster_id' => $clusterId,
                    'from_user_id' => $fromId,
                    'debtor_id' => $fromId,
                    'to_user_id' => $toId,
                    'creditor_id' => $toId,
                    'amount' => $transfer['amount'],
                    'status' => 'pending',
                ]);

                $created->push($settlement);
            }

            return $created;
        });
    }

    /**
     * Helper to simplify arbitrary pairwise debts directly.
     *
     * @param array<int, array<string, mixed>> $debts
     * @return array<int, array{from_user_id: int|string, to_user_id: int|string, amount: int|float}>
     */
    public function simplifyPairwiseDebts(array $debts): array
    {
        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);
        return $this->simplifyDebts($netBalances);
    }
}
