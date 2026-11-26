<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Need;
use App\Models\Notification;
use App\Models\Purchase;
use App\Models\User;
use App\Services\ConsumptionEngine;
use App\Services\DutyEngine;

class NeedsController
{
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        $needs = Need::getAllByHouse($houseId);
        $members = User::getMembersByHouse($houseId);
        $memberMap = [];
        foreach ($members as $m) {
            $memberMap[$m['uid']] = $m['name'];
        }

        // Calculate days remaining for each need
        foreach ($needs as &$need) {
            $need['days_remaining'] = ConsumptionEngine::calculateDaysRemaining($need['expected_depleted_at'] ?? null);
        }

        $statusFilter = $request->get('status');
        if (!empty($statusFilter)) {
            $needs = array_values(array_filter($needs, fn($n) => strtoupper($n['status'] ?? '') === strtoupper((string)$statusFilter)));
        }

        return Response::html(View::render('needs/index', [
            'needs' => $needs,
            'members' => $members,
            'memberMap' => $memberMap,
            'isAdmin' => Auth::isAdmin(),
            'currentUid' => Auth::uid(),
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    public function create(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/needs?error=Hanya Admin yang dapat menambah kebutuhan');
        }

        $houseId = Auth::houseId();
        $members = User::getMembersByHouse($houseId);

        return Response::html(View::render('needs/form', [
            'need' => null,
            'members' => $members,
            'action' => '/needs/store',
            'title' => 'Tambah Kebutuhan Baru',
        ]));
    }

    public function store(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/needs?error=Hanya Admin yang dapat menambah kebutuhan');
        }

        $houseId = Auth::houseId();
        $name = trim((string)$request->get('name', ''));
        $category = (string)$request->get('category', 'UTILITY');
        $color = (string)$request->get('color', '#3b82f6');
        $icon = (string)$request->get('icon', 'package');
        $rotationType = (string)$request->get('rotation_type', 'individual');
        $unit = (string)$request->get('unit', 'pcs');
        $avgDays = (int)$request->get('average_consumption_days', 14);
        $participants = (array)$request->get('rotation_participants', []);
        $notes = trim((string)$request->get('notes', ''));

        if (empty($name)) {
            return Response::redirect('/needs/create?error=Nama kebutuhan wajib diisi');
        }

        // If participants empty, default to all house members
        if (empty($participants)) {
            $all = User::getMembersByHouse($houseId);
            $participants = array_column($all, 'uid');
        }

        // Determine initial duty holders based on rotation type
        $initialDuty = [];
        if ($rotationType === 'pair' && count($participants) >= 2) {
            $initialDuty = [$participants[0], $participants[1]];
        } elseif (!empty($participants)) {
            $initialDuty = [$participants[0]];
        }

        Need::create([
            'house_id' => $houseId,
            'name' => $name,
            'category' => $category,
            'color' => $color,
            'icon' => $icon,
            'rotation_type' => $rotationType,
            'rotation_participants' => $participants,
            'current_duty_member_ids' => $initialDuty,
            'average_consumption_days' => $avgDays,
            'unit' => $unit,
            'notes' => $notes,
        ]);

        return Response::redirect('/needs?success=Kebutuhan berhasil ditambahkan');
    }

    public function markPurchased(Request $request): Response
    {
        $needId = (string)$request->get('need_id', '');
        $amount = (int)$request->get('amount', 0);
        $purchaserId = (string)$request->get('purchaser_id', Auth::uid());

        // Security IDOR Defense: Only Admin can record purchase on behalf of another user
        if (!Auth::isAdmin() && $purchaserId !== Auth::uid()) {
            $purchaserId = Auth::uid();
        }

        $notes = trim((string)$request->get('notes', ''));
        $date = (string)$request->get('date', date('Y-m-d'));
        $redirectTo = (string)$request->get('redirect_to', '/needs');
        if (!str_starts_with($redirectTo, '/')) {
            $redirectTo = '/needs';
        }
        $sep = str_contains($redirectTo, '?') ? '&' : '?';

        $houseId = Auth::houseId();
        $need = Need::findById($needId, $houseId);

        if (!$need) {
            return Response::redirect($redirectTo . $sep . 'error=Kebutuhan tidak ditemukan');
        }

        // Boundary Validation: Amount must be positive and within reasonable limits
        if ($amount <= 0 || $amount > 100_000_000) {
            return Response::redirect($redirectTo . $sep . 'error=Nominal pembelian harus lebih besar dari Rp 0 dan maksimal Rp 100.000.000');
        }

        // Upload Receipt Image (JPG, PNG, WEBP max 3MB)
        $receiptImage = null;
        if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['receipt_image'];

            if ($file['size'] > 3 * 1024 * 1024) {
                return Response::redirect($redirectTo . $sep . 'error=Ukuran berkas struk belanja maksimal 3 MB');
            }

            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $imgSize = @getimagesize($file['tmp_name']);
            if (in_array($mime, $allowedMimes, true) && $imgSize !== false) {
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $extMap[$mime] ?? 'jpg';
                $filename = 'rcp_need_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $targetDir = APP_ROOT . '/public/uploads/receipts';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $targetFile = $targetDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $receiptImage = '/uploads/receipts/' . $filename;
                }
            } else {
                return Response::redirect($redirectTo . $sep . 'error=Format foto struk tidak valid. Gunakan format JPG, PNG, atau WEBP.');
            }
        }

