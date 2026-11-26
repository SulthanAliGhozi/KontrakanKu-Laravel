<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Qris\Crc16Ccitt;
use App\Services\Qris\QrisDynamicGenerator;
use App\Services\Qris\QrisParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ChallengerM3Test extends TestCase
{
    protected QrisParser $parser;

    protected Crc16Ccitt $crc16;

    protected QrisDynamicGenerator $generator;

    protected string $validStaticPayload;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new QrisParser;
        $this->crc16 = new Crc16Ccitt;
        $this->generator = new QrisDynamicGenerator($this->parser, $this->crc16);

        // Standard valid base payload
        $sub26 = '0014ID.LINKAJA.WWW011893600911002009620002150000000000000000303UMI';
        $tag26 = '26'.sprintf('%02d', strlen($sub26)).$sub26;

        $payloadWithoutCrc = '000201010211'
            .$tag26
            .'52040000'
            .'5303360'
            .'5802ID'
            .'5914KONTRAKANKU ID'
            .'6007JAKARTA'
            .'610512345'
            .'6304';

        $crc = $this->crc16->calculate($payloadWithoutCrc);
        $this->validStaticPayload = $payloadWithoutCrc.$crc;
    }

    /**
     * Fuzzing: malformed TLV headers must be cleanly rejected with InvalidArgumentException.
     */
    public function test_qris_fuzz_malformed_tlv_headers(): void
    {
        $malformedInputs = [
            '',                      // empty
            '   ',                   // whitespace
            '0',                     // 1 char
            '00',                    // 2 chars
            '000',                   // 3 chars
            'XX0201',                // non-numeric tag
            '--0201',                // symbol tag
            '  0201',                // space tag
            '00XX01',                // non-numeric length
            '00--01',                // symbol length
            '00 201',                // space in length
        ];

        foreach ($malformedInputs as $input) {
            try {
                $this->parser->parse($input);
                $this->fail("Expected InvalidArgumentException for input: '{$input}'");
            } catch (InvalidArgumentException $e) {
                $this->assertTrue(true);
            }
        }
    }

    /**
     * Fuzzing: declared length mismatches.
     */
    public function test_qris_fuzz_length_mismatches(): void
    {
        $mismatches = [
            '001012345',             // length 10, only 5 chars
            '0099short',             // length 99, 5 chars
            '0002010150onlyfive',    // tag 01 claims 50 chars, truncated
            '0002015310360',         // tag 53 claims 10 chars, only 3
        ];

        foreach ($mismatches as $input) {
            try {
                $this->parser->parse($input);
                $this->fail("Expected InvalidArgumentException for mismatched length input: '{$input}'");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Truncated', $e->getMessage());
            }
        }
    }

    /**
     * Fuzzing: terminal Tag 63 corruptions.
     */
    public function test_qris_fuzz_terminal_tag_63_corruptions(): void
    {
        $tag63Corruptions = [
            // Tag 63 length != 4
            '0002016300' => 'must have length 4',
            '0002016301A' => 'must have length 4',
            '0002016302AB' => 'must have length 4',
            '0002016303ABC' => 'must have length 4',
            '0002016305ABCDE' => 'must have length 4',
            // Tag 63 with trailing non-whitespace data
            $this->validStaticPayload.'EXTRA' => 'Unexpected trailing data',
            $this->validStaticPayload.'000201' => 'Unexpected trailing data',
            $this->validStaticPayload.'!' => 'Unexpected trailing data',
        ];

        foreach ($tag63Corruptions as $payload => $expectedFragment) {
            try {
                $this->parser->parse($payload);
                $this->fail("Expected exception for payload: {$payload}");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString($expectedFragment, $e->getMessage());
            }
        }
    }

    /**
     * Boundary amounts: zero, negative, nominal 1, nominal 999,999,999,999, and large integers.
     */
    public function test_qris_boundary_nominal_amounts(): void
    {
        // 1. Zero amount must be rejected
        $this->expectException(InvalidArgumentException::class);
        $this->generator->generateDynamicPayload($this->validStaticPayload, 0);
    }

    public function test_qris_negative_nominal_amount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->generator->generateDynamicPayload($this->validStaticPayload, -1);
    }

    public function test_qris_boundary_nominal_1(): void
    {
        $dynamic = $this->generator->generateDynamicPayload($this->validStaticPayload, 1);
        $this->assertSame('1', $this->parser->getTag($dynamic, '54'));
        $this->assertSame('12', $this->parser->getTag($dynamic, '01'));
        $this->assertTrue($this->crc16->verify($dynamic));
    }

    public function test_qris_extremely_large_nominal_999999999999(): void
    {
        $largeNominal = 999999999999;
        $dynamic = $this->generator->generateDynamicPayload($this->validStaticPayload, $largeNominal);

        $this->assertSame('999999999999', $this->parser->getTag($dynamic, '54'));
        $this->assertSame(12, strlen($this->parser->getTag($dynamic, '54')));
        $this->assertSame('12', $this->parser->getTag($dynamic, '01'));
        $this->assertTrue($this->crc16->verify($dynamic));
    }

    public function test_qris_php_int_max_nominal(): void
    {
        $maxNominal = PHP_INT_MAX; // 9223372036854775807
        $dynamic = $this->generator->generateDynamicPayload($this->validStaticPayload, $maxNominal);

        $this->assertSame((string) $maxNominal, $this->parser->getTag($dynamic, '54'));
        $this->assertTrue($this->crc16->verify($dynamic));
    }

    /**
     * Idempotency & Chained Re-generation:
     * Passing a generated dynamic payload back into the generator should cleanly update
     * Tag 54 without duplicating Tag 54 or corrupting tag structure.
     */
    public function test_qris_idempotency_and_chained_generation(): void
    {
        // Pass 1: generate with 50,000
        $dyn1 = $this->generator->generateDynamicPayload($this->validStaticPayload, 50000);
        $this->assertSame('50000', $this->parser->getTag($dyn1, '54'));
        $this->assertSame('12', $this->parser->getTag($dyn1, '01'));
        $this->assertTrue($this->crc16->verify($dyn1));

        // Pass 2: re-inject identical nominal 50,000 -> must produce identical output (strict idempotency)
        $dyn2 = $this->generator->generateDynamicPayload($dyn1, 50000);
        $this->assertSame($dyn1, $dyn2, 'Re-injecting same nominal must yield identical payload.');
        $this->assertTrue($this->crc16->verify($dyn2));

        // Pass 3: update existing dynamic payload with 75,000
        $dyn3 = $this->generator->generateDynamicPayload($dyn1, 75000);
        $this->assertSame('75000', $this->parser->getTag($dyn3, '54'));
        $this->assertSame('12', $this->parser->getTag($dyn3, '01'));
        $this->assertTrue($this->crc16->verify($dyn3));

        // Verify Tag 54 appears exactly once in the raw string
        $this->assertSame(1, substr_count($dyn3, '540575000'));
        $this->assertSame(0, substr_count($dyn3, '540550000'));

        // Pass 4: update existing dynamic payload with 1,000,000
        $dyn4 = $this->generator->generateDynamicPayload($dyn3, 1000000);
        $this->assertSame('1000000', $this->parser->getTag($dyn4, '54'));
        $this->assertSame(1, substr_count($dyn4, '54071000000'));
        $this->assertTrue($this->crc16->verify($dyn4));

        // Verify total tag count remains constant across transformations
        $tagsInitial = count($this->parser->parse($dyn1));
        $tagsChained = count($this->parser->parse($dyn4));
        $this->assertSame($tagsInitial, $tagsChained);
    }

    /**
     * Cross-validation of CRC-16/CCITT-FALSE against official EMVCo test vectors and oracle.
     */
    public function test_crc16_against_official_vectors_and_oracle(): void
    {
        $oracleVectors = [
            // Standard EMVCo / CCITT-FALSE vector
            '123456789' => '29B1',
            // ASCII single character
            'A' => 'B915',
            // Word
            'EMVCo' => '5D91',
            // Real QRIS prefix ending with 6304
            '00020101021153033605802ID5904TEST6007JAKARTA6304' => '9644',
            '00020101021253033605405500005802ID5904TEST6007JAKARTA6304' => 'B06C',
        ];

        foreach ($oracleVectors as $payload => $expectedCrc) {
            $computed = $this->crc16->calculate((string) $payload);
            $this->assertSame($expectedCrc, $computed, "CRC mismatch for payload: {$payload}");
        }

        // Test that single-bit corruption invalidates verify()
        $validPayload = '00020101021153033605802ID5904TEST6007JAKARTA63049644';
        $this->assertTrue($this->crc16->verify($validPayload));

        // Corrupt first byte of CRC
        $corrupt1 = '00020101021153033605802ID5904TEST6007JAKARTA63048644';
        $this->assertFalse($this->crc16->verify($corrupt1));

        // Corrupt data byte before CRC
        $corrupt2 = '00020101021153033605802ID5904TEST6007JAKARTB63049644';
        $this->assertFalse($this->crc16->verify($corrupt2));
    }

    /**
     * Randomized adversarial fuzzing harness: 100 pseudo-random mutations of a valid QRIS payload.
     * Guarantees that random mutations either throw an InvalidArgumentException or parse safely without fatal errors.
     */
    public function test_random_adversarial_fuzz_harness(): void
    {
        mt_srand(42); // Deterministic seed for reproducible tests
        $base = $this->validStaticPayload;
        $baseLen = strlen($base);

        for ($i = 0; $i < 100; $i++) {
            $mutationType = $i % 5;
            $fuzzed = $base;

            switch ($mutationType) {
                case 0: // Truncate at random position
                    $cutoff = mt_rand(1, $baseLen - 1);
                    $fuzzed = substr($base, 0, $cutoff);
                    break;

                case 1: // Bit flip at random position
                    $pos = mt_rand(0, $baseLen - 1);
                    $fuzzed[$pos] = chr(ord($fuzzed[$pos]) ^ 0x20);
                    break;

                case 2: // Insert random ASCII character at random position
                    $pos = mt_rand(0, $baseLen);
                    $randomChar = chr(mt_rand(33, 126));
                    $fuzzed = substr($base, 0, $pos).$randomChar.substr($base, $pos);
                    break;

                case 3: // Overwrite length bytes with random values
                    $pos = mt_rand(0, $baseLen - 4);
                    $fuzzed = substr($base, 0, $pos).sprintf('%02d', mt_rand(80, 99)).substr($base, $pos + 2);
                    break;

                case 4: // Random suffix
                    $fuzzed = $base.'FUZZ'.$i;
                    break;
            }

            try {
                $result = $this->parser->parse($fuzzed);
                $this->assertIsArray($result);
            } catch (InvalidArgumentException $e) {
                // Successfully caught and handled
                $this->assertTrue(true);
            }
        }
    }
}
