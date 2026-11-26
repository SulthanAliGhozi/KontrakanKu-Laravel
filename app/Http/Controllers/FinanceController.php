<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Expense;
use App\Models\Notification;
use App\Models\Settlement;
use App\Models\User;
use App\Services\NetBalanceEngine;
use App\Services\QRISEngine;

class FinanceController
{
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        $members = User::getMembersByHouse($houseId);
        $memberMap = [];
        foreach ($members as $m) {
            $memberMap[$m['uid']] = $m;
        }

        // 1. Get all expenses & split bills
        $expenses = Expense::getAllByHouse($houseId);

        // 2. Get settlements
        $settlements = Settlement::getAllByHouse($houseId);

        // Map pending settlements by debtor_id . '_' . creditor_id for fast lookup in view
        $pendingSettlements = [];
        foreach ($settlements as $s) {
            if ($s['status'] === 'PENDING') {
                $key = $s['debtor_id'] . '_' . $s['creditor_id'];
                if (!isset($pendingSettlements[$key])) {
                    $pendingSettlements[$key] = $s;
                }
            }
        }

        // 3. Calculate Net Balances and Simplified Settlement Plan
        $allMemberIds = array_column($members, 'uid');
        $netPositions = NetBalanceEngine::calculateNetBalances($allMemberIds, $expenses, $settlements);
        $settlementPlan = NetBalanceEngine::generateSettlementPlan($netPositions);

