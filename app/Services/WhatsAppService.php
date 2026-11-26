<?php
declare(strict_types=1);

namespace App\Services;

class WhatsAppService
{
    /**
     * Standardize Indonesian phone numbers to 628xxx format.
     */
    public static function formatPhone(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        $clean = preg_replace('/[^0-9]/', '', (string)$phone);

        if (str_starts_with($clean, '00')) {
            $clean = substr($clean, 2);
        }
        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        }
        if (str_starts_with($clean, '8')) {
            return '62' . $clean;
        }

        return $clean;
    }

    /**
     * Generate an instant 1-click WhatsApp web/app link.
     */
    public static function getLink(string $phone, string $message): string
    {
        $formattedPhone = self::formatPhone($phone);
        return 'https://api.whatsapp.com/send?phone=' . urlencode($formattedPhone) . '&text=' . rawurlencode($message);
    }

    /**
     * Preformatted split bill reminder.
     */
    public static function buildSplitBillMessage(string $memberName, string $title, int $amount, string $payerName, string $appUrl = ''): string
    {
        $base = $appUrl ?: self::getBaseUrl();
        $formattedAmount = 'Rp ' . number_format($amount, 0, ',', '.');

        return "Halo *{$memberName}*! 👋\n"
             . "Pengingat patungan KontrakanKu:\n\n"
             . "📌 *Tagihan:* {$title}\n"
             . "💰 *Nominal Anda:* {$formattedAmount}\n"
             . "👤 *Ditalangi oleh:* {$payerName}\n\n"
             . "Yuk cek rincian & bayar via QRIS di:\n"
             . "{$base}/finance\n\n"
             . "Terima kasih banyak! 🙏";
    }

    /**
     * Preformatted chore duty reminder.
     */
    public static function buildChoreMessage(string $memberName, string $choreName, string $appUrl = ''): string
    {
        $base = $appUrl ?: self::getBaseUrl();

        return "Halo *{$memberName}*! 🧹\n"
             . "Pengingat giliran piket kontrakan hari ini:\n\n"
             . "✨ *Tugas:* {$choreName}\n\n"
             . "Yuk cek papan piket & tandai selesai di:\n"
             . "{$base}/chores\n\n"
             . "Rumah bersih, kontrakan nyaman! Semangat! ✨";
    }

    /**
     * Preformatted shopping duty reminder.
     */
    public static function buildNeedMessage(string $memberName, string $needName, string $appUrl = ''): string
    {
        $base = $appUrl ?: self::getBaseUrl();

        return "Halo *{$memberName}*! 🛒\n"
             . "Hari ini giliran Anda membeli kebutuhan bersama kontrakan:\n\n"
             . "📦 *Kebutuhan:* {$needName}\n"
             . "Stok sudah mulai habis nih. Mohon bantuannya ya!\n\n"
             . "Cek status stok & tandai sudah beli di:\n"
             . "{$base}/needs\n\n"
             . "Terima kasih kawan! 🙏";
    }

    /**
     * Send message via WhatsApp Gateway API (e.g. Fonnte / Wablas) if configured.
     */
    public static function sendViaGateway(string $phone, string $message): array
    {
        $formattedPhone = self::formatPhone($phone);
        $token = getenv('WHATSAPP_GATEWAY_TOKEN') ?: '';
        $endpoint = getenv('WHATSAPP_GATEWAY_URL') ?: 'https://api.fonnte.com/send';

        if (empty($token) || empty($formattedPhone)) {
            return [
                'success' => false,
                'message' => 'Token gateway WhatsApp belum dikonfigurasi. Anda dapat menggunakan tombol 1-klik WhatsApp langsung.'
            ];
        }

        $payload = json_encode([
            'target' => $formattedPhone,
            'message' => $message,
            'countryCode' => '62',
        ]);

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: ' . $token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $resData = json_decode((string)$response, true) ?: [];

        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => $resData
        ];
    }

    private static function getBaseUrl(): string
    {
        // Prioritize the real production website domain for WhatsApp messages
        // so that links clicked by friends on their smartphones always work seamlessly
        if (isset($_SERVER['HTTP_HOST'])) {
            $host = $_SERVER['HTTP_HOST'];
            if (!str_ends_with($host, '.test') && !str_starts_with($host, 'localhost') && !str_starts_with($host, '127.0.0.1')) {
                $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                return $scheme . '://' . $host;
            }
        }
        return 'https://kontrakan.logikain.xyz';
    }
}
