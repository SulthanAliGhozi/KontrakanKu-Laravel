<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Maps\MapLocationService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MapLocationServiceTest extends TestCase
{
    public function test_get_house_location_returns_correct_default_coordinates(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Lengkong, Bojongsoang, Kabupaten Bandung, Jawa Barat, 40287, Indonesia',
                'address' => [
                    'village' => 'Lengkong',
                    'town' => 'Bojongsoang',
                    'state' => 'Jawa Barat',
                    'postcode' => '40287',
                ],
            ], 200),
        ]);

        $service = new MapLocationService();
        $location = $service->getHouseLocationDetails();

        $this->assertTrue($location['success']);
        $this->assertEquals(MapLocationService::DEFAULT_LAT, $location['latitude']);
        $this->assertEquals(MapLocationService::DEFAULT_LON, $location['longitude']);
        $this->assertEquals('Kantor LOGIKAin (Rumah Kontrakan)', $location['place_name']);
        $this->assertEquals('https://maps.app.goo.gl/MfBitGanQ28e1Mhv6', $location['google_maps_url']);
        $this->assertStringContainsString('Bojongsoang', $location['display_address']);
    }

    public function test_reverse_geocode_handles_api_failure_gracefully(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response('Server Error', 500),
        ]);

        $service = new MapLocationService();
        $location = $service->getHouseLocationDetails();

        $this->assertTrue($location['success']);
        $this->assertNotEmpty($location['display_address']);
        $this->assertEquals(MapLocationService::GOOGLE_MAPS_URL, $location['google_maps_url']);
    }
}
