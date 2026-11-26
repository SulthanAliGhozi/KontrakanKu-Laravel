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

class AdminController
{
    private function findHouseUser(string $uid): ?array
    {
        $user = User::findByUid($uid);
        if (!$user || ($user['house_id'] ?? '') !== Auth::houseId()) {
            return null;
        }
        return $user;
    }

    public function users(Request $request): Response
    {
        $houseId = Auth::houseId();
        $house = House::findById($houseId);
        $members = User::getMembersByHouse($houseId, false);

        return Response::html(View::render('admin/users', [
            'house' => $house,
            'members' => $members,
            'currentUid' => Auth::uid(),
            'success' => $request->get('success'),
            'error' => $request->get('error'),
        ]));
    }

    public function resetPassword(Request $request): Response
    {
        $targetUid = (string)$request->get('uid', '');
        $newPassword = (string)$request->get('new_password', '');

        if (empty($targetUid) || empty($newPassword)) {
            return Response::redirect('/admin/users?error=Pilih user dan masukkan password baru');
        }

        $targetUser = $this->findHouseUser($targetUid);
        if (!$targetUser) {
            return Response::redirect('/admin/users?error=Penghuni tidak ditemukan di kontrakan Anda');
        }

        if (strlen($newPassword) < 6) {
            return Response::redirect('/admin/users?error=Password baru minimal 6 karakter');
        }

        $hash = Auth::hashPassword($newPassword);
        User::updatePassword($targetUid, $hash);
        $name = $targetUser['name'] ?? 'User';

        return Response::redirect("/admin/users?success=Password untuk {$name} berhasil direset!");
    }

    public function updateRole(Request $request): Response
    {
        $targetUid = (string)$request->get('uid', '');
        $role = (string)$request->get('role', 'member');

        if ($targetUid === Auth::uid() && $role !== 'admin') {
            return Response::redirect('/admin/users?error=Anda tidak dapat menurunkan role akun admin Anda sendiri');
        }

        $targetUser = $this->findHouseUser($targetUid);
        if (!$targetUser) {
            return Response::redirect('/admin/users?error=Penghuni tidak ditemukan di kontrakan Anda');
        }

        if (in_array($role, ['admin', 'member'], true)) {
            User::update($targetUid, ['role' => $role]);
        }

        return Response::redirect('/admin/users?success=Role pengguna berhasil diubah!');
    }

    public function createUser(Request $request): Response
    {
        $name = trim((string)$request->get('name', ''));
        $username = strtolower(trim((string)$request->get('username', '')));
        $email = strtolower(trim((string)$request->get('email', '')));
        $phone = trim((string)$request->get('phone', ''));
        if (!empty($phone)) {
            $phone = format_phone_wa($phone);
        }
        $role = (string)$request->get('role', 'member');
        $password = (string)$request->get('password', '');
        $houseId = Auth::houseId();

        if (empty($name) || empty($username) || empty($email) || empty($password)) {
            return Response::redirect('/admin/users?error=Nama, username, email, dan kata sandi wajib diisi');
        }

        if (strlen($password) < 6) {
            return Response::redirect('/admin/users?error=Kata sandi minimal 6 karakter');
        }

        if (!in_array($role, ['admin', 'member'], true)) {
            $role = 'member';
        }

        $existsError = User::existsByUsernameOrEmail($username, $email);
        if ($existsError) {
            return Response::redirect('/admin/users?error=' . urlencode($existsError));
        }

        $passwordHash = Auth::hashPassword($password);

        User::create([
            'house_id' => $houseId,
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'role' => $role,
            'password_hash' => $passwordHash,
        ]);

        return Response::redirect('/admin/users?success=' . urlencode("Penghuni baru {$name} (@{$username}) berhasil ditambahkan!"));
    }

    public function updateUser(Request $request): Response
    {
        $targetUid = trim((string)$request->get('uid', ''));
        $name = trim((string)$request->get('name', ''));
        $username = strtolower(trim((string)$request->get('username', '')));
        $email = strtolower(trim((string)$request->get('email', '')));
        $phone = trim((string)$request->get('phone', ''));
        if (!empty($phone)) {
            $phone = format_phone_wa($phone);
        }
        $role = (string)$request->get('role', 'member');
        $newPassword = (string)$request->get('password', '');

        if (empty($targetUid) || empty($name) || empty($username) || empty($email)) {
            return Response::redirect('/admin/users?error=Data wajib tidak boleh kosong');
        }

        $user = $this->findHouseUser($targetUid);
        if (!$user) {
            return Response::redirect('/admin/users?error=Penghuni tidak ditemukan di kontrakan Anda');
        }

        if ($targetUid === Auth::uid() && $role !== 'admin') {
            return Response::redirect('/admin/users?error=Anda tidak dapat menurunkan role akun admin Anda sendiri');
        }

        if (!in_array($role, ['admin', 'member'], true)) {
            $role = 'member';
        }

        $existsError = User::existsByUsernameOrEmail($username, $email, $targetUid);
        if ($existsError) {
            return Response::redirect('/admin/users?error=' . urlencode($existsError));
        }

        $updateData = [
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'role' => $role,
        ];

        if (!empty($newPassword)) {
            if (strlen($newPassword) < 6) {
                return Response::redirect('/admin/users?error=Kata sandi baru minimal 6 karakter');
            }
            $updateData['password_hash'] = Auth::hashPassword($newPassword);
        }

        User::update($targetUid, $updateData);

        return Response::redirect('/admin/users?success=' . urlencode("Data penghuni {$name} berhasil diperbarui!"));
    }

