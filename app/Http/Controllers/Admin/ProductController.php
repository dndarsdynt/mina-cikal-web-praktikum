<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\JsonStateRepository;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private ProductService $productService
    ) {}

    public function index(): View
    {
        $state = $this->repo->getState();
        $products = $state['products'];
        usort($products, fn (array $a, array $b) => (int) ($a['bakNumber'] ?? 0) <=> (int) ($b['bakNumber'] ?? 0));

        $lowThreshold = (int) ($state['settings']['lowStockThreshold'] ?? 1000);

        return view('admin.produk-stok', [
            'products' => $products,
            'lowThreshold' => $lowThreshold,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->saveProduct($request, null);
    }

    public function update(Request $request, string $product): JsonResponse
    {
        return $this->saveProduct($request, $product);
    }

    public function quickStock(Request $request, string $product): JsonResponse
    {
        $stockCount = max(0, (int) $request->input('stockCount', 0));

        $res = $this->repo->transaction(function (array &$state) use ($product, $stockCount): array {
            $idx = $this->findProductIndex($state['products'], $product);
            if ($idx === null) {
                return ['ok' => false, 'status' => 404, 'error' => 'Produk tidak ditemukan.'];
            }

            $state['products'][$idx]['stockCount'] = $stockCount;
            $updated = $state['products'][$idx];
            $threshold = (int) ($state['settings']['lowStockThreshold'] ?? 1000);

            return [
                'ok' => true,
                'product' => $this->serializeProduct($updated, $threshold),
                'message' => "Stok Bak {$updated['bakNumber']} diperbarui menjadi " . format_num($stockCount) . ' ekor!',
                'lowStockCount' => $this->lowStockCountInState($state),
            ];
        });

        if (!$res['ok']) {
            return response()->json(['ok' => false, 'error' => $res['error']], $res['status'] ?? 404);
        }

        return response()->json($res);
    }

    public function toggle(string $product): JsonResponse
    {
        $res = $this->repo->transaction(function (array &$state) use ($product): array {
            $idx = $this->findProductIndex($state['products'], $product);
            if ($idx === null) {
                return ['ok' => false, 'status' => 404, 'error' => 'Produk tidak ditemukan.'];
            }

            $newActive = empty($state['products'][$idx]['active']);
            $state['products'][$idx]['active'] = $newActive;
            $updated = $state['products'][$idx];
            $threshold = (int) ($state['settings']['lowStockThreshold'] ?? 1000);

            return [
                'ok' => true,
                'product' => $this->serializeProduct($updated, $threshold),
                'message' => $newActive
                    ? "Variasi Bak {$updated['bakNumber']} diaktifkan ke katalog."
                    : "Variasi Bak {$updated['bakNumber']} dinonaktifkan dari katalog.",
                'lowStockCount' => $this->lowStockCountInState($state),
            ];
        });

        if (!$res['ok']) {
            return response()->json(['ok' => false, 'error' => $res['error']], $res['status'] ?? 404);
        }

        return response()->json($res);
    }

    public function destroy(string $product): JsonResponse
    {
        $res = $this->repo->transaction(function (array &$state) use ($product): array {
            $idx = $this->findProductIndex($state['products'], $product);
            if ($idx === null) {
                return ['ok' => false, 'status' => 404, 'error' => 'Produk tidak ditemukan.'];
            }

            $bak = $state['products'][$idx]['bakNumber'] ?? '';
            array_splice($state['products'], $idx, 1);

            return [
                'ok' => true,
                'message' => "Produk Bak {$bak} berhasil dihapus.",
                'lowStockCount' => $this->lowStockCountInState($state),
            ];
        });

        if (!$res['ok']) {
            return response()->json(['ok' => false, 'error' => $res['error']], $res['status'] ?? 404);
        }

        return response()->json($res);
    }

    public function clearAll(): JsonResponse
    {
        $this->repo->transaction(function (array &$state): void {
            $state['products'] = [];
        });

        return response()->json([
            'ok' => true,
            'message' => 'Seluruh produk katalog berhasil dikosongkan. Silakan tambahkan produk baru secara manual.',
            'lowStockCount' => 0,
        ]);
    }

    private function saveProduct(Request $request, ?string $productIdentifier): JsonResponse
    {
        $existing = $productIdentifier ? $this->productService->findByIdentifier($productIdentifier) : null;
        if ($productIdentifier && !$existing) {
            return response()->json(['ok' => false, 'error' => 'Produk tidak ditemukan.'], 404);
        }

        $errors = $this->productService->validate($request->all(), $existing['id'] ?? null);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            if (!$file->isValid() || !str_starts_with((string) $file->getMimeType(), 'image/')) {
                $errors['photo'] = 'File harus berupa gambar.';
            }
        }

        if (!empty($errors)) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $photo = trim((string) $request->input('photoUrl', ''));
        if ($request->hasFile('photo')) {
            $photo = $this->productService->storeUploadedImage($request->file('photo'), 'products');
        } elseif ($photo === '' && $existing) {
            $photo = (string) ($existing['photo'] ?? '');
        }

        $type = (string) $request->input('type');
        $certPhoto = $existing['certificatePhoto'] ?? '';
        if ($type !== 'masamo') {
            $certPhoto = '';
            $certNumber = '';
        } else {
            $certNumber = trim((string) $request->input('certificateNumber', ''));
            if ($request->hasFile('certificatePhoto')) {
                $certPhoto = $this->productService->storeUploadedImage($request->file('certificatePhoto'), 'certificates');
            }
        }

        $bakNum = (int) $request->input('bakNumber');
        $payload = [
            'type' => $type,
            'bakNumber' => $bakNum,
            'sizeMinCm' => (float) $request->input('sizeMinCm'),
            'sizeMaxCm' => (float) $request->input('sizeMaxCm'),
            'pricePerFish' => (int) $request->input('pricePerFish'),
            'stockCount' => (int) $request->input('stockCount'),
            'photo' => $photo,
            'description' => trim((string) $request->input('description', '')),
            'advantages' => $this->productService->parseAdvantagesInput($request->input('advantages', '')),
            'certificateNumber' => $certNumber,
            'certificatePhoto' => $certPhoto ?: null,
            'active' => filter_var($request->input('active', false), FILTER_VALIDATE_BOOLEAN),
        ];

        $res = $this->repo->transaction(function (array &$state) use ($existing, $payload, $bakNum): array {
            if ($existing) {
                $idx = $this->findProductIndex($state['products'], $existing['id']);
                $updated = array_merge($state['products'][$idx], $payload);
                $state['products'][$idx] = $updated;
            } else {
                $code = 'p-' . time() . '-' . $bakNum;
                while ($this->findProductIndex($state['products'], $code) !== null) {
                    $code .= 'x';
                }
                $updated = array_merge([
                    'id' => $code,
                    'code' => $code,
                ], $payload);
                $state['products'][] = $updated;
            }

            $threshold = (int) ($state['settings']['lowStockThreshold'] ?? 1000);
            return [
                'ok' => true,
                'product' => $this->serializeProduct($updated, $threshold),
                'message' => 'Data variasi bibit berhasil disimpan!',
                'lowStockCount' => $this->lowStockCountInState($state),
            ];
        });

        return response()->json($res);
    }

    private function serializeProduct(array $product, int $threshold): array
    {
        $status = product_stock_status($product, $threshold);
        $active = !empty($product['active']);

        return [
            'id' => $product['id'],
            'code' => $product['code'] ?? $product['id'],
            'type' => $product['type'],
            'jenisLabel' => format_jenis($product['type'] ?? 'mutiara'),
            'bakNumber' => (int) ($product['bakNumber'] ?? 0),
            'sizeMinCm' => (float) ($product['sizeMinCm'] ?? 0),
            'sizeMaxCm' => (float) ($product['sizeMaxCm'] ?? 0),
            'sizeLabel' => format_size($product['sizeMinCm'] ?? 0, $product['sizeMaxCm'] ?? 0),
            'pricePerFish' => (int) ($product['pricePerFish'] ?? 0),
            'stockCount' => (int) ($product['stockCount'] ?? 0),
            'photo' => $product['photo'] ?: '',
            'imageUrl' => !empty($product['photo']) ? $product['photo'] : asset('assets/images/hero-budidaya.jpg'),
            'description' => $product['description'] ?: '',
            'advantages' => product_advantages_list($product),
            'certificateNumber' => $product['certificateNumber'] ?: '',
            'certificatePhoto' => $product['certificatePhoto'] ?: '',
            'active' => $active,
            'statusBadgeClass' => !$active ? 'badge--neutral' : $status['badgeClass'],
            'statusBadgeLabel' => !$active ? 'Nonaktif' : $status['label'],
        ];
    }

    private function findProductIndex(array $products, string $identifier): ?int
    {
        foreach ($products as $idx => $p) {
            if (($p['id'] ?? null) === $identifier || ($p['code'] ?? null) === $identifier) {
                return $idx;
            }
        }
        return null;
    }

    private function lowStockCountInState(array $state): int
    {
        $threshold = (int) ($state['settings']['lowStockThreshold'] ?? 1000);
        $count = 0;
        foreach ($state['products'] as $p) {
            if (!empty($p['active']) && (int) ($p['stockCount'] ?? 0) <= $threshold) {
                $count++;
            }
        }
        return $count;
    }
}
