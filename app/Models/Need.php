<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Need
{
    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT n.*, 
                       u.name as last_purchaser_name
                FROM needs n
                LEFT JOIN users u ON n.last_purchaser_id = u.uid
                WHERE n.house_id = :house_id
                ORDER BY n.created_at ASC";
        $rows = Database::fetchAll($sql, ['house_id' => $houseId]);

        foreach ($rows as &$row) {
            $row['rotation_participants'] = json_decode($row['rotation_participants'] ?? '[]', true) ?: [];
            $row['current_duty_member_ids'] = json_decode($row['current_duty_member_ids'] ?? '[]', true) ?: [];
        }
        return $rows;
    }

    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT n.*, u.name as last_purchaser_name 
                FROM needs n 
                LEFT JOIN users u ON n.last_purchaser_id = u.uid
                WHERE n.id = :id AND n.house_id = :house_id LIMIT 1";
        $row = Database::fetchOne($sql, ['id' => $id, 'house_id' => $houseId]);
        if ($row) {
            $row['rotation_participants'] = json_decode($row['rotation_participants'] ?? '[]', true) ?: [];
            $row['current_duty_member_ids'] = json_decode($row['current_duty_member_ids'] ?? '[]', true) ?: [];
        }
        return $row;
    }

    public static function create(array $data): string
    {
        $id = $data['id'] ?? 'need_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO needs (
                    id, house_id, name, icon, category, color, rotation_type, 
                    rotation_participants, current_duty_member_ids, status, 
                    average_consumption_days, unit, notes, created_at
                ) VALUES (
                    :id, :house_id, :name, :icon, :category, :color, :rotation_type,
                    :rotation_participants, :current_duty_member_ids, 'AVAILABLE',
                    :average_consumption_days, :unit, :notes, NOW()
                )";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'name' => $data['name'],
            'icon' => $data['icon'] ?? 'package',
            'category' => $data['category'] ?? 'UTILITY',
            'color' => $data['color'] ?? '#3b82f6',
            'rotation_type' => $data['rotation_type'] ?? 'individual',
            'rotation_participants' => json_encode($data['rotation_participants'] ?? []),
            'current_duty_member_ids' => json_encode($data['current_duty_member_ids'] ?? []),
            'average_consumption_days' => (int)($data['average_consumption_days'] ?? 14),
            'unit' => $data['unit'] ?? 'pcs',
            'notes' => $data['notes'] ?? null,
        ]);
        return $id;
    }

    public static function updateDuty(string $id, array $nextDutyMemberIds, ?string $lastPurchaserId = null, int $lastAmount = 0, ?string $expectedDepletedAt = null): void
    {
        $fields = ["current_duty_member_ids = :duty_ids", "status = 'AVAILABLE'"];
        $params = [
            'duty_ids' => json_encode(array_values($nextDutyMemberIds)),
            'id' => $id,
        ];

        if ($lastPurchaserId !== null) {
            $fields[] = "last_purchaser_id = :purchaser_id";
            $fields[] = "last_purchased_at = NOW()";
            $params['purchaser_id'] = $lastPurchaserId;
        }

        if ($lastAmount > 0) {
            $fields[] = "last_amount = :amount";
            $params['amount'] = $lastAmount;
        }

        if ($expectedDepletedAt !== null) {
            $fields[] = "expected_depleted_at = :expected_at";
            $params['expected_at'] = $expectedDepletedAt;
        }

        $sql = "UPDATE needs SET " . implode(', ', $fields) . " WHERE id = :id";
        Database::execute($sql, $params);
    }

    public static function update(string $id, string $houseId, array $data): bool
    {
        $fields = [
            'name = :name',
            'category = :category',
            'color = :color',
            'icon = :icon',
            'rotation_type = :rotation_type',
            'unit = :unit',
            'average_consumption_days = :average_consumption_days',
            'notes = :notes',
            'status = :status',
        ];

        $params = [
            'id' => $id,
            'house_id' => $houseId,
            'name' => $data['name'],
            'category' => $data['category'] ?? 'UTILITY',
            'color' => $data['color'] ?? '#3b82f6',
            'icon' => $data['icon'] ?? 'package',
            'rotation_type' => $data['rotation_type'] ?? 'individual',
            'unit' => $data['unit'] ?? 'pcs',
            'average_consumption_days' => (int)($data['average_consumption_days'] ?? 14),
            'notes' => $data['notes'] ?? null,
            'status' => $data['status'] ?? 'AVAILABLE',
        ];

        if (isset($data['rotation_participants'])) {
            $fields[] = 'rotation_participants = :rotation_participants';
            $params['rotation_participants'] = json_encode($data['rotation_participants']);
        }

        if (isset($data['current_duty_member_ids'])) {
            $fields[] = 'current_duty_member_ids = :current_duty_member_ids';
            $params['current_duty_member_ids'] = json_encode($data['current_duty_member_ids']);
        }

        $sql = "UPDATE needs SET " . implode(', ', $fields) . " WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, $params) > 0;
    }

    public static function delete(string $id, string $houseId): bool
    {
        Database::execute("DELETE FROM duty_logs WHERE need_id = :id AND house_id = :h", ['id' => $id, 'h' => $houseId]);
        Database::execute("DELETE FROM purchases WHERE need_id = :id AND house_id = :h", ['id' => $id, 'h' => $houseId]);
        return Database::execute("DELETE FROM needs WHERE id = :id AND house_id = :h", ['id' => $id, 'h' => $houseId]) > 0;
    }

    public static function updateStatus(string $id, string $status): void
    {
        Database::execute("UPDATE needs SET status = :status WHERE id = :id", [
            'status' => $status,
            'id' => $id,
        ]);
    }
}
