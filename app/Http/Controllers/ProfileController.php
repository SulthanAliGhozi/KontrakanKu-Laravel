<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\House;
use App\Models\User;
use App\Services\QRISEngine;

class ProfileController
{
    public function index(Request $request): Response
    {
        $uid = Auth::uid();
        $user = User::findByUid($uid);
        $house = House::findById(Auth::houseId());

        $qrisData = null;
        if (!empty($user['qris_payload'])) {
            $parsed = QRISEngine::validateQRISPayload($user['qris_payload']);
            if (!empty($parsed['isValid'])) {
                $qrisData = [
                    'merchant_name' => $parsed['merchantName'] ?? 'MERCHANT QRIS',
                    'merchant_city' => $parsed['merchantCity'] ?? 'INDONESIA',
                    'is_dynamic' => $parsed['isDynamic'] ?? false,
                    'raw' => $user['qris_payload'],
                    'image' => $user['qris_image'] ?? null,
                ];
            }
        }

        return Response::html(View::render('profile/index', [
            'user' => $user,
            'house' => $house,
            'qrisData' => $qrisData,
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    public function updateQRIS(Request $request): Response
    {
        $uid = Auth::uid();
        $payload = trim((string)$request->get('qris_payload', ''));
        $imagePath = null;

        // 1. Check if an image was uploaded
        if (isset($_FILES['qris_image']) && $_FILES['qris_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['qris_image'];

            // Limit file size to 3MB
            if ($file['size'] > 3 * 1024 * 1024) {
                return Response::redirect('/profile?error=Ukuran gambar QRIS maksimal 3 MB');
            }

            // Only allow safe raster image MIME types (SVG disallowed due to XSS risk)
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $imgSize = @getimagesize($file['tmp_name']);
            if (in_array($mime, $allowedMimes, true) && $imgSize !== false) {
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                $ext = $extMap[$mime] ?? 'png';
                $filename = 'qris_' . $uid . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $targetDir = APP_ROOT . '/public/uploads/qris';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $targetFile = $targetDir . '/' . $filename;
                if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                    $imagePath = '/uploads/qris/' . $filename;
                }
            } else {
                return Response::redirect('/profile?error=Format gambar tidak valid. Gunakan format JPG, PNG, atau WEBP.');
            }
        }

        // 2. Validate payload string
        if (empty($payload)) {
            return Response::redirect('/profile?error=Payload QRIS tidak boleh kosong. Silakan upload gambar QRIS yang valid atau paste kode QRIS.');
        }

        $validated = QRISEngine::validateQRISPayload($payload);
        if (empty($validated['isValid'])) {
            return Response::redirect('/profile?error=' . urlencode($validated['error'] ?? 'Format QRIS tidak valid. Pastikan QRIS Anda adalah QRIS standar Indonesia (EMVCo).'));
        }

        // 3. Save to database
        $updateData = ['qris_payload' => $payload];
        if ($imagePath !== null) {
            $updateData['qris_image'] = $imagePath;
        }
        User::update($uid, $updateData);

        // Update session
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['qris_payload'] = $payload;
            if ($imagePath !== null) {
                $_SESSION['user']['qris_image'] = $imagePath;
            }
        }

        return Response::redirect('/profile?success=QRIS pribadi Anda berhasil disimpan dan siap dikonversi dinamis!');
    }

    public function demoQRIS(Request $request): Response
    {
        $uid = Auth::uid();
        $user = User::findByUid($uid);
        $merchantName = ($user['name'] ?? 'PENGHUNI KONTRAKAN') . ' QRIS';

        $demoPayload = QRISEngine::createSampleQRISPayload($merchantName);
        User::update($uid, ['qris_payload' => $demoPayload]);

        if (isset($_SESSION['user'])) {
            $_SESSION['user']['qris_payload'] = $demoPayload;
        }

        return Response::redirect('/profile?success=Contoh QRIS statis valid berhasil diaktifkan untuk akun Anda!');
    }

    public function updateProfile(Request $request): Response
    {
        $uid = Auth::uid();
        $name = trim((string)$request->get('name', ''));
        $phone = trim((string)$request->get('phone', ''));
        if (!empty($phone)) {
            $phone = format_phone_wa($phone);
        }
        $email = trim((string)$request->get('email', ''));

        if (empty($name)) {
            return Response::redirect('/profile?error=Nama tidak boleh kosong');
        }

        $updateData = [
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
        ];
        User::update($uid, $updateData);

        if (isset($_SESSION['user'])) {
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['phone'] = $phone;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['_synced_at'] = time();
            if (function_exists('session')) {
                try {
                    session(['user' => $_SESSION['user']]);
                } catch (\Throwable $e) {}
            }
        }

        return Response::redirect('/profile?success=Data profil berhasil diperbarui!');
    }

    public function updateAvatar(Request $request): Response
    {
        $uid = Auth::uid();
        $user = User::findByUid($uid);

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            return Response::redirect('/profile?error=' . urlencode('Pilih file gambar foto profil terlebih dahulu.'));
        }

        $file = $_FILES['avatar'];

        // Limit size to 4MB
        if ($file['size'] > 4 * 1024 * 1024) {
            return Response::redirect('/profile?error=' . urlencode('Ukuran foto profil maksimal 4 MB.'));
        }

        // Validate MIME type
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $imgSize = @getimagesize($file['tmp_name']);
        if (!in_array($mime, $allowedMimes, true) || $imgSize === false) {
            return Response::redirect('/profile?error=' . urlencode('Format gambar tidak valid. Gunakan format JPG, PNG, atau WEBP.'));
        }

        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $ext = $extMap[$mime] ?? 'jpg';
        $filename = 'avatar_' . $uid . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetDir = APP_ROOT . '/public/uploads/avatars';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $targetFile = $targetDir . '/' . $filename;

        $moved = is_uploaded_file($file['tmp_name']) 
            ? move_uploaded_file($file['tmp_name'], $targetFile) 
            : (@rename($file['tmp_name'], $targetFile) || (@copy($file['tmp_name'], $targetFile) && @unlink($file['tmp_name'])));

        if (!$moved) {
            return Response::redirect('/profile?error=' . urlencode('Gagal menyimpan foto profil ke server.'));
        }

        $avatarUrl = '/uploads/avatars/' . $filename;

        // Remove old avatar file if stored locally (keep default/seeded avatars safe)
        if (!empty($user['avatar_url']) && str_starts_with($user['avatar_url'], '/uploads/avatars/')) {
            if (!str_contains($user['avatar_url'], 'f1432b0ecd27')) {
                $oldPath = APP_ROOT . '/public' . $user['avatar_url'];
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }

        User::update($uid, ['avatar_url' => $avatarUrl]);

        if (isset($_SESSION['user'])) {
            $_SESSION['user']['avatar_url'] = $avatarUrl;
        }

        try {
            $houseId = Auth::houseId();
            if ($houseId) {
                \App\Models\RealtimeEvent::publish($houseId, 'user:avatar_updated', [
                    'uid' => $uid,
                    'name' => $user['name'] ?? '',
                    'avatar_url' => $avatarUrl,
                ], $uid);
            }
        } catch (\Throwable $e) {}

        return Response::redirect('/profile?success=' . urlencode('Foto profil Anda berhasil diunggah dan diperbarui!'));
    }

    public function deleteAvatar(Request $request): Response
    {
        $uid = Auth::uid();
        $user = User::findByUid($uid);

        if (!empty($user['avatar_url']) && str_starts_with($user['avatar_url'], '/uploads/avatars/')) {
            $oldPath = APP_ROOT . '/public' . $user['avatar_url'];
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        User::update($uid, ['avatar_url' => null]);

        if (isset($_SESSION['user'])) {
            $_SESSION['user']['avatar_url'] = null;
        }

        try {
            $houseId = Auth::houseId();
            if ($houseId) {
                \App\Models\RealtimeEvent::publish($houseId, 'user:avatar_deleted', [
                    'uid' => $uid,
                    'name' => $user['name'] ?? '',
                ], $uid);
            }
        } catch (\Throwable $e) {}

        return Response::redirect('/profile?success=' . urlencode('Foto profil berhasil dihapus, kembali ke inisial nama.'));
    }

    public function changePassword(Request $request): Response
    {
        $uid = Auth::uid();
        $user = User::findByUid($uid);

        $oldPassword = (string)$request->get('old_password', '');
        $newPassword = (string)$request->get('new_password', '');
        $confirmPassword = (string)$request->get('confirm_password', '');

        if (empty($oldPassword) || empty($newPassword)) {
            return Response::redirect('/profile?error=Semua kolom kata sandi wajib diisi');
        }

        if (!Auth::verifyPassword($oldPassword, $user['password_hash'])) {
            return Response::redirect('/profile?error=Kata sandi saat ini tidak sesuai');
        }

        if (strlen($newPassword) < 6) {
            return Response::redirect('/profile?error=Kata sandi baru minimal 6 karakter');
        }

        if ($newPassword !== $confirmPassword) {
            return Response::redirect('/profile?error=Konfirmasi kata sandi baru tidak cocok');
        }

        $newHash = Auth::hashPassword($newPassword);
        User::updatePassword($uid, $newHash);

        return Response::redirect('/profile?success=Kata sandi Anda berhasil diperbarui!');
    }
}