        // 1. Debounce duplicate purchases: if purchased by same user for same need today within last 3 minutes, update instead of duplicating
        $threeMinutesAgo = date('Y-m-d H:i:s', time() - 180);
        $recentPurchase = Database::fetchOne(
            "SELECT id FROM purchases 
             WHERE need_id = :nid AND purchaser_id = :pid AND date = :dt 
             AND created_at >= :three_mins 
             ORDER BY created_at DESC LIMIT 1",
            ['nid' => $needId, 'pid' => $purchaserId, 'dt' => $date, 'three_mins' => $threeMinutesAgo]
        );

        if ($recentPurchase) {
            // Already recorded just now, update record notes/amount/receipt and redirect cleanly without duplicate
            if ($receiptImage) {
                Database::execute("UPDATE purchases SET amount = :amt, notes = :notes, receipt_image = :rcp WHERE id = :id", [
                    'amt' => $amount,
                    'notes' => $notes,
                    'rcp' => $receiptImage,
                    'id' => $recentPurchase['id'],
                ]);
            } else {
                Database::execute("UPDATE purchases SET amount = :amt, notes = :notes WHERE id = :id", [
                    'amt' => $amount,
                    'notes' => $notes,
                    'id' => $recentPurchase['id'],
                ]);
            }
            Database::execute("UPDATE needs SET last_amount = :amt, last_purchaser_id = :pid WHERE id = :id", [
                'amt' => $amount,
                'pid' => $purchaserId,
                'id' => $needId,
            ]);
            return Response::redirect($redirectTo . $sep . 'success=Pembelian berhasil diperbarui dan status stok tersimpan aman!');
        }

        // 2. Record purchase
        Purchase::create([
            'house_id' => $houseId,
            'need_id' => $needId,
            'purchaser_id' => $purchaserId,
            'amount' => $amount,
            'date' => $date,
            'notes' => $notes,
            'receipt_image' => $receiptImage,
        ]);

