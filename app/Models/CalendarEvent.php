<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class CalendarEvent
{
    public static function create(array $data): string
    {
        $id = 'evt_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO calendar_events (id, house_id, title, description, date, type, color, creator_id, created_at)
                VALUES (:id, :house_id, :title, :description, :date, :type, :color, :creator_id, NOW())";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'date' => $data['date'],
            'type' => $data['type'] ?? 'AGENDA',
            'color' => $data['color'] ?? '#3b82f6',
            'creator_id' => $data['creator_id'],
        ]);
        return $id;
    }

    public static function getEventsForMonth(string $houseId, int $year, int $month): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        // Get manual calendar events
        $sql1 = "SELECT e.id, e.title, e.description, e.date, e.type, e.color, u.name as creator_name
                 FROM calendar_events e
                 LEFT JOIN users u ON e.creator_id = u.uid
                 WHERE e.house_id = :house_id AND e.date BETWEEN :start AND :end";
        $events = Database::fetchAll($sql1, ['house_id' => $houseId, 'start' => $startDate, 'end' => $endDate]);

        // Get actual purchases on calendar to automatically show gas/galon/minyak/listrik purchases
        $sql2 = "SELECT p.id, CONCAT(n.name, ' dibeli oleh ', u.name) as title, 
                        CONCAT('Nominal: Rp ', FORMAT(p.amount, 0), ' | Catatan: ', COALESCE(p.notes, '-')) as description,
                        p.date, 'PURCHASE' as type, n.color, u.name as creator_name,
                        p.amount, COALESCE(p.notes, '') as notes, p.need_id, n.name as need_name
                 FROM purchases p
                 JOIN needs n ON p.need_id = n.id
                 JOIN users u ON p.purchaser_id = u.uid
                 WHERE p.house_id = :house_id AND p.date BETWEEN :start AND :end
                 ORDER BY p.date DESC, p.created_at DESC";
        $purchases = Database::fetchAll($sql2, ['house_id' => $houseId, 'start' => $startDate, 'end' => $endDate]);

        // Deduplicate multiple purchases of same need on same day to prevent doubling
        $uniquePurchases = [];
        $seen = [];
        foreach ($purchases as $p) {
            $key = $p['date'] . '_' . $p['title'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $uniquePurchases[] = $p;
            }
        }

        return array_merge($events, $uniquePurchases);
    }

    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT e.*, u.name as creator_name
                FROM calendar_events e
                LEFT JOIN users u ON e.creator_id = u.uid
                WHERE e.id = :id AND e.house_id = :house_id LIMIT 1";
        return Database::fetchOne($sql, ['id' => $id, 'house_id' => $houseId]);
    }

    public static function update(string $id, string $houseId, array $data): bool
    {
        $sql = "UPDATE calendar_events 
                SET title = :title, 
                    description = :description, 
                    date = :date, 
                    color = :color 
                WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'date' => $data['date'],
            'color' => $data['color'] ?? '#3b82f6',
        ]) > 0;
    }

    public static function delete(string $id, string $houseId): bool
    {
        return Database::execute("DELETE FROM calendar_events WHERE id = :id AND house_id = :house_id", [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }
}
