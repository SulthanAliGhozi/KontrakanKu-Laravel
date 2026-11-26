<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Announcement
{
    /**
     * Create a new announcement.
     */
    public static function create(array $data): string
    {
        $id = 'anc_' . bin2hex(random_bytes(6));
        $category = strtoupper((string)($data['category'] ?? 'INFO'));
        if (!in_array($category, ['INFO', 'URGENT', 'RULE'], true)) {
            $category = 'INFO';
        }

        $sql = "INSERT INTO announcements (id, house_id, creator_id, title, content, category, is_pinned, created_at)
                VALUES (:id, :house_id, :creator_id, :title, :content, :category, :is_pinned, NOW())";

        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'creator_id' => $data['creator_id'],
            'title' => trim((string)$data['title']),
            'content' => trim((string)$data['content']),
            'category' => $category,
            'is_pinned' => !empty($data['is_pinned']) ? 1 : 0,
        ]);

        return $id;
    }

    /**
     * Get all announcements for a house, sorted by pinned first then newest.
     */
    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT a.*, 
                       u.name AS creator_name, 
                       u.avatar_url AS creator_avatar,
                       u.role AS creator_role
                FROM announcements a
                LEFT JOIN users u ON a.creator_id = u.uid
                WHERE a.house_id = :house_id
                ORDER BY a.is_pinned DESC, a.created_at DESC";

        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }

    /**
     * Find a single announcement by ID and house.
     */
    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT a.*, 
                       u.name AS creator_name, 
                       u.avatar_url AS creator_avatar,
                       u.role AS creator_role
                FROM announcements a
                LEFT JOIN users u ON a.creator_id = u.uid
                WHERE a.id = :id AND a.house_id = :house_id
                LIMIT 1";

        return Database::fetchOne($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]);
    }

    /**
     * Update an existing announcement.
     */
    public static function update(string $id, string $houseId, array $data): bool
    {
        $category = strtoupper((string)($data['category'] ?? 'INFO'));
        if (!in_array($category, ['INFO', 'URGENT', 'RULE'], true)) {
            $category = 'INFO';
        }

        $sql = "UPDATE announcements 
                SET title = :title, 
                    content = :content, 
                    category = :category, 
                    is_pinned = :is_pinned 
                WHERE id = :id AND house_id = :house_id";

        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'title' => trim((string)$data['title']),
            'content' => trim((string)$data['content']),
            'category' => $category,
            'is_pinned' => !empty($data['is_pinned']) ? 1 : 0,
        ]) > 0;
    }

    /**
     * Delete an announcement.
     */
    public static function delete(string $id, string $houseId): bool
    {
        $sql = "DELETE FROM announcements WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }

    /**
     * Toggle the pinned status of an announcement.
     */
    public static function togglePin(string $id, string $houseId): bool
    {
        $sql = "UPDATE announcements 
                SET is_pinned = CASE WHEN is_pinned = true THEN false ELSE true END 
                WHERE id = :id AND house_id = :house_id";

        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }
}
