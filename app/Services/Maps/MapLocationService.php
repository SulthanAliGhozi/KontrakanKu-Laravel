<?php

declare(strict_types=1);

namespace App\Services\Maps;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MapLocationService
 * Layanan integrasi API eksternal OpenStreetMap (Nominatim) dan Leaflet
 * untuk geocoding, reverse geocoding, dan visualisasi titik lokasi kontrakan bersama.
 */
class MapLocationService
{
    // Koordinat Kantor LOGIKAin (Lokasi Rumah Kontrakan)
    public const DEFAULT_LAT = -6.9743357;
    public const DEFAULT_LON = 107.656311;
    public const DEFAULT_NAME = 'Kantor LOGIKAin (Rumah Kontrakan)';
    public const GOOGLE_MAPS_URL = 'https://maps.app.goo.gl/MfBitGanQ28e1Mhv6';
    public const NOMINATIM_ENDPOINT = 'https://nominatim.openstreetmap.org/reverse';

    /**
     * Mengambil detail alamat kontrakan dari API eksternal OpenStreetMap Nominatim.
     *
     * @return array<string, mixed>
     */
    public function getHouseLocationDetails(?float $lat = null, ?float $lon = null): array
    {
        $lat = $lat ?? self::DEFAULT_LAT;
        $lon = $lon ?? self::DEFAULT_LON;

        $externalData = $this->reverseGeocode($lat, $lon);

        return [
            'success' => true,
            'source' => 'OpenStreetMap Nominatim Reverse Geocoding API',
            'place_name' => self::DEFAULT_NAME,
            'latitude' => $lat,
            'longitude' => $lon,
            'display_address' => $externalData['display_name'] ?? 'Lengkong, Bojongsoang, Kabupaten Bandung, Jawa Barat 40287',
            'town' => $externalData['address']['town'] ?? 'Bojongsoang',
            'village' => $externalData['address']['village'] ?? 'Lengkong',
            'state' => $externalData['address']['state'] ?? 'Jawa Barat',
            'postcode' => $externalData['address']['postcode'] ?? '40287',
            'google_maps_url' => self::GOOGLE_MAPS_URL,
            'raw_api_data' => $externalData,
        ];
    }

    /**
     * Memanggil API eksternal reverse geocoding via HTTP client Laravel.
     *
     * @return array<string, mixed>|null
     */
    public function reverseGeocode(float $lat, float $lon): ?array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'KontrakanKu-PBW2-Group5/1.0 (s.a.ghozi@gmail.com)',
                'Accept' => 'application/json',
            ])->timeout(6)->get(self::NOMINATIM_ENDPOINT, [
                'format' => 'json',
                'lat' => $lat,
                'lon' => $lon,
                'addressdetails' => 1,
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('External Maps API returned status ' . $response->status());
        } catch (\Throwable $e) {
            Log::error('External Maps API connection error: ' . $e->getMessage());
        }

        return null;
    }
}