        // 4. Wallet (Kas) balance & mutations
        $walletTx = Database::fetchAll("SELECT * FROM wallet_transactions WHERE house_id = :h ORDER BY created_at DESC LIMIT 15", ['h' => $houseId]);
        $walletSummary = Database::fetchOne("SELECT 
            COALESCE(SUM(CASE WHEN type = 'INCOME' THEN amount ELSE -amount END), 0) as balance,
            COALESCE(SUM(CASE WHEN type = 'INCOME' THEN amount ELSE 0 END), 0) as total_in,
            COALESCE(SUM(CASE WHEN type = 'EXPENSE' THEN amount ELSE 0 END), 0) as total_out
            FROM wallet_transactions WHERE house_id = :h", ['h' => $houseId]);

        return Response::html(View::render('finance/index', [
            'expenses' => $expenses,
            'settlements' => $settlements,
            'pendingSettlements' => $pendingSettlements,
            'netPositions' => $netPositions,
            'settlementPlan' => $settlementPlan,
            'walletTx' => $walletTx,
            'walletSummary' => $walletSummary,
            'members' => $members,
            'memberMap' => $memberMap,
            'currentUid' => Auth::uid(),
            'isAdmin' => Auth::isAdmin(),
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    public function storeSplitBill(Request $request): Response
    {
        $houseId = Auth::houseId();
        $title = trim((string)$request->get('title', ''));
        $totalAmount = (int)$request->get('amount', 0);
        $payerId = (string)$request->get('payer_id', Auth::uid());
        $category = (string)$request->get('category', 'WIFI');
        $date = (string)$request->get('date', date('Y-m-d'));
        $splitType = (string)$request->get('split_type', 'EQUAL');
        $selectedParticipants = (array)$request->get('participants', []);
        $notes = trim((string)$request->get('notes', ''));

        if (empty($title) || $totalAmount <= 0) {
            return Response::redirect('/finance?error=Judul dan nominal tagihan harus valid');
        }

        // Upload Receipt Image (JPG, PNG, WEBP max 3MB)
        $receiptImage = null;
        if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['receipt_image'];

            if ($file['size'] > 3 * 1024 * 1024) {
                return Response::redirect('/finance?error=Ukuran berkas struk belanja maksimal 3 MB');
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $imgSize = @getimagesize($file['tmp_name']);
            if (in_array($mime, $allowedMimes, true) && $imgSize !== false) {
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $extMap[$mime] ?? 'jpg';
                $filename = 'rcp_exp_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $targetDir = APP_ROOT . '/public/uploads/receipts';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $targetFile = $targetDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $receiptImage = '/uploads/receipts/' . $filename;
                }
            } else {
                return Response::redirect('/finance?error=Format foto struk tidak valid. Gunakan format JPG, PNG, atau WEBP.');
            }
        }

        if (empty($selectedParticipants)) {
            $all = User::getMembersByHouse($houseId);
            $selectedParticipants = array_column($all, 'uid');
        }

        // Calculate split amounts
        $count = count($selectedParticipants);
        $perPerson = (int)ceil($totalAmount / max(1, $count));

        $participantsData = [];
        foreach ($selectedParticipants as $uid) {
            $isPayer = ($uid === $payerId);
            $participantsData[] = [
                'memberId' => $uid,
                'amount' => $perPerson,
                'isPaid' => $isPayer, // Payer has already paid their own share
                'paidAt' => $isPayer ? date('Y-m-d H:i:s') : null,
            ];
        }

        Expense::create([
            'house_id' => $houseId,
            'title' => $title,
            'amount' => $totalAmount,
            'payer_id' => $payerId,
            'category' => $category,
            'date' => $date,
            'split_type' => $splitType,
            'participants' => $participantsData,
            'notes' => $notes,
            'receipt_image' => $receiptImage,
        ]);

        // Trigger notifications to each participant (except payer)
        $payerUser = User::findByUid($payerId);
        $payerName = $payerUser['name'] ?? 'Teman Kontrakan';
        foreach ($selectedParticipants as $pUid) {
            if ($pUid !== $payerId) {
                Notification::create(
                    $houseId,
                    $pUid,
                    'SPLIT_BILL',
                    'Tagihan Patungan: ' . $title,
                    "{$payerName} menalangi tagihan {$title}. Bagian yang harus kamu bayar: " . formatRupiah($perPerson) . ".",
                    '/finance'
                );
            }

            try {
                \App\Models\RealtimeEvent::publish(Auth::houseId(), 'finance:settlement_confirmed', [
                    'settlement_id' => $id,
                    'amount' => (int)($settlement['amount'] ?? 0),
                ], Auth::uid());
            } catch (\Throwable $e) {}
        }

        return Response::redirect('/finance?success=Split bill berhasil dibuat dan notifikasi dikirim ke anggota!');
    }

    public function markPaid(Request $request): Response
    {
        $expenseId = (string)$request->get('expense_id', '');
        $memberId = (string)$request->get('member_id', '');

        $redirectTo = (string)$request->get('redirect_to', '/finance');
        if (!str_starts_with($redirectTo, '/')) {
            $redirectTo = '/finance';
        }
        $sep = str_contains($redirectTo, '?') ? '&' : '?';

        if (empty($expenseId) || empty($memberId)) {
            return Response::redirect($redirectTo . $sep . 'error=Parameter tagihan tidak valid');
        }

        // Security IDOR Defense: Verify expense belongs to the current house
        $expense = Expense::findById($expenseId, Auth::houseId());
        if (!$expense) {
            return Response::redirect($redirectTo . $sep . 'error=Data tagihan tidak ditemukan di kontrakan Anda');
        }

        // Security IDOR Defense: Only the payer, the participant themselves, or Admin can mark as paid
        if (!Auth::isAdmin() && $expense['payer_id'] !== Auth::uid() && $memberId !== Auth::uid()) {
            return Response::redirect($redirectTo . $sep . 'error=Anda tidak memiliki wewenang untuk mengubah status pembayaran ini');
        }

        Expense::markParticipantPaid($expenseId, $memberId);

        // Mark old unread notifications for this member as read
        Database::execute("UPDATE notifications SET is_read = true WHERE user_id = :u AND type = 'SPLIT_BILL'", ['u' => $memberId]);

        // Also auto-confirm any pending settlement matching this debtor & creditor
        Database::execute(
            "UPDATE settlements SET status = 'CONFIRMED' 
             WHERE house_id = :h AND debtor_id = :d AND creditor_id = :c AND status = 'PENDING'",
            ['h' => Auth::houseId(), 'd' => $memberId, 'c' => $expense['payer_id']]
        );

        if ($expense['payer_id'] !== $memberId) {
            $member = User::findByUid($memberId);
            $memberName = $member['name'] ?? 'Penghuni';
            Notification::create(
                Auth::houseId(),
                $expense['payer_id'],
                'SPLIT_BILL',
                'Pembayaran Tagihan Diterima',
                "{$memberName} telah menandai lunas tagihan bagian mereka untuk '{$expense['title']}'.",
                '/finance'
            );
        }

        return Response::redirect($redirectTo . $sep . 'success=Status pembayaran anggota berhasil diupdate');
    }

    public function createSettlement(Request $request): Response
    {
        $houseId = Auth::houseId();
        $debtorId = (string)$request->get('debtor_id', Auth::uid());
        if (!Auth::isAdmin() || empty($debtorId)) {
            $debtorId = Auth::uid();
        }
        $creditorId = (string)$request->get('creditor_id', '');
        $amount = (int)$request->get('amount', 0);
        $notes = trim((string)$request->get('notes', 'Pelunasan hutang antar penghuni'));

        if (empty($creditorId) || $amount <= 0) {
            return Response::redirect('/finance?error=Data pelunasan tidak valid');
        }

        // Auto confirm if debtor is same as creditor or if Admin confirms directly
        if ($debtorId === $creditorId || (Auth::isAdmin() && $debtorId === Auth::uid())) {
            $settleId = Settlement::create($houseId, $debtorId, $creditorId, $amount, $notes);
            Settlement::confirm($settleId);
            Database::execute("UPDATE notifications SET is_read = true WHERE house_id = :h AND user_id = :u AND type = 'SETTLEMENT'", [
                'h' => $houseId,
                'u' => Auth::uid(),
            ]);
            return Response::redirect('/finance?success=Pelunasan langsung dikonfirmasi LUNAS!');
        }

        // Avoid duplicate pending settlements for same pair
        $existing = Database::fetchOne(
            "SELECT id FROM settlements WHERE house_id = :h AND debtor_id = :d AND creditor_id = :c AND status = 'PENDING'",
            ['h' => $houseId, 'd' => $debtorId, 'c' => $creditorId]
        );

        if (!$existing) {
            Settlement::create($houseId, $debtorId, $creditorId, $amount, $notes);

            // Notify Creditor
            $debtor = User::findByUid($debtorId);
            $debtorName = $debtor['name'] ?? 'Penghuni';
            Notification::create(
                $houseId,
                $creditorId,
                'SETTLEMENT',
                'Konfirmasi Pembayaran dari ' . $debtorName,
                "{$debtorName} menandai telah melunasi hutang sebesar " . formatRupiah($amount) . ". Silakan cek dan konfirmasi.",
                '/finance'
            );
        }

        return Response::redirect('/finance?success=Pembayaran berhasil ditandai! Menunggu konfirmasi penerima.');
    }

    public function confirmSettlement(Request $request): Response
    {
        $id = (string)$request->get('settlement_id', '');
        if (empty($id)) {
            $debtorId = (string)$request->get('debtor_id', '');
            $creditorId = (string)$request->get('creditor_id', '');
            if (!empty($debtorId) && !empty($creditorId)) {
                $pending = Database::fetchOne(
                    "SELECT id FROM settlements WHERE house_id = :h AND debtor_id = :d AND creditor_id = :c AND status = 'PENDING' ORDER BY created_at DESC LIMIT 1",
                    ['h' => Auth::houseId(), 'd' => $debtorId, 'c' => $creditorId]
                );
                if ($pending) {
                    $id = $pending['id'];
                }
            }
        }

        if (!empty($id)) {
            $settlement = Database::fetchOne("SELECT * FROM settlements WHERE id = :id AND house_id = :h", [
                'id' => $id,
                'h' => Auth::houseId(),
            ]);

            if (!$settlement) {
                return Response::redirect('/finance?error=Data pelunasan tidak valid atau tidak ditemukan');
            }

            // Security IDOR Defense: Only the creditor (receiver of funds) or House Admin can confirm
            if ($settlement['creditor_id'] !== Auth::uid() && !Auth::isAdmin()) {
                return Response::redirect('/finance?error=Anda tidak memiliki hak untuk mengonfirmasi penerimaan pembayaran ini');
            }

            Settlement::confirm($id);

            // Mark related SETTLEMENT notifications as read
            Database::execute("UPDATE notifications SET is_read = true WHERE user_id = :u AND type = 'SETTLEMENT'", ['u' => Auth::uid()]);

            // Notify Debtor
            if ($settlement) {
                $creditor = User::findByUid($settlement['creditor_id']);
                $creditorName = $creditor['name'] ?? 'Penerima';
                Notification::create(
                    Auth::houseId(),
                    $settlement['debtor_id'],
                    'PAYMENT_CONFIRMED',
                    'Pembayaran Dikonfirmasi Lunas!',
                    "{$creditorName} telah mengonfirmasi penerimaan uang pelunasan sebesar " . formatRupiah((int)$settlement['amount']) . ". Status lunas!",
                    '/finance'
                );
            }

            try {
                \App\Models\RealtimeEvent::publish(Auth::houseId(), 'finance:settlement_confirmed', [
                    'settlement_id' => $id,
                    'amount' => (int)($settlement['amount'] ?? 0),
                ], Auth::uid());
            } catch (\Throwable $e) {}

            return Response::redirect('/finance?success=Pelunasan hutang berhasil dikonfirmasi');
        }

        return Response::redirect('/finance?error=Data pelunasan tidak ditemukan');
    }

    public function storeWallet(Request $request): Response
    {
        $houseId = Auth::houseId();
        $type = strtoupper((string)$request->get('type', 'INCOME'));
        $amount = (int)$request->get('amount', 0);
        $description = trim((string)$request->get('description', ''));

        if (!in_array($type, ['INCOME', 'EXPENSE'], true)) {
            $type = 'INCOME';
        }

        if ($amount <= 0 || $amount > 500_000_000 || empty($description)) {
            return Response::redirect('/finance?error=Nominal kas harus di antara Rp 1 hingga Rp 500.000.000 dan keterangan wajib diisi');
        }

        Database::execute("INSERT INTO wallet_transactions (house_id, actor_id, type, amount, description, created_at)
                          VALUES (:h, :a, :t, :amt, :desc, NOW())", [
            'h' => $houseId,
            'a' => Auth::uid(),
            't' => $type,
            'amt' => $amount,
            'desc' => $description,
        ]);

        return Response::redirect('/finance?success=Mutasi kas kontrakan berhasil dicatat');
    }

    public function dynamicQRIS(Request $request): Response
    {
        $creditorId = (string)$request->get('creditor_id', '');
        $amount = (int)$request->get('amount', 0);
        $billTitle = (string)$request->get('title', 'Tagihan Kontrakan');

        $user = User::findByUid($creditorId);
        if (!$user || empty($user['qris_payload'])) {
            return Response::json([
                'success' => false,
                'error' => 'Anggota ini belum mendaftarkan string QRIS statis di profilnya.',
            ], 400);
        }

        try {
            $result = QRISEngine::convertStaticToDynamic($user['qris_payload'], $amount, $billTitle);
            return Response::json($result);
        } catch (\Throwable $e) {
            return Response::json([
                'success' => false,
                'error' => 'Gagal mengonversi QRIS: ' . $e->getMessage(),
            ], 400);
        }
    }

    public function updateSplitBill(Request $request): Response
    {
        $houseId = Auth::houseId();
        $expenseId = (string)$request->get('expense_id', '');
        $expense = Expense::findById($expenseId, $houseId);

        if (!$expense) {
            return Response::redirect('/finance?error=Data tagihan tidak ditemukan');
        }

        // Only Admin or the original payer can edit the bill
        if (!Auth::isAdmin() && $expense['payer_id'] !== Auth::uid()) {
            return Response::redirect('/finance?error=Hanya Admin atau pembayar asli yang dapat mengubah tagihan');
        }

        $title = trim((string)$request->get('title', $expense['title']));
        $totalAmount = (int)$request->get('amount', $expense['amount']);
        $payerId = (string)$request->get('payer_id', $expense['payer_id']);
        $category = (string)$request->get('category', $expense['category']);
        $date = (string)$request->get('date', $expense['date']);
        $notes = trim((string)$request->get('notes', $expense['notes'] ?? ''));
        $selectedParticipants = (array)$request->get('participants', []);

        if (empty($title) || $totalAmount <= 0) {
            return Response::redirect('/finance?error=Judul dan nominal tagihan harus valid');
        }

        // Upload Receipt Image (JPG, PNG, WEBP max 3MB)
        $receiptImage = null;
        if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['receipt_image'];

            if ($file['size'] > 3 * 1024 * 1024) {
                return Response::redirect('/finance?error=Ukuran berkas struk belanja maksimal 3 MB');
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $imgSize = @getimagesize($file['tmp_name']);
            if (in_array($mime, $allowedMimes, true) && $imgSize !== false) {
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $extMap[$mime] ?? 'jpg';
                $filename = 'rcp_exp_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $targetDir = APP_ROOT . '/public/uploads/receipts';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $targetFile = $targetDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $receiptImage = '/uploads/receipts/' . $filename;
                }
            } else {
                return Response::redirect('/finance?error=Format foto struk tidak valid. Gunakan format JPG, PNG, atau WEBP.');
            }
        }

        if (empty($selectedParticipants)) {
            $selectedParticipants = array_column($expense['participants'] ?? [], 'memberId');
        }
        if (empty($selectedParticipants)) {
            $all = User::getMembersByHouse($houseId);
            $selectedParticipants = array_column($all, 'uid');
        }

        // Maintain existing payment status if possible
        $existingPaidMap = [];
        foreach ($expense['participants'] as $ep) {
            if (!empty($ep['isPaid'])) {
                $existingPaidMap[$ep['memberId']] = $ep['paidAt'] ?? date('Y-m-d H:i:s');
            }
        }

        $count = count($selectedParticipants);
        $perPerson = (int)ceil($totalAmount / max(1, $count));

        $participantsData = [];
        foreach ($selectedParticipants as $uid) {
            $isPayer = ($uid === $payerId);
            $alreadyPaid = $isPayer || isset($existingPaidMap[$uid]);
            $participantsData[] = [
                'memberId' => $uid,
                'amount' => $perPerson,
                'isPaid' => $alreadyPaid,
                'paidAt' => $alreadyPaid ? ($existingPaidMap[$uid] ?? date('Y-m-d H:i:s')) : null,
            ];
        }

        Expense::update($expenseId, $houseId, [
            'title' => $title,
            'amount' => $totalAmount,
            'payer_id' => $payerId,
            'category' => $category,
            'date' => $date,
            'split_type' => 'EQUAL',
            'participants' => $participantsData,
            'notes' => $notes,
        ]);

        return Response::redirect('/finance?success=Tagihan ' . urlencode($title) . ' berhasil diperbarui');
    }

    public function deleteSplitBill(Request $request): Response
    {
        $houseId = Auth::houseId();
        $expenseId = (string)$request->get('expense_id', '');
        $expense = Expense::findById($expenseId, $houseId);

        if (!$expense) {
            return Response::redirect('/finance?error=Data tagihan tidak ditemukan');
        }

        // Only Admin or the original payer can delete the bill
        if (!Auth::isAdmin() && $expense['payer_id'] !== Auth::uid()) {
            return Response::redirect('/finance?error=Hanya Admin atau pembuat tagihan yang dapat menghapusnya');
        }

        Expense::delete($expenseId, $houseId);
        return Response::redirect('/finance?success=Tagihan ' . urlencode($expense['title']) . ' berhasil dihapus');
    }

    public function deleteWallet(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/finance?error=Hanya Admin yang dapat menghapus transaksi kas');
        }

        $id = (int)$request->get('transaction_id', 0);
        if ($id > 0) {
            Database::execute("DELETE FROM wallet_transactions WHERE id = :id AND house_id = :h", [
                'id' => $id,
                'h' => Auth::houseId(),
            ]);
            return Response::redirect('/finance?success=Transaksi kas berhasil dihapus');
        }

        return Response::redirect('/finance?error=ID transaksi kas tidak valid');
    }