    public function deleteUser(Request $request): Response
    {
        $targetUid = trim((string)$request->get('uid', ''));
        $mode = (string)$request->get('mode', 'permanent');

        if (empty($targetUid)) {
            return Response::redirect('/admin/users?error=Target penghuni tidak valid');
        }

        if ($targetUid === Auth::uid()) {
            return Response::redirect('/admin/users?error=Anda tidak dapat menghapus akun Anda sendiri');
        }

        $targetUser = $this->findHouseUser($targetUid);
        if (!$targetUser) {
            return Response::redirect('/admin/users?error=Penghuni tidak ditemukan di kontrakan Anda');
        }

        $name = $targetUser['name'] ?? 'Penghuni';

        if ($mode === 'permanent') {
            User::deletePermanent($targetUid);
            $msg = "Penghuni {$name} berhasil dihapus permanen dari sistem.";
        } else {
            User::delete($targetUid);
            $msg = "Penghuni {$name} berhasil dinonaktifkan. Akses login telah diblokir, namun data tetap tersimpan dan dapat diaktifkan kembali.";
        }

        return Response::redirect('/admin/users?success=' . urlencode($msg));
    }

    public function activateUser(Request $request): Response
    {
        $targetUid = trim((string)$request->get('uid', ''));

        if (empty($targetUid)) {
            return Response::redirect('/admin/users?error=Target penghuni tidak valid');
        }

        $targetUser = $this->findHouseUser($targetUid);
        if (!$targetUser) {
            return Response::redirect('/admin/users?error=Penghuni tidak ditemukan di kontrakan Anda');
        }

        $name = $targetUser['name'] ?? 'Penghuni';
        User::activate($targetUid);

        return Response::redirect('/admin/users?success=' . urlencode("Akun penghuni {$name} berhasil diaktifkan kembali!"));
    }

    public function removeUser(Request $request): Response
    {
        $targetUid = (string)$request->get('uid', '');

        if ($targetUid === Auth::uid()) {
            return Response::redirect('/admin/users?error=Anda tidak dapat menghapus akun Anda sendiri');
        }

        $targetUser = $this->findHouseUser($targetUid);
        if (!$targetUser) {
            return Response::redirect('/admin/users?error=Penghuni tidak ditemukan di kontrakan Anda');
        }

        User::delete($targetUid);

        return Response::redirect('/admin/users?success=Anggota berhasil dinonaktifkan dari kontrakan');
    }

    public function updateHouse(Request $request): Response
    {
        $houseId = Auth::houseId();
        $name = trim((string)$request->get('name', ''));
        $address = trim((string)$request->get('address', ''));
        $inviteCode = strtoupper(trim((string)$request->get('invite_code', '')));

        if (empty($name) || empty($inviteCode)) {
            return Response::redirect('/admin/users?error=Nama kontrakan dan kode undangan wajib diisi');
        }

        // Check if code is already used by another house
        $existing = Database::fetchOne("SELECT id FROM houses WHERE UPPER(invite_code) = UPPER(:c) AND id != :id", [
            'c' => $inviteCode,
            'id' => $houseId,
        ]);
        if ($existing) {
            return Response::redirect('/admin/users?error=Kode undangan sudah digunakan oleh kontrakan lain. Silakan pilih kode unik lain.');
        }

        House::update($houseId, [
            'name' => $name,
            'address' => $address,
            'invite_code' => $inviteCode,
        ]);

        if (isset($_SESSION['user'])) {
            $_SESSION['user']['house_name'] = $name;
            $_SESSION['user']['house_invite_code'] = $inviteCode;
        }

        return Response::redirect('/admin/users?success=Pengaturan kontrakan & kode undangan berhasil diperbarui!');
    }

    public function updateQRIS(Request $request): Response
    {
        $qris = trim((string)$request->get('qris_payload', ''));
        User::update(Auth::uid(), ['qris_payload' => $qris]);
        return Response::redirect('/profile?success=String QRIS Anda berhasil disimpan!');
    }
}
