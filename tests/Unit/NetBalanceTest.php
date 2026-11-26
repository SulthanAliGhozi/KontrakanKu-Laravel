<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Financial\DebtSimplifier;
use App\Services\Financial\NetBalanceService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class NetBalanceTest extends TestCase
{
    protected NetBalanceService $netBalanceService;

    protected DebtSimplifier $debtSimplifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->netBalanceService = new NetBalanceService();
        $this->debtSimplifier = new DebtSimplifier($this->netBalanceService);
    }

    /**
     * MANDATORY ACCEPTANCE CRITERIA:
     * Prove circular debt (A -> B -> C -> A, e.g. A owes B 50k, B owes C 50k, C owes A 50k)
     * simplifies to exactly 0 transactions.
     */
    public function test_circular_debt_three_users_simplifies_to_exactly_zero_transactions(): void
    {
        // 3-node cycle: A owes B 50k, B owes C 50k, C owes A 50k
        $debts = [
            ['from' => 1, 'to' => 2, 'amount' => 50000],
            ['from' => 2, 'to' => 3, 'amount' => 50000],
            ['from' => 3, 'to' => 1, 'amount' => 50000],
        ];

        // 1. Calculate 1D net balance vector
        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);

        // Every user's debits equal their credits -> net balance is exactly 0
        $this->assertSame(0, $netBalances[1]);
        $this->assertSame(0, $netBalances[2]);
        $this->assertSame(0, $netBalances[3]);
        $this->assertSame(0, array_sum($netBalances));

        // 2. Run greedy debt simplification
        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);

        // MANDATORY: Exactly 0 transactions are needed to settle the circular debt
        $this->assertIsArray($transfers);
        $this->assertCount(0, $transfers);
        $this->assertEmpty($transfers);

        // Also test directly via simplifyPairwiseDebts
        $directTransfers = $this->debtSimplifier->simplifyPairwiseDebts($debts);
        $this->assertCount(0, $directTransfers);
    }

    /**
     * MANDATORY ACCEPTANCE CRITERIA:
     * Prove 4-way symmetric circular debt (A -> B -> C -> D -> A) also simplifies to 0 transactions.
     */
    public function test_circular_debt_four_users_simplifies_to_zero_transactions(): void
    {
        $debts = [
            ['from' => 'A', 'to' => 'B', 'amount' => 25000],
            ['from' => 'B', 'to' => 'C', 'amount' => 25000],
            ['from' => 'C', 'to' => 'D', 'amount' => 25000],
            ['from' => 'D', 'to' => 'A', 'amount' => 25000],
        ];

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);

        $this->assertSame(0, $netBalances['A']);
        $this->assertSame(0, $netBalances['B']);
        $this->assertSame(0, $netBalances['C']);
        $this->assertSame(0, $netBalances['D']);

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);
        $this->assertCount(0, $transfers);
    }

    /**
     * MANDATORY ACCEPTANCE CRITERIA:
     * Prove asymmetric circular debt (A -> B 100k, B -> C 70k, C -> A 40k)
     * simplifies to minimal linear transfers (e.g. 2 transfers instead of 3,
     * reducing total money moved from 210k to 60k).
     */
    public function test_asymmetric_circular_debt_simplifies_to_minimal_linear_transfers(): void
    {
        // A owes B 100,000; B owes C 70,000; C owes A 40,000
        $debts = [
            ['from' => 'A', 'to' => 'B', 'amount' => 100000],
            ['from' => 'B', 'to' => 'C', 'amount' => 70000],
            ['from' => 'C', 'to' => 'A', 'amount' => 40000],
        ];

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);

        // Net balance calculations:
        // A: -100,000 (owes B) + 40,000 (owed by C) = -60,000 (Debtor)
        // B: +100,000 (owed by A) - 70,000 (owes C) = +30,000 (Creditor)
        // C: +70,000 (owed by B) - 40,000 (owes A) = +30,000 (Creditor)
        $this->assertEquals(-60000, $netBalances['A']);
        $this->assertEquals(30000, $netBalances['B']);
        $this->assertEquals(30000, $netBalances['C']);
        $this->assertEquals(0, array_sum($netBalances));

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);

        // Original graph: 3 transfers, Rp 210,000 moved.
        // Simplified: Exactly 2 transfers (N - 1 where N = 3), Rp 60,000 moved.
        $this->assertCount(2, $transfers);

        $totalCashMoved = array_sum(array_column($transfers, 'amount'));
        $this->assertEquals(60000, $totalCashMoved);

        // Verify each party's net position is strictly preserved
        $netTransfer = ['A' => 0, 'B' => 0, 'C' => 0];
        foreach ($transfers as $t) {
            $netTransfer[$t['from_user_id']] -= $t['amount'];
            $netTransfer[$t['to_user_id']] += $t['amount'];
        }

        $this->assertEquals($netBalances['A'], $netTransfer['A']);
        $this->assertEquals($netBalances['B'], $netTransfer['B']);
        $this->assertEquals($netBalances['C'], $netTransfer['C']);
    }

    /**
     * MANDATORY ACCEPTANCE CRITERIA:
     * Prove fair remainder distribution allocates 100,000 IDR across 3 participants
     * as 33,334 + 33,333 + 33,333 = 100,000 IDR with 0 loss.
     */
    public function test_fair_remainder_distribution_100k_across_3_participants_zero_loss(): void
    {
        $totalAmount = 100000;
        $participants = [1, 2, 3];
        $payer = 1;

        $splits = $this->netBalanceService->calculateSplits($totalAmount, $participants, $payer);

        // 100,000 mod 3 = 1. Base share = 33,333.
        // Participant 1 gets 33,334; Participants 2 and 3 get 33,333.
        $this->assertSame(33334, $splits[1]);
        $this->assertSame(33333, $splits[2]);
        $this->assertSame(33333, $splits[3]);

        // Zero rupiah loss: sum must equal totalAmount exactly
        $this->assertSame($totalAmount, array_sum($splits));

        // Invariant: sum of net deltas across all users is identically zero
        $deltas = $this->netBalanceService->calculateSplitDeltas($totalAmount, $participants, $payer);
        $this->assertEquals(0, array_sum($deltas));
        $this->assertEquals(66666, $deltas[1]); // Payer paid 100,000 and owes 33,334 -> net +66,666
        $this->assertEquals(-33333, $deltas[2]);
        $this->assertEquals(-33333, $deltas[3]);
    }

    /**
     * Test fair remainder distribution across various arbitrary participant counts.
     */
    public function test_fair_remainder_distribution_arbitrary_counts(): void
    {
        // 100,000 across 7 people: 100000 = 7 * 14285 + 5
        $splits7 = $this->netBalanceService->calculateSplits(100000, [10, 20, 30, 40, 50, 60, 70], 10);
        $this->assertSame(100000, array_sum($splits7));
        $this->assertSame(14286, $splits7[10]);
        $this->assertSame(14286, $splits7[50]);
        $this->assertSame(14285, $splits7[60]);
        $this->assertSame(14285, $splits7[70]);

        // 100,000 across 6 people: 100000 = 6 * 16666 + 4
        $splits6 = $this->netBalanceService->calculateSplits(100000, [1, 2, 3, 4, 5, 6], 1);
        $this->assertSame(100000, array_sum($splits6));
        $this->assertSame(16667, $splits6[1]);
        $this->assertSame(16667, $splits6[4]);
        $this->assertSame(16666, $splits6[5]);
        $this->assertSame(16666, $splits6[6]);
    }

    /**
     * MANDATORY ACCEPTANCE CRITERIA:
     * Prove 5-node complex multi-cycle debt resolution produces at most N - 1 transfers (<= 4).
     */
    public function test_5_node_complex_multi_cycle_debt_resolution(): void
    {
        // Complex network with multiple overlapping cycles
        $debts = [
            ['from' => 1, 'to' => 2, 'amount' => 50000],
            ['from' => 2, 'to' => 3, 'amount' => 40000],
            ['from' => 3, 'to' => 4, 'amount' => 30000],
            ['from' => 4, 'to' => 5, 'amount' => 20000],
            ['from' => 5, 'to' => 1, 'amount' => 60000],
            ['from' => 2, 'to' => 4, 'amount' => 15000],
            ['from' => 3, 'to' => 1, 'amount' => 25000],
            ['from' => 5, 'to' => 2, 'amount' => 10000],
        ];

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);
        $this->assertEquals(0, array_sum($netBalances));

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);

        // Must produce at most N - 1 = 4 transfers
        $nonZeroNodes = count(array_filter($netBalances, fn ($b) => abs($b) > 0.001));
        $this->assertLessThanOrEqual($nonZeroNodes - 1, count($transfers));
        $this->assertLessThanOrEqual(4, count($transfers));

        // Conservation of net balances:
        $netTransfer = array_fill_keys(array_keys($netBalances), 0);
        foreach ($transfers as $t) {
            $netTransfer[$t['from_user_id']] -= $t['amount'];
            $netTransfer[$t['to_user_id']] += $t['amount'];
        }

        foreach ($netBalances as $userId => $initialBalance) {
            $this->assertEquals($initialBalance, $netTransfer[$userId], "User {$userId} balance mismatch");
        }
    }

    /**
     * MANDATORY ACCEPTANCE CRITERIA:
     * Prove 10-node complex multi-cycle debt resolution produces at most N - 1 transfers (<= 9).
     */
    public function test_10_node_complex_multi_cycle_debt_resolution(): void
    {
        // Dense 10-node cross-debt network with multiple intertwined cycles
        $debts = [
            ['from' => 1, 'to' => 2, 'amount' => 100000],
            ['from' => 2, 'to' => 3, 'amount' => 80000],
            ['from' => 3, 'to' => 4, 'amount' => 60000],
            ['from' => 4, 'to' => 5, 'amount' => 40000],
            ['from' => 5, 'to' => 6, 'amount' => 50000],
            ['from' => 6, 'to' => 7, 'amount' => 70000],
            ['from' => 7, 'to' => 8, 'amount' => 90000],
            ['from' => 8, 'to' => 9, 'amount' => 30000],
            ['from' => 9, 'to' => 10, 'amount' => 45000],
            ['from' => 10, 'to' => 1, 'amount' => 110000],
            // Cross-cycle connections:
            ['from' => 3, 'to' => 8, 'amount' => 25000],
            ['from' => 5, 'to' => 1, 'amount' => 35000],
            ['from' => 7, 'to' => 2, 'amount' => 15000],
            ['from' => 9, 'to' => 4, 'amount' => 20000],
            ['from' => 10, 'to' => 6, 'amount' => 40000],
        ];

        $netBalances = $this->netBalanceService->calculateNetBalancesFromDebts($debts);
        $this->assertEquals(0, array_sum($netBalances));

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);

        $nonZeroNodes = count(array_filter($netBalances, fn ($b) => abs($b) > 0.001));
        $this->assertLessThanOrEqual($nonZeroNodes - 1, count($transfers));
        $this->assertLessThanOrEqual(9, count($transfers));

        // Conservation of net balances:
        $netTransfer = array_fill_keys(array_keys($netBalances), 0);
        foreach ($transfers as $t) {
            $netTransfer[$t['from_user_id']] -= $t['amount'];
            $netTransfer[$t['to_user_id']] += $t['amount'];
        }

        foreach ($netBalances as $userId => $initialBalance) {
            $this->assertEquals($initialBalance, $netTransfer[$userId], "User {$userId} balance mismatch");
        }
    }

    /**
     * Test single participant split: Payer pays for only themselves.
     * Net delta should be 0, no debts created.
     */
    public function test_single_participant_split_creates_zero_debt(): void
    {
        $splits = $this->netBalanceService->calculateSplits(50000, [1], 1);
        $this->assertSame([1 => 50000], $splits);

        $deltas = $this->netBalanceService->calculateSplitDeltas(50000, [1], 1);
        $this->assertSame(0, $deltas[1]);
    }

    /**
     * Test payer not in participant list: Payer buys groceries for housemates without consuming.
     * Payer gets full credit +T, participants each debited -T/k.
     */
    public function test_payer_not_in_participant_list(): void
    {
        $payer = 99;
        $participants = [1, 2];
        $total = 60000;

        $splits = $this->netBalanceService->calculateSplits($total, $participants, $payer);
        $this->assertSame(30000, $splits[1]);
        $this->assertSame(30000, $splits[2]);

        $deltas = $this->netBalanceService->calculateSplitDeltas($total, $participants, $payer);
        $this->assertSame(60000, $deltas[99]);
        $this->assertSame(-30000, $deltas[1]);
        $this->assertSame(-30000, $deltas[2]);
        $this->assertSame(0, array_sum($deltas));
    }

    /**
     * Test two disjoint subgroups settle independently without cross-group transfers.
     */
    public function test_disjoint_subgroups_settle_independently(): void
    {
        // Subgroup 1: User 1 owes User 2 30k
        // Subgroup 2: User 3 owes User 4 40k
        $netBalances = [
            1 => -30000,
            2 => 30000,
            3 => -40000,
            4 => 40000,
        ];

        $transfers = $this->debtSimplifier->simplifyDebts($netBalances);

        $this->assertCount(2, $transfers);

        // Verify total amount moved
        $totalAmount = array_sum(array_column($transfers, 'amount'));
        $this->assertEquals(70000, $totalAmount);

        // Verify conservation
        $netTransfer = array_fill_keys(array_keys($netBalances), 0);
        foreach ($transfers as $t) {
            $netTransfer[$t['from_user_id']] -= $t['amount'];
            $netTransfer[$t['to_user_id']] += $t['amount'];
        }

        foreach ($netBalances as $userId => $initialBalance) {
            $this->assertEquals($initialBalance, $netTransfer[$userId]);
        }
    }

    /**
     * Test invalid arguments throw InvalidArgumentException.
     */
    public function test_invalid_arguments_throw_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->netBalanceService->calculateSplits(-5000, [1, 2], 1);
    }

    /**
     * Test empty participants throws InvalidArgumentException.
     */
    public function test_empty_participants_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->netBalanceService->calculateSplits(50000, [], 1);
    }
}
