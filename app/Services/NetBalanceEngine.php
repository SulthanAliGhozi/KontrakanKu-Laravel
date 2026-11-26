<?php
declare(strict_types=1);

namespace App\Services;

/**
 * NetBalanceEngine
 * Computes net balances among house members across split bills and settlements,
 * and generates an optimal debt settlement plan using a greedy matching algorithm
 * to minimize the total number of transactions needed.
 */
class NetBalanceEngine
{
    /**
     * Calculate net balance positions for all members.
     *
     * A positive netAmount means the member is owed money (creditor).
     * A negative netAmount means the member owes money to others (debtor).
     * Zero means completely settled.
     *
     * @param array<string|array<string, mixed>> $memberIds List of member IDs or member records
     * @param array<array<string, mixed>> $splitBills List of split bills (or expenses)
     * @param array<array<string, mixed>> $settlements List of settlement records
     * @return array<int, array{memberId: string, netAmount: int}>
     */
    public static function calculateNetBalances(
        array $memberIds,
        array $splitBills,
        array $settlements = []
    ): array {
        // Normalize member IDs
        $normalizedIds = [];
        foreach ($memberIds as $m) {
            if (is_string($m)) {
                $normalizedIds[] = $m;
            } elseif (is_array($m)) {
                $id = $m['uid'] ?? $m['id'] ?? $m['userId'] ?? null;
                if ($id !== null) {
                    $normalizedIds[] = (string)$id;
                }
            }
        }
        $normalizedIds = array_values(array_unique($normalizedIds));

        $balanceMap = [];
        foreach ($normalizedIds as $id) {
            $balanceMap[$id] = 0;
        }

        // 1. Process Split Bills / Expenses
        foreach ($splitBills as $bill) {
            $status = strtoupper((string)($bill['status'] ?? 'OPEN'));
            if ($status === 'SETTLED') {
                continue;
            }

            $payerId = (string)($bill['payer_id'] ?? $bill['payerId'] ?? '');
            $participants = $bill['participants'] ?? [];
            if (is_string($participants)) {
                $participants = json_decode($participants, true) ?: [];
            }

            foreach ($participants as $p) {
                $participantId = (string)($p['member_id'] ?? $p['memberId'] ?? $p['userId'] ?? '');
                if ($participantId === '' || $participantId === $payerId) {
                    continue; // Payer owes nothing to himself
                }

                $isPaid = (bool)($p['is_paid'] ?? $p['isPaid'] ?? false);
                if ($isPaid) {
                    continue; // Already paid directly
                }

                $amount = (int)round((float)($p['amount'] ?? 0));
                if ($amount <= 0) {
                    continue;
                }

                if (!isset($balanceMap[$payerId])) {
                    $balanceMap[$payerId] = 0;
                }
                if (!isset($balanceMap[$participantId])) {
                    $balanceMap[$participantId] = 0;
                }

                // Payer is owed money (+), participant owes money (-)
                $balanceMap[$payerId] += $amount;
                $balanceMap[$participantId] -= $amount;
            }
        }

        // 2. Process Settlements (only CONFIRMED transfers)
        foreach ($settlements as $s) {
            $status = strtoupper((string)($s['status'] ?? 'PENDING'));
            if ($status === 'CONFIRMED') {
                $debtorId = (string)($s['debtor_id'] ?? $s['debtorId'] ?? '');
                $creditorId = (string)($s['creditor_id'] ?? $s['creditorId'] ?? '');
                $amount = (int)round((float)($s['amount'] ?? 0));

                if ($amount <= 0 || $debtorId === '' || $creditorId === '') {
                    continue;
                }

                if (!isset($balanceMap[$debtorId])) {
                    $balanceMap[$debtorId] = 0;
                }
                if (!isset($balanceMap[$creditorId])) {
                    $balanceMap[$creditorId] = 0;
                }

                // Debtor paid creditor: debtor's debt is cleared (+), creditor's credit is fulfilled (-)
                $balanceMap[$debtorId] += $amount;
                $balanceMap[$creditorId] -= $amount;
            }
        }

        $result = [];
        foreach ($normalizedIds as $id) {
            $result[] = [
                'memberId' => $id,
                'netAmount' => $balanceMap[$id] ?? 0,
            ];
        }

        return $result;
    }

    /**
     * Generate an optimal debt settlement plan using Greedy Matching.
     *
     * Greedily matches the largest debtor with the largest creditor
     * to eliminate debts in the minimum possible number of direct transfers.
     *
     * @param array<array{memberId: string, netAmount: int|float}> $netPositions
     * @return array<int, array{debtorId: string, creditorId: string, amount: int}>
     */
    public static function generateSettlementPlan(array $netPositions): array
    {
        $debtors = [];
        $creditors = [];

        foreach ($netPositions as $pos) {
            $net = (int)round((float)($pos['netAmount'] ?? 0));
            $memberId = (string)($pos['memberId'] ?? '');

            if ($memberId === '') {
                continue;
            }

            if ($net < 0) {
                $debtors[] = [
                    'memberId' => $memberId,
                    'remaining' => abs($net),
                ];
            } elseif ($net > 0) {
                $creditors[] = [
                    'memberId' => $memberId,
                    'remaining' => $net,
                ];
            }
        }

        // Sort descending by remaining balance
        usort($debtors, fn (array $a, array $b): int => $b['remaining'] <=> $a['remaining']);
        usort($creditors, fn (array $a, array $b): int => $b['remaining'] <=> $a['remaining']);

        $plan = [];
        $dIdx = 0;
        $cIdx = 0;
        $dCount = count($debtors);
        $cCount = count($creditors);

        while ($dIdx < $dCount && $cIdx < $cCount) {
            $debtor = &$debtors[$dIdx];
            $creditor = &$creditors[$cIdx];

            $settleAmount = min($debtor['remaining'], $creditor['remaining']);

            if ($settleAmount > 0) {
                $plan[] = [
                    'debtorId' => $debtor['memberId'],
                    'creditorId' => $creditor['memberId'],
                    'amount' => $settleAmount,
                ];

                $debtor['remaining'] -= $settleAmount;
                $creditor['remaining'] -= $settleAmount;
            }

            if ($debtor['remaining'] <= 0) {
                $dIdx++;
            }
            if ($creditor['remaining'] <= 0) {
                $cIdx++;
            }
        }

        return $plan;
    }
}
