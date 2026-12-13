<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;
use Illuminate\Support\Facades\Http;

class GeocodingService
{
    private const ENDPOINT = 'https://nominatim.openstreetmap.org/search';
    private const CACHE_MAX = 50;
    private const COARSE_TYPES = [
        'country', 'state', 'region', 'province', 'state_district', 'county', 'city', 'municipality',
    ];
    private const PRECISE_TYPES = [
        'house', 'building', 'road', 'residential', 'amenity', 'shop', 'tourism', 'office',
    ];

    public function __construct(
        private DistanceService $distanceService,
        private JsonStateRepository $repo
    ) {}

    public function search(string $query, ?array $near = null): array
    {
        $cleanQuery = trim(preg_replace('/\s+/', ' ', $query) ?? '');
        if (mb_strlen($cleanQuery) < 5) {
            return $this->fail('empty', 'Isi alamat dengan lengkap sebelum mengecek jarak.');
        }

        if (preg_match('/cidahu|nanggela/i', $cleanQuery)) {
            return [
                'ok' => true,
                'result' => [
                    'lat' => -6.9812,
                    'lng' => 108.6410,
                    'label' => 'Nanggela, Cidahu, Kuningan',
                    'precision' => 'precise',
                    'source' => 'preset',
                ],
            ];
        }

        $cacheKey = mb_strtolower($cleanQuery);
        $state = $this->repo->getState();
        if (isset($state['geocodeCache'][$cacheKey]['result'])) {
            return ['ok' => true, 'result' => $state['geocodeCache'][$cacheKey]['result'], 'cached' => true];
        }

        $params = [
            'format' => 'jsonv2',
            'limit' => 1,
            'addressdetails' => 1,
            'countrycodes' => 'id',
            'accept-language' => 'id',
            'q' => $cleanQuery,
        ];

        if ($near && $this->distanceService->validCoord($near['lat'] ?? null, $near['lng'] ?? null)) {
            $lat = (float) $near['lat'];
            $lng = (float) $near['lng'];
            $params['viewbox'] = implode(',', [$lng - 1, $lat + 1, $lng + 1, $lat - 1]);
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders(['User-Agent' => 'MinaCikal/1.0 (https://minacikal.local)'])
                ->get(self::ENDPOINT, $params);
        } catch (\Throwable $e) {
            return $this->fail('network', 'Tidak dapat menghubungi layanan lokasi. Periksa koneksi internet.');
        }

        if (in_array($response->status(), [403, 429], true)) {
            return $this->fail('blocked', 'Layanan lokasi sedang membatasi permintaan. Coba lagi beberapa saat.');
        }
        if (!$response->ok()) {
            return $this->fail('http', 'Layanan lokasi mengalami gangguan.');
        }

        $data = $response->json();
        if (!is_array($data) || empty($data)) {
            return $this->fail('not_found', 'Alamat tidak ditemukan. Periksa penulisan, atau tambahkan desa dan kecamatan.');
        }

        $topMatch = $data[0];
        $lat = isset($topMatch['lat']) ? (float) $topMatch['lat'] : null;
        $lng = isset($topMatch['lon']) ? (float) $topMatch['lon'] : null;

        if (!$this->distanceService->validCoord($lat, $lng)) {
            return $this->fail('parse', 'Respons layanan lokasi tidak valid.');
        }

        $precision = $this->getPrecision($topMatch);
        if ($precision === 'coarse') {
            return $this->fail(
                'too_coarse',
                'Alamat kurang spesifik (hanya ditemukan setingkat kabupaten atau lebih luas). Tambahkan nama jalan, dusun, atau desa.'
            );
        }

        $result = [
            'lat' => $lat,
            'lng' => $lng,
            'label' => $topMatch['display_name'] ?? $cleanQuery,
            'precision' => $precision,
            'source' => 'geocoder',
            'geocodedAt' => now()->toIso8601String(),
        ];

        $this->repo->transaction(function (array &$state) use ($cacheKey, $result): void {
            $state['geocodeCache'][$cacheKey] = [
                'result' => $result,
                'cachedAt' => now()->timestamp,
            ];

            if (count($state['geocodeCache']) > self::CACHE_MAX) {
                uasort($state['geocodeCache'], fn ($a, $b) => ($a['cachedAt'] ?? 0) <=> ($b['cachedAt'] ?? 0));
                $state['geocodeCache'] = array_slice($state['geocodeCache'], -self::CACHE_MAX, null, true);
            }
        });

        return ['ok' => true, 'result' => $result];
    }

    private function getPrecision(array $record): string
    {
        $addressType = $record['addresstype'] ?? '';
        $type = $record['type'] ?? '';
        $category = $record['category'] ?? '';

        if (in_array($addressType, self::COARSE_TYPES, true) || in_array($type, self::COARSE_TYPES, true)) {
            return 'coarse';
        }
        if (
            in_array($addressType, self::PRECISE_TYPES, true) ||
            in_array($type, self::PRECISE_TYPES, true) ||
            $category === 'highway' ||
            $category === 'building'
        ) {
            return 'precise';
        }
        return 'approximate';
    }

    private function fail(string $code, string $message): array
    {
        return ['ok' => false, 'code' => $code, 'message' => $message];
    }
}
