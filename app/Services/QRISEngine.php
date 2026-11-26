<?php
declare(strict_types=1);

namespace App\Services;

/**
 * QRIS EMVCo TLV Engine
 * Follows Bank Indonesia QRIS specifications (PADG No. 21/18/PADG/2019)
 * and EMVCo QR Code Merchant-Presented Mode specifications.
 *
 * Supports converting ANY static QRIS (GoPay, BCA, Mandiri, ShopeePay, DANA, OVO, etc.)
 * into a valid dynamic QRIS with custom nominal, merchant preservation, and exact CRC16 checksum.
 */
class QRISEngine
{
    /**
     * Calculate EMVCo CRC-16 / CCITT checksum.
     * Polynomial: 0x1021, Initial: 0xFFFF, no xorout.
     * Mandatory standard for Bank Indonesia QRIS Tag 63.
     */
    public static function calculateCRC16(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= (ord($data[$i]) << 8);
            for ($j = 0; $j < 8; $j++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }
        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * Parse standard EMVCo Tag-Length-Value payload string into an associative array.
     *
     * @return array<string, string> Tag => Value
     */
    public static function parseEMVCoTLV(string $payload): array
    {
        $tags = [];
        $i = 0;
        $len = strlen($payload);

        while ($i < $len) {
            if ($i + 4 > $len) {
                break;
            }

            $tag = substr($payload, $i, 2);
            $lengthStr = substr($payload, $i + 2, 2);

            if (!ctype_digit($lengthStr)) {
                break;
            }

            $valLen = (int) $lengthStr;
            if ($valLen < 0 || ($i + 4 + $valLen) > $len) {
                break;
            }

            $value = substr($payload, $i + 4, $valLen);
            $tags[$tag] = $value;

            $i += 4 + $valLen;
        }

        return $tags;
    }

    /**
     * Parse nested sub-tags within a template tag (e.g. Tag 26, 51, 62).
     *
     * @return array<string, string> Subtag => Value
     */
    public static function parseSubTLV(string $value): array
    {
        return self::parseEMVCoTLV($value);
    }

    /**
     * Detect payment provider or acquirer bank from payload tags.
     */
    public static function detectAcquirer(array $tags, string $rawPayload): string
    {
        $upper = strtoupper($rawPayload);

        if (str_contains($upper, 'GOPAY') || str_contains($upper, 'GOJEK') || str_contains($upper, 'GO-PAY')) {
            return 'GoPay (GoTo Financial)';
        }
        if (str_contains($upper, 'SHOPEE') || str_contains($upper, 'AIRPAY')) {
            return 'ShopeePay';
        }
        if (str_contains($upper, 'DANA.ID') || str_contains($upper, 'DANA.WWW') || str_contains($upper, 'ID.CO.DANA')) {
            return 'DANA';
        }
        if (str_contains($upper, 'OVO')) {
            return 'OVO (Bumi Parama Wisesa)';
        }
        if (str_contains($upper, 'BCA') || str_contains($upper, 'BANK CENTRAL ASIA')) {
            return 'Bank Central Asia (BCA)';
        }
        if (str_contains($upper, 'MANDIRI') || str_contains($upper, 'LIVIN')) {
            return 'Bank Mandiri (Livin)';
        }
        if (str_contains($upper, 'BRI.') || str_contains($upper, 'BRIMO') || str_contains($upper, 'BANK RAKYAT')) {
            return 'Bank Rakyat Indonesia (BRI)';
        }
        if (str_contains($upper, 'BNI.') || str_contains($upper, 'BANK NEGARA INDONESIA')) {
            return 'Bank Negara Indonesia (BNI)';
        }
        if (str_contains($upper, 'LINKAJA') || str_contains($upper, 'FINNET') || str_contains($upper, 'TELKOM')) {
            return 'LinkAja (Finarya)';
        }
        if (str_contains($upper, 'NOBU')) {
            return 'Bank Nobu';
        }
        if (str_contains($upper, 'BSI') || str_contains($upper, 'SYARIAH INDONESIA')) {
            return 'Bank Syariah Indonesia (BSI)';
        }
        if (str_contains($upper, 'CIMB')) {
            return 'CIMB Niaga (OCTO)';
        }
        if (str_contains($upper, 'JAGO')) {
            return 'Bank Jago';
        }
        if (str_contains($upper, 'SEABANK')) {
            return 'SeaBank';
        }
        if (str_contains($upper, 'NETZME')) {
            return 'Netzme';
        }

        if (isset($tags['51'])) {
            return 'QRIS Nasional (GPN / ASPI)';
        }

        return 'Merchant QRIS Nasional';
    }

    /**
     * Extract National Merchant ID (NMID) from Tag 51 subtag 02.
     */
    public static function extractNMID(array $tags): ?string
    {
        if (isset($tags['51'])) {
            $sub = self::parseSubTLV($tags['51']);
            if (!empty($sub['02'])) {
                return $sub['02'];
            }
        }
        return null;
    }

    /**
     * Validate whether raw string conforms to Indonesian QRIS standard.
     */
    public static function validateQRISPayload(string $rawPayload): array
    {
        $clean = trim($rawPayload);

        if (strlen($clean) < 20) {
            return [
                'isValid' => false,
                'error' => 'Payload QRIS kosong atau terlalu pendek (minimal 20 karakter).',
                'rawPayload' => $clean,
                'tags' => [],
                'merchantName' => '',
                'merchantCity' => '',
                'postalCode' => null,
                'acquirerName' => '',
                'nmid' => null,
                'isDynamic' => false,
                'currentAmount' => null,
                'currency' => 'IDR',
            ];
        }

        // EMVCo QRIS must start with Tag 00 length 02 value 01 ('000201')
        if (!str_starts_with($clean, '000201')) {
            return [
                'isValid' => false,
                'error' => 'Format QRIS tidak valid: Harus diawali dengan "000201".',
                'rawPayload' => $clean,
                'tags' => [],
                'merchantName' => '',
                'merchantCity' => '',
                'postalCode' => null,
                'acquirerName' => '',
                'nmid' => null,
                'isDynamic' => false,
                'currentAmount' => null,
                'currency' => 'IDR',
            ];
        }

        $tags = self::parseEMVCoTLV($clean);

        // Validate Country Code Tag 58 = 'ID'
        $country = $tags['58'] ?? '';
        if ($country !== '' && $country !== 'ID') {
            return [
                'isValid' => false,
                'error' => 'Bukan QRIS standar Indonesia (Kode Negara Tag 58 bukan ID).',
                'rawPayload' => $clean,
                'tags' => $tags,
                'merchantName' => $tags['59'] ?? '',
                'merchantCity' => $tags['60'] ?? '',
                'postalCode' => $tags['61'] ?? null,
                'acquirerName' => 'Non-Indonesian QR',
                'nmid' => null,
                'isDynamic' => false,
                'currentAmount' => null,
                'currency' => 'IDR',
            ];
        }

        // Validate CRC if present
        if (isset($tags['63'])) {
            $payloadWithoutCRC = substr($clean, 0, -4);
            $expectedCRC = self::calculateCRC16($payloadWithoutCRC);
            $actualCRC = strtoupper($tags['63']);
            if ($expectedCRC !== $actualCRC) {
                return [
                    'isValid' => false,
                    'error' => "Checksum CRC16 tidak cocok (Ditemukan: {$actualCRC}, Seharusnya: {$expectedCRC}).",
                    'rawPayload' => $clean,
                    'tags' => $tags,
                    'merchantName' => $tags['59'] ?? '',
                    'merchantCity' => $tags['60'] ?? '',
                    'postalCode' => $tags['61'] ?? null,
                    'acquirerName' => self::detectAcquirer($tags, $clean),
                    'nmid' => self::extractNMID($tags),
                    'isDynamic' => ($tags['01'] ?? '') === '12',
                    'currentAmount' => isset($tags['54']) ? (float)$tags['54'] : null,
                    'currency' => ($tags['53'] ?? '') === '360' ? 'IDR' : ($tags['53'] ?? 'IDR'),
                ];
            }
        }

        $merchantName = $tags['59'] ?? 'MERCHANT QRIS';
        $merchantCity = $tags['60'] ?? 'INDONESIA';
        $postalCode = $tags['61'] ?? null;
        $pointOfInitiation = $tags['01'] ?? '11';
        $amountStr = $tags['54'] ?? null;
        $acquirerName = self::detectAcquirer($tags, $clean);
        $nmid = self::extractNMID($tags);
        $currencyCode = ($tags['53'] ?? '') === '360' ? 'IDR' : ($tags['53'] ?? 'IDR');

        return [
            'isValid' => true,
            'error' => null,
            'rawPayload' => $clean,
            'tags' => $tags,
            'merchantName' => $merchantName,
            'merchantCity' => $merchantCity,
            'postalCode' => $postalCode,
            'acquirerName' => $acquirerName,
            'nmid' => $nmid,
            'isDynamic' => $pointOfInitiation === '12',
            'currentAmount' => $amountStr !== null ? (float)$amountStr : null,
            'currency' => $currencyCode,
        ];
    }

    /**
     * Converts a static QRIS into a dynamic QRIS with exact nominal amount and CRC16.
     *
     * Transformation rules:
     * 1. Change Tag 01 from '11' (static) to '12' (dynamic).
     * 2. Remove Tag 55 (tip prompt indicator) to prevent tip screens.
     * 3. Inject Tag 54 with transaction amount (e.g. 540550000).
     * 4. Inject Tag 62 with bill reference if provided.
     * 5. Recalculate CRC16 Tag 63.
     *
     * @param string $staticPayload Raw QRIS string
     * @param int $amount Amount in Rupiah (integer)
     * @param string $billRef Optional bill reference or order ID
     * @return array Result containing dynamicPayload, crc, amount, etc.
     */
    public static function convertStaticToDynamic(string $staticPayload, int $amount, string $billRef = ''): array
    {
        $parsed = self::validateQRISPayload($staticPayload);
        if (!$parsed['isValid']) {
            throw new \InvalidArgumentException($parsed['error'] ?? 'Payload QRIS tidak valid.');
        }

        $safeAmount = max(1, $amount);
        $amountStr = (string)$safeAmount;
        $amountLen = str_pad((string)strlen($amountStr), 2, '0', STR_PAD_LEFT);
        $tag54Formatted = "54{$amountLen}{$amountStr}";

        $tags = $parsed['tags'];
        $originalType = ($tags['01'] ?? '') === '12' ? 'DYNAMIC' : 'STATIC';

        // Construct dynamic payload in canonical EMVCo ordering
        // 1. Tag 00: Payload Format Indicator
        $buffer = '000201';

        // 2. Tag 01: Point of Initiation Method -> 12 (Dynamic)
        $buffer .= '010212';

        // 3. Merchant Account Information: Tags 02 through 51
        foreach ($tags as $tag => $val) {
            if (is_numeric($tag)) {
                $tagNum = (int)$tag;
                if ($tagNum >= 2 && $tagNum <= 51) {
                    $tagStr = str_pad((string)$tag, 2, '0', STR_PAD_LEFT);
                    $lenStr = str_pad((string)strlen((string)$val), 2, '0', STR_PAD_LEFT);
                    $buffer .= "{$tagStr}{$lenStr}{$val}";
                }
            }
        }

        // 4. Tag 52: Merchant Category Code (MCC)
        $tag52 = $tags['52'] ?? '5411';
        $buffer .= '52' . str_pad((string)strlen($tag52), 2, '0', STR_PAD_LEFT) . $tag52;

        // 5. Tag 53: Transaction Currency (360 = IDR)
        $tag53 = $tags['53'] ?? '360';
        $buffer .= '53' . str_pad((string)strlen($tag53), 2, '0', STR_PAD_LEFT) . $tag53;

        // 6. Tag 54: Injected Transaction Amount
        $buffer .= $tag54Formatted;

        // 7. Tag 55: Skip prompt tip indicator (menghapus tag 55 tip)
        // If static had 55, do not include it.

        // 8. Tags 56, 57: Surcharge / Fees if originally present
        if (isset($tags['56'])) {
            $v = $tags['56'];
            $buffer .= '56' . str_pad((string)strlen($v), 2, '0', STR_PAD_LEFT) . $v;
        }
        if (isset($tags['57'])) {
            $v = $tags['57'];
            $buffer .= '57' . str_pad((string)strlen($v), 2, '0', STR_PAD_LEFT) . $v;
        }

        // 9. Tag 58: Country Code (ID)
        $tag58 = $tags['58'] ?? 'ID';
        $buffer .= '58' . str_pad((string)strlen($tag58), 2, '0', STR_PAD_LEFT) . $tag58;

        // 10. Tag 59: Merchant Name
        $tag59 = $tags['59'] ?? $parsed['merchantName'];
        if ($tag59 === '') {
            $tag59 = 'MERCHANT KONTRAKAN';
        }
        $buffer .= '59' . str_pad((string)strlen($tag59), 2, '0', STR_PAD_LEFT) . $tag59;

        // 11. Tag 60: Merchant City
        $tag60 = $tags['60'] ?? $parsed['merchantCity'];
        if ($tag60 === '') {
            $tag60 = 'BANDUNG';
        }
        $buffer .= '60' . str_pad((string)strlen($tag60), 2, '0', STR_PAD_LEFT) . $tag60;

        // 12. Tag 61: Postal Code (if present)
        if (isset($tags['61'])) {
            $tag61 = $tags['61'];
            $buffer .= '61' . str_pad((string)strlen($tag61), 2, '0', STR_PAD_LEFT) . $tag61;
        }

        // 13. Tag 62: Additional Data Field (preserve original terminal and merchant tags!)
        if (isset($tags['62'])) {
            $orig62 = $tags['62'];
            $buffer .= '62' . str_pad((string)strlen($orig62), 2, '0', STR_PAD_LEFT) . $orig62;
        } elseif ($billRef !== '') {
            $cleanRef = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $billRef) ?: 'BILL', 0, 19);
            $refLen = str_pad((string)strlen($cleanRef), 2, '0', STR_PAD_LEFT);
            $subVal = "01{$refLen}{$cleanRef}";
            $buffer .= '62' . str_pad((string)strlen($subVal), 2, '0', STR_PAD_LEFT) . $subVal;
        }

