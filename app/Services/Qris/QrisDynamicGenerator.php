<?php

declare(strict_types=1);

namespace App\Services\Qris;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use InvalidArgumentException;

class QrisDynamicGenerator
{
    public function __construct(
        protected ?QrisParser $parser = null,
        protected ?Crc16Ccitt $crc16 = null,
    ) {
        $this->parser ??= new QrisParser;
        $this->crc16 ??= new Crc16Ccitt;
    }

    /**
     * Converts a static QRIS payload into a dynamic QRIS payload with the specified nominal amount.
     *
     * 1. Mutates Tag 01 (Point of Initiation Method) from '11' (static) to '12' (dynamic).
     * 2. Injects or updates Tag 54 (Transaction Amount) with the exact nominal string.
     * 3. Preserves all other tags intact in canonical sequential order.
     * 4. Recalculates Tag 63 (CRC-16 CCITT) over the entire string up to '6304'.
     *
     * @param  string  $basePayload  Base static QRIS string
     * @param  int  $nominal  Transaction amount in Indonesian Rupiah (must be > 0)
     * @return string Valid dynamic QRIS payload string
     *
     * @throws InvalidArgumentException
     */
    public function generateDynamicPayload(string $basePayload, int $nominal): string
    {
        if ($nominal <= 0) {
            throw new InvalidArgumentException(sprintf(
                'Nominal amount must be greater than 0, got %d.',
                $nominal
            ));
        }

        $tags = $this->parser->parse($basePayload);

        if (! isset($tags['00'])) {
            throw new InvalidArgumentException('Invalid QRIS: Tag 00 (Payload Format Indicator) is missing.');
        }

        // Mutate or inject Tag 01: '12' denotes Dynamic QR
        $tags['01'] = [
            'tag' => '01',
            'length' => 2,
            'value' => '12',
        ];

        // Format transaction amount for Tag 54
        $amountStr = (string) $nominal;
        $tag54 = [
            'tag' => '54',
            'length' => strlen($amountStr),
            'value' => $amountStr,
        ];

        // Strip Tag 63 (CRC) so it can be cleanly recalculated
        unset($tags['63']);

        // Insert or update Tag 54 in canonical sequential order
        $orderedTags = [];
        $tag54Inserted = false;

        foreach ($tags as $tagKey => $tagData) {
            $tagNum = (int) $tagKey;

            // When encountering a tag positioned after Tag 54 (and 54 hasn't been inserted yet)
            if (! $tag54Inserted && $tagNum > 54) {
                $orderedTags['54'] = $tag54;
                $tag54Inserted = true;
            }

            if ($tagKey === '54') {
                $orderedTags['54'] = $tag54;
                $tag54Inserted = true;
            } else {
                $orderedTags[$tagKey] = $tagData;
            }
        }

        if (! $tag54Inserted) {
            $orderedTags['54'] = $tag54;
        }

        // Ensure Tag 01 is in its canonical position (right after Tag 00)
        $canonicalTags = [];
        $tag01Inserted = false;

        foreach ($orderedTags as $tagKey => $tagData) {
            if ($tagKey === '01') {
                continue;
            }

            $canonicalTags[$tagKey] = $tagData;

            if ($tagKey === '00' && ! $tag01Inserted) {
                $canonicalTags['01'] = $orderedTags['01'];
                $tag01Inserted = true;
            }
        }

        if (! $tag01Inserted) {
            $canonicalTags['01'] = $orderedTags['01'];
        }

        // Assemble the payload without CRC
        $payloadWithoutCrc = '';
        foreach ($canonicalTags as $item) {
            $payloadWithoutCrc .= sprintf(
                '%s%02d%s',
                $item['tag'],
                $item['length'],
                $item['value']
            );
        }

        // Append Tag 63 header (length 04)
        $payloadForCrc = $payloadWithoutCrc.'6304';

        // Recalculate CRC-16 CCITT
        $crc = $this->crc16->calculate($payloadForCrc);

        return $payloadForCrc.$crc;
    }

    /**
     * Alias for generateDynamicPayload().
     */
    public function injectAmount(string $basePayload, int $nominal): string
    {
        return $this->generateDynamicPayload($basePayload, $nominal);
    }

    /**
     * Renders a QRIS payload string as a pure SVG QR code.
     *
     * @param  string  $dynamicPayload  Valid QRIS payload
     * @param  int  $size  Dimension of the rendered SVG in pixels (default: 300)
     * @return string Pure SVG XML markup string
     *
     * @throws InvalidArgumentException
     */
    public function renderSvg(string $dynamicPayload, int $size = 300): string
    {
        $dynamicPayload = trim($dynamicPayload);
        if ($dynamicPayload === '') {
            throw new InvalidArgumentException('Payload to render as QR code cannot be empty.');
        }

        if ($size < 50) {
            throw new InvalidArgumentException(sprintf(
                'QR code size must be at least 50 pixels, got %d.',
                $size
            ));
        }

        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);

        return $writer->writeString($dynamicPayload);
    }

    /**
     * Convenience method to generate dynamic payload and render SVG in one call.
     *
     * @return array{payload: string, svg: string}
     */
    public function generateDynamicPayloadAndSvg(string $basePayload, int $nominal, int $size = 300): array
    {
        $payload = $this->generateDynamicPayload($basePayload, $nominal);
        $svg = $this->renderSvg($payload, $size);

        return [
            'payload' => $payload,
            'svg' => $svg,
        ];
    }
}
