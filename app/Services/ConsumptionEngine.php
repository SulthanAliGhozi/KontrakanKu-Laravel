<?php
declare(strict_types=1);

namespace App\Services;

/**
 * ConsumptionEngine
 * Analyzes historical purchase logs of communal household items (consumables)
 * to calculate consumption frequency, predict when supplies will run out,
 * and forecast the remaining days before restock is needed.
 */
class ConsumptionEngine
{
    /**
     * Calculate comprehensive consumption metrics for a need based on its purchase history.
     *
     * @param array<array<string, mixed>> $purchases Purchase records
     * @param string|null $asOfDate Base date for calculation (defaults to today)
     * @return array{
     *     hasSufficientData: bool,
     *     purchaseCount: int,
     *     averageDays: ?float,
     *     averageIntervalDays: ?float,
     *     medianIntervalDays: ?float,
     *     averageCost: ?int,
     *     totalSpent: int,
     *     frequencyPerMonth: ?float,
     *     trend: string,
     *     expectedDepletedAt: ?string,
     *     estimatedNextPurchaseDate: ?string,
     *     daysRemaining: ?int,
     *     displayText: string
     * }
     */
    public static function calculateConsumptionMetrics(
        array $purchases,
        ?string $asOfDate = null
    ): array {
        $today = $asOfDate ? date('Y-m-d', strtotime($asOfDate)) : date('Y-m-d');

        // Filter valid purchase records with dates
        $validPurchases = [];
        foreach ($purchases as $p) {
            $dateStr = (string)($p['date'] ?? $p['created_at'] ?? '');
            if ($dateStr !== '' && strtotime($dateStr) !== false) {
                $validPurchases[] = [
                    'date' => date('Y-m-d', strtotime($dateStr)),
                    'amount' => (int)($p['amount'] ?? 0),
                    'quantity' => (int)($p['quantity'] ?? 1),
                ];
            }
        }

        // Sort chronologically (oldest to newest)
        usort($validPurchases, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        $count = count($validPurchases);
        $totalSpent = array_sum(array_column($validPurchases, 'amount'));

        // Insufficient data (< 2 purchases)
        if ($count < 2) {
            $avgCost = $count === 1 ? $validPurchases[0]['amount'] : null;
            return [
                'hasSufficientData' => false,
                'purchaseCount' => $count,
                'averageDays' => null,
                'averageIntervalDays' => null,
                'medianIntervalDays' => null,
                'averageCost' => $avgCost,
                'totalSpent' => $totalSpent,
                'frequencyPerMonth' => null,
                'trend' => 'INSUFFICIENT_DATA',
                'expectedDepletedAt' => null,
                'estimatedNextPurchaseDate' => null,
                'daysRemaining' => null,
                'displayText' => 'Belum cukup data.',
            ];
        }

        // Calculate intervals between consecutive purchases in days
        $intervals = [];
        for ($i = 1; $i < $count; $i++) {
            $prevTime = strtotime($validPurchases[$i - 1]['date']);
            $currTime = strtotime($validPurchases[$i]['date']);
            $diffDays = max(0.5, ($currTime - $prevTime) / 86400);
            $intervals[] = $diffDays;
        }

        $avgInterval = array_sum($intervals) / count($intervals);
        $roundedAvgDays = round($avgInterval, 1);

        // Median interval
        $sortedIntervals = $intervals;
        sort($sortedIntervals);
        $mid = (int)floor(count($sortedIntervals) / 2);
        if (count($sortedIntervals) % 2 !== 0) {
            $medianInterval = $sortedIntervals[$mid];
        } else {
            $medianInterval = ($sortedIntervals[$mid - 1] + $sortedIntervals[$mid]) / 2;
        }
        $roundedMedianDays = round($medianInterval, 1);

        $avgCost = (int)round($totalSpent / $count);
        $frequencyPerMonth = round(30 / $avgInterval, 1);

        // Determine trend: accelerating, steady, or slowing
        $trend = 'STEADY';
        $intervalCount = count($intervals);
        if ($intervalCount >= 3) {
            $recentInterval = $intervals[$intervalCount - 1];
            $earlierIntervals = array_slice($intervals, 0, $intervalCount - 1);
            $olderAvg = array_sum($earlierIntervals) / count($earlierIntervals);

            if ($recentInterval < $olderAvg * 0.8) {
                $trend = 'ACCELERATING'; // Usage is faster
            } elseif ($recentInterval > $olderAvg * 1.25) {
                $trend = 'SLOWING'; // Usage is slower
            }
        }

        // Prediction: based on the last purchase date + weighted average interval
        $lastPurchaseDate = $validPurchases[$count - 1]['date'];
        $predictionIntervalDays = $intervalCount > 2
            ? ($avgInterval * 0.5 + $intervals[$intervalCount - 1] * 0.5)
            : $avgInterval;

        $predictedTime = strtotime($lastPurchaseDate . ' +' . (int)round($predictionIntervalDays) . ' days');
        $expectedDepletedAt = date('Y-m-d', $predictedTime);

        // Sisa hari (days remaining) relative to base date
        $daysRemaining = (int)floor((strtotime($expectedDepletedAt) - strtotime($today)) / 86400);

        // Display text in Indonesian
        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];
        $estDay = date('j', $predictedTime);
        $estMonth = $monthNames[(int)date('n', $predictedTime)] ?? date('M', $predictedTime);
        $displayText = "Setiap ~{$roundedAvgDays} hari (Estimasi: {$estDay} {$estMonth})";

        return [
            'hasSufficientData' => true,
            'purchaseCount' => $count,
            'averageDays' => $roundedAvgDays,
            'averageIntervalDays' => $roundedAvgDays,
            'medianIntervalDays' => $roundedMedianDays,
            'averageCost' => $avgCost,
            'totalSpent' => $totalSpent,
            'frequencyPerMonth' => $frequencyPerMonth,
            'trend' => $trend,
            'expectedDepletedAt' => $expectedDepletedAt,
            'estimatedNextPurchaseDate' => $expectedDepletedAt,
            'daysRemaining' => $daysRemaining,
            'displayText' => $displayText,
        ];
    }

