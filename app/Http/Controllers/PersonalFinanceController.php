<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\PersonalTransaction;

class PersonalFinanceController
{
    /**
     * Display personal finance dashboard and transactions list
     */
    public function index(Request $request): Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

        $userId = Auth::uid();
        if (!$userId) {
            return Response::redirect('/login');
        }

        // Filters
        $month = trim((string)$request->get('month', ''));
        if (empty($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $type = strtoupper(trim((string)$request->get('type', '')));
        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = '';
        }

        $category = trim((string)$request->get('category', ''));
        $wallet = trim((string)$request->get('wallet', ''));
        $search = trim((string)$request->get('search', ''));

        // Query data
        $transactions = PersonalTransaction::getByUser(
            $userId,
            $month,
            $type ?: null,
            $category ?: null,
            $wallet ?: null,
            $search ?: null
        );

        $summary = PersonalTransaction::getMonthlySummary($userId, $month);
        $expenseCategoryBreakdown = PersonalTransaction::getCategoryBreakdown($userId, $month, 'EXPENSE');
        $incomeCategoryBreakdown = PersonalTransaction::getCategoryBreakdown($userId, $month, 'INCOME');
        $walletBreakdown = PersonalTransaction::getWalletBreakdown($userId, $month);
        $availableMonths = PersonalTransaction::getAvailableMonths($userId);

        $html = View::render('personal_finance/index', [
            'title'                    => 'Manajemen Keuangan Pribadi — KontrakanKu',
            'user'                     => Auth::user(),
            'transactions'             => $transactions,
            'summary'                  => $summary,
            'expenseCategoryBreakdown' => $expenseCategoryBreakdown,
            'incomeCategoryBreakdown'  => $incomeCategoryBreakdown,
            'walletBreakdown'          => $walletBreakdown,
            'availableMonths'          => $availableMonths,
            'selectedMonth'            => $month,
            'selectedType'             => $type,
            'selectedCategory'         => $category,
            'selectedWallet'           => $wallet,
            'searchQuery'              => $search,
            'categoriesIncome'         => PersonalTransaction::CATEGORIES_INCOME,
            'categoriesExpense'        => PersonalTransaction::CATEGORIES_EXPENSE,
            'wallets'                  => PersonalTransaction::WALLETS,
        ]);

        return Response::html($html);
    }

    /**
     * Store a newly created transaction
     */
    public function store(Request $request): Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

        $userId = Auth::uid();
        if (!$userId) {
            return Response::redirect('/login');
        }

