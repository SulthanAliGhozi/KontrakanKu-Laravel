<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class House
{
    public static function findById(string $id): ?array
    {
        return Database::fetchOne("SELECT * FROM houses WHERE id = :id LIMIT 1", ['id' => $id]);
    }

    public static function findByInviteCode(string $code): ?array
    {
        return Database::fetchOne("SELECT * FROM houses WHERE UPPER(invite_code) = UPPER(:code) LIMIT 1", ['code' => trim($code)]);
    }

    public static function create(string $name, string $address, ?string $inviteCode = null): string
    {
        $id = 'hse_' . bin2hex(random_bytes(6));
        $code = $inviteCode ?: strtoupper('KTRK-' . substr(bin2hex(random_bytes(3)), 0, 4));

        $sql = "INSERT INTO houses (id, name, address, invite_code, currency, created_at)
                VALUES (:id, :name, :address, :invite_code, 'IDR', NOW())";
        Database::execute($sql, [
            'id' => $id,
            'name' => $name,
            'address' => $address,
            'invite_code' => $code,
        ]);
        return $id;
    }

    public static function update(string $id, array $data): bool
    {
        $allowedColumns = ['name', 'address', 'invite_code', 'rules'];
        $fields = [];
        $params = ['id' => $id];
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

        $sql = "UPDATE houses SET " . implode(', ', $fields) . " WHERE id = :id";
        return Database::execute($sql, $params) > 0;
    }
}
