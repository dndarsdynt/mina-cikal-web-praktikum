<?php

namespace App\Services;

class DistanceService
{
    public const MAX_DELIVERY_KM = 35;
    private const EARTH_RADIUS_KM = 6371;
    private const MIN_RECOMMENDED_FEE = 50000;
    private const MAX_RECOMMENDED_FEE = 100000;

    public function validCoord(mixed $lat, mixed $lng): bool
    {
        return is_numeric($lat)
            && is_numeric($lng)
            && is_finite((float) $lat)
            && is_finite((float) $lng)
            && abs((float) $lat) <= 90
            && abs((float) $lng) <= 180;
    }

    public function haversineKm(array $origin, array $destination): float
    {
        $deltaLat = deg2rad((float) $destination['lat'] - (float) $origin['lat']);
        $deltaLng = deg2rad((float) $destination['lng'] - (float) $origin['lng']);
        $halfChordSq = sin($deltaLat / 2) ** 2
            + cos(deg2rad((float) $origin['lat']))
            * cos(deg2rad((float) $destination['lat']))
            * sin($deltaLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($halfChordSq), sqrt(1 - $halfChordSq));
    }

    public function roundKm(float $km): float
    {
        return round($km * 10) / 10;
    }

    public function findZone(array $zones, float $km): ?array
    {
        foreach ($zones as $zone) {
            if (empty($zone['active'])) {
                continue;
            }
            $minKm = (float) ($zone['minDistanceKm'] ?? 0);
            $maxKm = (float) ($zone['maxDistanceKm'] ?? 0);
            $meetsMin = $km > $minKm || ($minKm === 0.0 && $km === 0.0);
            if ($meetsMin && $km <= $maxKm) {
                return $zone;
            }
        }
        return null;
    }

    public function evaluateDelivery(array $settings, array $zones, ?array $target): array
    {
        $originLat = $settings['latitude'] ?? null;
        $originLng = $settings['longitude'] ?? null;

        if (!$this->validCoord($originLat, $originLng)) {
            return ['available' => false, 'reason' => 'no_origin'];
        }
        if (!$target || !$this->validCoord($target['lat'] ?? null, $target['lng'] ?? null)) {
            return ['available' => false, 'reason' => 'no_target'];
        }

        $km = $this->roundKm($this->haversineKm(
            ['lat' => $originLat, 'lng' => $originLng],
            $target
        ));

        if ($km > self::MAX_DELIVERY_KM) {
            return ['available' => false, 'reason' => 'too_far', 'distanceKm' => $km];
        }

        $zone = $this->findZone($zones, $km);
        if (!$zone) {
            return ['available' => false, 'reason' => 'no_zone', 'distanceKm' => $km];
        }

        return [
            'available' => true,
            'distanceKm' => $km,
            'zoneId' => $zone['id'] ?? null,
            'fee' => (int) ($zone['fee'] ?? 0),
        ];
    }

    public function validateZones(array $shippingZones): array
    {
        $errorList = [];
        $warningList = [];
        $activeZones = [];

        foreach ($shippingZones as $index => $zone) {
            $label = 'Zona ' . ($index + 1);
            $min = $zone['minDistanceKm'] ?? null;
            $max = $zone['maxDistanceKm'] ?? null;
            $fee = $zone['fee'] ?? null;

            if (!is_numeric($min) || !is_numeric($max) || !is_numeric($fee)) {
                $errorList[] = "{$label}: isi jarak dan ongkir dengan angka.";
                continue;
            }

            $min = (float) $min;
            $max = (float) $max;
            $fee = (int) $fee;

            if ($min < 0) {
                $errorList[] = "{$label}: jarak awal tidak boleh negatif.";
            }
            if ($max <= $min) {
                $errorList[] = "{$label}: jarak akhir harus lebih besar dari jarak awal.";
            }
            if ($max > self::MAX_DELIVERY_KM) {
                $errorList[] = "{$label}: jarak akhir maksimal " . self::MAX_DELIVERY_KM . ' km.';
            }
            if ($fee < 0) {
                $errorList[] = "{$label}: ongkir tidak boleh negatif.";
            } elseif ($fee < self::MIN_RECOMMENDED_FEE || $fee > self::MAX_RECOMMENDED_FEE) {
                $warningList[] = "{$label}: ongkir di luar rentang rencana Rp50.000 sampai Rp100.000.";
            }

            if (!empty($zone['active'])) {
                $activeZones[] = ['min' => $min, 'max' => $max];
            }
        }

        usort($activeZones, fn ($a, $b) => $a['min'] <=> $b['min']);

        for ($i = 1, $len = count($activeZones); $i < $len; $i++) {
            $prev = $activeZones[$i - 1];
            $curr = $activeZones[$i];
            if ($curr['min'] < $prev['max']) {
                $errorList[] = 'Ada zona aktif yang tumpang tindih.';
            } elseif ($curr['min'] > $prev['max']) {
                $warningList[] = "Ada celah jarak {$prev['max']} sampai {$curr['min']} km tanpa zona. Pengantaran tidak tersedia di jarak itu.";
            }
        }

        if ($activeZones && $activeZones[0]['min'] > 0) {
            $warningList[] = 'Zona pertama tidak mulai dari 0 km.';
        }
        if ($activeZones && $activeZones[count($activeZones) - 1]['max'] < self::MAX_DELIVERY_KM) {
            $warningList[] = 'Zona terakhir berakhir sebelum ' . self::MAX_DELIVERY_KM . ' km.';
        }

        return [
            'errors' => array_values(array_unique($errorList)),
            'warnings' => $warningList,
        ];
    }
}
