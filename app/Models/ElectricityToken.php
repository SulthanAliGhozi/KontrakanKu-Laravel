<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ElectricityToken
{
    /**
     * Get all electricity token records for a given house, optionally filtered by meter_id.
     *
     * @param string $houseId
     * @param string|null $meterId
     * @return array<array<string, mixed>>
     */
    public static function getAllByHouse(string $houseId, ?string $meterId = null): array
    {
        $params = ['house_id' => $houseId];
        $meterFilter = "";

        if (!empty($meterId)) {
            $meterFilter = " AND t.meter_id = :meter_id";
            $params['meter_id'] = $meterId;
        }

        $sql = "SELECT t.*, 
                       m.name as meter_name, 
                       m.location as meter_location,
                       u.name as purchaser_name, 
                       u.username as purchaser_username 
                FROM electricity_tokens t
                LEFT JOIN electricity_meters m ON t.meter_id = m.id
                LEFT JOIN users u ON t.purchaser_id = u.uid
                WHERE t.house_id = :house_id {$meterFilter}
                ORDER BY t.date DESC, t.created_at DESC";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Find a single token by ID and House ID.
     *
     * @param string $id
     * @param string $houseId
     * @return array<string, mixed>|null
     */
    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT t.*, 
                       m.name as meter_name, 
                       m.location as meter_location,
                       u.name as purchaser_name 
                FROM electricity_tokens t
                LEFT JOIN electricity_meters m ON t.meter_id = m.id
                LEFT JOIN users u ON t.purchaser_id = u.uid
                WHERE t.id = :id AND t.house_id = :house_id
                LIMIT 1";

        return Database::fetchOne($sql, ['id' => $id, 'house_id' => $houseId]);
    }

    /**
     * Insert a new electricity token purchase.
     *
     * @param array{
     *     house_id: string,
     *     purchaser_id: string,
     *     token_code: string,
     *     amount: int,
     *     meter_id?: string|null,
     *     kwh?: float|int,
     *     meter_number?: string|null,
     *     date?: string,
     *     notes?: string|null
     * } $data
     * @return string Generated Token ID
     */
    public static function create(array $data): string
    {
        $id = 'elc_' . bin2hex(random_bytes(6));
        $amount = (int)($data['amount'] ?? 0);
        $houseId = $data['house_id'];
        $meterId = !empty($data['meter_id']) ? trim((string)$data['meter_id']) : null;
        $meterNumber = !empty($data['meter_number']) ? trim((string)$data['meter_number']) : null;

        // Auto-fetch meter number from meter record if not provided
        if (empty($meterNumber) && !empty($meterId)) {
            $meterObj = ElectricityMeter::findById($meterId, $houseId);
            if ($meterObj && !empty($meterObj['meter_number'])) {
                $meterNumber = $meterObj['meter_number'];
            }
        }

        // Calculate kWh estimate if missing or 0 (standard PLN non-subsidy tariff ~Rp 1.444,70 / kWh)
        $kwh = isset($data['kwh']) && (float)$data['kwh'] > 0
            ? (float)$data['kwh']
            : ($amount > 0 ? round($amount / 1444.70, 2) : 0.00);

        // Normalize token code to 20 digits or formatted string
        $rawCode = preg_replace('/[^0-9]/', '', (string)($data['token_code'] ?? ''));
        $formattedToken = strlen($rawCode) === 20 
            ? implode('-', str_split($rawCode, 4)) 
            : trim((string)($data['token_code'] ?? ''));

        $sql = "INSERT INTO electricity_tokens 
                (id, house_id, meter_id, purchaser_id, meter_number, token_code, amount, kwh, date, notes, created_at)
                VALUES 
                (:id, :house_id, :meter_id, :purchaser_id, :meter_number, :token_code, :amount, :kwh, :date, :notes, NOW())";

        Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'meter_id' => $meterId,
            'purchaser_id' => $data['purchaser_id'],
            'meter_number' => $meterNumber,
            'token_code' => $formattedToken,
            'amount' => $amount,
            'kwh' => $kwh,
            'date' => $data['date'] ?? date('Y-m-d'),
            'notes' => !empty($data['notes']) ? trim((string)$data['notes']) : null,
        ]);

        return $id;
    }

    /**
     * Delete an electricity token record (Admin only).
     *
     * @param string $id
     * @param string $houseId
     * @return bool
     */
    public static function delete(string $id, string $houseId): bool
    {
        $sql = "DELETE FROM electricity_tokens WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]) >= 0;
    }

    /**
     * Calculate consumption analytics:
     * - Average kWh consumption per day and week
     * - Estimated remaining days before depletion
     * - Depletion date forecast
     * - Current stock status (SAFE, WARNING, CRITICAL, EMPTY)
     *
     * @param string $houseId
     * @param string|null $meterId Optional meter filter
     * @return array{
     *     has_data: bool,
     *     meter_id: ?string,
     *     meter_name: ?string,
     *     tokens_count: int,
     *     daily_kwh: float,
     *     weekly_kwh: float,
     *     monthly_kwh: float,
     *     daily_cost: int,
     *     monthly_cost: int,
     *     total_spent: int,
     *     total_kwh: float,
     *     remaining_kwh: float,
     *     days_remaining: int,
     *     estimated_depletion_date: ?string,
     *     status: string,
     *     status_label: string,
     *     last_token: ?array,
     *     last_meter_number: ?string
     * }
     */
    public static function getConsumptionRate(string $houseId, ?string $meterId = null): array
    {
        $params = ['house_id' => $houseId];
        $meterFilter = "";

        if (!empty($meterId)) {
            $meterFilter = " AND t.meter_id = :meter_id";
            $params['meter_id'] = $meterId;
        }

        $sql = "SELECT t.*, u.name as purchaser_name, m.name as meter_name 
                FROM electricity_tokens t
                LEFT JOIN users u ON t.purchaser_id = u.uid
                LEFT JOIN electricity_meters m ON t.meter_id = m.id
                WHERE t.house_id = :house_id {$meterFilter}
                ORDER BY t.date ASC, t.created_at ASC";

        $tokens = Database::fetchAll($sql, $params);
        $count = count($tokens);

        // Fetch meter info if meterId is set
        $meterInfo = null;
        if (!empty($meterId)) {
            $meterInfo = ElectricityMeter::findById($meterId, $houseId);
        }

        if ($count === 0) {
            return [
                'has_data' => false,
                'meter_id' => $meterId,
                'meter_name' => $meterInfo['name'] ?? null,
                'tokens_count' => 0,
                'daily_kwh' => 0.0,
                'weekly_kwh' => 0.0,
                'monthly_kwh' => 0.0,
                'daily_cost' => 0,
                'monthly_cost' => 0,
                'total_spent' => 0,
                'total_kwh' => 0.0,
                'remaining_kwh' => 0.0,
                'days_remaining' => 0,
                'estimated_depletion_date' => null,
                'status' => 'EMPTY',
                'status_label' => 'Belum Ada Riwayat Token',
                'last_token' => null,
                'last_meter_number' => $meterInfo['meter_number'] ?? null,
            ];
        }

        $totalSpent = (int)array_sum(array_column($tokens, 'amount'));
        $totalKwh = (float)array_sum(array_column($tokens, 'kwh'));
        $lastToken = $tokens[$count - 1];
        $lastMeter = $lastToken['meter_number'] ?? ($meterInfo['meter_number'] ?? null);

        // If last meter number was null in the very last token, look back for any previous non-empty meter number
        if (empty($lastMeter)) {
            for ($i = $count - 1; $i >= 0; $i--) {
                if (!empty($tokens[$i]['meter_number'])) {
                    $lastMeter = $tokens[$i]['meter_number'];
                    break;
                }
            }
        }

        // Calculate Daily kWh Consumption Rate
        $dailyKwh = 0.0;
        if ($count >= 2) {
            $rates = [];
            for ($i = 1; $i < $count; $i++) {
                $prevDate = strtotime($tokens[$i - 1]['date']);
                $currDate = strtotime($tokens[$i]['date']);
                $diffDays = max(1, (int)round(($currDate - $prevDate) / 86400));
                $kwhBurned = (float)$tokens[$i - 1]['kwh'];
                if ($kwhBurned > 0) {
                    $rates[] = $kwhBurned / $diffDays;
                }
            }

            if (!empty($rates)) {
                $dailyKwh = round(array_sum($rates) / count($rates), 2);
            } else {
                $spanDays = max(1, (int)round((strtotime($lastToken['date']) - strtotime($tokens[0]['date'])) / 86400));
                $dailyKwh = round($totalKwh / $spanDays, 2);
            }
        } else {
            // Single token recorded
            $daysSince = max(1, (int)round((time() - strtotime($lastToken['date'])) / 86400));
            $kwh = (float)$lastToken['kwh'];
            if ($daysSince > 1) {
                $dailyKwh = round($kwh / min(30, max(7, $daysSince)), 2);
            } else {
                // Default estimate based on 14 days standard run-time
                $dailyKwh = round($kwh / 14, 2);
            }
        }

        // Reasonable baseline floor for an Indonesian boarding house (~4-7 kWh per day)
        if ($dailyKwh <= 0.05) {
            $dailyKwh = 5.50;
        }

        // Estimate remaining kWh on the active token
        $latestKwh = (float)$lastToken['kwh'];
        $daysSinceLatest = max(0, (int)floor((time() - strtotime($lastToken['date'])) / 86400));
        $usedKwhEstimate = round($dailyKwh * $daysSinceLatest, 2);
        $remainingKwh = max(0.0, round($latestKwh - $usedKwhEstimate, 2));

        $daysRemaining = $dailyKwh > 0 ? max(0, (int)floor($remainingKwh / $dailyKwh)) : 0;
        $depletionTimestamp = time() + ($daysRemaining * 86400);
        $depletionDate = date('Y-m-d', $depletionTimestamp);

        // Status Determination
        if ($daysRemaining > 7) {
            $status = 'SAFE';
            $statusLabel = 'Aman (> 1 Minggu)';
        } elseif ($daysRemaining >= 3) {
            $status = 'WARNING';
            $statusLabel = 'Menipis (~' . $daysRemaining . ' Hari Lagi)';
        } else {
            $status = 'CRITICAL';
            $statusLabel = 'Kritis! Segera Beli Token';
        }

        $avgCostPerKwh = $totalKwh > 0 ? ($totalSpent / $totalKwh) : 1444.70;
        $dailyCost = (int)round($dailyKwh * $avgCostPerKwh);
        $weeklyKwh = round($dailyKwh * 7, 2);
        $monthlyKwh = round($dailyKwh * 30, 2);
        $monthlyCost = (int)round($dailyCost * 30);

        return [
            'has_data' => true,
            'meter_id' => $meterId,
            'meter_name' => $meterInfo['name'] ?? ($lastToken['meter_name'] ?? null),
            'tokens_count' => $count,
            'daily_kwh' => $dailyKwh,
            'weekly_kwh' => $weeklyKwh,
            'monthly_kwh' => $monthlyKwh,
            'daily_cost' => $dailyCost,
            'monthly_cost' => $monthlyCost,
            'total_spent' => $totalSpent,
            'total_kwh' => $totalKwh,
            'remaining_kwh' => $remainingKwh,
            'days_remaining' => $daysRemaining,
            'estimated_depletion_date' => $depletionDate,
            'status' => $status,
            'status_label' => $statusLabel,
            'last_token' => $lastToken,
            'last_meter_number' => $lastMeter,
        ];
    }

    /**
     * Get per-meter analytics breakdown for all active meters in the house.
     *
     * @param string $houseId
     * @return array<array{meter: array<string, mixed>, analytics: array<string, mixed>}>
     */
    public static function getPerMeterAnalytics(string $houseId): array
    {
        $meters = ElectricityMeter::getAllByHouse($houseId);
        $result = [];

        foreach ($meters as $m) {
            $result[] = [
                'meter' => $m,
                'analytics' => self::getConsumptionRate($houseId, $m['id']),
            ];
        }

        return $result;
    }
}
