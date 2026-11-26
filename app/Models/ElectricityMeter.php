<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class ElectricityMeter
{
    /**
     * Get all meters for a house. If none exist, seeds default 2 meters.
     *
     * @param string $houseId
     * @return array<array<string, mixed>>
     */
    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT m.*, 
                (SELECT COUNT(*) FROM electricity_tokens t WHERE t.meter_id = m.id) as token_count,
                (SELECT MAX(t.date) FROM electricity_tokens t WHERE t.meter_id = m.id) as last_purchase_date
                FROM electricity_meters m
                WHERE m.house_id = :house_id
                ORDER BY m.created_at ASC";

        $meters = Database::fetchAll($sql, ['house_id' => $houseId]);

        if (empty($meters)) {
            self::ensureDefaultMeters($houseId);
            $meters = Database::fetchAll($sql, ['house_id' => $houseId]);
        }

        return $meters;
    }

    /**
     * Find meter by ID.
     *
     * @param string $id
     * @param string $houseId
     * @return array<string, mixed>|null
     */
    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT * FROM electricity_meters WHERE id = :id AND house_id = :house_id LIMIT 1";
        return Database::fetchOne($sql, ['id' => $id, 'house_id' => $houseId]);
    }

    /**
     * Create a new meter.
     *
     * @param array{
     *     house_id: string,
     *     name: string,
     *     meter_number: string,
     *     location?: string|null,
     *     power_va?: int,
     *     tariff_per_kwh?: float
     * } $data
     * @return string
     */
    public static function create(array $data): string
    {
        $id = 'mtr_' . bin2hex(random_bytes(6));
        $cleanNumber = preg_replace('/[^0-9]/', '', (string)$data['meter_number']);

        $sql = "INSERT INTO electricity_meters 
                (id, house_id, name, meter_number, location, power_va, tariff_per_kwh, created_at)
                VALUES 
                (:id, :house_id, :name, :meter_number, :location, :power_va, :tariff_per_kwh, NOW())";

        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'name' => trim((string)$data['name']),
            'meter_number' => $cleanNumber,
            'location' => !empty($data['location']) ? trim((string)$data['location']) : null,
            'power_va' => (int)($data['power_va'] ?? 1300),
            'tariff_per_kwh' => (float)($data['tariff_per_kwh'] ?? 1444.70),
        ]);

        return $id;
    }

    /**
     * Update an existing meter.
     *
     * @param string $id
     * @param string $houseId
     * @param array<string, mixed> $data
     * @return bool
     */
    public static function update(string $id, string $houseId, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id, 'house_id' => $houseId];

        if (isset($data['name'])) {
            $fields[] = 'name = :name';
            $params['name'] = trim((string)$data['name']);
        }

        if (isset($data['meter_number'])) {
            $fields[] = 'meter_number = :meter_number';
            $params['meter_number'] = preg_replace('/[^0-9]/', '', (string)$data['meter_number']);
        }

        if (array_key_exists('location', $data)) {
            $fields[] = 'location = :location';
            $params['location'] = !empty($data['location']) ? trim((string)$data['location']) : null;
        }

        if (isset($data['power_va'])) {
            $fields[] = 'power_va = :power_va';
            $params['power_va'] = (int)$data['power_va'];
        }

        if (isset($data['tariff_per_kwh'])) {
            $fields[] = 'tariff_per_kwh = :tariff_per_kwh';
            $params['tariff_per_kwh'] = (float)$data['tariff_per_kwh'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE electricity_meters SET " . implode(', ', $fields) . " WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, $params) >= 0;
    }

    /**
     * Delete meter (Admin only). Also nullifies meter_id in tokens.
     *
     * @param string $id
     * @param string $houseId
     * @return bool
     */
    public static function delete(string $id, string $houseId): bool
    {
        Database::execute("UPDATE electricity_tokens SET meter_id = NULL WHERE meter_id = :id AND house_id = :house_id", [
            'id' => $id,
            'house_id' => $houseId,
        ]);

        $sql = "DELETE FROM electricity_meters WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, ['id' => $id, 'house_id' => $houseId]) >= 0;
    }

    /**
     * Seed 2 default meters for houses with dual tokens.
     *
     * @param string $houseId
     * @return void
     */
    public static function ensureDefaultMeters(string $houseId): void
    {
        $count = Database::fetchOne("SELECT COUNT(*) as c FROM electricity_meters WHERE house_id = :h", ['h' => $houseId]);
        if ((int)($count['c'] ?? 0) === 0) {
            self::create([
                'house_id' => $houseId,
                'name' => 'Meteran 1 (Lantai 1)',
                'meter_number' => '14238912345',
                'location' => 'Lantai 1 (Ruang Tamu & Kamar Bawah)',
                'power_va' => 1300,
                'tariff_per_kwh' => 1444.70,
            ]);

            self::create([
                'house_id' => $houseId,
                'name' => 'Meteran 2 (Lantai 2)',
                'meter_number' => '56123498765',
                'location' => 'Lantai 2 (Kamar Atas & Balkon)',
                'power_va' => 1300,
                'tariff_per_kwh' => 1444.70,
            ]);
        }
    }
}
