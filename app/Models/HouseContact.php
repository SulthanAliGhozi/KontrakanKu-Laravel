<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class HouseContact
{
    /**
     * Create a new emergency / important house contact.
     */
    public static function create(array $data): string
    {
        $id = 'cnt_' . bin2hex(random_bytes(6));

        $sql = "INSERT INTO house_contacts (id, house_id, name, role, phone, notes, created_at)
                VALUES (:id, :house_id, :name, :role, :phone, :notes, NOW())";

        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'name' => trim((string)$data['name']),
            'role' => trim((string)$data['role']),
            'phone' => format_phone_wa(trim((string)$data['phone'])),
            'notes' => !empty($data['notes']) ? trim((string)$data['notes']) : null,
        ]);

        return $id;
    }

    /**
     * Get all contacts for a house.
     */
    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT * FROM house_contacts 
                WHERE house_id = :house_id 
                ORDER BY created_at ASC";

        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }

    /**
     * Find a single contact by ID and house.
     */
    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT * FROM house_contacts 
                WHERE id = :id AND house_id = :house_id 
                LIMIT 1";

        return Database::fetchOne($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]);
    }

    /**
     * Update an existing contact.
     */
    public static function update(string $id, string $houseId, array $data): bool
    {
        $sql = "UPDATE house_contacts 
                SET name = :name, 
                    role = :role, 
                    phone = :phone, 
                    notes = :notes 
                WHERE id = :id AND house_id = :house_id";

        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'name' => trim((string)$data['name']),
            'role' => trim((string)$data['role']),
            'phone' => format_phone_wa(trim((string)$data['phone'])),
            'notes' => !empty($data['notes']) ? trim((string)$data['notes']) : null,
        ]) > 0;
    }

    /**
     * Delete a contact.
     */
    public static function delete(string $id, string $houseId): bool
    {
        $sql = "DELETE FROM house_contacts WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }
}
