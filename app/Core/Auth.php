<?php
declare(strict_types=1);

namespace App\Core;

class Auth
{
    public static function init(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (function_exists('session')) {
            try {
                if (session()->has('user')) {
                    $_SESSION['user'] = session('user');
                }
            } catch (\Throwable $e) {
                // Session not booted yet, ignore
            }
        }
    }

    public static function check(): bool
    {
        self::init();
        return isset($_SESSION['user']) && !empty($_SESSION['user']['uid']);
    }

    public static function user(): ?array
    {
        self::init();
        if (isset($_SESSION['user']['uid'])) {
            $lastSync = $_SESSION['user']['_synced_at'] ?? 0;
            if (time() - $lastSync > 3 || !array_key_exists('avatar_url', $_SESSION['user'])) {
                $fresh = \App\Models\User::findByUid($_SESSION['user']['uid']);
                if ($fresh) {
                    $_SESSION['user']['name'] = $fresh['name'];
                    $_SESSION['user']['username'] = $fresh['username'];
                    $_SESSION['user']['email'] = $fresh['email'];
                    $_SESSION['user']['role'] = $fresh['role'];
                    $_SESSION['user']['house_id'] = $fresh['house_id'];
                    $_SESSION['user']['house_name'] = $fresh['house_name'] ?? 'House Utama';
                    $_SESSION['user']['house_invite_code'] = $fresh['house_invite_code'] ?? 'KTRK-2026';
                    $_SESSION['user']['qris_payload'] = $fresh['qris_payload'] ?? '';
                    $_SESSION['user']['phone'] = $fresh['phone'] ?? '';
                    $_SESSION['user']['avatar_url'] = $fresh['avatar_url'] ?? null;
                    $_SESSION['user']['_synced_at'] = time();
                }
            }
            return $_SESSION['user'];
        }
        return null;
    }

    public static function uid(): ?string
    {
        return self::user()['uid'] ?? null;
    }

    public static function houseId(): ?string
    {
        return self::user()['house_id'] ?? null;
    }

    public static function role(): string
    {
        return self::user()['role'] ?? 'member';
    }

    public static function isAdmin(): bool
    {
        return in_array(self::role(), ['admin', 'super_admin'], true);
    }

    public static function login(array $user): void
    {
        self::init();
        $_SESSION['user'] = [
            'id' => $user['id'] ?? null,
            'uid' => $user['uid'] ?? '',
            'name' => $user['name'] ?? '',
            'username' => $user['username'] ?? '',
            'email' => $user['email'] ?? '',
            'role' => $user['role'] ?? 'member',
            'house_id' => $user['house_id'] ?? null,
            'house_name' => $user['house_name'] ?? 'Kontrakan',
            'house_invite_code' => $user['house_invite_code'] ?? 'KTRK-2026',
            'phone' => $user['phone'] ?? '',
            'qris_payload' => $user['qris_payload'] ?? '',
            'avatar_url' => $user['avatar_url'] ?? null,
        ];

        if (function_exists('session')) {
            try {
                session(['user' => $_SESSION['user']]);
            } catch (\Throwable $e) {}
        }
    }

    public static function logout(): void
    {
        self::init();
        $_SESSION['user'] = null;
        unset($_SESSION['user']);

        if (function_exists('session')) {
            try {
                session()->forget('user');
            } catch (\Throwable $e) {}
        }
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
