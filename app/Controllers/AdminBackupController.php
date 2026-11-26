<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\DatabaseBackupService;

/**
 * KontrakanKu - Admin Backup & Restore Controller
 * 
 * Manages database snapshots, raw .sql downloads, environment audits,
 * and secure point-in-time SQL dump restorations.
 */
class AdminBackupController
{
    /**
     * Display the backup and restore management panel.
     */
    public function index(Request $request): Response
    {
        $backupService = new DatabaseBackupService();
        $stats = $backupService->getDatabaseStats();

        $envInfo = [
            'app_env'             => (string)config('app.env', 'production'),
            'app_debug'           => config('app.debug', false) ? 'Aktif' : 'Non-aktif',
            'db_driver'           => (string)config('db.driver', 'mysql'),
            'db_host'             => (string)config('db.host', '127.0.0.1'),
            'db_port'             => (int)config('db.port', 3306),
            'db_name'             => (string)$stats['database_name'],
            'db_charset'          => (string)config('db.charset', 'utf8mb4'),
            'php_version'         => PHP_VERSION,
            'server_software'     => $_SERVER['SERVER_SOFTWARE'] ?? (PHP_SAPI === 'cli' ? 'PHP CLI / Built-in' : 'Web Server'),
            'upload_max_filesize' => ini_get('upload_max_filesize') ?: '2M',
            'post_max_size'       => ini_get('post_max_size') ?: '8M',
            'memory_limit'        => ini_get('memory_limit') ?: '128M',
            'timezone'            => (string)config('app.timezone', 'Asia/Jakarta'),
        ];

        return Response::html(View::render('admin/backup', [
            'title'      => 'Backup & Restore Database — KontrakanKu Admin',
            'stats'      => $stats,
            'envInfo'    => $envInfo,
            'lastBackup' => $stats['last_backup'],
            'success'    => $request->get('success'),
            'error'      => $request->get('error'),
        ]));
    }

    /**
     * Generate complete MySQL dump and trigger direct browser attachment download.
     */
    public function download(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/admin/backup?error=' . urlencode('Akses ditolak: Hanya Administrator yang berwenang mengunduh backup database.'));
        }

        $backupService = new DatabaseBackupService();
        $sqlContent = $backupService->generateBackup();
        $filename = "kontrakanku_backup_" . date('Ymd_His') . ".sql";

        return Response::download($sqlContent, $filename, 'application/sql; charset=utf-8');
    }

    /**
     * Handle uploaded .sql backup file and execute restoration.
     */
    public function restore(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return Response::redirect('/admin/backup?error=' . urlencode('Token keamanan (CSRF) tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman.'));
        }

        if (!Auth::isAdmin()) {
            return Response::redirect('/admin/backup?error=' . urlencode('Akses ditolak: Hanya Administrator yang berwenang memulihkan database.'));
        }

        if (!isset($_FILES['sql_file']) || $_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
            $errorCode = $_FILES['sql_file']['error'] ?? UPLOAD_ERR_NO_FILE;
            $errMsg = match ($errorCode) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas melebihi batas upload maksimal server (' . (ini_get('upload_max_filesize') ?: '2M') . ').',
                UPLOAD_ERR_PARTIAL   => 'Berkas hanya terunggah sebagian. Silakan coba kembali.',
                UPLOAD_ERR_NO_FILE   => 'Silakan pilih berkas .sql yang valid terlebih dahulu.',
                UPLOAD_ERR_NO_TMP_DIR=> 'Direktori sementara (tmp) server tidak ditemukan.',
                UPLOAD_ERR_CANT_WRITE=> 'Gagal menulis berkas ke penyimpanan server.',
                default              => 'Terjadi kesalahan saat mengunggah berkas backup SQL.',
            };
            return Response::redirect('/admin/backup?error=' . urlencode($errMsg));
        }

        $file = $_FILES['sql_file'];
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));

        if ($ext !== 'sql') {
            return Response::redirect('/admin/backup?error=' . urlencode('Format berkas tidak valid. Harap unggah berkas dengan format .sql'));
        }

        $sqlContent = file_get_contents($file['tmp_name']);
        if ($sqlContent === false) {
            return Response::redirect('/admin/backup?error=' . urlencode('Gagal membaca isi berkas .sql yang diunggah.'));
        }

        $backupService = new DatabaseBackupService();
        $result = $backupService->restoreFromSql($sqlContent);

        if (!$result['success']) {
            return Response::redirect('/admin/backup?error=' . urlencode($result['error']));
        }

        $restoredCount = $result['tables_restored'];
        $cleanFileName = htmlspecialchars(basename((string)$file['name']), ENT_QUOTES, 'UTF-8');
        $successMsg = "Database berhasil dipulihkan dari '{$cleanFileName}'! Total {$restoredCount} tabel berhasil disinkronkan.";

        return Response::redirect('/admin/backup?success=' . urlencode($successMsg));
    }
}
