<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Qris\Crc16Ccitt;
use App\Services\Qris\QrisDynamicGenerator;
use App\Services\Qris\QrisParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QrisParserTest extends TestCase
{
    protected QrisParser $parser;

    protected Crc16Ccitt $crc16;

    protected QrisDynamicGenerator $generator;

    /**
     * Standard sample static QRIS payload containing:
     * - Tag 00: 01 (Payload format)
     * - Tag 01: 11 (Static QR)
     * - Tag 26: Merchant Account Information with nested sub-TLVs
     * - Tag 51: Merchant Account Information with nested sub-TLVs
     * - Tag 52: 0000 (MCC)
     * - Tag 53: 360 (Currency IDR)
     * - Tag 58: ID (Country code)
     * - Tag 59: KONTRAKANKU ID (Merchant name)
     * - Tag 60: JAKARTA (Merchant city)
     * - Tag 61: 12345 (Postal code)
     * - Tag 62: Additional data with nested sub-TLVs (0703A01)
     * - Tag 63: Valid CRC-16 checksum
     */
    protected string $validStaticPayload;

    protected string $expectedTag26Value;

    protected string $expectedTag51Value;

    protected string $expectedTag62Value;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new QrisParser;
        $this->crc16 = new Crc16Ccitt;
        $this->generator = new QrisDynamicGenerator($this->parser, $this->crc16);

        // Sub-tags with mathematically verified lengths
        $this->expectedTag26Value = '0014ID.LINKAJA.WWW'.'0118936009110020096200'.'0215000000000000000'.'0303UMI';
        $tag26 = '26'.sprintf('%02d', strlen($this->expectedTag26Value)).$this->expectedTag26Value;

        $this->expectedTag51Value = '0015ID.OR.GPNQR.WWW'.'0215000000000000000'.'0303UMI';
        $tag51 = '51'.sprintf('%02d', strlen($this->expectedTag51Value)).$this->expectedTag51Value;

        $this->expectedTag62Value = '0703A01';
        $tag62 = '62'.sprintf('%02d', strlen($this->expectedTag62Value)).$this->expectedTag62Value;

        $payloadWithoutCrc = '000201'
            .'010211'
            .$tag26
            .$tag51
            .'52040000'
            .'5303360'
            .'5802ID'
            .'5914KONTRAKANKU ID'
            .'6007JAKARTA'
            .'610512345'
            .$tag62
            .'6304';

        $crc = $this->crc16->calculate($payloadWithoutCrc);
        $this->validStaticPayload = $payloadWithoutCrc.$crc;
    }

    // ==========================================
    // 1. CRC-16 / CCITT-FALSE TESTS
    // ==========================================

    public function test_crc16_calculates_standard_ccitt_false_test_vector(): void
    {
        // Standard CCITT-FALSE test vector: "123456789" -> 0x29B1
        $checksum = $this->crc16->calculate('123456789');

        $this->assertSame('29B1', $checksum);
    }

    public function test_crc16_static_compute_matches_instance_calculate(): void
    {
        $input = '00020101021153033606304';
        $instanceResult = $this->crc16->calculate($input);
        $staticResult = Crc16Ccitt::compute($input);

        $this->assertSame($instanceResult, $staticResult);
        $this->assertSame(4, strlen($instanceResult));
    }

    public function test_crc16_verify_returns_true_for_valid_payload(): void
    {
        $this->assertTrue($this->crc16->verify($this->validStaticPayload));
        $this->assertTrue(Crc16Ccitt::verifyChecksum($this->validStaticPayload));
    }

    public function test_crc16_verify_returns_false_for_corrupted_payload(): void
    {
        // Tamper with the last character of the checksum
        $corrupted = substr($this->validStaticPayload, 0, -1).'0';

        $this->assertFalse($this->crc16->verify($corrupted));
    }

    public function test_crc16_verify_returns_false_for_invalid_checksum_header(): void
    {
        $this->assertFalse($this->crc16->verify('short'));
        $this->assertFalse($this->crc16->verify('0002015802ID12345678'));
    }

    // ==========================================
    // 2. VALID TLV PARSING & NESTED SUB-TLVS
    // ==========================================

    public function test_qris_parser_parses_top_level_tags_successfully(): void
    {
        $parsed = $this->parser->parse($this->validStaticPayload);

        $this->assertIsArray($parsed);
        $this->assertArrayHasKey('00', $parsed);
        $this->assertSame('01', $parsed['00']['value']);
        $this->assertSame(2, $parsed['00']['length']);

        $this->assertArrayHasKey('01', $parsed);
        $this->assertSame('11', $parsed['01']['value']);
        $this->assertSame(2, $parsed['01']['length']);

        $this->assertArrayHasKey('52', $parsed);
        $this->assertSame('0000', $parsed['52']['value']);

        $this->assertArrayHasKey('53', $parsed);
        $this->assertSame('360', $parsed['53']['value']);

        $this->assertArrayHasKey('58', $parsed);
        $this->assertSame('ID', $parsed['58']['value']);

        $this->assertArrayHasKey('59', $parsed);
        $this->assertSame('KONTRAKANKU ID', $parsed['59']['value']);

        $this->assertArrayHasKey('60', $parsed);
        $this->assertSame('JAKARTA', $parsed['60']['value']);

        $this->assertArrayHasKey('61', $parsed);
        $this->assertSame('12345', $parsed['61']['value']);

        $this->assertArrayHasKey('63', $parsed);
        $this->assertSame(4, $parsed['63']['length']);
    }

    public function test_qris_parser_does_not_corrupt_nested_sub_tlvs_in_tags_26_to_51_and_62(): void
    {
        $parsed = $this->parser->parse($this->validStaticPayload);

        // Tag 26 (Merchant Account Information) must be parsed as a whole without treating inner 00, 01, 02, 03 as top-level tags
        $this->assertSame($this->expectedTag26Value, $parsed['26']['value']);
        $this->assertSame(strlen($this->expectedTag26Value), $parsed['26']['length']);

        // Tag 51 (Additional Merchant Account Information)
        $this->assertSame($this->expectedTag51Value, $parsed['51']['value']);
        $this->assertSame(strlen($this->expectedTag51Value), $parsed['51']['length']);

        // Tag 62 (Additional Data Field Template)
        $this->assertSame($this->expectedTag62Value, $parsed['62']['value']);
        $this->assertSame(strlen($this->expectedTag62Value), $parsed['62']['length']);
    }

    public function test_qris_parser_parse_sub_tlvs_parses_inner_structure(): void
    {
        $subParsed = $this->parser->parseSubTlvs($this->expectedTag26Value);

        $this->assertArrayHasKey('00', $subParsed);
        $this->assertSame('ID.LINKAJA.WWW', $subParsed['00']['value']);

        $this->assertArrayHasKey('01', $subParsed);
        $this->assertSame('936009110020096200', $subParsed['01']['value']);

        $this->assertArrayHasKey('02', $subParsed);
        $this->assertSame('000000000000000', $subParsed['02']['value']);

        $this->assertArrayHasKey('03', $subParsed);
        $this->assertSame('UMI', $subParsed['03']['value']);
    }

    public function test_get_tag_and_has_tag_methods(): void
    {
        $this->assertTrue($this->parser->hasTag($this->validStaticPayload, '59'));
        $this->assertSame('KONTRAKANKU ID', $this->parser->getTag($this->validStaticPayload, '59'));

        $this->assertFalse($this->parser->hasTag($this->validStaticPayload, '54'));
        $this->assertNull($this->parser->getTag($this->validStaticPayload, '54'));
    }

    // ==========================================
    // 3. TAG 54 INJECTION & TAG 01 MUTATION
    // ==========================================

    public function test_dynamic_generator_mutates_tag_01_and_injects_tag_54(): void
    {
        $nominal = 75000;
        $dynamicPayload = $this->generator->generateDynamicPayload($this->validStaticPayload, $nominal);

        $parsed = $this->parser->parse($dynamicPayload);

        // Tag 01 must be mutated from '11' (static) to '12' (dynamic)
        $this->assertSame('12', $parsed['01']['value']);

        // Tag 54 must be injected with the nominal amount
        $this->assertArrayHasKey('54', $parsed);
        $this->assertSame('75000', $parsed['54']['value']);
        $this->assertSame(5, $parsed['54']['length']);

        // Existing merchant information must remain identical
        $this->assertSame($this->expectedTag26Value, $parsed['26']['value']);
        $this->assertSame('KONTRAKANKU ID', $parsed['59']['value']);
        $this->assertSame('JAKARTA', $parsed['60']['value']);
        $this->assertSame($this->expectedTag62Value, $parsed['62']['value']);
    }

    public function test_dynamic_generator_updates_existing_tag_54(): void
    {
        // Generate dynamic payload with 50,000
        $firstDynamic = $this->generator->generateDynamicPayload($this->validStaticPayload, 50000);
        $this->assertSame('50000', $this->parser->getTag($firstDynamic, '54'));

        // Update existing dynamic payload with 1,250,000
        $secondDynamic = $this->generator->generateDynamicPayload($firstDynamic, 1250000);
        $parsed = $this->parser->parse($secondDynamic);

        $this->assertSame('1250000', $parsed['54']['value']);
        $this->assertSame(7, $parsed['54']['length']);
        $this->assertSame('12', $parsed['01']['value']);
    }

    public function test_dynamic_generator_injects_tag_01_if_missing(): void
    {
        // Strip Tag 01 from valid payload
        $tags = $this->parser->parse($this->validStaticPayload);
        unset($tags['01'], $tags['63']);

        $assembled = '';
        foreach ($tags as $item) {
            $assembled .= sprintf('%s%02d%s', $item['tag'], $item['length'], $item['value']);
        }
        $payloadWithout01 = $assembled.'6304'.$this->crc16->calculate($assembled.'6304');

        $this->assertFalse($this->parser->hasTag($payloadWithout01, '01'));

        $dynamicPayload = $this->generator->generateDynamicPayload($payloadWithout01, 25000);

        $this->assertTrue($this->parser->hasTag($dynamicPayload, '01'));
        $this->assertSame('12', $this->parser->getTag($dynamicPayload, '01'));
        $this->assertSame('25000', $this->parser->getTag($dynamicPayload, '54'));
    }

    public function test_inject_amount_alias_works_identically(): void
    {
        $dynamic1 = $this->generator->generateDynamicPayload($this->validStaticPayload, 99000);
        $dynamic2 = $this->generator->injectAmount($this->validStaticPayload, 99000);

        $this->assertSame($dynamic1, $dynamic2);
    }

    // ==========================================
    // 4. VALID CHECKSUM ON DYNAMIC PAYLOAD
    // ==========================================

    public function test_generated_dynamic_payload_has_valid_recalculated_crc16_checksum(): void
    {
        $dynamicPayload = $this->generator->generateDynamicPayload($this->validStaticPayload, 88800);

        // Verify checksum using Crc16Ccitt::verify
        $this->assertTrue($this->crc16->verify($dynamicPayload));

        // Verify Tag 63 content matches calculated checksum directly
        $crcTagPos = strrpos($dynamicPayload, '6304');
        $this->assertNotFalse($crcTagPos);

        $payloadUpToCrc = substr($dynamicPayload, 0, $crcTagPos + 4);
        $extractedCrc = substr($dynamicPayload, $crcTagPos + 4, 4);

        $calculatedCrc = $this->crc16->calculate($payloadUpToCrc);
        $this->assertSame($calculatedCrc, $extractedCrc);
    }

    // ==========================================
    // 5. SVG QR CODE RENDERING
    // ==========================================

    public function test_render_svg_produces_valid_svg_xml(): void
    {
        $dynamicPayload = $this->generator->generateDynamicPayload($this->validStaticPayload, 100000);
        $svg = $this->generator->renderSvg($dynamicPayload);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        $this->assertGreaterThan(500, strlen($svg));
    }

    public function test_render_svg_accepts_custom_size(): void
    {
        $dynamicPayload = $this->generator->generateDynamicPayload($this->validStaticPayload, 50000);
        $svg = $this->generator->renderSvg($dynamicPayload, 450);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('width="450"', $svg);
        $this->assertStringContainsString('height="450"', $svg);
    }

    public function test_generate_dynamic_payload_and_svg_convenience_method(): void
    {
        $result = $this->generator->generateDynamicPayloadAndSvg($this->validStaticPayload, 35000, 250);

        $this->assertArrayHasKey('payload', $result);
        $this->assertArrayHasKey('svg', $result);
        $this->assertTrue($this->crc16->verify($result['payload']));
        $this->assertStringContainsString('<svg', $result['svg']);
        $this->assertStringContainsString('width="250"', $result['svg']);
    }

    // ==========================================
    // 6. ERROR HANDLING ON MALFORMED STRINGS
    // ==========================================

    public function test_parser_throws_exception_on_empty_payload(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('QRIS payload cannot be empty.');

        $this->parser->parse('   ');
    }

    public function test_parser_throws_exception_on_truncated_header(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Truncated TLV header');

        // Only 3 characters instead of minimum 4 (2 tag + 2 len)
        $this->parser->parse('001');
    }

    public function test_parser_throws_exception_on_non_numeric_tag(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid non-numeric tag "XX"');

        $this->parser->parse('XX0201');
    }

    public function test_parser_throws_exception_on_non_numeric_length(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid non-numeric length "AB"');

        $this->parser->parse('00AB01');
    }

    public function test_parser_throws_exception_on_truncated_value(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Truncated value for tag "00"');

        // Length specifies 10 characters, but only 3 provided
        $this->parser->parse('0010abc');
    }

    public function test_parser_throws_exception_on_tag_63_with_invalid_length(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag 63 (CRC) must have length 4, got 2.');

        $this->parser->parse('0002016302AB');
    }

    public function test_parser_throws_exception_on_unexpected_trailing_data_after_tag_63(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unexpected trailing data after Tag 63');

        $this->parser->parse($this->validStaticPayload.'EXTRA');
    }

    public function test_generator_throws_exception_on_zero_or_negative_nominal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Nominal amount must be greater than 0');

        $this->generator->generateDynamicPayload($this->validStaticPayload, 0);
    }

    public function test_generator_throws_exception_on_negative_nominal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Nominal amount must be greater than 0');

        $this->generator->generateDynamicPayload($this->validStaticPayload, -50000);
    }

    public function test_generator_throws_exception_if_tag_00_is_missing(): void
    {
        // Payload without Tag 00
        $payloadWithout00 = '0102115303360630429B1';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag 00 (Payload Format Indicator) is missing.');

        $this->generator->generateDynamicPayload($payloadWithout00, 10000);
    }

    public function test_render_svg_throws_exception_on_empty_payload(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Payload to render as QR code cannot be empty.');

        $this->generator->renderSvg('');
    }

    public function test_render_svg_throws_exception_on_invalid_size(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('QR code size must be at least 50 pixels');

        $this->generator->renderSvg('000201', 30);
    }
}
