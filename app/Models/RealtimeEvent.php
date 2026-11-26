<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class RealtimeEvent
{
    /**
     * Publish a new realtime event for the house
     */
    public static function publish(string $houseId, string $eventType, array $payload = [], ?string $userId = null): int
    {
        $sql = "INSERT INTO realtime_events (house_id, event_type, payload, created_by, created_at)
                VALUES (:house_id, :event_type, :payload, :created_by, NOW())";
        
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'house_id' => $houseId,
            'event_type' => $eventType,
            'payload' => !empty($payload) ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'created_by' => $userId,
        ]);

        $id = (int)$pdo->lastInsertId();

        // 2% chance per publish to prune events older than 7 days to keep table fast & compact
        if (random_int(1, 50) === 1) {
            try {
                $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));
                Database::execute("DELETE FROM realtime_events WHERE created_at < :cutoff", ['cutoff' => $sevenDaysAgo]);
            } catch (\Throwable $e) {}
        }

        return $id;
    }

    /**
     * Fetch all events strictly after a given event ID for a specific house
     */
    public static function getEventsAfter(string $houseId, int $lastEventId, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $sql = "SELECT id, event_type, payload, created_by, created_at 
                FROM realtime_events 
                WHERE house_id = :house_id AND id > :last_event_id 
                ORDER BY id ASC 
                LIMIT $limit";
        
        $rows = Database::fetchAll($sql, [
            'house_id' => $houseId,
            'last_event_id' => $lastEventId,
        ]);

        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['payload'] = !empty($row['payload']) ? json_decode($row['payload'], true) : [];
        }

        return $rows;
    }

    /**
     * Get the latest event ID for the house
     */
    public static function getLatestEventId(string $houseId): int
    {
        $sql = "SELECT MAX(id) as max_id FROM realtime_events WHERE house_id = :house_id";
        $row = Database::fetchOne($sql, ['house_id' => $houseId]);
        return (int)($row['max_id'] ?? 0);
    }
}
