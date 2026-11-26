<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Purchase
{
    public static function create(array $data): string
    {
        $id = 'prc_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO purchases (id, house_id, need_id, purchaser_id, amount, quantity, unit, date, notes, receipt_image, created_at)
                VALUES (:id, :house_id, :need_id, :purchaser_id, :amount, :quantity, :unit, :date, :notes, :receipt_image, NOW())";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'need_id' => $data['need_id'],
            'purchaser_id' => $data['purchaser_id'],
            'amount' => (int)$data['amount'],
            'quantity' => (int)($data['quantity'] ?? 1),
            'unit' => $data['unit'] ?? 'pcs',
            'date' => $data['date'] ?? date('Y-m-d'),
            'notes' => $data['notes'] ?? null,
            'receipt_image' => $data['receipt_image'] ?? null,
        ]);
        return $id;
    }

    public static function getHistoryByNeed(string $needId, int $limit = 20): array
    {
        $limit = max(1, (int)$limit);
        $sql = "SELECT p.*, u.name as purchaser_name 
                FROM purchases p
                JOIN users u ON p.purchaser_id = u.uid
                WHERE p.need_id = :need_id
                ORDER BY p.date DESC, p.created_at DESC
                LIMIT $limit";
        return Database::fetchAll($sql, ['need_id' => $needId]);
    }

    public static function getRecentByHouse(string $houseId, int $limit = 10): array
    {
        $sql = "SELECT p.*, u.name as purchaser_name, n.name as need_name, n.color as need_color, n.icon as need_icon
                FROM purchases p
                JOIN users u ON p.purchaser_id = u.uid
                JOIN needs n ON p.need_id = n.id
                WHERE p.house_id = :house_id
                ORDER BY p.date DESC, p.created_at DESC
                LIMIT $limit";
        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }
}
