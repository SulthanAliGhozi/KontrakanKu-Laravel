<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Models\Notification;
use PDO;

class Chore
{
    /**
     * Indonesian Day Mapping (1 = Senin, 7 = Minggu)
     */
    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Standard Household Cleaning Areas
     */
    public const COMMON_AREAS = [
        'Kamar Mandi',
        'Dapur',
        'Tempat Sampah',
        'Ruang Tamu',
        'Ruang Tengah',
        'Halaman & Teras',
        'Balkon & Jemuran',
        'Umum',
    ];

    /**
     * Get all chores for a house, ordered by day of week and area
     *
     * @param string $houseId
     * @return array
     */
    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT c.*, 
                       u.name AS assignee_name, 
                       u.username AS assignee_username, 
                       u.phone AS assignee_phone,
                       u.avatar_url AS assignee_avatar,
                       cb.name AS last_completed_by_name
                FROM chores c
                LEFT JOIN users u ON c.assignee_id = u.uid
                LEFT JOIN users cb ON c.last_completed_by = cb.uid
                WHERE c.house_id = :house_id
                ORDER BY c.day_of_week ASC, c.area ASC, c.title ASC";
        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }

    /**
     * Get chores scheduled for today (both daily chores and weekly chores matching today's day of week)
     * Automatically refreshes/resets chores that were completed/skipped on a prior date.
     *
     * @param string $houseId
     * @return array
     */
    public static function getTodayChores(string $houseId): array
    {
        $today = (int)date('N');

        // Auto-reset status for chores whose last completion or update was on a previous calendar day
        Database::execute("
            UPDATE chores 
            SET status = 'PENDING', photo_proof = NULL
            WHERE house_id = :h 
              AND status != 'PENDING'
              AND (
                (last_completed_at IS NOT NULL AND DATE(last_completed_at) < CURRENT_DATE)
                OR (last_completed_at IS NULL AND DATE(created_at) < CURRENT_DATE)
              )
              AND (frequency = 'daily' OR day_of_week = :today)
        ", ['h' => $houseId, 'today' => $today]);

        $sql = "SELECT c.*, 
                       u.name AS assignee_name, 
                       u.username AS assignee_username, 
                       u.phone AS assignee_phone,
                       u.avatar_url AS assignee_avatar,
                       cb.name AS last_completed_by_name
                FROM chores c
                LEFT JOIN users u ON c.assignee_id = u.uid
                LEFT JOIN users cb ON c.last_completed_by = cb.uid
                WHERE c.house_id = :house_id
                  AND (c.frequency = 'daily' OR c.day_of_week = :today)
                ORDER BY FIELD(c.status, 'PENDING', 'SKIPPED', 'COMPLETED'), c.title ASC";
        return Database::fetchAll($sql, ['house_id' => $houseId, 'today' => $today]);
    }

    /**
     * Create a new chore schedule
     *
     * @param array $data
     * @return string Generated chore ID
     */
    public static function create(array $data): string
    {
        $id = 'chr_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO chores (
                    id, house_id, title, area, day_of_week, frequency, 
                    assignee_id, status, fine_amount, created_at
                ) VALUES (
                    :id, :house_id, :title, :area, :day_of_week, :frequency, 
                    :assignee_id, 'PENDING', :fine_amount, NOW()
                )";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'title' => $data['title'],
            'area' => $data['area'] ?? 'Umum',
            'day_of_week' => max(1, min(7, (int)($data['day_of_week'] ?? 1))),
            'frequency' => in_array($data['frequency'] ?? '', ['daily', 'weekly'], true) ? $data['frequency'] : 'weekly',
            'assignee_id' => !empty($data['assignee_id']) ? $data['assignee_id'] : null,
            'fine_amount' => max(0, (int)($data['fine_amount'] ?? 5000)),
        ]);
        return $id;
    }

    /**
     * Find chore by ID and House ID
     *
     * @param string $id
     * @param string $houseId
     * @return array|null
     */
    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT c.*, 
                       u.name AS assignee_name, 
                       u.username AS assignee_username, 
                       u.phone AS assignee_phone,
                       cb.name AS last_completed_by_name
                FROM chores c
                LEFT JOIN users u ON c.assignee_id = u.uid
                LEFT JOIN users cb ON c.last_completed_by = cb.uid
                WHERE c.id = :id AND c.house_id = :house_id
                LIMIT 1";
        return Database::fetchOne($sql, ['id' => $id, 'house_id' => $houseId]);
    }

    /**
     * Update an existing chore
     *
     * @param string $id
     * @param string $houseId
     * @param array $data
     * @return int Affected rows
     */
    public static function update(string $id, string $houseId, array $data): int
    {
        $allowed = ['title', 'area', 'day_of_week', 'frequency', 'assignee_id', 'fine_amount', 'status'];
        $data = array_intersect_key($data, array_flip($allowed));

        if (empty($data)) {
            return 0;
        }

        $fields = [];
        $params = ['id' => $id, 'house_id' => $houseId];
        foreach ($data as $key => $val) {
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $fields[] = "\"$cleanKey\" = :$cleanKey";
            $params[$cleanKey] = $val;
        }

        $sql = "UPDATE chores SET " . implode(', ', $fields) . " WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, $params);
    }

    /**
     * Delete a chore and its logs
     *
     * @param string $id
     * @param string $houseId
     * @return int
     */
    public static function delete(string $id, string $houseId): int
    {
        return Database::transaction(function () use ($id, $houseId) {
            Database::execute(
                "DELETE FROM chore_logs WHERE chore_id = :id AND house_id = :house_id",
                ['id' => $id, 'house_id' => $houseId]
            );
            return Database::execute(
                "DELETE FROM chores WHERE id = :id AND house_id = :house_id",
                ['id' => $id, 'house_id' => $houseId]
            );
        });
    }

    /**
     * Mark a chore as completed with optional photo proof
     *
     * @param string $id
     * @param string $houseId
     * @param string $userId
     * @param string|null $photoUrl
     * @return bool
     */
    public static function markCompleted(
        string $id,
        string $houseId,
        string $userId,
        ?string $photoUrl = null
    ): bool {
        return Database::transaction(function () use ($id, $houseId, $userId, $photoUrl) {
            // 1. Update chore table status
            Database::execute(
                "UPDATE chores 
                 SET status = 'COMPLETED',
                     photo_proof = :photo,
                     last_completed_at = NOW(),
                     last_completed_by = :user_id
                 WHERE id = :id AND house_id = :house_id",
                [
                    'photo' => $photoUrl,
                    'user_id' => $userId,
                    'id' => $id,
                    'house_id' => $houseId,
                ]
            );

            // 2. Insert record into chore_logs
            Database::execute(
                "INSERT INTO chore_logs (house_id, chore_id, user_id, action, photo_proof, notes, created_at)
                 VALUES (:house_id, :chore_id, :user_id, 'COMPLETED', :photo, 'Tugas piket telah diselesaikan dengan baik', NOW())",
                [
                    'house_id' => $houseId,
                    'chore_id' => $id,
                    'user_id' => $userId,
                    'photo' => $photoUrl,
                ]
            );

            return true;
        });
    }

    /**
     * Mark chore as skipped / missed. If $applyFine is true and chore has fine_amount > 0,
     * record chore_log as FINED and create an automatic INCOME transaction in wallet_transactions.
     *
     * @param string $id
     * @param string $houseId
     * @param string $userId
     * @param bool $applyFine
     * @param string|null $notes
     * @return bool
     */
    public static function markSkipped(
        string $id,
        string $houseId,
        string $userId,
        bool $applyFine = true,
        ?string $notes = null
    ): bool {
        return Database::transaction(function () use ($id, $houseId, $userId, $applyFine, $notes) {
            $chore = self::findById($id, $houseId);
            if (!$chore) {
                return false;
            }

            // 1. Update chore status
            Database::execute(
                "UPDATE chores SET status = 'SKIPPED' WHERE id = :id AND house_id = :house_id",
                ['id' => $id, 'house_id' => $houseId]
            );

            $fineAmount = (int)($chore['fine_amount'] ?? 0);

            // 2. If applyFine and fineAmount > 0, record fine in logs and wallet
            if ($applyFine && $fineAmount > 0) {
                $logNotes = $notes ?: 'Piket terlewat / tidak dikerjakan. Denda kas otomatis diberlakukan.';

                Database::execute(
                    "INSERT INTO chore_logs (house_id, chore_id, user_id, action, photo_proof, notes, created_at)
                     VALUES (:house_id, :chore_id, :user_id, 'FINED', NULL, :notes, NOW())",
                    [
                        'house_id' => $houseId,
                        'chore_id' => $id,
                        'user_id' => $userId,
                        'notes' => $logNotes,
                    ]
                );

                // Record into wallet_transactions as INCOME (Denda Kas Kontrakan)
                $txDesc = "Denda Kas Piket Terlewat: {$chore['title']} (" . ($chore['area'] ?? 'Umum') . ")";
                Database::execute(
                    "INSERT INTO wallet_transactions (house_id, actor_id, type, amount, description, category, created_at)
                     VALUES (:house_id, :actor_id, 'INCOME', :amount, :description, 'DENDA_PIKET', NOW())",
                    [
                        'house_id' => $houseId,
                        'actor_id' => $userId,
                        'amount' => $fineAmount,
                        'description' => $txDesc,
                    ]
                );

                // Send notification to member
                if (class_exists(Notification::class)) {
                    Notification::create(
                        $houseId,
                        $userId,
                        'FINE',
                        'Denda Kas Piket: ' . $chore['title'],
                        "Piket Anda dilewati dan denda kas sebesar " . formatRupiah($fineAmount) . " telah dicatatkan ke kas kontrakan.",
                        '/chores'
                    );
                }
            } else {
                // Skipped without fine (excused / izin)
                $logNotes = $notes ?: 'Piket dilewati / izin tanpa denda.';

                Database::execute(
                    "INSERT INTO chore_logs (house_id, chore_id, user_id, action, photo_proof, notes, created_at)
                     VALUES (:house_id, :chore_id, :user_id, 'SKIPPED', NULL, :notes, NOW())",
                    [
                        'house_id' => $houseId,
                        'chore_id' => $id,
                        'user_id' => $userId,
                        'notes' => $logNotes,
                    ]
                );
            }

            return true;
        });
    }

    /**
     * Get recent chore activity logs for the house
     *
     * @param string $houseId
     * @param int $limit
     * @return array
     */
    public static function getLogsByHouse(string $houseId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        $sql = "SELECT l.*, 
                       c.title AS chore_title, 
                       c.area AS chore_area,
                       c.fine_amount,
                       u.name AS user_name, 
                       u.username AS user_username,
                       u.avatar_url AS user_avatar
                FROM chore_logs l
                LEFT JOIN chores c ON l.chore_id = c.id
                LEFT JOIN users u ON l.user_id = u.uid
                WHERE l.house_id = :house_id
                ORDER BY l.created_at DESC
                LIMIT $limit";
        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }
}
