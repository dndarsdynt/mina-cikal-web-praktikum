<?php

namespace App\Http\Controllers;

use App\Repositories\JsonStateRepository;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private ProductService $productService
    ) {}

    public function index(Request $request): View
    {
        $state = $this->repo->getState();
        $settings = $state['settings'];

        $activeProducts = array_values(array_filter(
            $state['products'],
            fn (array $p) => !empty($p['active'])
        ));
        usort($activeProducts, fn (array $a, array $b) => (int) ($a['bakNumber'] ?? 0) <=> (int) ($b['bakNumber'] ?? 0));

        $availableBaks = array_values(array_unique(array_map(
            fn (array $p) => (int) ($p['bakNumber'] ?? 0),
            $activeProducts
        )));
        sort($availableBaks);

        $tab = $request->query('tab') === 'favorit' ? 'favorit' : 'all';
        $jenis = (string) $request->query('jenis', 'all');
        if (!in_array($jenis, ['mutiara', 'masamo'], true)) {
            $jenis = 'all';
        }
        $bak = (string) $request->query('bak', 'all');
        if ($bak !== 'all' && !in_array((int) $bak, $availableBaks, true)) {
            $bak = 'all';
        }

        return view('katalog', [
            'products' => $activeProducts,
            'availableBaks' => $availableBaks,
            'lowStockThreshold' => (int) ($settings['lowStockThreshold'] ?? 1000),
            'initialTab' => $tab,
            'initialJenis' => $jenis,
            'initialBak' => $bak,
        ]);
    }

    public function show(string $code): View
    {
        $settings = $this->repo->getSettings();
        $candidate = $this->productService->findByIdentifier($code);
        $product = ($candidate && !empty($candidate['active'])) ? $candidate : null;

        return view('detail-produk', [
            'product' => $product,
            'lowStockThreshold' => (int) ($settings['lowStockThreshold'] ?? 1000),
        ]);
    }
}
