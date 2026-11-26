<?php

declare(strict_types=1);

namespace App\Services\Qris;

class Crc16Ccitt
{
    public const POLYNOMIAL = 0x1021;

    public const INITIAL_VALUE = 0xFFFF;

    /**
     * Calculates the CRC-16/CCITT-FALSE checksum for the given string payload.
     *
     * Standard CCITT-FALSE parameters:
     * - Polynomial: 0x1021 (x^16 + x^12 + x^5 + 1)
     * - Initial Value: 0xFFFF
     * - RefIn: false
     * - RefOut: false
     * - XorOut: 0x0000
     *
     * @param  string  $payload  ASCII payload string
     * @return string 4-character uppercase hexadecimal checksum (e.g. "29B1")
     */
    public function calculate(string $payload): string
    {
        $crc = self::INITIAL_VALUE;
        $length = strlen($payload);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= (ord($payload[$i]) << 8);

            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ self::POLYNOMIAL) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return sprintf('%04X', $crc);
    }

    /**
     * Static alias for calculate().
     */
    public static function compute(string $payload): string
    {
        return (new self)->calculate($payload);
    }

    /**
     * Verifies whether a full QRIS payload contains a valid CRC-16 checksum in Tag 63.
     * Expects payload ending with Tag 63: "...6304XXXX" where XXXX is the 4-char hex checksum.
     */
    public function verify(string $payloadWithCrc): bool
    {
        $payloadLength = strlen($payloadWithCrc);
        if ($payloadLength < 8) {
            return false;
        }

        $crcTagPos = strrpos($payloadWithCrc, '6304');
        if ($crcTagPos === false || $crcTagPos !== $payloadLength - 8) {
            return false;
        }

        $payloadUpToCrc = substr($payloadWithCrc, 0, $crcTagPos + 4);
        $expectedCrc = strtoupper(substr($payloadWithCrc, $crcTagPos + 4, 4));
        $calculatedCrc = $this->calculate($payloadUpToCrc);

        return $expectedCrc === $calculatedCrc;
    }

    /**
     * Static alias for verify().
     */
    public static function verifyChecksum(string $payloadWithCrc): bool
    {
        return (new self)->verify($payloadWithCrc);
    }
}
