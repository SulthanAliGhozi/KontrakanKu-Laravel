<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Chore;
use App\Models\User;

class ChoresController
{
    /**
     * Display chores dashboard, today's schedule, weekly roster, and history logs
     */
    public function index(Request $request): Response
    {
        $houseId = Auth::houseId();
        if (!$houseId) {
            return Response::redirect('/login');
        }

        $allChores = Chore::getAllByHouse($houseId);
        $todayChores = Chore::getTodayChores($houseId);
        $logs = Chore::getLogsByHouse($houseId, 25);
        $members = User::getMembersByHouse($houseId);

        // Group weekly chores by day (1 = Senin s/d 7 = Minggu)
        $weeklyChores = [];
        for ($d = 1; $d <= 7; $d++) {
            $weeklyChores[$d] = [];
        }

        foreach ($allChores as $c) {
            $day = (int)($c['day_of_week'] ?? 1);
            if ($day >= 1 && $day <= 7) {
                $weeklyChores[$day][] = $c;
            }
        }

        $todayDayOfWeek = (int)date('N');
        $currentUid = Auth::uid();

        // Calculate statistics for today
        $todayTotal = count($todayChores);
        $todayCompleted = count(array_filter($todayChores, fn($c) => $c['status'] === 'COMPLETED'));
        $todayPending = count(array_filter($todayChores, fn($c) => $c['status'] === 'PENDING'));
        $todaySkipped = count(array_filter($todayChores, fn($c) => $c['status'] === 'SKIPPED'));

        // Check if currently logged in user has pending chore today
        $myTodayPending = array_filter(
            $todayChores, 
            fn($c) => $c['status'] === 'PENDING' && $c['assignee_id'] === $currentUid
        );

        return Response::html(View::render('chores/index', [
            'allChores' => $allChores,
            'todayChores' => $todayChores,
            'weeklyChores' => $weeklyChores,
            'logs' => $logs,
            'members' => $members,
            'todayDayOfWeek' => $todayDayOfWeek,
            'todayTotal' => $todayTotal,
            'todayCompleted' => $todayCompleted,
            'todayPending' => $todayPending,
            'todaySkipped' => $todaySkipped,
            'myTodayPending' => $myTodayPending,
            'isAdmin' => Auth::isAdmin(),
            'currentUid' => $currentUid,
            'days' => Chore::DAYS,
            'commonAreas' => Chore::COMMON_AREAS,
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    /**
     * Store new chore (Admin only, CSRF verified)
     */
    public function store(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/chores?error=' . urlencode('Hanya Admin yang memiliki hak akses menambah jadwal piket.'));
        }

        if (!verify_csrf($request)) {
            return Response::redirect('/chores?error=' . urlencode('Token keamanan sesi tidak valid atau telah kadaluarsa. Silakan coba lagi.'));
        }

        $houseId = Auth::houseId();
        $title = trim((string)$request->get('title', ''));
        $area = trim((string)$request->get('area', 'Umum'));
        $dayOfWeek = (int)$request->get('day_of_week', 1);
        $frequency = (string)$request->get('frequency', 'weekly');
        $assigneeId = $request->get('assignee_id') ?: null;
        $fineAmount = (int)$request->get('fine_amount', 5000);

        if (empty($title)) {
            return Response::redirect('/chores?error=' . urlencode('Nama tugas piket wajib diisi.'));
        }

        if ($dayOfWeek < 1 || $dayOfWeek > 7) {
            $dayOfWeek = 1;
        }

        if (!in_array($frequency, ['daily', 'weekly'], true)) {
            $frequency = 'weekly';
        }

        if ($fineAmount < 0 || $fineAmount > 10_000_000) {
            return Response::redirect('/chores?error=' . urlencode('Nominal denda kas tidak valid.'));
        }

        Chore::create([
            'house_id' => $houseId,
            'title' => $title,
            'area' => $area ?: 'Umum',
            'day_of_week' => $dayOfWeek,
            'frequency' => $frequency,
            'assignee_id' => $assigneeId,
            'fine_amount' => $fineAmount,
        ]);

        return Response::redirect('/chores?success=' . urlencode('Jadwal piket "' . $title . '" berhasil ditambahkan!'));
    }

    /**
     * Update existing chore (Admin only, CSRF verified)
     */
    public function update(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/chores?error=' . urlencode('Hanya Admin yang dapat mengubah jadwal piket.'));
        }

        if (!verify_csrf($request)) {
            return Response::redirect('/chores?error=' . urlencode('Token keamanan sesi tidak valid atau telah kadaluarsa.'));
        }

        $houseId = Auth::houseId();
        $id = (string)$request->get('chore_id', '');
        $chore = Chore::findById($id, $houseId);

        if (!$chore) {
            return Response::redirect('/chores?error=' . urlencode('Data jadwal piket tidak ditemukan.'));
        }

        $title = trim((string)$request->get('title', $chore['title']));
        $area = trim((string)$request->get('area', $chore['area']));
        $dayOfWeek = (int)$request->get('day_of_week', $chore['day_of_week']);
        $frequency = (string)$request->get('frequency', $chore['frequency']);
        $assigneeId = $request->get('assignee_id') ?: null;
        $fineAmount = (int)$request->get('fine_amount', $chore['fine_amount']);
        $status = (string)$request->get('status', $chore['status']);

        if (empty($title)) {
            return Response::redirect('/chores?error=' . urlencode('Nama tugas piket tidak boleh kosong.'));
        }

        if ($dayOfWeek < 1 || $dayOfWeek > 7) {
            $dayOfWeek = 1;
        }

        if (!in_array($frequency, ['daily', 'weekly'], true)) {
            $frequency = 'weekly';
        }

        if (!in_array($status, ['PENDING', 'COMPLETED', 'SKIPPED'], true)) {
            $status = 'PENDING';
        }

        if ($fineAmount < 0 || $fineAmount > 10_000_000) {
            return Response::redirect('/chores?error=' . urlencode('Nominal denda kas tidak valid.'));
        }

        Chore::update($id, $houseId, [
            'title' => $title,
            'area' => $area ?: 'Umum',
            'day_of_week' => $dayOfWeek,
            'frequency' => $frequency,
            'assignee_id' => $assigneeId,
            'fine_amount' => $fineAmount,
            'status' => $status,
        ]);

        return Response::redirect('/chores?success=' . urlencode('Jadwal piket "' . $title . '" berhasil diperbarui!'));
    }

    /**
     * Delete chore (Admin only, CSRF verified)
     */
    public function delete(Request $request): Response
    {
        if (!Auth::isAdmin()) {
            return Response::redirect('/chores?error=' . urlencode('Hanya Admin yang dapat menghapus jadwal piket.'));
        }

        if (!verify_csrf($request)) {
            return Response::redirect('/chores?error=' . urlencode('Token keamanan sesi tidak valid atau telah kadaluarsa.'));
        }

        $houseId = Auth::houseId();
        $id = (string)$request->get('chore_id', '');
        $chore = Chore::findById($id, $houseId);

        if (!$chore) {
            return Response::redirect('/chores?error=' . urlencode('Data jadwal piket tidak ditemukan.'));
        }

        Chore::delete($id, $houseId);

        return Response::redirect('/chores?success=' . urlencode('Jadwal piket "' . $chore['title'] . '" berhasil dihapus.'));
    }

    /**
     * Mark chore as completed with optional photo proof (CSRF verified)
     */
    public function complete(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return Response::redirect('/chores?error=' . urlencode('Token keamanan sesi tidak valid atau telah kadaluarsa.'));
        }

        $houseId = Auth::houseId();
        $id = (string)$request->get('chore_id', '');
        $chore = Chore::findById($id, $houseId);

        if (!$chore) {
            return Response::redirect('/chores?error=' . urlencode('Jadwal piket tidak ditemukan.'));
        }

        $photoUrl = null;

        // Process proof photo upload if provided
        if (isset($_FILES['photo_proof']) && $_FILES['photo_proof']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['photo_proof'];

            // Limit file size to 3MB
            if ($file['size'] > 3 * 1024 * 1024) {
                return Response::redirect('/chores?error=' . urlencode('Ukuran foto bukti maksimal 3 MB.'));
            }

            // Verify MIME type using finfo and getimagesize
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $imgSize = @getimagesize($file['tmp_name']);
            if (!in_array($mime, $allowedMimes, true) || $imgSize === false) {
                return Response::redirect('/chores?error=' . urlencode('Format foto tidak didukung. Harap gunakan format JPG, PNG, atau WEBP.'));
            }

            $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $ext = $extMap[$mime] ?? 'jpg';
            $filename = 'chore_' . $id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

            $targetDir = APP_ROOT . '/public/uploads/chores';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $targetFile = $targetDir . '/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                $photoUrl = '/uploads/chores/' . $filename;
            } else {
                return Response::redirect('/chores?error=' . urlencode('Gagal menyimpan foto bukti. Silakan coba lagi.'));
            }
        }

        Chore::markCompleted($id, $houseId, Auth::uid(), $photoUrl);

        return Response::redirect('/chores?success=' . urlencode('Piket "' . $chore['title'] . '" berhasil diselesaikan! Terima kasih telah menjaga kebersihan kontrakan.'));
    }

