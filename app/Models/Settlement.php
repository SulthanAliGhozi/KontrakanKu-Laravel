<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Settlement
{
    public static function create(string $houseId, string $debtorId, string $creditorId, int $amount, string $notes = ''): string
    {
        $id = 'stl_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO settlements (id, house_id, debtor_id, creditor_id, amount, status, notes, created_at)
                VALUES (:id, :house_id, :debtor_id, :creditor_id, :amount, 'PENDING', :notes, NOW())";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'debtor_id' => $debtorId,
            'creditor_id' => $creditorId,
            'amount' => $amount,
            'notes' => $notes,
        ]);
        return $id;
    }

    public static function confirm(string $id): void
    {
        $sql = "UPDATE settlements SET status = 'CONFIRMED', confirmed_at = NOW() WHERE id = :id";
        Database::execute($sql, ['id' => $id]);
    }

    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT s.*, 
                       ud.name as debtor_name, 
                       uc.name as creditor_name,
                       uc.qris_payload as creditor_qris
                FROM settlements s
                LEFT JOIN users ud ON s.debtor_id = ud.uid
                LEFT JOIN users uc ON s.creditor_id = uc.uid
                WHERE s.house_id = :house_id
                ORDER BY s.created_at DESC";
        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }
}