    public function report(Request $request): Response
    {
        $houseId = Auth::houseId();
        $house = \App\Models\House::findById($houseId);
        $month = (int)$request->get('month', (int)date('n'));
        $year = (int)$request->get('year', (int)date('Y'));

        if ($month < 1) { $month = 12; $year--; }
        elseif ($month > 12) { $month = 1; $year++; }

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        // 1. Wallet transactions for the month
        $walletTx = Database::fetchAll(
            "SELECT w.*, u.name as actor_name 
             FROM wallet_transactions w
             LEFT JOIN users u ON w.actor_id = u.uid
             WHERE w.house_id = :h AND DATE(w.created_at) BETWEEN :start AND :end
             ORDER BY w.created_at ASC",
            ['h' => $houseId, 'start' => $startDate, 'end' => $endDate]
        );

        $monthIncome = 0;
        $monthExpense = 0;
        foreach ($walletTx as $tx) {
            if ($tx['type'] === 'INCOME') $monthIncome += (int)$tx['amount'];
            else $monthExpense += (int)$tx['amount'];
        }

        // 2. Communal purchases for the month
        $purchases = Database::fetchAll(
            "SELECT p.*, n.name as need_name, n.category as need_category, u.name as purchaser_name
             FROM purchases p
             JOIN needs n ON p.need_id = n.id
             JOIN users u ON p.purchaser_id = u.uid
             WHERE p.house_id = :h AND p.date BETWEEN :start AND :end
             ORDER BY p.date ASC",
            ['h' => $houseId, 'start' => $startDate, 'end' => $endDate]
        );

        $totalPurchases = 0;
        foreach ($purchases as $p) {
            $totalPurchases += (int)$p['amount'];
        }

        // 3. Split bills for the month
        $expenses = Database::fetchAll(
            "SELECT e.*, u.name as payer_name
             FROM expenses e
             JOIN users u ON e.payer_id = u.uid
             WHERE e.house_id = :h AND e.date BETWEEN :start AND :end
             ORDER BY e.date ASC",
            ['h' => $houseId, 'start' => $startDate, 'end' => $endDate]
        );

        $totalSplitBills = 0;
        $categoryBreakdown = [];
        foreach ($expenses as $exp) {
            $amt = (int)$exp['amount'];
            $totalSplitBills += $amt;
            $cat = $exp['category'] ?? 'LAINNYA';
            $categoryBreakdown[$cat] = ($categoryBreakdown[$cat] ?? 0) + $amt;
        }

        // 4. Overall Wallet Balance up to now
        $currentBalance = (int)(Database::fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN type = 'INCOME' THEN amount ELSE -amount END), 0) as bal 
             FROM wallet_transactions WHERE house_id = :h",
            ['h' => $houseId]
        )['bal'] ?? 0);

        $members = User::getMembersByHouse($houseId);

        return Response::html(View::render('finance/report', [
            'house' => $house,
            'month' => $month,
            'year' => $year,
            'monthIncome' => $monthIncome,
            'monthExpense' => $monthExpense,
            'totalPurchases' => $totalPurchases,
            'totalSplitBills' => $totalSplitBills,
            'currentBalance' => $currentBalance,
            'categoryBreakdown' => $categoryBreakdown,
            'walletTx' => $walletTx,
            'purchases' => $purchases,
            'expenses' => $expenses,
            'members' => $members,
        ]));
    }

    /**
     * Export Kas Kontrakan (Wallet Transactions) to CSV.
     */
    public function exportCashflow(Request $request): Response
    {
        $houseId = Auth::houseId();
        $sql = "SELECT w.*, u.name as actor_name 
                FROM wallet_transactions w
                LEFT JOIN users u ON w.actor_id = u.uid
                WHERE w.house_id = :h 
                ORDER BY w.created_at DESC";
        $rows = Database::fetchAll($sql, ['h' => $houseId]);

        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Tanggal & Waktu', 'Jenis Mutasi', 'Kategori', 'Nominal (Rp)', 'Keterangan Transaksi', 'Dicatat Oleh']);

        foreach ($rows as $r) {
            fputcsv($output, [
                $r['created_at'],
                $r['type'] === 'INCOME' ? 'Pemasukan (+)' : 'Pengeluaran (-)',
                $r['category'] ?? 'Umum',
                (int)$r['amount'],
                $r['notes'] ?? '-',
                $r['actor_name'] ?? 'Penghuni'
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return Response::download($csv, 'buku_kas_kontrakan_' . date('Ymd_His') . '.csv', 'text/csv; charset=utf-8');
    }

    /**
     * Export Split Bill Expenses to CSV.
     */
    public function exportSplitBill(Request $request): Response
    {
        $houseId = Auth::houseId();
        $expenses = Expense::getAllByHouse($houseId);

        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Tanggal', 'Judul Tagihan Patungan', 'Kategori', 'Total Biaya (Rp)', 'Ditalangi Oleh', 'Rincian Anggota & Status Pembayaran']);

        foreach ($expenses as $e) {
            $parts = [];
            foreach ($e['participants'] as $p) {
                $status = !empty($p['isPaid']) ? 'Lunas' : 'Belum Lunas';
                $parts[] = ($p['name'] ?? $p['memberId']) . ": Rp " . number_format((int)$p['amount']) . " ({$status})";
            }
            $breakdown = implode(' | ', $parts);

            fputcsv($output, [
                $e['date'],
                $e['title'],
                $e['category'],
                (int)($e['amount'] ?? $e['total_amount'] ?? 0),
                $e['payer_name'],
                $breakdown
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return Response::download($csv, 'split_bill_kontrakan_' . date('Ymd_His') . '.csv', 'text/csv; charset=utf-8');
    }
}
