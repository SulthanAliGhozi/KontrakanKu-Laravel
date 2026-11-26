<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class MaintenanceTask
{
    public static function create(array $data): string
    {
        $id = 'mnt_' . bin2hex(random_bytes(6));
        $sql = "INSERT INTO maintenance_tasks (id, house_id, title, category, description, cost_estimate, actual_cost, status, reporter_id, assignee_id, date, created_at)
                VALUES (:id, :house_id, :title, :category, :description, :cost_estimate, 0, 'OPEN', :reporter_id, :assignee_id, :date, NOW())";
        Database::execute($sql, [
            'id' => $id,
            'house_id' => $data['house_id'],
            'title' => $data['title'],
            'category' => $data['category'] ?? 'GENERAL',
            'description' => $data['description'] ?? null,
            'cost_estimate' => (int)($data['cost_estimate'] ?? 0),
            'reporter_id' => $data['reporter_id'],
            'assignee_id' => $data['assignee_id'] ?? null,
            'date' => $data['date'] ?? date('Y-m-d'),
        ]);
        return $id;
    }

    public static function getAllByHouse(string $houseId): array
    {
        $sql = "SELECT m.*, 
                       ur.name as reporter_name,
                       ua.name as assignee_name
                FROM maintenance_tasks m
                JOIN users ur ON m.reporter_id = ur.uid
                LEFT JOIN users ua ON m.assignee_id = ua.uid
                WHERE m.house_id = :house_id
                ORDER BY m.created_at DESC";
        return Database::fetchAll($sql, ['house_id' => $houseId]);
    }

    public static function updateStatus(string $id, string $status, int $actualCost = 0): void
    {
        $resolvedAt = ($status === 'RESOLVED') ? date('Y-m-d H:i:s') : null;
        $sql = "UPDATE maintenance_tasks 
                SET status = :status, actual_cost = :cost, resolved_at = :resolved_at 
                WHERE id = :id";
        Database::execute($sql, [
            'status' => $status,
            'cost' => $actualCost,
            'resolved_at' => $resolvedAt,
            'id' => $id,
        ]);
    }

    public static function findById(string $id, string $houseId): ?array
    {
        $sql = "SELECT m.*, 
                       ur.name as reporter_name,
                       ua.name as assignee_name
                FROM maintenance_tasks m
                JOIN users ur ON m.reporter_id = ur.uid
                LEFT JOIN users ua ON m.assignee_id = ua.uid
                WHERE m.id = :id AND m.house_id = :house_id LIMIT 1";
        return Database::fetchOne($sql, ['id' => $id, 'house_id' => $houseId]);
    }

    public static function update(string $id, string $houseId, array $data): bool
    {
        $status = $data['status'] ?? 'OPEN';
        $resolvedAt = ($status === 'RESOLVED') ? ($data['resolved_at'] ?? date('Y-m-d H:i:s')) : null;

        $sql = "UPDATE maintenance_tasks 
                SET title = :title, 
                    category = :category, 
                    description = :description, 
                    cost_estimate = :cost_estimate, 
                    actual_cost = :actual_cost, 
                    status = :status, 
                    assignee_id = :assignee_id, 
                    date = :date, 
                    resolved_at = :resolved_at 
                WHERE id = :id AND house_id = :house_id";

        return Database::execute($sql, [
            'id' => $id,
            'house_id' => $houseId,
            'title' => $data['title'],
            'category' => $data['category'] ?? 'GENERAL',
            'description' => $data['description'] ?? null,
            'cost_estimate' => (int)($data['cost_estimate'] ?? 0),
            'actual_cost' => (int)($data['actual_cost'] ?? 0),
            'status' => $status,
            'assignee_id' => $data['assignee_id'] ?: null,
            'date' => $data['date'] ?? date('Y-m-d'),
            'resolved_at' => $resolvedAt,
        ]) > 0;
    }

    public static function delete(string $id, string $houseId): bool
    {
        return Database::execute("DELETE FROM maintenance_tasks WHERE id = :id AND house_id = :house_id", [
            'id' => $id,
            'house_id' => $houseId,
        ]) > 0;
    }
}
