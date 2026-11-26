<?php
/**
 * KontrakanKu - Global Helper Functions
 * Pure PHP, zero-dependency helpers loaded into the global namespace.
 */

declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

if (!function_exists('e')) {
    /**
     * Escape HTML special characters for XSS safety.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('formatRupiah')) {
    /**
     * Format a number into standard Indonesian Rupiah currency format.
     */
    function formatRupiah(int|float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}

if (!function_exists('user')) {
    /**
     * Get the currently authenticated user session data.
     */
    function user(): ?array
    {
        return \App\Core\Auth::user();
    }
}

if (!function_exists('isAdmin')) {
    /**
     * Check if the authenticated user has the 'admin' role.
     */
    function isAdmin(): bool
    {
        return \App\Core\Auth::isAdmin();
    }
}

if (!function_exists('url')) {
    /**
     * Build an absolute or relative application URL.
     */
    function url(string $path = ''): string
    {
        $base = rtrim(BASE_URL ?? '', '/');
        $path = '/' . ltrim($path, '/');
        return $base . $path;
    }
}

if (!function_exists('asset')) {
    /**
     * Build an asset URL.
     */
    function asset(string $path): string
    {
        return url($path);
    }
}

if (!function_exists('flash')) {
    /**
     * Get or set a session flash message.
     */
    function flash(?string $key = null, mixed $value = null): mixed
    {
        \App\Core\Auth::init();

        if ($key === null) {
            $flashes = $_SESSION['_flash'] ?? [];
            unset($_SESSION['_flash']);
            return $flashes;
        }

        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }

        $message = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $message;
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Get or generate the CSRF token for the current session.
     */
    function csrf_token(): string
    {
        \App\Core\Auth::init();
        if (function_exists('session') && session()->has('_token')) {
            $_SESSION['_csrf_token'] = (string)session('_token');
        } elseif (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Generate an HTML hidden input tag containing the CSRF token.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    /**
     * Verify whether the incoming request contains a valid CSRF token.
     */
    function verify_csrf(?\App\Core\Request $request = null): bool
    {
        $token = csrf_token();
        $submittedToken = $request ? ($request->get('_token') ?: $request->get('csrf_token')) : ($_POST['_token'] ?? $_POST['csrf_token'] ?? null);
        if (!$submittedToken) {
            return false;
        }
        return hash_equals($token, (string)$submittedToken);
    }
}

if (!function_exists('format_phone_wa')) {
    /**
     * Normalize Indonesian/international phone numbers to standard WhatsApp format (628...).
     */
    function format_phone_wa(?string $phone): string
    {
        if ($phone === null) {
            return '';
        }
        $cleaned = preg_replace('/[^0-9]/', '', $phone) ?: '';
        if ($cleaned === '') {
            return '';
        }
        if (str_starts_with($cleaned, '00')) {
            $cleaned = substr($cleaned, 2);
        }
        if (str_starts_with($cleaned, '0')) {
            return '62' . substr($cleaned, 1);
        }
        if (str_starts_with($cleaned, '8')) {
            return '62' . $cleaned;
        }
        return $cleaned;
    }
}

if (!function_exists('formatWhatsApp')) {
    /**
     * Alias for format_phone_wa
     */
    function formatWhatsApp(?string $phone): string
    {
        return format_phone_wa($phone);
    }
}

if (!function_exists('wa_bill_link')) {
    /**
     * Generate an instant WhatsApp reminder URL for split bills.
     */
    function wa_bill_link(string $phone, string $title, int|float $amount, string $payerName, string $appUrl = ''): string
    {
        $num = format_phone_wa($phone);
        $nominal = formatRupiah($amount);
        $url = $appUrl ?: url('/finance');
        if (str_contains($url, '.test') || str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) {
            $url = preg_replace('#https?://[^/]+#', 'https://kontrakan.logikain.xyz', $url);
        }
        $text = "Halo! Pengingat dari KontrakanKu 🏠\n\n"
              . "Terdapat tagihan patungan bersama:\n"
              . "📌 *{$title}*\n"
              . "💰 Nominal: *{$nominal}*\n"
              . "👤 Ditalangi oleh: *{$payerName}*\n\n"
              . "Silakan cek rincian dan konfirmasi pembayaran via KontrakanKu:\n{$url}\n\n"
              . "Terima kasih banyak! 🙏";

        return 'https://wa.me/' . ($num ? $num : '') . '?text=' . urlencode($text);
    }
}

if (!function_exists('wa_duty_link')) {
    /**
     * Generate an instant WhatsApp reminder URL for duty turns.
     */
    function wa_duty_link(string $phone, string $memberName, string $needName, string $appUrl = ''): string
    {
        $num = format_phone_wa($phone);
        $url = $appUrl ?: url('/needs');
        if (str_contains($url, '.test') || str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) {
            $url = preg_replace('#https?://[^/]+#', 'https://kontrakan.logikain.xyz', $url);
        }
        $text = "Halo {$memberName}! 🏠\n\n"
              . "Stok kebutuhan komunal kontrakan *{$needName}* sudah menipis/habis dan hari ini giliran kamu untuk membelinya yaa.\n\n"
              . "Jika sudah dibeli, jangan lupa tandai di KontrakanKu:\n{$url}\n\n"
              . "Semangat dan terima kasih! ✨";

        return 'https://wa.me/' . ($num ? $num : '') . '?text=' . urlencode($text);
    }
}

if (!function_exists('wa_chore_link')) {
    /**
     * Generate an instant WhatsApp reminder URL for chores/cleaning duty.
     */
    function wa_chore_link(string $phone, string $memberName, string $choreTitle, string $area, string $appUrl = ''): string
    {
        $num = format_phone_wa($phone);
        $url = $appUrl ?: url('/chores');
        if (str_contains($url, '.test') || str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) {
            $url = preg_replace('#https?://[^/]+#', 'https://kontrakan.logikain.xyz', $url);
        }
        $text = "Halo {$memberName}! 🧹✨\n\n"
              . "Mengingatkan jadwal piket kebersihan kontrakan hari ini:\n"
              . "📌 Tugas: *{$choreTitle}*\n"
              . "📍 Area: *{$area}*\n\n"
              . "Jika sudah selesai dibersihkan, mohon konfirmasi dan upload bukti foto di KontrakanKu:\n{$url}\n\n"
              . "Terima kasih banyak atas kerjasamanya! 🏠✨";

        return 'https://wa.me/' . ($num ? $num : '') . '?text=' . urlencode($text);
    }
}