    /**
     * Mark chore as skipped / missed / excused (CSRF verified)
     */
    public function skip(Request $request): Response
    {
        if (!verify_csrf($request)) {
            return Response::redirect('/chores?error=' . urlencode('Token keamanan sesi tidak valid atau telah kadaluarsa.'));
        }

        $houseId = Auth::houseId();
        $id = (string)$request->get('chore_id', '');
        $chore = Chore::findById($id, $houseId);

        if (!$chore) {
            return Response::redirect('/chores?error=' . urlencode('Jadwal piket tidak ditemukan.'));
        }

        // Authorization check: Only Admin or the assigned member can skip
        if (!Auth::isAdmin() && $chore['assignee_id'] !== Auth::uid()) {
            return Response::redirect('/chores?error=' . urlencode('Hanya Admin atau anggota yang bertugas yang dapat menandai jadwal piket ini.'));
        }

        $applyFineInput = $request->get('apply_fine', '1');
        $applyFine = ($applyFineInput === '1' || $applyFineInput === 'true');

        // Regular non-admin members cannot waive their own fines
        if (!Auth::isAdmin()) {
            $applyFine = true;
        }

        $targetUserId = (string)($request->get('user_id') ?: $chore['assignee_id'] ?: Auth::uid());
        $notes = trim((string)$request->get('notes', ''));

        Chore::markSkipped($id, $houseId, $targetUserId, $applyFine, $notes);

        if ($applyFine && (int)($chore['fine_amount'] ?? 0) > 0) {
            $msg = 'Piket "' . $chore['title'] . '" ditandai terlewat. Denda kas sebesar ' . formatRupiah((int)$chore['fine_amount']) . ' telah otomatis dicatatkan ke kas kontrakan.';
        } else {
            $msg = 'Piket "' . $chore['title'] . '" ditandai dilewati / izin tanpa denda.';
        }

        return Response::redirect('/chores?success=' . urlencode($msg));
    }
}
