<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class PersonalTransaction
{
    public const CATEGORIES_INCOME = [
        'Gaji & Honor',
        'Uang Saku / Kiriman',
        'Freelance & Usaha',
        'Bonus / Hadiah',
        'Investasi / Dividen',
        'Cashback & Refund',
        'Penjualan Barang',
        'Lain-lain',
    ];

    public const CATEGORIES_EXPENSE = [
        'Makanan & Minuman',
        'Transportasi & Bensin',
        'Kebutuhan Harian',
        'Pakaian & Belanja',
        'Hiburan & Hobi',
        'Tagihan & Langganan',
        'Kesehatan & Obat',
        'Pendidikan & Kursus',
        'Sedekah & Hadiah',
        'Pajak & Administrasi',
        'Keluarga & Orang Tua',
        'Lain-lain',
    ];

    public const WALLETS = [
        'Tunai / Cash',
        'BCA',
        'Mandiri',
        'BRI',
        'BNI',
        'Bank Jago',
        'SeaBank',
        'BSI',
        'GoPay',
        'OVO',
        'DANA',
        'ShopeePay',
        'Lainnya',
    ];

    /**
     * Create a new personal transaction
     */
    public static function create(array $data): string
    {
        $uid = 'pt_' . bin2hex(random_bytes(10));
        $type = strtoupper($data['type'] ?? 'EXPENSE');
        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = 'EXPENSE';
        }

        $sql = "INSERT INTO personal_transactions (
                    uid, user_id, type, category, amount, wallet, transaction_date, description, notes, receipt_image, created_at
                ) VALUES (
                    :uid, :user_id, :type, :category, :amount, :wallet, :transaction_date, :description, :notes, :receipt_image, NOW()
                )";

        Database::execute($sql, [
            'uid'              => $uid,
            'user_id'          => $data['user_id'],
            'type'             => $type,
            'category'         => trim($data['category'] ?? 'Lain-lain'),
            'amount'           => max(0, (int)($data['amount'] ?? 0)),
            'wallet'           => trim($data['wallet'] ?? 'Tunai / Cash'),
            'transaction_date' => $data['transaction_date'] ?? date('Y-m-d'),
            'description'      => trim($data['description'] ?? ''),
            'notes'            => !empty($data['notes']) ? trim((string)$data['notes']) : null,
            'receipt_image'    => !empty($data['receipt_image']) ? (string)$data['receipt_image'] : null,
        ]);

        return $uid;
    }

    /**
     * Update an existing personal transaction strictly bound to user_id
     */
    public static function update(string $uid, string $userId, array $data): bool
    {
        $type = strtoupper($data['type'] ?? 'EXPENSE');
        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = 'EXPENSE';
        }

        $fields = [
            'type = :type',
            'category = :category',
            'amount = :amount',
            'wallet = :wallet',
            'transaction_date = :transaction_date',
            'description = :description',
            'notes = :notes',
        ];

        $params = [
            'uid'              => $uid,
            'user_id'          => $userId,
            'type'             => $type,
            'category'         => trim($data['category'] ?? 'Lain-lain'),
            'amount'           => max(0, (int)($data['amount'] ?? 0)),
            'wallet'           => trim($data['wallet'] ?? 'Tunai / Cash'),
            'transaction_date' => $data['transaction_date'] ?? date('Y-m-d'),
            'description'      => trim($data['description'] ?? ''),
            'notes'            => !empty($data['notes']) ? trim((string)$data['notes']) : null,
        ];

        if (array_key_exists('receipt_image', $data)) {
            $fields[] = 'receipt_image = :receipt_image';
            $params['receipt_image'] = $data['receipt_image'];
        }

        $sql = "UPDATE personal_transactions SET " . implode(', ', $fields) . " WHERE uid = :uid AND user_id = :user_id";
        Database::execute($sql, $params);

        return true;
    }

    /**
     * Delete a personal transaction strictly bound to user_id
     */
    public static function delete(string $uid, string $userId): bool
    {
        $sql = "DELETE FROM personal_transactions WHERE uid = :uid AND user_id = :user_id";
        $affected = Database::execute($sql, [
            'uid'     => $uid,
            'user_id' => $userId,
        ]);

        return $affected > 0;
    }

    /**
     * Find a single transaction by UID and user_id
     */
    public static function findById(string $uid, string $userId): ?array
    {
        $sql = "SELECT * FROM personal_transactions WHERE uid = :uid AND user_id = :user_id LIMIT 1";
        return Database::fetchOne($sql, [
            'uid'     => $uid,
            'user_id' => $userId,
        ]);
    }

    /**
     * Get transactions by user with optional filtering
     */
    public static function getByUser(
        string $userId,
        ?string $month = null,
        ?string $type = null,
        ?string $category = null,
        ?string $wallet = null,
        ?string $search = null
    ): array {
        $conditions = ['user_id = :user_id'];
        $params = ['user_id' => $userId];

        if (!empty($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $conditions[] = "DATE_FORMAT(transaction_date, '%Y-%m') = :month";
            $params['month'] = $month;
        }

        if (!empty($type) && in_array(strtoupper($type), ['INCOME', 'EXPENSE'], true)) {
            $conditions[] = "type = :type";
            $params['type'] = strtoupper($type);
        }

        if (!empty($category)) {
            $conditions[] = "category = :category";
            $params['category'] = $category;
        }

        if (!empty($wallet)) {
            $conditions[] = "wallet = :wallet";
            $params['wallet'] = $wallet;
        }

        if (!empty($search)) {
            $conditions[] = "(description LIKE :search OR notes LIKE :search OR category LIKE :search OR wallet LIKE :search)";
            $params['search'] = '%' . trim($search) . '%';
        }

        $whereSql = implode(' AND ', $conditions);
        $sql = "SELECT * FROM personal_transactions 
                WHERE {$whereSql} 
                ORDER BY transaction_date DESC, created_at DESC, id DESC";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Calculate monthly summary statistics
     */
    public static function getMonthlySummary(string $userId, ?string $month = null): array
    {
        if (empty($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $sql = "SELECT 
                    COALESCE(SUM(CASE WHEN type = 'INCOME' THEN amount ELSE 0 END), 0) AS total_income,
                    COALESCE(SUM(CASE WHEN type = 'EXPENSE' THEN amount ELSE 0 END), 0) AS total_expense,
                    COUNT(*) AS transaction_count
                FROM personal_transactions 
                WHERE user_id = :user_id 
                  AND DATE_FORMAT(transaction_date, '%Y-%m') = :month";

        $row = Database::fetchOne($sql, [
            'user_id' => $userId,
            'month'   => $month,
        ]);

        $totalIncome = (int)($row['total_income'] ?? 0);
        $totalExpense = (int)($row['total_expense'] ?? 0);
        $netBalance = $totalIncome - $totalExpense;
        $transactionCount = (int)($row['transaction_count'] ?? 0);

        // Daily average expense calculation
        $monthDays = (int)date('t', strtotime($month . '-01'));
        if ($month === date('Y-m')) {
            $daysCount = max(1, (int)date('j'));
        } else {
            $daysCount = max(1, $monthDays);
        }
        $dailyAverageExpense = (int)round($totalExpense / $daysCount);

        return [
            'total_income'          => $totalIncome,
            'total_expense'         => $totalExpense,
            'net_balance'           => $netBalance,
            'transaction_count'     => $transactionCount,
            'daily_average_expense' => $dailyAverageExpense,
            'days_considered'       => $daysCount,
            'month'                 => $month,
        ];
    }

    /**
     * Get category breakdown with counts, totals, and percentages
     */
    public static function getCategoryBreakdown(string $userId, ?string $month = null, string $type = 'EXPENSE'): array
    {
        if (empty($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $type = strtoupper($type);
        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = 'EXPENSE';
        }

        $sql = "SELECT 
                    category,
                    COALESCE(SUM(amount), 0) AS total_amount,
                    COUNT(*) AS count
                FROM personal_transactions 
                WHERE user_id = :user_id 
                  AND DATE_FORMAT(transaction_date, '%Y-%m') = :month 
                  AND type = :type 
                GROUP BY category 
                ORDER BY total_amount DESC";

        $rows = Database::fetchAll($sql, [
            'user_id' => $userId,
            'month'   => $month,
            'type'    => $type,
        ]);

        $grandTotal = 0;
        foreach ($rows as $r) {
            $grandTotal += (int)$r['total_amount'];
        }

        $result = [];
        foreach ($rows as $row) {
            $amount = (int)$row['total_amount'];
            $pct = $grandTotal > 0 ? round(($amount / $grandTotal) * 100, 1) : 0.0;
            $result[] = [
                'category'     => $row['category'],
                'total_amount' => $amount,
                'count'        => (int)$row['count'],
                'percentage'   => $pct,
            ];
        }

        return $result;
    }

    /**
     * Get wallet / payment source breakdown
     */
    public static function getWalletBreakdown(string $userId, ?string $month = null): array
    {
        if (empty($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $sql = "SELECT 
                    wallet,
                    COALESCE(SUM(CASE WHEN type = 'INCOME' THEN amount ELSE 0 END), 0) AS total_income,
                    COALESCE(SUM(CASE WHEN type = 'EXPENSE' THEN amount ELSE 0 END), 0) AS total_expense,
                    COUNT(*) AS count
                FROM personal_transactions 
                WHERE user_id = :user_id 
                  AND DATE_FORMAT(transaction_date, '%Y-%m') = :month 
                GROUP BY wallet 
                ORDER BY SUM(amount) DESC";

        $rows = Database::fetchAll($sql, [
            'user_id' => $userId,
            'month'   => $month,
        ]);

        $result = [];
        foreach ($rows as $row) {
            $income = (int)$row['total_income'];
            $expense = (int)$row['total_expense'];
            $result[] = [
                'wallet'        => $row['wallet'],
                'total_income'  => $income,
                'total_expense' => $expense,
                'net'           => $income - $expense,
                'count'         => (int)$row['count'],
            ];
        }

        return $result;
    }

    /**
     * Get list of available distinct months for the user
     */
    public static function getAvailableMonths(string $userId): array
    {
        $sql = "SELECT DISTINCT DATE_FORMAT(transaction_date, '%Y-%m') AS month 
                FROM personal_transactions 
                WHERE user_id = :user_id 
                ORDER BY month DESC";

        $rows = Database::fetchAll($sql, ['user_id' => $userId]);
        $months = array_column($rows, 'month');

        $currentMonth = date('Y-m');
        if (!in_array($currentMonth, $months, true)) {
            array_unshift($months, $currentMonth);
        }

        return $months;
    }
}
