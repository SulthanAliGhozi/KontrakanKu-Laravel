<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Notification
{
    public static function create(
        string $houseId,
        string $userId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): string {
        $id = 'notif_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO notifications (id, house_id, user_id, type, title, message, action_url, is_read, created_at)
                VALUES (:id, :house_id, :user_id, :type, :title, :message, :action_url, 0, NOW())";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
        ]);

        try {
            \App\Models\RealtimeEvent::publish($houseId, 'notification:new', [
                'id' => $id,
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ], $userId);
        } catch (\Throwable $e) {}

        return $id;
    }

    public static function getUnreadByUser(string $userId, int $limit = 10): array
    {
        $limit = max(1, (int)$limit);
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :user_id AND is_read = false 
                ORDER BY created_at DESC 
                LIMIT $limit";
        return Database::fetchAll($sql, ['user_id' => $userId]);
    }

    public static function getAllByUser(string $userId, int $limit = 20): array
    {
        $limit = max(1, (int)$limit);
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :user_id 
                ORDER BY created_at DESC 
                LIMIT $limit";
        return Database::fetchAll($sql, ['user_id' => $userId]);
    }

    public static function countUnread(string $userId): int
    {
        $sql = "SELECT COUNT(*) as cnt FROM notifications WHERE user_id = :user_id AND is_read = false";
        $row = Database::fetchOne($sql, ['user_id' => $userId]);
        return (int)($row['cnt'] ?? 0);
    }

    public static function markAsRead(string $id, string $userId): void
    {
        $sql = "UPDATE notifications SET is_read = true WHERE id = :id AND user_id = :user_id";
        Database::execute($sql, ['id' => $id, 'user_id' => $userId]);
    }

    public static function markAllAsRead(string $userId): void
    {
        $sql = "UPDATE notifications SET is_read = true WHERE user_id = :user_id";
        Database::execute($sql, ['user_id' => $userId]);
    }
}