        // 3. Log duty execution
        Database::execute("INSERT INTO duty_logs (need_id, house_id, member_id, action, notes, created_at)
                          VALUES (:need_id, :house_id, :member_id, 'EXECUTE', :notes, NOW())", [
            'need_id' => $needId,
            'house_id' => $houseId,
            'member_id' => $purchaserId,
            'notes' => "Membeli {$need['name']} seharga Rp " . number_format($amount, 0, ',', '.'),
        ]);

        // 4. Mark old unread notifications for this need as read for purchaser
        Database::execute("UPDATE notifications SET is_read = true WHERE user_id = :u AND type = 'DUTY_TURN'", ['u' => $purchaserId]);

        // 5. Determine next duty holders using DutyEngine
        $allMembers = User::getMembersByHouse($houseId);
        $dutyLogs = Database::fetchAll("SELECT * FROM duty_logs WHERE need_id = :id ORDER BY created_at ASC", ['id' => $needId]);
        
        $nextDutyIds = DutyEngine::selectNextDutyMembers($need, $allMembers, $dutyLogs);
        $nextDutyIds = array_values(array_unique($nextDutyIds));

        // 6. Calculate expected next depletion date via ConsumptionEngine
        $purchases = Purchase::getHistoryByNeed($needId, 10);
        $fallbackDays = (float)($need['average_consumption_days'] ?? 14);
        $expectedDepletedAt = ConsumptionEngine::calculateExpectedDepletedAt($purchases, $fallbackDays);

        // 7. Update need state
        Need::updateDuty($needId, $nextDutyIds, $purchaserId, $amount, $expectedDepletedAt);

        try {
            \App\Models\RealtimeEvent::publish($houseId, 'needs:updated', [
                'need_id' => $needId,
                'name' => $need['name'],
                'purchaser' => \App\Core\Auth::user()['name'] ?? 'Penghuni',
                'amount' => $amount
            ], $purchaserId);
        } catch (\Throwable $e) {}

        // 8. Notify next duty members
        foreach ($nextDutyIds as $nextUid) {
            if ($nextUid !== $purchaserId) {
                Notification::create(
                    $houseId,
                    $nextUid,
                    'DUTY_TURN',
                    'Giliran Kamu: ' . $need['name'],
                    "Pembelian {$need['name']} baru saja dicatat. Giliran beli berikutnya sekarang adalah giliranmu!",
                    '/needs'
                );
            }
        }

        return Response::redirect($redirectTo . $sep . 'success=Pembelian berhasil dicatat dan giliran belanja berikutnya telah diperbarui!');
    }

    public function update(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/needs?error=Hanya Admin yang memiliki hak akses mengubah kebutuhan');
        }

        $houseId = Auth::houseId();
        $needId = (string)$request->get('need_id', '');
        $need = Need::findById($needId, $houseId);
        if (!$need) {
            return Response::redirect('/needs?error=Data kebutuhan tidak ditemukan');
        }

        $name = trim((string)$request->get('name', ''));
        if (empty($name)) {
            return Response::redirect('/needs?error=Nama kebutuhan tidak boleh kosong');
        }

        $category = (string)$request->get('category', $need['category'] ?? 'UTILITY');
        $color = (string)$request->get('color', $need['color'] ?? '#3b82f6');
        $icon = (string)$request->get('icon', $need['icon'] ?? 'package');
        $rotationType = (string)$request->get('rotation_type', $need['rotation_type'] ?? 'individual');
        $unit = (string)$request->get('unit', $need['unit'] ?? 'pcs');
        $avgDays = (int)$request->get('average_consumption_days', $need['average_consumption_days'] ?? 14);
        $status = (string)$request->get('status', $need['status'] ?? 'AVAILABLE');
        $notes = trim((string)$request->get('notes', ''));

        // Rotation participants
        $participants = (array)$request->get('rotation_participants', []);
        if (empty($participants)) {
            $participants = $need['rotation_participants'] ?? [];
        }

        // Current duty members (Admin can manually select who is on duty)
        $currentDuty = (array)$request->get('current_duty_member_ids', []);
        if (empty($currentDuty)) {
            $currentDuty = $need['current_duty_member_ids'] ?? [];
        }

        Need::update($needId, $houseId, [
            'name' => $name,
            'category' => $category,
            'color' => $color,
            'icon' => $icon,
            'rotation_type' => $rotationType,
            'unit' => $unit,
            'average_consumption_days' => $avgDays,
            'status' => in_array($status, ['AVAILABLE', 'LOW', 'EMPTY'], true) ? $status : 'AVAILABLE',
            'notes' => $notes,
            'rotation_participants' => $participants,
            'current_duty_member_ids' => $currentDuty,
        ]);

        return Response::redirect('/needs?success=Kebutuhan ' . urlencode($name) . ' berhasil diperbarui');
    }

    public function delete(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/needs?error=Hanya Admin yang memiliki hak akses menghapus kebutuhan');
        }

        $houseId = Auth::houseId();
        $needId = (string)$request->get('need_id', '');
        $need = Need::findById($needId, $houseId);

        if (!$need) {
            return Response::redirect('/needs?error=Data kebutuhan tidak ditemukan');
        }

        Need::delete($needId, $houseId);
        return Response::redirect('/needs?success=Kebutuhan ' . urlencode($need['name']) . ' berhasil dihapus dari sistem');
    }

    public function deletePurchase(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/needs?error=Hanya Admin yang dapat menghapus riwayat pembelian');
        }

        $houseId = Auth::houseId();
        $purchaseId = (string)$request->get('purchase_id', '');
        $redirectTo = (string)$request->get('redirect_to', '/needs');
        if (!str_starts_with($redirectTo, '/')) $redirectTo = '/needs';
        $sep = str_contains($redirectTo, '?') ? '&' : '?';

        $purchase = Database::fetchOne("SELECT * FROM purchases WHERE id = :id AND house_id = :h", [
            'id' => $purchaseId,
            'h' => $houseId,
        ]);

        if ($purchase) {
            Database::execute("DELETE FROM purchases WHERE id = :id AND house_id = :h", [
                'id' => $purchaseId,
                'h' => $houseId,
            ]);

            // Sync corresponding need state after deletion
            $needId = $purchase['need_id'];
            $previous = Database::fetchOne(
                "SELECT * FROM purchases WHERE need_id = :nid AND house_id = :h ORDER BY date DESC, created_at DESC LIMIT 1",
                ['nid' => $needId, 'h' => $houseId]
            );

            if ($previous) {
                Database::execute(
                    "UPDATE needs SET 
                        last_purchaser_id = :pid, 
                        last_amount = :amt, 
                        last_purchased_at = :pdate,
                        status = 'AVAILABLE'
                     WHERE id = :nid AND house_id = :h",
                    [
                        'pid' => $previous['purchaser_id'],
                        'amt' => $previous['amount'],
                        'pdate' => $previous['date'] . ' ' . date('H:i:s', strtotime($previous['created_at'])),
                        'nid' => $needId,
                        'h' => $houseId
                    ]
                );
            } else {
                Database::execute(
                    "UPDATE needs SET 
                        last_purchaser_id = NULL, 
                        last_amount = 0, 
                        last_purchased_at = NULL,
                        expected_depleted_at = NULL,
                        status = 'AVAILABLE'
                     WHERE id = :nid AND house_id = :h",
                    ['nid' => $needId, 'h' => $houseId]
                );
            }
        }

        return Response::redirect($redirectTo . $sep . 'success=Riwayat pembelian berhasil dihapus');
    }

    /**
     * Export all purchases to CSV.
     */
    public function exportPurchases(Request $request): Response
    {
        $houseId = Auth::houseId();
        $sql = "SELECT p.*, n.name as need_name, n.category as need_category, u.name as purchaser_name
                FROM purchases p
                JOIN needs n ON p.need_id = n.id
                JOIN users u ON p.purchaser_id = u.uid
                WHERE p.house_id = :h
                ORDER BY p.date DESC, p.created_at DESC";
        $rows = Database::fetchAll($sql, ['h' => $houseId]);

        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Tanggal', 'Barang Kebutuhan', 'Kategori', 'Nominal (Rp)', 'Jumlah', 'Satuan', 'Dibeli Oleh', 'Catatan']);

        foreach ($rows as $r) {
            fputcsv($output, [
                $r['date'],
                $r['need_name'],
                $r['need_category'] ?? 'Umum',
                (int)$r['amount'],
                $r['quantity'] ?? 1,
                $r['unit'] ?? 'pcs',
                $r['purchaser_name'],
                $r['notes'] ?? '-'
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return Response::download($csv, 'rekap_belanja_kontrakan_' . date('Ymd_His') . '.csv', 'text/csv; charset=utf-8');
    }

    /**
     * Download sample template for importing past purchases.
     */
    public function templatePurchases(Request $request): Response
    {
        $output = fopen('php://temp', 'r+');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Tanggal (YYYY-MM-DD)', 'Nama Barang Kebutuhan', 'Nominal (Rp)', 'Catatan Pembelian']);
        fputcsv($output, [date('Y-m-d'), 'Air Galon', '20000', 'Beli 1 galon depot']);
        fputcsv($output, [date('Y-m-d', strtotime('-3 days')), 'Gas Elpiji 3kg', '22000', 'Tukar tabung gas']);

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return Response::download($csv, 'template_import_rekap_belanja.csv', 'text/csv; charset=utf-8');
    }

    /**
     * Import purchases from CSV.
     */
    public function importPurchases(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return Response::redirect('/needs?error=Token keamanan sesi tidak valid atau telah kadaluarsa.');
        }

        if (!Auth::isAdmin()) {
            return Response::redirect('/needs?error=Hanya Admin yang berwenang mengimpor data pembelian.');
        }

        if (!isset($_FILES['purchases_file']) || $_FILES['purchases_file']['error'] !== UPLOAD_ERR_OK) {
            return Response::redirect('/needs?error=Silakan pilih berkas CSV yang valid untuk diimpor.');
        }

        $file = $_FILES['purchases_file'];

        // Security Validation: File size & extension check
        if ($file['size'] > 5 * 1024 * 1024) {
            return Response::redirect('/needs?error=' . urlencode('Ukuran berkas CSV maksimal 5 MB.'));
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            return Response::redirect('/needs?error=' . urlencode('Format berkas harus CSV (.csv).'));
        }

        $handle = fopen($file['tmp_name'], 'r');
        if ($handle === false) {
            return Response::redirect('/needs?error=Gagal membaca berkas CSV.');
        }

        $houseId = Auth::houseId();
        $uid = Auth::uid();
        $importedCount = 0;

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = (strpos($firstLine, ';') !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $existingNeeds = Need::getAllByHouse($houseId);
        $needsMap = [];
        foreach ($existingNeeds as $n) {
            $needsMap[strtolower(trim($n['name']))] = $n['id'];
        }

        $rowIndex = 0;
        while (($row = fgetcsv($handle, 4096, $delimiter)) !== false) {
            $rowIndex++;
            if (empty($row) || (count($row) === 1 && trim((string)$row[0]) === '')) {
                continue;
            }

            $cell0 = strtolower(trim((string)$row[0]));
            if ($rowIndex === 1 && (str_contains($cell0, 'tanggal') || str_contains($cell0, 'date'))) {
                continue;
            }

            $date = trim((string)($row[0] ?? date('Y-m-d')));
            $needName = trim((string)($row[1] ?? ''));
            $amount = (int)preg_replace('/[^0-9]/', '', (string)($row[2] ?? '0'));
            $notes = trim((string)($row[3] ?? ''));

            if (empty($needName) || $amount <= 0) {
                continue;
            }

            $lowerName = strtolower($needName);
            if (isset($needsMap[$lowerName])) {
                $needId = $needsMap[$lowerName];
            } else {
                // Auto create need if it doesn't exist yet
                $allMembers = User::getMembersByHouse($houseId);
                $allUids = array_column($allMembers, 'uid');
                $needId = Need::create([
                    'house_id' => $houseId,
                    'name' => $needName,
                    'category' => 'UTILITY',
                    'color' => '#0284c7',
                    'icon' => 'package',
                    'rotation_type' => 'individual',
                    'rotation_participants' => $allUids,
                    'current_duty_member_ids' => !empty($allUids) ? [$allUids[0]] : [],
                    'average_consumption_days' => 14,
                    'unit' => 'pcs',
                    'notes' => 'Dibuat otomatis dari impor CSV',
                ]);
                $needsMap[$lowerName] = $needId;
            }

            Purchase::create([
                'house_id' => $houseId,
                'need_id' => $needId,
                'purchaser_id' => $uid,
                'amount' => $amount,
                'date' => $date,
                'notes' => $notes,
            ]);
            $importedCount++;
        }
        fclose($handle);

        return Response::redirect('/needs?success=Berhasil mengimpor ' . $importedCount . ' riwayat belanja bersama!');
    }
}
