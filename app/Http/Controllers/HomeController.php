<?php

namespace App\Http\Controllers;

use App\Repositories\JsonStateRepository;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private JsonStateRepository $repo) {}

    public function index(): View
    {
        $state = $this->repo->getState();
        $settings = $state['settings'];

        $activeProducts = array_values(array_filter(
            $state['products'],
            fn (array $p) => !empty($p['active'])
        ));
        usort($activeProducts, fn (array $a, array $b) => (int) ($a['bakNumber'] ?? 0) <=> (int) ($b['bakNumber'] ?? 0));

        $typeMeta = [];
        foreach (['mutiara', 'masamo'] as $fishType) {
            $typeList = array_values(array_filter($activeProducts, fn (array $p) => ($p['type'] ?? '') === $fishType));
            if (!empty($typeList)) {
                $minSize = min(array_map(fn (array $p) => (float) ($p['sizeMinCm'] ?? 0), $typeList));
                $maxSize = max(array_map(fn (array $p) => (float) ($p['sizeMaxCm'] ?? 0), $typeList));
                $withPhoto = null;
                foreach ($typeList as $p) {
                    if (!empty($p['photo'])) {
                        $withPhoto = $p;
                        break;
                    }
                }
                $typeMeta[$fishType] = [
                    'desc' => count($typeList) . ' variasi ukuran, sekitar ' . format_size($minSize, $maxSize) . '.',
                    'image' => $withPhoto ? product_image_url($withPhoto) : asset("assets/images/lele-{$fishType}.jpg"),
                ];
            } else {
                $typeMeta[$fishType] = [
                    'desc' => 'Ukuran dan stok tampil setelah katalog diisi pemilik.',
                    'image' => asset("assets/images/lele-{$fishType}.jpg"),
                ];
            }
        }

        $featuredProducts = array_slice(
            array_values(array_filter($activeProducts, fn (array $p) => (int) ($p['stockCount'] ?? 0) > 0)),
            0,
            3
        );

        $lat = $settings['latitude'] ?? -6.9812;
        $lng = $settings['longitude'] ?? 108.6410;
        $hasCoord = is_numeric($settings['latitude'] ?? null) && is_numeric($settings['longitude'] ?? null);
        $address = trim((string) ($settings['address'] ?? ''));
        $locationName = $address !== '' ? trim(explode(',', $address)[0]) : 'Nanggela, Cidahu, Kuningan';

        $mapQuery = $hasCoord
            ? "{$lat},{$lng}"
            : ($address !== '' ? rawurlencode($address) : '-6.9812,108.641');

        $coordLabel = $hasCoord
            ? "Koordinat: {$lat}, {$lng} · {$locationName}"
            : ($address !== '' ? $address : $locationName);

        $serviceAddressParts = array_filter([
            $address !== '' ? $address : 'Desa Nanggela, Cidahu, Kabupaten Kuningan',
            !empty($settings['operatingHours']) ? 'Jam: ' . $settings['operatingHours'] : null,
        ]);

        return view('home', [
            'settings' => $settings,
            'banners' => $settings['banners'] ?? JsonStateRepository::defaultBanners(),
            'typeMeta' => $typeMeta,
            'featuredProducts' => $featuredProducts,
            'lowStockThreshold' => (int) ($settings['lowStockThreshold'] ?? 1000),
            'mapQuery' => $mapQuery,
            'coordLabel' => $coordLabel,
            'serviceAddressText' => implode(' · ', $serviceAddressParts),
        ]);
    }
}
