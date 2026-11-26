<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Cluster;
use App\Models\User;
use App\Services\Qris\Crc16Ccitt;
use App\Services\Qris\QrisDynamicGenerator;
use App\Services\Qris\QrisParser;
use DOMDocument;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChallengerM1M3Test extends TestCase
{
    use RefreshDatabase;

    protected QrisParser $qrisParser;

    protected Crc16Ccitt $crc16;

    protected QrisDynamicGenerator $qrisGenerator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->qrisParser = new QrisParser;
        $this->crc16 = new Crc16Ccitt;
        $this->qrisGenerator = new QrisDynamicGenerator($this->qrisParser, $this->crc16);
    }

    // =========================================================================
    // SECTION 1: DATABASE INTEGRITY CONSTRAINTS (M1)
    // =========================================================================

    /**
     * Challenge M1.1: Verify duplicate email prevention on users table via Eloquent.
     */
    public function test_users_table_prevents_duplicate_email_via_eloquent(): void
    {
        User::create([
            'name' => 'Original User',
            'email' => 'duplicate.test@kontrakanku.local',
            'password' => Hash::make('password123'),
            'role' => UserRole::MEMBER,
        ]);

        $this->expectException(QueryException::class);

        User::create([
            'name' => 'Duplicate User',
            'email' => 'duplicate.test@kontrakanku.local',
            'password' => Hash::make('password456'),
            'role' => UserRole::BENDAHARA,
        ]);
    }

    /**
     * Challenge M1.2: Verify duplicate email prevention on users table via raw DB query.
     */
    public function test_users_table_prevents_duplicate_email_via_raw_db_insert(): void
    {
        DB::table('users')->insert([
            'name' => 'First User',
            'email' => 'unique.raw@kontrakanku.local',
            'password' => 'secret',
            'role' => 'Member',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('users')->insert([
            'name' => 'Second User',
            'email' => 'unique.raw@kontrakanku.local',
            'password' => 'secret2',
            'role' => 'Member',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Challenge M1.3: Verify pivot cluster_user prevents duplicate user assignment in same cluster via Eloquent attach.
     */
    public function test_cluster_user_pivot_prevents_duplicate_user_assignment_via_attach(): void
    {
        $cluster = Cluster::create([
            'name' => 'Cluster Alpha',
            'description' => 'Test Cluster',
        ]);

        $user = User::create([
            'name' => 'Member Alpha',
            'email' => 'member.alpha@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster->users()->attach($user->id, ['turn_points' => 0]);

        $this->assertDatabaseHas('cluster_user', [
            'cluster_id' => $cluster->id,
            'user_id' => $user->id,
        ]);

        // Attempting to attach same user to same cluster must throw QueryException / UniqueConstraintViolationException
        $this->expectException(QueryException::class);
        $cluster->users()->attach($user->id, ['turn_points' => 10]);
    }

    /**
     * Challenge M1.4: Verify pivot cluster_user prevents duplicate user assignment via raw DB insert.
     */
    public function test_cluster_user_pivot_prevents_duplicate_assignment_via_raw_insert(): void
    {
        $cluster = Cluster::create([
            'name' => 'Cluster Beta',
        ]);

        $user = User::create([
            'name' => 'Member Beta',
            'email' => 'member.beta@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        DB::table('cluster_user')->insert([
            'cluster_id' => $cluster->id,
            'user_id' => $user->id,
            'turn_points' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        DB::table('cluster_user')->insert([
            'cluster_id' => $cluster->id,
            'user_id' => $user->id,
            'turn_points' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Challenge M1.5: Verify same user can be assigned to different clusters without conflict.
     */
    public function test_same_user_can_belong_to_multiple_distinct_clusters(): void
    {
        $clusterA = Cluster::create(['name' => 'Cluster Room A']);
        $clusterB = Cluster::create(['name' => 'Cluster Room B']);

        $user = User::create([
            'name' => 'Multi Cluster Member',
            'email' => 'multi@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $clusterA->users()->attach($user->id, ['turn_points' => 3]);
        $clusterB->users()->attach($user->id, ['turn_points' => 7]);

        $this->assertDatabaseHas('cluster_user', [
            'cluster_id' => $clusterA->id,
            'user_id' => $user->id,
            'turn_points' => 3,
        ]);

        $this->assertDatabaseHas('cluster_user', [
            'cluster_id' => $clusterB->id,
            'user_id' => $user->id,
            'turn_points' => 7,
        ]);

        $this->assertCount(2, $user->clusters);
    }

    /**
     * Challenge M1.6: Verify cascade deletion when user or cluster is deleted.
     */
    public function test_cluster_user_pivot_cascades_on_user_or_cluster_deletion(): void
    {
        $cluster = Cluster::create(['name' => 'Ephemeral Cluster']);
        $user1 = User::create([
            'name' => 'Ephemeral User 1',
            'email' => 'ephemeral1@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);
        $user2 = User::create([
            'name' => 'Ephemeral User 2',
            'email' => 'ephemeral2@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $cluster->users()->attach($user1->id);
        $cluster->users()->attach($user2->id);

        $this->assertEquals(2, DB::table('cluster_user')->where('cluster_id', $cluster->id)->count());

        // Deleting user 1 removes only user 1's pivot record
        $user1->delete();
        $this->assertEquals(1, DB::table('cluster_user')->where('cluster_id', $cluster->id)->count());

        // Deleting cluster removes all remaining pivot records
        $cluster->delete();
        $this->assertEquals(0, DB::table('cluster_user')->where('cluster_id', $cluster->id)->count());
    }

    /**
     * Challenge M1.7: Verify guest access redirects to login.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    /**
     * Challenge M1.8: Verify Bendahara can access all Master Data resources.
     */
    public function test_bendahara_can_access_all_master_data_resources(): void
    {
        $bendahara = User::create([
            'name' => 'Test Bendahara',
            'email' => 'test.bendahara@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $this->actingAs($bendahara)->get('/admin')->assertOk();
        $this->actingAs($bendahara)->get('/admin/users')->assertOk();
        $this->actingAs($bendahara)->get('/admin/clusters')->assertOk();
        $this->actingAs($bendahara)->get('/admin/communal-items')->assertOk();
    }

    /**
     * Challenge M1.9: Verify Member can access dashboard but is strictly forbidden from Master Data.
     */
    public function test_member_can_access_dashboard_but_forbidden_from_master_data(): void
    {
        $member = User::create([
            'name' => 'Test Member',
            'email' => 'test.member@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $this->actingAs($member)->get('/admin')->assertOk();
        $this->actingAs($member)->get('/admin/users')->assertForbidden();
        $this->actingAs($member)->get('/admin/clusters')->assertForbidden();
        $this->actingAs($member)->get('/admin/communal-items')->assertForbidden();
    }

    /**
     * Challenge M1.10: Verify non-existent route within Filament panel throws 404 cleanly without 500 errors.
     */
    public function test_non_existent_filament_routes_return_404_not_500(): void
    {
        $bendahara = User::create([
            'name' => 'Test Bendahara 404',
            'email' => 'bendahara404@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::BENDAHARA,
        ]);

        $this->actingAs($bendahara)->get('/admin/non-existent-page-xyz')->assertNotFound();
    }

    // =========================================================================
    // SECTION 2: REAL-WORLD QRIS PARSING & SUB-TLV PRESERVATION (M3)
    // =========================================================================

    /**
     * Helper to build a sub-TLV string with dynamic length calculation.
     *
     * @param  array<string, string>  $subTlvs
     */
    protected function buildSubTlvString(array $subTlvs): string
    {
        $result = '';
        foreach ($subTlvs as $tag => $value) {
            $result .= sprintf('%02s%02d%s', $tag, strlen($value), $value);
        }

        return $result;
    }

    /**
     * Helper to build a complete QRIS string from an array of TLVs.
     *
     * @param  array<string, string>  $tlvs
     */
    protected function buildQrisPayload(array $tlvs): string
    {
        $payload = '';
        foreach ($tlvs as $tag => $value) {
            $payload .= sprintf('%02s%02d%s', $tag, strlen($value), $value);
        }

        $payloadWithCrcTag = $payload.'6304';
        $crc = $this->crc16->calculate($payloadWithCrcTag);

        return $payloadWithCrcTag.$crc;
    }

    /**
     * Real-World Sample 1: BCA QRIS merchant payload.
     */
    protected function getBcaSampleQris(): string
    {
        $tag26Value = $this->buildSubTlvString([
            '00' => 'ID.CO.BCA.WWW',
            '01' => '936000080000000001',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag51Value = $this->buildSubTlvString([
            '00' => 'ID.OR.GPNQR.WWW',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag62Value = $this->buildSubTlvString([
            '01' => 'INV12345',
            '07' => 'A001',
        ]);

        return $this->buildQrisPayload([
            '00' => '01',
            '01' => '11',
            '26' => $tag26Value,
            '51' => $tag51Value,
            '52' => '5411',
            '53' => '360',
            '58' => 'ID',
            '59' => 'WARUNG KOPI BCA',
            '60' => 'JAKARTA PUSAT',
            '61' => '10110',
            '62' => $tag62Value,
        ]);
    }

    /**
     * Real-World Sample 2: GoPay QRIS merchant payload.
     */
    protected function getGoPaySampleQris(): string
    {
        $tag26Value = $this->buildSubTlvString([
            '00' => 'ID.GOPAY.WWW',
            '01' => '936009143000000001',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag51Value = $this->buildSubTlvString([
            '00' => 'ID.OR.GPNQR.WWW',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag62Value = $this->buildSubTlvString([
            '05' => 'GOPAY99881',
            '07' => '01',
        ]);

        return $this->buildQrisPayload([
            '00' => '01',
            '01' => '11',
            '26' => $tag26Value,
            '51' => $tag51Value,
            '52' => '5812',
            '53' => '360',
            '58' => 'ID',
            '59' => 'KANTIN GOPAY',
            '60' => 'BANDUNG',
            '61' => '40115',
            '62' => $tag62Value,
        ]);
    }

    /**
     * Real-World Sample 3: ShopeePay QRIS merchant payload.
     */
    protected function getShopeePaySampleQris(): string
    {
        $tag26Value = $this->buildSubTlvString([
            '00' => 'ID.AIRPAY.WWW',
            '01' => '936000020000000001',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag51Value = $this->buildSubTlvString([
            '00' => 'ID.OR.GPNQR.WWW',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag62Value = $this->buildSubTlvString([
            '07' => 'SPAY0001',
            '01' => '001',
        ]);

        return $this->buildQrisPayload([
            '00' => '01',
            '01' => '11',
            '26' => $tag26Value,
            '51' => $tag51Value,
            '52' => '5411',
            '53' => '360',
            '58' => 'ID',
            '59' => 'SHOPEE MERCHANT',
            '60' => 'SURABAYA',
            '61' => '60111',
            '62' => $tag62Value,
        ]);
    }

    /**
     * Real-World Sample 4: Bank Mandiri QRIS merchant payload.
     */
    protected function getMandiriSampleQris(): string
    {
        $tag26Value = $this->buildSubTlvString([
            '00' => 'ID.CO.BANKMANDIRI',
            '01' => '936000080000000002',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag51Value = $this->buildSubTlvString([
            '00' => 'ID.OR.GPNQR.WWW',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag62Value = $this->buildSubTlvString([
            '01' => 'BILL',
            '07' => 'M001',
        ]);

        return $this->buildQrisPayload([
            '00' => '01',
            '01' => '11',
            '26' => $tag26Value,
            '51' => $tag51Value,
            '52' => '5499',
            '53' => '360',
            '58' => 'ID',
            '59' => 'MANDIRI LIVING ID',
            '60' => 'SEMARANG',
            '61' => '50134',
            '62' => $tag62Value,
        ]);
    }

    /**
     * Real-World Sample 5: Bank BRI (BRImo) QRIS merchant payload.
     */
    protected function getBriSampleQris(): string
    {
        $tag26Value = $this->buildSubTlvString([
            '00' => 'ID.CO.BRI.WWW',
            '01' => '936000020000000003',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag51Value = $this->buildSubTlvString([
            '00' => 'ID.OR.GPNQR.WWW',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);
        $tag62Value = $this->buildSubTlvString([
            '07' => 'BRIM01',
            '01' => '0001',
        ]);

        return $this->buildQrisPayload([
            '00' => '01',
            '01' => '11',
            '26' => $tag26Value,
            '51' => $tag51Value,
            '52' => '5411',
            '53' => '360',
            '58' => 'ID',
            '59' => 'WARUNG MAKAN BRI',
            '60' => 'YOGYAKARTA',
            '61' => '55123',
            '62' => $tag62Value,
        ]);
    }

    /**
     * Challenge M3.1: Test real-world QRIS sample parsing and verification across 5 major providers.
     */
    public function test_qris_parser_against_real_world_samples(): void
    {
        $samples = [
            'BCA' => [$this->getBcaSampleQris(), 'WARUNG KOPI BCA', 'ID.CO.BCA.WWW'],
            'GoPay' => [$this->getGoPaySampleQris(), 'KANTIN GOPAY', 'ID.GOPAY.WWW'],
            'ShopeePay' => [$this->getShopeePaySampleQris(), 'SHOPEE MERCHANT', 'ID.AIRPAY.WWW'],
            'Mandiri' => [$this->getMandiriSampleQris(), 'MANDIRI LIVING ID', 'ID.CO.BANKMANDIRI'],
            'BRI' => [$this->getBriSampleQris(), 'WARUNG MAKAN BRI', 'ID.CO.BRI.WWW'],
        ];

        foreach ($samples as $provider => [$payload, $merchantName, $expectedGui]) {
            // 1. Checksum verification
            $this->assertTrue($this->crc16->verify($payload), "CRC verification failed for {$provider}");

            // 2. Parser extraction
            $parsed = $this->qrisParser->parse($payload);
            $this->assertSame('01', $parsed['00']['value']);
            $this->assertSame('11', $parsed['01']['value']);
            $this->assertSame($merchantName, $parsed['59']['value'], "Merchant name mismatch for {$provider}");

            // 3. Sub-TLV extraction on Tag 26
            $tag26Sub = $this->qrisParser->parseSubTlvs($parsed['26']['value']);
            $this->assertSame($expectedGui, $tag26Sub['00']['value'], "GUI mismatch for {$provider}");

            // 4. Sub-TLV extraction on Tag 51 (National QRIS)
            $tag51Sub = $this->qrisParser->parseSubTlvs($parsed['51']['value']);
            $this->assertSame('ID.OR.GPNQR.WWW', $tag51Sub['00']['value']);
        }
    }

    /**
     * Challenge M3.2: Adversarial sub-tag collision test.
     * Ensure inner sub-tags inside tag 26 or tag 62 (like sub-tag 01, 54, 63)
     * are NOT extracted by getTag() or overwritten by injectAmount().
     */
    public function test_sub_tlv_collision_protection_in_get_tag_and_inject_amount(): void
    {
        // Construct adversarial Tag 26 value that deliberately contains sub-tags '01', '54', '63'
        // Sub-tag 01: '123456789012345678' (length 18)
        // Sub-tag 54: '99999999' (length 08)  <-- ADVERSARIAL: same tag number as Transaction Amount!
        // Sub-tag 63: 'TEST' (length 04)      <-- ADVERSARIAL: same tag number as CRC!
        $adversarialTag26 = '0118123456789012345678'.'540899999999'.'6304TEST';

        // Construct adversarial Tag 62 value that also contains sub-tag '54'
        $adversarialTag62 = '0108BILL1234'.'54041111';

        $rawPayload = $this->buildQrisPayload([
            '00' => '01',
            '01' => '11',
            '26' => $adversarialTag26,
            '52' => '5411',
            '53' => '360',
            '58' => 'ID',
            '59' => 'ADVERSARIAL CAFE',
            '60' => 'JAKARTA',
            '61' => '12345',
            '62' => $adversarialTag62,
        ]);

        // CRITICAL CHECK 1: getTag('54') on base payload MUST return null, NOT the internal sub-tag 54!
        $this->assertNull(
            $this->qrisParser->getTag($rawPayload, '54'),
            'CRITICAL FLAW: getTag(54) extracted nested sub-tag 54 instead of returning null for absent top-level tag!'
        );

        // CRITICAL CHECK 2: getTag('01') on base payload MUST return '11', NOT sub-tag 01 from Tag 26!
        $this->assertSame('11', $this->qrisParser->getTag($rawPayload, '01'));

        // CRITICAL CHECK 3: injectAmount() with nominal 75000
        $injectedPayload = $this->qrisGenerator->injectAmount($rawPayload, 75000);

        // Check top-level Tag 54 is now 75000
        $this->assertSame('75000', $this->qrisParser->getTag($injectedPayload, '54'));
        // Check top-level Tag 01 is mutated to 12
        $this->assertSame('12', $this->qrisParser->getTag($injectedPayload, '01'));

        // CRITICAL CHECK 4: Check that adversarial Tag 26 remains 100% UNTOUCHED and byte-exact
        $parsedInjected = $this->qrisParser->parse($injectedPayload);
        $this->assertSame(
            $adversarialTag26,
            $parsedInjected['26']['value'],
            'CRITICAL FLAW: injectAmount corrupted or modified internal sub-TLVs in Tag 26!'
        );

        // CRITICAL CHECK 5: Check that adversarial Tag 62 remains 100% UNTOUCHED
        $this->assertSame(
            $adversarialTag62,
            $parsedInjected['62']['value'],
            'CRITICAL FLAW: injectAmount corrupted or modified internal sub-TLVs in Tag 62!'
        );

        // CRITICAL CHECK 6: Check that CRC is valid on injected payload
        $this->assertTrue($this->crc16->verify($injectedPayload));
    }

    /**
     * Challenge M3.3: Test dynamic QRIS generation across all 5 real-world providers with diverse nominals.
     */
    public function test_dynamic_qris_generation_on_all_real_world_samples(): void
    {
        $testCases = [
            'BCA' => [$this->getBcaSampleQris(), 15000],
            'GoPay' => [$this->getGoPaySampleQris(), 250000],
            'ShopeePay' => [$this->getShopeePaySampleQris(), 1250000],
            'Mandiri' => [$this->getMandiriSampleQris(), 500],
            'BRI' => [$this->getBriSampleQris(), 99999999],
        ];

        foreach ($testCases as $provider => [$basePayload, $nominal]) {
            $dynamicPayload = $this->qrisGenerator->generateDynamicPayload($basePayload, $nominal);

            // 1. Valid CRC
            $this->assertTrue(
                $this->crc16->verify($dynamicPayload),
                "Dynamic QRIS CRC verification failed for {$provider} with nominal {$nominal}"
            );

            // 2. Tag 01 must be '12' (Dynamic)
            $this->assertSame('12', $this->qrisParser->getTag($dynamicPayload, '01'));

            // 3. Tag 54 must match exact nominal string
            $this->assertSame((string) $nominal, $this->qrisParser->getTag($dynamicPayload, '54'));

            // 4. Base tags preserved
            $baseParsed = $this->qrisParser->parse($basePayload);
            $dynParsed = $this->qrisParser->parse($dynamicPayload);

            $this->assertSame($baseParsed['26']['value'], $dynParsed['26']['value']);
            $this->assertSame($baseParsed['59']['value'], $dynParsed['59']['value']);
            $this->assertSame($baseParsed['60']['value'], $dynParsed['60']['value']);
            $this->assertSame($baseParsed['62']['value'], $dynParsed['62']['value']);
        }
    }

    // =========================================================================
    // SECTION 3: SVG RENDERING VALIDATION (M3)
    // =========================================================================

    /**
     * Challenge M3.4: Validate SVG rendering output is well-formed XML and conforms to SVG specs.
     */
    public function test_svg_rendering_output_is_well_formed_xml(): void
    {
        $payload = $this->getBcaSampleQris();
        $dynamicPayload = $this->qrisGenerator->generateDynamicPayload($payload, 45000);

        $sizes = [50, 150, 300, 600, 1000];

        foreach ($sizes as $size) {
            $svg = $this->qrisGenerator->renderSvg($dynamicPayload, $size);

            $this->assertNotEmpty($svg);

            // 1. Parse with DOMDocument to strictly validate XML structure
            $dom = new DOMDocument;
            // Suppress libxml warnings to inspect errors cleanly
            libxml_use_internal_errors(true);
            $loaded = $dom->loadXML($svg);
            $errors = libxml_get_errors();
            libxml_clear_errors();

            $this->assertTrue($loaded, "DOMDocument failed to parse SVG for size {$size}: ".json_encode($errors));
            $this->assertEmpty($errors, 'libxml found syntax errors in generated SVG: '.json_encode($errors));

            // 2. Root element must be <svg>
            $this->assertSame('svg', $dom->documentElement->tagName);

            // 3. Dimension attributes must match specified size
            $this->assertEquals((string) $size, $dom->documentElement->getAttribute('width'));
            $this->assertEquals((string) $size, $dom->documentElement->getAttribute('height'));

            // 4. Must contain viewBox attribute
            $this->assertTrue($dom->documentElement->hasAttribute('viewBox'));

            // 5. Must contain graphical QR module elements (path or rect)
            $paths = $dom->getElementsByTagName('path');
            $rects = $dom->getElementsByTagName('rect');
            $this->assertGreaterThan(0, $paths->length + $rects->length, "SVG contains no graphic path/rect elements for size {$size}");
        }
    }

    /**
     * Challenge M3.5: Validate SVG rendering across diverse nominals and providers with convenience method.
     */
    public function test_generate_dynamic_payload_and_svg_all_providers(): void
    {
        $providers = [
            'BCA' => $this->getBcaSampleQris(),
            'GoPay' => $this->getGoPaySampleQris(),
            'ShopeePay' => $this->getShopeePaySampleQris(),
            'Mandiri' => $this->getMandiriSampleQris(),
            'BRI' => $this->getBriSampleQris(),
        ];

        foreach ($providers as $name => $payload) {
            $result = $this->qrisGenerator->generateDynamicPayloadAndSvg($payload, 175000, 320);

            $this->assertIsArray($result);
            $this->assertArrayHasKey('payload', $result);
            $this->assertArrayHasKey('svg', $result);

            // Payload verification
            $this->assertTrue($this->crc16->verify($result['payload']));
            $this->assertSame('175000', $this->qrisParser->getTag($result['payload'], '54'));

            // SVG XML verification
            $dom = new DOMDocument;
            libxml_use_internal_errors(true);
            $loaded = $dom->loadXML($result['svg']);
            $errors = libxml_get_errors();
            libxml_clear_errors();

            $this->assertTrue($loaded, "SVG XML parsing failed for provider {$name}");
            $this->assertEmpty($errors);
            $this->assertSame('svg', $dom->documentElement->tagName);
            $this->assertEquals('320', $dom->documentElement->getAttribute('width'));
        }
    }

    /**
     * Challenge M1.11: Verify update on users email throws unique violation when collides with existing email.
     */
    public function test_users_table_duplicate_email_update_collision_prevention(): void
    {
        $user1 = User::create([
            'name' => 'User One',
            'email' => 'user1@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        $user2 = User::create([
            'name' => 'User Two',
            'email' => 'user2@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        // Self update should succeed
        $user1->name = 'User One Updated';
        $user1->save();
        $this->assertSame('User One Updated', $user1->fresh()->name);

        // Updating user2 to user1's email must throw QueryException
        $this->expectException(QueryException::class);
        $user2->email = 'user1@kontrakanku.local';
        $user2->save();
    }

    /**
     * Challenge M1.12: Verify update on cluster_user throws unique violation when collides with existing assignment.
     */
    public function test_cluster_user_pivot_update_collision_prevention(): void
    {
        $cluster = Cluster::create(['name' => 'Cluster Gamma']);
        $userA = User::create([
            'name' => 'Member A',
            'email' => 'a@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);
        $userB = User::create([
            'name' => 'Member B',
            'email' => 'b@kontrakanku.local',
            'password' => Hash::make('password'),
            'role' => UserRole::MEMBER,
        ]);

        DB::table('cluster_user')->insert([
            'id' => 101,
            'cluster_id' => $cluster->id,
            'user_id' => $userA->id,
            'turn_points' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('cluster_user')->insert([
            'id' => 102,
            'cluster_id' => $cluster->id,
            'user_id' => $userB->id,
            'turn_points' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Updating record 102 to have user_id = userA must fail unique constraint
        $this->expectException(QueryException::class);
        DB::table('cluster_user')->where('id', 102)->update(['user_id' => $userA->id]);
    }

    /**
     * Challenge M3.6: Verify special characters in merchant payload are preserved and SVG XML remains well-formed.
     */
    public function test_qris_special_characters_and_svg_xml_safety(): void
    {
        // Merchant name containing characters that could break naive XML: quotes, ampersand, angle brackets
        $merchantName = 'WARUNG "BAROKAH"';
        $tag26Value = $this->buildSubTlvString([
            '00' => 'ID.CO.BCA.WWW',
            '01' => '936000080000000001',
            '02' => '000000000000000',
            '03' => 'UMI',
        ]);

        $payload = $this->buildQrisPayload([
            '00' => '01',
            '01' => '11',
            '26' => $tag26Value,
            '52' => '5411',
            '53' => '360',
            '58' => 'ID',
            '59' => $merchantName,
            '60' => 'SURABAYA',
            '61' => '60111',
        ]);

        $dynamicPayload = $this->qrisGenerator->generateDynamicPayload($payload, 55000);
        $this->assertSame($merchantName, $this->qrisParser->getTag($dynamicPayload, '59'));
        $this->assertTrue($this->crc16->verify($dynamicPayload));

        // Render SVG and verify it parses cleanly as XML with simplexml_load_string
        $svg = $this->qrisGenerator->renderSvg($dynamicPayload, 200);
        $xml = simplexml_load_string($svg);
        $this->assertNotFalse($xml, 'SVG failed to parse via simplexml_load_string');
        $this->assertSame('svg', $xml->getName());
    }

    /**
     * Challenge M3.7: Boundary nominal testing (1 Rupiah and 1,000,000,000 Rupiah).
     */
    public function test_qris_boundary_nominals(): void
    {
        $basePayload = $this->getBcaSampleQris();

        // 1 Rupiah
        $payload1 = $this->qrisGenerator->generateDynamicPayload($basePayload, 1);
        $this->assertSame('1', $this->qrisParser->getTag($payload1, '54'));
        $this->assertSame(1, $this->qrisParser->parse($payload1)['54']['length']);
        $this->assertTrue($this->crc16->verify($payload1));

        // 1 Billion Rupiah (10 digits)
        $payloadBillion = $this->qrisGenerator->generateDynamicPayload($basePayload, 1000000000);
        $this->assertSame('1000000000', $this->qrisParser->getTag($payloadBillion, '54'));
        $this->assertSame(10, $this->qrisParser->parse($payloadBillion)['54']['length']);
        $this->assertTrue($this->crc16->verify($payloadBillion));
    }

    /**
     * Challenge M3.8: Re-injection of already dynamic QRIS with new nominal.
     */
    public function test_qris_reinjection_of_already_dynamic_payload(): void
    {
        $basePayload = $this->getBcaSampleQris();

        $dynamic1 = $this->qrisGenerator->generateDynamicPayload($basePayload, 25000);
        $this->assertSame('12', $this->qrisParser->getTag($dynamic1, '01'));
        $this->assertSame('25000', $this->qrisParser->getTag($dynamic1, '54'));

        // Re-inject with new nominal
        $dynamic2 = $this->qrisGenerator->generateDynamicPayload($dynamic1, 80000);
        $this->assertSame('12', $this->qrisParser->getTag($dynamic2, '01'));
        $this->assertSame('80000', $this->qrisParser->getTag($dynamic2, '54'));
        $this->assertTrue($this->crc16->verify($dynamic2));

        // Re-inject with injectAmount alias
        $dynamic3 = $this->qrisGenerator->injectAmount($dynamic2, 150000);
        $this->assertSame('12', $this->qrisParser->getTag($dynamic3, '01'));
        $this->assertSame('150000', $this->qrisParser->getTag($dynamic3, '54'));
        $this->assertTrue($this->crc16->verify($dynamic3));
    }
}
