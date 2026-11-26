<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Expense
{
    public static function create(array $data): string
    {
        $id = 'exp_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO expenses (id, house_id, title, amount, payer_id, category, date, split_type, participants, status, notes, receipt_image, created_at)
                VALUES (:id, :house_id, :title, :amount, :payer_id, :category, :date, :split_type, :participants, 'OPEN', :notes, :receipt_image, NOW())";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'title' => $data['title'],
            'amount' => (int)$data['amount'],
            'payer_id' => $data['payer_id'],
            'category' => $data['category'] ?? 'BILL',
            'date' => $data['date'] ?? date('Y-m-d'),
            'split_type' => $data['split_type'] ?? 'EQUAL',
            'participants' => json_encode($data['participants'] ?? []),
            'notes' => $data['notes'] ?? null,
            'receipt_image' => $data['receipt_image'] ?? null,
        ]);
        return $id;
    }

    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT e.*, u.name as payer_name 
                FROM expenses e
                JOIN users u ON e.payer_id = u.uid
                WHERE e.house_id = :house_id
                ORDER BY e.date DESC, e.created_at DESC";
        $rows = Database::fetchAll($sql, ['house_id' => $houseId]);
        foreach ($rows as &$row) {
            $row['participants'] = json_decode($row['participants'] ?? '[]', true) ?: [];
        }
        return $rows;
    }

    public static function markParticipantPaid(string $expenseId, string $memberId): void
    {
        $expense = Database::fetchOne("SELECT * FROM expenses WHERE id = :id", ['id' => $expenseId]);
        if (!$expense) return;

        $participants = json_decode($expense['participants'] ?? '[]', true) ?: [];
        $allPaid = true;

        foreach ($participants as &$p) {
            if ($p['memberId'] === $memberId) {
                $p['isPaid'] = true;
                $p['paidAt'] = date('Y-m-d H:i:s');
            }
            if (empty($p['isPaid'])) {
                $allPaid = false;
            }
        }

        $newStatus = $allPaid ? 'SETTLED' : 'OPEN';
        Database::execute("UPDATE expenses SET participants = :parts, status = :status WHERE id = :id", [
            'parts' => json_encode($participants),
            'status' => $newStatus,
            'id' => $expenseId,
        ]);
    }

    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT e.*, u.name as payer_name 
                FROM expenses e
                JOIN users u ON e.payer_id = u.uid
                WHERE e.id = :id AND e.house_id = :house_id LIMIT 1";
        $row = Database::fetchOne($sql, ['id' => $id, 'house_id' => $houseId]);
        if ($row) {
            $row['participants'] = json_decode($row['participants'] ?? '[]', true) ?: [];
        }
        return $row;
    }

    public static function update(string $id, string $houseId, array $data): bool
    {
        $sql = "UPDATE expenses 
                SET title = :title, 
                    amount = :amount, 
                    payer_id = :payer_id, 
                    category = :category, 
                    date = :date, 
                    split_type = :split_type, 
                    participants = :participants, 
                    notes = :notes 
                WHERE id = :id AND house_id = :house_id";
        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'title' => $data['title'],
            'amount' => (int)$data['amount'],
            'payer_id' => $data['payer_id'],
            'category' => $data['category'] ?? 'BILL',
            'date' => $data['date'] ?? date('Y-m-d'),
            'split_type' => $data['split_type'] ?? 'EQUAL',
            'participants' => json_encode($data['participants'] ?? []),
            'notes' => $data['notes'] ?? null,
        ]) > 0;
    }

    public static function delete(string $id, string $houseId): bool
    {
        return Database::execute("DELETE FROM expenses WHERE id = :id AND house_id = :house_id", [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }
}