        $type = strtoupper(trim((string)$request->get('type', 'EXPENSE')));
        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = 'EXPENSE';
        }

        // Clean amount string to raw integer
        $rawAmount = (string)$request->get('amount', '0');
        $cleanAmount = (int)preg_replace('/[^0-9]/', '', $rawAmount);

        $category = trim((string)$request->get('category', ''));
        $wallet = trim((string)$request->get('wallet', 'Tunai / Cash'));
        $transactionDate = trim((string)$request->get('transaction_date', date('Y-m-d')));
        $description = trim((string)$request->get('description', ''));
        $notes = trim((string)$request->get('notes', ''));

        // Validate required fields
        if ($cleanAmount <= 0) {
            return Response::redirect('/personal-finance?error=' . urlencode('Nominal transaksi harus lebih dari Rp 0'));
        }

        if (empty($description)) {
            return Response::redirect('/personal-finance?error=' . urlencode('Deskripsi atau keperluan transaksi wajib diisi'));
        }

        if (empty($category)) {
            return Response::redirect('/personal-finance?error=' . urlencode('Kategori transaksi wajib dipilih'));
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $transactionDate)) {
            $transactionDate = date('Y-m-d');
        }

        // Handle optional receipt upload (max 3MB, jpg, png, webp)
        $receiptImage = null;
        if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['receipt_image'];

            if ($file['size'] > 3 * 1024 * 1024) {
                return Response::redirect('/personal-finance?error=' . urlencode('Ukuran berkas struk/bukti transfer maksimal 3 MB'));
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $imgSize = @getimagesize($file['tmp_name']);
            if (in_array($mime, $allowedMimes, true) && $imgSize !== false) {
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $extMap[$mime] ?? 'jpg';
                $filename = 'rcp_pt_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $targetDir = APP_ROOT . '/public/uploads/personal_receipts';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $targetFile = $targetDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $receiptImage = '/uploads/personal_receipts/' . $filename;
                }
            } else {
                return Response::redirect('/personal-finance?error=' . urlencode('Format foto bukti tidak valid. Harap gunakan JPG, PNG, atau WEBP.'));
            }
        }

        PersonalTransaction::create([
            'user_id'          => $userId,
            'type'             => $type,
            'category'         => $category,
            'amount'           => $cleanAmount,
            'wallet'           => $wallet,
            'transaction_date' => $transactionDate,
            'description'      => $description,
            'notes'            => $notes,
            'receipt_image'    => $receiptImage,
        ]);

        $month = substr($transactionDate, 0, 7);
        $typeLabel = $type === 'INCOME' ? 'Pemasukan' : 'Pengeluaran';
        $successMsg = "Transaksi {$typeLabel} sebesar Rp " . number_format($cleanAmount, 0, ',', '.') . " berhasil dicatat!";

        return Response::redirect('/personal-finance?month=' . urlencode($month) . '&success=' . urlencode($successMsg));
    }

    /**
     * Update an existing personal transaction
     */
    public function update(Request $request): Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

        $userId = Auth::uid();
        if (!$userId) {
            return Response::redirect('/login');
        }

        $uid = trim((string)$request->get('uid', ''));
        if (empty($uid)) {
            return Response::redirect('/personal-finance?error=' . urlencode('ID transaksi tidak valid'));
        }

        $existing = PersonalTransaction::findById($uid, $userId);
        if (!$existing) {
            return Response::redirect('/personal-finance?error=' . urlencode('Transaksi tidak ditemukan atau Anda tidak memiliki akses'));
        }

        $type = strtoupper(trim((string)$request->get('type', $existing['type'])));
        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = 'EXPENSE';
        }

        $rawAmount = (string)$request->get('amount', (string)$existing['amount']);
        $cleanAmount = (int)preg_replace('/[^0-9]/', '', $rawAmount);

        $category = trim((string)$request->get('category', $existing['category']));
        $wallet = trim((string)$request->get('wallet', $existing['wallet']));
        $transactionDate = trim((string)$request->get('transaction_date', $existing['transaction_date']));
        $description = trim((string)$request->get('description', $existing['description']));
        $notes = trim((string)$request->get('notes', (string)($existing['notes'] ?? '')));
        $deleteReceipt = !empty($request->get('delete_receipt'));

        if ($cleanAmount <= 0) {
            return Response::redirect('/personal-finance?error=' . urlencode('Nominal transaksi harus lebih dari Rp 0'));
        }

        if (empty($description)) {
            return Response::redirect('/personal-finance?error=' . urlencode('Deskripsi transaksi wajib diisi'));
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $transactionDate)) {
            $transactionDate = $existing['transaction_date'];
        }

        $receiptImage = $existing['receipt_image'];

        // Remove receipt if requested
        if ($deleteReceipt && $receiptImage) {
            $oldPath = APP_ROOT . '/public' . $receiptImage;
            if (file_exists($oldPath) && is_file($oldPath)) {
                @unlink($oldPath);
            }
            $receiptImage = null;
        }

        // Handle new file upload
        if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['receipt_image'];

            if ($file['size'] > 3 * 1024 * 1024) {
                return Response::redirect('/personal-finance?error=' . urlencode('Ukuran berkas struk maksimal 3 MB'));
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $imgSize = @getimagesize($file['tmp_name']);
            if (in_array($mime, $allowedMimes, true) && $imgSize !== false) {
                // Delete old file if present
                if ($existing['receipt_image']) {
                    $oldPath = APP_ROOT . '/public' . $existing['receipt_image'];
                    if (file_exists($oldPath) && is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }

                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $extMap[$mime] ?? 'jpg';
                $filename = 'rcp_pt_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $targetDir = APP_ROOT . '/public/uploads/personal_receipts';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $targetFile = $targetDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $receiptImage = '/uploads/personal_receipts/' . $filename;
                }
            } else {
                return Response::redirect('/personal-finance?error=' . urlencode('Format foto struk tidak valid. Harap gunakan JPG, PNG, atau WEBP.'));
            }
        }

        PersonalTransaction::update($uid, $userId, [
            'type'             => $type,
            'category'         => $category,
            'amount'           => $cleanAmount,
            'wallet'           => $wallet,
            'transaction_date' => $transactionDate,
            'description'      => $description,
            'notes'            => $notes,
            'receipt_image'    => $receiptImage,
        ]);

        $month = substr($transactionDate, 0, 7);
        return Response::redirect('/personal-finance?month=' . urlencode($month) . '&success=' . urlencode('Transaksi berhasil diperbarui!'));
    }

    /**
     * Delete an existing personal transaction
     */
    public function delete(Request $request): Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

        $userId = Auth::uid();
        if (!$userId) {
            return Response::redirect('/login');
        }

        $uid = trim((string)$request->get('uid', ''));
        if (empty($uid)) {
            return Response::redirect('/personal-finance?error=' . urlencode('ID transaksi tidak ditemukan'));
        }

        $existing = PersonalTransaction::findById($uid, $userId);
        if (!$existing) {
            return Response::redirect('/personal-finance?error=' . urlencode('Transaksi tidak ditemukan atau Anda tidak berhak menghapusnya'));
        }

        // Delete receipt image if exists
        if (!empty($existing['receipt_image'])) {
            $path = APP_ROOT . '/public' . $existing['receipt_image'];
            if (file_exists($path) && is_file($path)) {
                @unlink($path);
            }
        }

        PersonalTransaction::delete($uid, $userId);

        $month = substr($existing['transaction_date'] ?? date('Y-m-d'), 0, 7);
        return Response::redirect('/personal-finance?month=' . urlencode($month) . '&success=' . urlencode('Transaksi berhasil dihapus'));
    }

    /**
     * Export personal transactions to clean CSV
     */
    public function exportCsv(Request $request): Response
    {
        if (!Auth::check()) {
            return Response::redirect('/login');
        }

        $userId = Auth::uid();
        if (!$userId) {
            return Response::redirect('/login');
        }

        $month = trim((string)$request->get('month', ''));
        if (empty($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $type = strtoupper(trim((string)$request->get('type', '')));
        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = '';
        }

        $category = trim((string)$request->get('category', ''));
        $wallet = trim((string)$request->get('wallet', ''));
        $search = trim((string)$request->get('search', ''));

        $transactions = PersonalTransaction::getByUser(
            $userId,
            $month,
            $type ?: null,
            $category ?: null,
            $wallet ?: null,
            $search ?: null
        );

        $output = fopen('php://temp', 'r+');
        // UTF-8 BOM for Microsoft Excel compatibility
        fputs($output, "\xEF\xBB\xBF");

        // Header Row
        fputcsv($output, [
            'ID Transaksi',
            'Tanggal',
            'Jenis',
            'Kategori',
            'Dompet / Rekening',
            'Deskripsi',
            'Nominal (Rp)',
            'Catatan',
            'Ada Bukti Struk',
            'Waktu Dibuat',
        ]);

        foreach ($transactions as $t) {
            fputcsv($output, [
                $t['uid'],
                $t['transaction_date'],
                $t['type'] === 'INCOME' ? 'Pemasukan' : 'Pengeluaran',
                $t['category'],
                $t['wallet'],
                $t['description'],
                $t['amount'],
                $t['notes'] ?? '',
                !empty($t['receipt_image']) ? 'Ya' : 'Tidak',
                $t['created_at'],
            ]);
        }

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        $cleanMonth = preg_replace('/[^0-9]/', '_', $month);
        $filename = "laporan_keuangan_pribadi_{$cleanMonth}.csv";

        return Response::download($csvContent, $filename, 'text/csv; charset=utf-8');
    }
}
