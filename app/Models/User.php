<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    public static function findByEmailOrUsername(string $identifier, bool $activeOnly = true): ?array
    {
        $sql = "SELECT u.*, h.name as house_name, h.invite_code as house_invite_code 
                FROM users u 
                LEFT JOIN houses h ON u.house_id = h.id 
                WHERE (u.email = :id1 OR u.username = :id2)";
        if ($activeOnly) {
            $sql .= " AND u.is_active = 1";
        }
        $sql .= " LIMIT 1";
        return Database::fetchOne($sql, ['id1' => $identifier, 'id2' => $identifier]);
    }

    public static function findByUid(string $uid): ?array
    {
        $sql = "SELECT u.*, h.name as house_name, h.invite_code as house_invite_code 
                FROM users u 
                LEFT JOIN houses h ON u.house_id = h.id 
                WHERE u.uid = :uid LIMIT 1";
        return Database::fetchOne($sql, ['uid' => $uid]);
    }

    public static function getMembersByHouse(string $houseId, bool $activeOnly = true): array
    {
        $sql = "SELECT id, uid, name, username, email, role, phone, qris_payload, avatar_url, is_active, created_at 
                FROM users 
                WHERE house_id = :house_id";
        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY is_active DESC, name ASC";
        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }

    public static function create(array $data): string
    {
        $uid = $data['uid'] ?? 'usr_' . bin2hex(random_bytes(6));
        $phone = !empty($data['phone']) ? format_phone_wa((string)$data['phone']) : null;
        $sql = "INSERT INTO users (uid, house_id, name, username, email, password_hash, role, phone, qris_payload, is_active, created_at)
                VALUES (:uid, :house_id, :name, :username, :email, :password_hash, :role, :phone, :qris_payload, 1, NOW())";
        Database::execute($sql, [
            'uid' => $uid,
            'house_id' => $data['house_id'],
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => $data['password_hash'],
            'role' => $data['role'] ?? 'member',
            'phone' => $phone,
            'qris_payload' => $data['qris_payload'] ?? null,
        ]);
        return $uid;
    }

    public static function update(string $uid, array $data): bool
    {
        $allowed = ['name', 'username', 'email', 'phone', 'role', 'qris_payload', 'qris_image', 'password_hash', 'avatar_url', 'is_active', 'house_id'];
        $data = array_intersect_key($data, array_flip($allowed));

        if (empty($data)) {
            return false;
        }

        if (isset($data['phone']) && !empty($data['phone'])) {
            $data['phone'] = format_phone_wa((string)$data['phone']);
        }

        $allowedColumns = [
            'name', 'username', 'email', 'phone', 'role', 
            'house_id', 'is_active', 'avatar_url', 'qris_payload', 
            'qris_image', 'password_hash'
        ];

        $fields = [];
        $params = ['uid' => $uid];
        foreach ($data as $key => $val) {
            if (!in_array($key, $allowedColumns, true)) {
                continue;
            }
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
            $fields[] = "\"$cleanKey\" = :$cleanKey";
            $params[$cleanKey] = $val;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE uid = :uid";
        return Database::execute($sql, $params) > 0;
    }

    public static function updatePassword(string $uid, string $passwordHash): bool
    {
        $sql = "UPDATE users SET password_hash = :hash WHERE uid = :uid";
        return Database::execute($sql, ['hash' => $passwordHash, 'uid' => $uid]) > 0;
    }

    public static function delete(string $uid): bool
    {
        $sql = "UPDATE users SET is_active = 0 WHERE uid = :uid";
        return Database::execute($sql, ['uid' => $uid]) > 0;
    }

    public static function activate(string $uid): bool
    {
        $sql = "UPDATE users SET is_active = 1 WHERE uid = :uid";
        return Database::execute($sql, ['uid' => $uid]) > 0;
    }

    public static function deletePermanent(string $uid): bool
    {
        $sql = "DELETE FROM users WHERE uid = :uid";
        return Database::execute($sql, ['uid' => $uid]) > 0;
    }

    public static function existsByUsernameOrEmail(string $username, string $email, ?string $excludeUid = null): ?string
    {
        $sql = "SELECT username, email FROM users WHERE (LOWER(username) = LOWER(:u) OR LOWER(email) = LOWER(:e))";
        $params = ['u' => trim($username), 'e' => trim($email)];
        if ($excludeUid !== null && $excludeUid !== '') {
            $sql .= " AND uid != :uid";
            $params['uid'] = $excludeUid;
        }
        $sql .= " LIMIT 1";
        $row = Database::fetchOne($sql, $params);
        if ($row) {
            if (strtolower((string)$row['username']) === strtolower(trim($username))) {
                return 'Username sudah digunakan oleh penghuni lain.';
            }
            return 'Email sudah terdaftar untuk penghuni lain.';
        }
        return null;
    }
}