    /**
     * Calculate average days between purchases.
     * Returns null if less than 2 purchases are provided.
     *
     * @param array<array<string, mixed>> $purchases
     */
    public static function calculateAverageDays(array $purchases): ?float
    {
        $metrics = self::calculateConsumptionMetrics($purchases);
        return $metrics['averageDays'];
    }

    /**
     * Calculate estimated depletion date (expectedDepletedAt).
     *
     * @param array<array<string, mixed>> $purchases
     * @param float|null $fallbackAvgDays Fallback days if historical data is insufficient
     */
    public static function calculateExpectedDepletedAt(
        array $purchases,
        ?float $fallbackAvgDays = null
    ): ?string {
        $metrics = self::calculateConsumptionMetrics($purchases);
        if ($metrics['expectedDepletedAt'] !== null) {
            return $metrics['expectedDepletedAt'];
        }

        // Fallback for single purchase with configured average
        if ($fallbackAvgDays !== null && $fallbackAvgDays > 0 && !empty($purchases)) {
            // Find most recent purchase date
            $dates = [];
            foreach ($purchases as $p) {
                $d = (string)($p['date'] ?? $p['created_at'] ?? '');
                if ($d !== '' && strtotime($d) !== false) {
                    $dates[] = date('Y-m-d', strtotime($d));
                }
            }
            if (!empty($dates)) {
                rsort($dates);
                $latest = $dates[0];
                return date('Y-m-d', strtotime($latest . ' +' . (int)round($fallbackAvgDays) . ' days'));
            }
        }

        return null;
    }

    /**
     * Calculate remaining days until stock is depleted.
     * Can be negative if already past the expected depletion date.
     *
     * @param string|null $expectedDepletedAt
     * @param string|null $asOfDate Target base date (defaults to today)
     */
    public static function calculateDaysRemaining(
        ?string $expectedDepletedAt,
        ?string $asOfDate = null
    ): ?int {
        if ($expectedDepletedAt === null || trim($expectedDepletedAt) === '') {
            return null;
        }

        $targetTime = strtotime($expectedDepletedAt);
        if ($targetTime === false) {
            return null;
        }

        $baseTime = $asOfDate ? strtotime($asOfDate) : time();
        if ($baseTime === false) {
            $baseTime = time();
        }

        return (int)floor(($targetTime - $baseTime) / 86400);
    }
}
