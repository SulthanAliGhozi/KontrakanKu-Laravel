<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\House;
use App\Models\User;

class AuthController
{
    public function showLogin(Request $request): Response
    {
        if (Auth::check()) {
            return Response::redirect('/');
        }
        return Response::html(View::render('auth/login', [
            'error' => $request->get('error'),
            'success' => $request->get('success'),
        ], 'layouts/auth'));
    }

    public function login(Request $request): Response
    {
        $identifier = trim((string)$request->get('identifier', ''));
        $password = (string)$request->get('password', '');

        if (empty($identifier) || empty($password)) {
            return Response::redirect('/login?error=Email/Username dan sandi wajib diisi');
        }

        $user = User::findByEmailOrUsername($identifier, false);

        if (!$user || !Auth::verifyPassword($password, $user['password_hash'])) {
            return Response::redirect('/login?error=Email/Username atau kata sandi salah');
        }

        if ((int)($user['is_active'] ?? 1) === 0) {
            return Response::redirect('/login?error=' . urlencode('Akun Anda sedang dinonaktifkan oleh pengelola kontrakan. Silakan hubungi admin kontrakan untuk mengaktifkan kembali.'));
        }

        Auth::login($user);

        return Response::redirect('/');
    }

    public function showRegister(Request $request): Response
    {
        if (Auth::check()) {
            return Response::redirect('/');
        }
        $code = trim((string)$request->get('invite_code', 'KTRK-2026'));
        $house = House::findByInviteCode($code);

        return Response::html(View::render('auth/register', [
            'error' => $request->get('error'),
            'invite_code' => $code,
            'house' => $house,
        ], 'layouts/auth'));
    }

    public function register(Request $request): Response
    {
        $name = trim((string)$request->get('name', ''));
        $username = strtolower(trim((string)$request->get('username', '')));
        $email = strtolower(trim((string)$request->get('email', '')));
        $password = (string)$request->get('password', '');
        $inviteCode = trim((string)$request->get('invite_code', ''));
        $phone = trim((string)$request->get('phone', ''));
        if (!empty($phone)) {
            $phone = format_phone_wa($phone);
        }

        if (empty($name) || empty($username) || empty($email) || empty($password) || empty($inviteCode)) {
            return Response::redirect('/register?error=Semua kolom wajib diisi');
        }

        // Validate House Invite Code
        $house = House::findByInviteCode($inviteCode);
        if (!$house) {
            return Response::redirect('/register?error=Kode undangan kontrakan tidak valid!');
        }

        // Check if username/email already exists
        if (User::findByEmailOrUsername($email) || User::findByEmailOrUsername($username)) {
            return Response::redirect('/register?error=Email atau username sudah terdaftar');
        }

        $uid = 'usr_' . bin2hex(random_bytes(6));
        $hash = Auth::hashPassword($password);

        User::create([
            'uid' => $uid,
            'house_id' => $house['id'],
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password_hash' => $hash,
            'role' => 'member', // Default role
            'phone' => $phone,
        ]);

        $newUser = User::findByUid($uid);
        Auth::login($newUser);

        return Response::redirect('/?welcome=1');
    }

    public function logout(): Response
    {
        Auth::logout();
        return Response::redirect('/login?success=Anda telah keluar');
    }
}