        // 14. Remaining tags >= 64
        foreach ($tags as $tag => $val) {
            if (is_numeric($tag)) {
                $tagNum = (int)$tag;
                if ($tagNum >= 64) {
                    $tagStr = str_pad((string)$tag, 2, '0', STR_PAD_LEFT);
                    $lenStr = str_pad((string)strlen((string)$val), 2, '0', STR_PAD_LEFT);
                    $buffer .= "{$tagStr}{$lenStr}{$val}";
                }
            }
        }

        // 15. Tag 63: Recalculate CRC-16
        $payloadToSign = $buffer . '6304';
        $crc = self::calculateCRC16($payloadToSign);
        $finalDynamicPayload = $payloadToSign . $crc;

        return [
            'success' => true,
            'dynamicPayload' => $finalDynamicPayload,
            'amount' => $safeAmount,
            'merchantName' => $tag59,
            'merchantCity' => $tag60,
            'acquirerName' => $parsed['acquirerName'],
            'nmid' => $parsed['nmid'],
            'crc' => $crc,
            'explanation' => [
                'originalType' => $originalType,
                'newType' => 'DYNAMIC',
                'tag01' => '010212',
                'tag54' => $tag54Formatted,
                'crc16' => "6304{$crc}",
            ],
        ];
    }

    /**
     * Generate an SVG wrapper for QR Code presentation.
     * Contains payload embedded in data attributes for client-side rendering (e.g. qrcode.js/canvas)
     * and a clean SVG visual container.
     */
    public static function generateQRCodeSvg(string $text, int $size = 250): string
    {
        $escapedText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $safeSize = max(100, $size);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d" class="qris-code-svg" data-qris-payload="%s">' .
            '<rect width="100%%" height="100%%" fill="#ffffff" rx="12"/>' .
            '<text x="50%%" y="46%%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="14" font-weight="bold" fill="#0f172a">QRIS Dinamis</text>' .
            '<text x="50%%" y="58%%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="11" fill="#64748b">Siap Dipindai</text>' .
            '</svg>',
            $safeSize,
            $safeSize,
            $safeSize,
            $safeSize,
            $escapedText
        );
    }

    /**
     * Generate SVG data URI format for direct <img src="..."> usage in HTML.
     */
    public static function generateQRCodeDataUri(string $text, int $size = 250): string
    {
        $svg = self::generateQRCodeSvg($text, $size);
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }

    /**
     * Generate a valid sample static QRIS payload for testing and initial seeding.
     */
    public static function createSampleQRISPayload(string $merchantName = 'KAS KONTRAKAN KITA'): string
    {
        $sanitizedName = substr(strtoupper($merchantName), 0, 25);
        $nameLen = str_pad((string)strlen($sanitizedName), 2, '0', STR_PAD_LEFT);

        $base = '000201' .
            '010211' .
            '26660014ID.LINKAJA.WWW011893600999000000000002150000000000000000303UMI' .
            '51440014ID.CO.QRIS.WWW0215ID10200000000010303UMI' .
            '52045812' .
            '5303360' .
            '5802ID' .
            "59{$nameLen}{$sanitizedName}" .
            '6007BANDUNG' .
            '610540287';

        $withCRCHeader = "{$base}6304";
        $crc = self::calculateCRC16($withCRCHeader);
        return "{$withCRCHeader}{$crc}";
    }
}
