<?php

declare(strict_types=1);

namespace App\Services\Qris;

use InvalidArgumentException;

class QrisParser
{
    /**
     * Sequentially parses an EMVCo / ASPI QRIS payload string into an associative array of TLV objects.
     *
     * Top-level tags are parsed sequentially without inspecting or corrupting nested sub-TLVs
     * inside Merchant Account Information (tags 26-51) or Additional Data Field (tag 62).
     *
     * @param  string  $payload  Raw QRIS payload string
     * @return array<string, array{tag: string, length: int, value: string}>
     *
     * @throws InvalidArgumentException When the payload is malformed or truncated
     */
    public function parse(string $payload): array
    {
        $payload = trim($payload);

        if ($payload === '') {
            throw new InvalidArgumentException('QRIS payload cannot be empty.');
        }

        $totalLength = strlen($payload);
        $offset = 0;
        $tags = [];

        while ($offset < $totalLength) {
            // Check if there are at least 4 characters for 2-digit tag and 2-digit length
            if ($offset + 4 > $totalLength) {
                throw new InvalidArgumentException(sprintf(
                    'Truncated TLV header at offset %d: expected 4 characters for tag and length, but only %d remaining.',
                    $offset,
                    $totalLength - $offset
                ));
            }

            $tag = substr($payload, $offset, 2);
            if (! ctype_digit($tag)) {
                throw new InvalidArgumentException(sprintf(
                    'Invalid non-numeric tag "%s" at offset %d.',
                    $tag,
                    $offset
                ));
            }

            $lengthStr = substr($payload, $offset + 2, 2);
            if (! ctype_digit($lengthStr)) {
                throw new InvalidArgumentException(sprintf(
                    'Invalid non-numeric length "%s" for tag "%s" at offset %d.',
                    $lengthStr,
                    $tag,
                    $offset
                ));
            }

            $valueLength = (int) $lengthStr;
            $offset += 4;

            // Check if the remaining payload has at least $valueLength characters
            if ($offset + $valueLength > $totalLength) {
                throw new InvalidArgumentException(sprintf(
                    'Truncated value for tag "%s" at offset %d: expected %d characters, but only %d remaining.',
                    $tag,
                    $offset,
                    $valueLength,
                    $totalLength - $offset
                ));
            }

            $value = substr($payload, $offset, $valueLength);
            $offset += $valueLength;

            // EMVCo QRIS specification: Tag 63 (CRC) must have length of exactly 4
            if ($tag === '63' && $valueLength !== 4) {
                throw new InvalidArgumentException(sprintf(
                    'Tag 63 (CRC) must have length 4, got %d.',
                    $valueLength
                ));
            }

            // Tag 63 is the terminal checksum tag in EMVCo specification
            if ($tag === '63' && $offset < $totalLength) {
                throw new InvalidArgumentException(sprintf(
                    'Unexpected trailing data after Tag 63 at offset %d: "%s".',
                    $offset,
                    substr($payload, $offset)
                ));
            }

            $tags[$tag] = [
                'tag' => $tag,
                'length' => $valueLength,
                'value' => $value,
            ];
        }

        return $tags;
    }

    /**
     * Extracts the string value of a specific tag from the payload.
     *
     * @param  string  $payload  Raw QRIS payload string
     * @param  string  $tag  2-digit tag ID (e.g. '00', '01', '54')
     * @return string|null The tag value, or null if not found
     */
    public function getTag(string $payload, string $tag): ?string
    {
        $parsed = $this->parse($payload);

        return $parsed[$tag]['value'] ?? null;
    }

    /**
     * Checks if a specific tag is present in the payload.
     *
     * @param  string  $payload  Raw QRIS payload string
     * @param  string  $tag  2-digit tag ID
     */
    public function hasTag(string $payload, string $tag): bool
    {
        $parsed = $this->parse($payload);

        return isset($parsed[$tag]);
    }

    /**
     * Parses nested sub-TLVs (e.g. within Tag 26-51 or Tag 62).
     *
     * @param  string  $subPayload  The value of a template tag containing sub-TLVs
     * @return array<string, array{tag: string, length: int, value: string}>
     */
    public function parseSubTlvs(string $subPayload): array
    {
        return $this->parse($subPayload);
    }
}
