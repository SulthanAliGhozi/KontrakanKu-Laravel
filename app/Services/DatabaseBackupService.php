<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use Throwable;

/**
 * KontrakanKu - Database Backup & Restore Service
 * 
 * Generates self-contained, standards-compliant MySQL/MariaDB .sql dumps
 * and performs safe restorations for the KontrakanKu web application.
 */
class DatabaseBackupService
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance();
    }

    /**
     * Get database statistics (tables count, row count, size, etc.)
     *
     * @return array{
     *   database_name: string,
     *   tables_count: int,
     *   total_rows: int,
     *   size_bytes: int,
     *   size_formatted: string,
     *   tables: array<int, array{name: string, rows: int, bytes: int, size: string}>,
     *   last_backup: ?string,
     *   connection_status: string
     * }
     */
    public function getDatabaseStats(): array
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $dbName = 'database.sqlite';
            $tablesStmt = $this->pdo->query("SELECT name as table_name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $schemaTables = $tablesStmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            try {
                $dbName = (string)$this->pdo->query("SELECT DATABASE()")->fetchColumn();
            } catch (\Throwable) {
                $dbName = config('db.name', 'kontrakanku_db');
            }
            if (empty($dbName)) {
                $dbName = config('db.name', 'kontrakanku_db');
            }

            try {
                $stmt = $this->pdo->prepare("
                    SELECT 
                        TABLE_NAME AS table_name,
                        TABLE_ROWS AS estimated_rows,
                        DATA_LENGTH AS data_length,
                        INDEX_LENGTH AS index_length,
                        (DATA_LENGTH + INDEX_LENGTH) AS total_bytes
                    FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA = ?
                    ORDER BY TABLE_NAME ASC
                ");
                $stmt->execute([$dbName]);
                $schemaTables = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (\Throwable) {
                $schemaTables = [];
            }
        }

        $tablesCount = count($schemaTables);
        $totalBytes = 0;
        $totalRows = 0;
        $tableDetails = [];

        foreach ($schemaTables as $t) {
            $tableName = (string)$t['table_name'];
            $bytes = (int)($t['total_bytes'] ?? 0);
            $totalBytes += $bytes;

            // Retrieve accurate row count
            try {
                $actualRows = (int)$this->pdo->query("SELECT COUNT(*) FROM `{$tableName}`")->fetchColumn();
            } catch (Throwable) {
                $actualRows = (int)($t['estimated_rows'] ?? 0);
            }
            $totalRows += $actualRows;

            $tableDetails[] = [
                'name' => $tableName,
                'rows' => $actualRows,
                'bytes' => $bytes,
                'size' => $this->formatBytes($bytes),
            ];
        }

        return [
            'database_name' => $dbName,
            'tables_count' => $tablesCount,
            'total_rows' => $totalRows,
            'size_bytes' => $totalBytes,
            'size_formatted' => $this->formatBytes($totalBytes),
            'tables' => $tableDetails,
            'last_backup' => $this->getLastBackupTime(),
            'connection_status' => 'Aktif (MySQL / MariaDB)',
        ];
    }

    /**
     * Generates a complete, clean, self-contained MySQL/MariaDB .sql dump of the database.
     *
     * @return string SQL dump content
     */
    public function generateBackup(): string
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $dbName = 'database.sqlite';
            $tablesStmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            try {
                $dbName = (string)$this->pdo->query("SELECT DATABASE()")->fetchColumn();
            } catch (\Throwable) {
                $dbName = config('db.name', 'kontrakanku_db');
            }
            if (empty($dbName)) {
                $dbName = config('db.name', 'kontrakanku_db');
            }

            $tablesStmt = $this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = $tablesStmt->fetchAll(PDO::FETCH_COLUMN);
        }

        // Pre-calculate summary info for header comments
        $summaryLines = [];
        $totalRows = 0;
        $tableRowCounts = [];

        foreach ($tables as $table) {
            try {
                $rowCount = (int)$this->pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            } catch (Throwable) {
                $rowCount = 0;
            }
            $tableRowCounts[$table] = $rowCount;
            $totalRows += $rowCount;
            $summaryLines[] = sprintf("--   - `%-24s` : %d baris", $table, $rowCount);
        }

        $dumpTime = date('Y-m-d H:i:s');
        $appName = config('app.name', 'KontrakanKu');
        $version = '2.5.0';

        // 1. Build Header
        $sql = "-- ==============================================================================\n";
        $sql .= "-- KontrakanKu - Full Database Backup Dump\n";
        $sql .= "-- ==============================================================================\n";
        $sql .= "-- Aplikasi       : {$appName} (v{$version})\n";
        $sql .= "-- Basis Data     : `{$dbName}`\n";
        $sql .= "-- Waktu Dump     : {$dumpTime} (WIB)\n";
        $sql .= "-- Total Tabel    : " . count($tables) . "\n";
        $sql .= "-- Total Rekaman  : {$totalRows}\n";
        $sql .= "-- Engine         : MySQL / MariaDB (InnoDB, utf8mb4_unicode_ci)\n";
        $sql .= "-- Karakteristik  : Self-contained, Transaction-Safe, Foreign Key Disabled\n";
        $sql .= "-- ==============================================================================\n";
        $sql .= "-- Ringkasan Tabel & Jumlah Baris:\n";
        $sql .= implode("\n", $summaryLines) . "\n";
        $sql .= "-- ==============================================================================\n\n";

        // 2. Set strict SQL environment and disable foreign keys
        $sql .= "SET NAMES utf8mb4;\n";
        $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n";
        $sql .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
        $sql .= "SET time_zone = \"+00:00\";\n\n";

        // 3. Iterate through each table to dump schema & data
        foreach ($tables as $index => $table) {
            $num = $index + 1;
            $sql .= "-- ------------------------------------------------------------------------------\n";
            $sql .= "-- {$num}. Struktur Tabel untuk `{$table}`\n";
            $sql .= "-- ------------------------------------------------------------------------------\n";
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";

            // SHOW CREATE TABLE
            $createStmt = $this->pdo->query("SHOW CREATE TABLE `{$table}`");
            $createRow = $createStmt->fetch(PDO::FETCH_NUM);
            $createTableSql = $createRow[1] ?? '';
            $sql .= $createTableSql . ";\n\n";

            // DUMP ROWS DATA
            $rowCount = $tableRowCounts[$table] ?? 0;
            $sql .= "-- Dumping data untuk tabel `{$table}` ({$rowCount} baris)\n";

            if ($rowCount === 0) {
                $sql .= "-- (Tabel `{$table}` kosong)\n\n";
                continue;
            }

            // Get Columns list
            $colStmt = $this->pdo->query("SHOW COLUMNS FROM `{$table}`");
            $columns = $colStmt->fetchAll(PDO::FETCH_COLUMN);
            $escapedCols = array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', $columns);
            $colsList = implode(', ', $escapedCols);

            // Fetch all rows
            $dataStmt = $this->pdo->query("SELECT * FROM `{$table}`");
            $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

            // Dump rows using batch inserts (up to 100 rows per INSERT block)
            $batches = array_chunk($rows, 100);
            foreach ($batches as $batch) {
                $batchValues = [];
                foreach ($batch as $row) {
                    $rowVals = [];
                    foreach ($columns as $col) {
                        $val = $row[$col] ?? null;
                        if ($val === null) {
                            $rowVals[] = 'NULL';
                        } elseif (is_int($val)) {
                            $rowVals[] = (string)$val;
                        } elseif (is_float($val)) {
                            $rowVals[] = sprintf('%F', $val);
                        } else {
                            // Properly escape and quote strings/datetimes/blobs
                            $rowVals[] = $this->pdo->quote((string)$val);
                        }
                    }
                    $batchValues[] = '  (' . implode(', ', $rowVals) . ')';
                }

                $sql .= "INSERT INTO `{$table}` ({$colsList}) VALUES\n" . implode(",\n", $batchValues) . ";\n";
            }

            $sql .= "\n";
        }

        // 4. Restore Foreign Key Checks at the bottom
        $sql .= "-- ------------------------------------------------------------------------------\n";
        $sql .= "-- Pemulihan Pengaturan Integritas & Foreign Key\n";
        $sql .= "-- ------------------------------------------------------------------------------\n";
        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n\n";
        $sql .= "-- Backup selesai pada " . date('Y-m-d H:i:s') . "\n";

        // 5. Update last backup timestamp
        $this->recordBackupTimestamp();

        return $sql;
    }

    /**
     * Alias for generateBackup().
     */
    public function exportSql(): string
    {
        return $this->generateBackup();
    }

    /**
     * Safely executes an uploaded SQL dump to restore the database.
     *
     * @param string $sqlContent
     * @return array{success: bool, tables_restored: int, error: string}
     */
    public function restoreFromSql(string $sqlContent): array
    {
        // Remove UTF-8 Byte Order Mark (BOM) if present
        $sqlContent = preg_replace('/^\xEF\xBB\xBF/', '', trim($sqlContent));

        if (empty($sqlContent)) {
            return [
                'success' => false,
                'tables_restored' => 0,
                'error' => 'Berkas SQL kosong atau tidak memiliki isi yang dapat diproses.',
            ];
        }

        // Check for binary data
        if (str_contains($sqlContent, "\0")) {
            return [
                'success' => false,
                'tables_restored' => 0,
                'error' => 'Berkas terdeteksi sebagai berkas biner bukan skrip SQL teks yang valid.',
            ];
        }

        // Detect number of tables being created or modified in dump
        preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"]?([a-zA-Z0-9_]+)[`"]?/i', $sqlContent, $matchesCreate);
        $createdTables = array_unique($matchesCreate[1] ?? []);
        $tablesRestored = count($createdTables);

        if ($tablesRestored === 0) {
            preg_match_all('/INSERT\s+INTO\s+[`"]?([a-zA-Z0-9_]+)[`"]?/i', $sqlContent, $matchesInsert);
            $insertedTables = array_unique($matchesInsert[1] ?? []);
            $tablesRestored = count($insertedTables);
        }

        if ($tablesRestored === 0) {
            return [
                'success' => false,
                'tables_restored' => 0,
                'error' => 'Berkas SQL tidak mengandung instruksi CREATE TABLE atau INSERT INTO yang valid.',
            ];
        }

        try {
            // Disable foreign key checks to allow restoring tables in any order
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0; SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';");

            // Execute the SQL dump script
            $this->pdo->exec($sqlContent);

            return [
                'success' => true,
                'tables_restored' => $tablesRestored,
                'error' => '',
            ];
        } catch (Throwable $e) {
            error_log("[KontrakanKu Restore Error] " . $e->getMessage());
            return [
                'success' => false,
                'tables_restored' => 0,
                'error' => 'Gagal memulihkan database: ' . $e->getMessage(),
            ];
        } finally {
            try {
                $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
            } catch (Throwable) {
                // Ignore rollback/reset failure
            }
        }
    }

    /**
     * Get the timestamp of the last recorded backup.
     */
    public function getLastBackupTime(): ?string
    {
        $file = defined('APP_ROOT') ? APP_ROOT . '/database/.last_backup' : dirname(__DIR__, 2) . '/database/.last_backup';
        if (file_exists($file)) {
            $ts = trim((string)file_get_contents($file));
            return !empty($ts) ? $ts : null;
        }
        return null;
    }

    /**
     * Record the current timestamp as the last backup time.
     */
    public function recordBackupTimestamp(): void
    {
        $dir = defined('APP_ROOT') ? APP_ROOT . '/database' : dirname(__DIR__, 2) . '/database';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file = $dir . '/.last_backup';
        @file_put_contents($file, date('Y-m-d H:i:s'));
    }

    /**
     * Format byte values to human readable string (KB, MB).
     */
    public function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        } elseif ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        return $bytes . ' B';
    }
}
