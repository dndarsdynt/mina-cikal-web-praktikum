<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;
use Illuminate\Http\UploadedFile;

class ProductService
{
    public function __construct(private JsonStateRepository $repo) {}

    public function findByIdentifier(string $identifier): ?array
    {
        $state = $this->repo->getState();
        foreach ($state['products'] as $product) {
            if (($product['id'] ?? null) === $identifier || ($product['code'] ?? null) === $identifier) {
                return $product;
            }
        }
        return null;
    }

    public function validate(array $data, ?string $editProductId = null): array
    {
        $errors = [];

        $type = $data['type'] ?? '';
        if (!in_array($type, ['mutiara', 'masamo'], true)) {
            $errors['type'] = 'Pilih jenis bibit.';
        }

        $bakRaw = $data['bakNumber'] ?? $data['bak_number'] ?? null;
        $bakNum = filter_var($bakRaw, FILTER_VALIDATE_INT);
        if ($bakNum === false || $bakNum < 1 || $bakNum > 10) {
            $errors['bakNumber'] = 'Nomor bak harus 1 sampai 10.';
        } else {
            $state = $this->repo->getState();
            foreach ($state['products'] as $product) {
                if (($product['id'] ?? null) === $editProductId) {
                    continue;
                }
                if ((int) ($product['bakNumber'] ?? 0) === $bakNum) {
                    $typeLabel = format_jenis($product['type'] ?? 'mutiara');
                    $errors['bakNumber'] = "Bak {$bakNum} sudah dipakai {$typeLabel}. Satu bak hanya berisi satu jenis dan satu ukuran.";
                    break;
                }
            }
        }

        $sizeMin = (float) ($data['sizeMinCm'] ?? $data['size_min_cm'] ?? 0);
        $sizeMax = (float) ($data['sizeMaxCm'] ?? $data['size_max_cm'] ?? 0);

        if ($sizeMin <= 0) {
            $errors['sizeMinCm'] = 'Isi ukuran minimum (cm).';
        }
        if ($sizeMax <= 0) {
            $errors['sizeMaxCm'] = 'Isi ukuran maksimum (cm).';
        } elseif ($sizeMin > 0 && $sizeMax <= $sizeMin) {
            $errors['sizeMaxCm'] = 'Ukuran maksimum harus lebih besar dari minimum.';
        }

        $priceRaw = $data['pricePerFish'] ?? $data['price_per_fish'] ?? null;
        $price = filter_var($priceRaw, FILTER_VALIDATE_INT);
        if ($price === false || $price <= 0) {
            $errors['pricePerFish'] = 'Isi harga per ekor dengan angka bulat lebih dari 0.';
        }

        $stockRaw = $data['stockCount'] ?? $data['stock_count'] ?? null;
        $stock = filter_var($stockRaw, FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            $errors['stockCount'] = 'Isi stok dengan angka bulat, minimal 0.';
        }

        return $errors;
    }

    public function storeUploadedImage(UploadedFile $file, string $subdir = 'products'): string
    {
        $path = $file->store("uploads/{$subdir}", 'public');
        return '/storage/' . $path;
    }

    public function parseAdvantagesInput(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }
        $lines = preg_split('/\r\n|\r|\n/', (string) $raw) ?: [];
        return array_values(array_filter(array_map('trim', $lines)));
    }
}
