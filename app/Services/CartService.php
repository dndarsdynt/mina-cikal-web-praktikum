<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;
use Illuminate\Support\Str;

class CartService
{
    public const MIN_QTY = 500;

    public function __construct(private JsonStateRepository $repo) {}

    public function checkQuantity(?array $product, mixed $quantity): array
    {
        if (!$product || empty($product['active'])) {
            return $this->fail('Produk ini tidak tersedia.');
        }

        if (!is_int($quantity) && !(is_numeric($quantity) && (int) $quantity == $quantity)) {
            return $this->fail('Masukkan jumlah dengan angka bulat.');
        }

        $qty = (int) $quantity;
        $stockCount = (int) ($product['stockCount'] ?? 0);

        if ($stockCount < self::MIN_QTY) {
            return $this->fail(
                'Stok (' . format_num($stockCount) . ' ekor) belum cukup untuk pembelian minimum ' . format_num(self::MIN_QTY) . ' ekor.'
            );
        }

        if ($qty < self::MIN_QTY) {
            return $this->fail('Minimal pembelian ' . format_num(self::MIN_QTY) . ' ekor per item.');
        }

        if ($qty % 100 !== 0) {
            return $this->fail('Jumlah pesanan harus kelipatan 100 ekor (contoh: 500, 600, 700).');
        }

        if ($qty > $stockCount) {
            return $this->fail('Jumlah melebihi stok. Stok tersedia ' . format_num($stockCount) . ' ekor.');
        }

        return ['ok' => true];
    }

    public function getOrCreateGuestKey(): string
    {
        $key = session('mc_guest_id');
        if (!is_string($key) || $key === '') {
            $key = (string) Str::uuid();
            session(['mc_guest_id' => $key]);
        }
        return $key;
    }

    public function getGuestKey(): string
    {
        return (string) session('mc_guest_id', '');
    }

    public function actorKey(?array $user, string $guestKey): string
    {
        if ($user && !empty($user['id'])) {
            return 'u:' . $user['id'];
        }
        return $guestKey !== '' ? 'g:' . $guestKey : '';
    }

    public function getItems(?array $user, string $guestKey): array
    {
        $actor = $this->actorKey($user, $guestKey);
        if ($actor === '') {
            return [];
        }

        $state = $this->repo->getState();
        return $this->hydrateCartItems($state, $actor);
    }

    public function hydrateCartItems(array $state, string $actor): array
    {
        $rows = $state['carts'][$actor] ?? [];
        if (empty($rows)) {
            return [];
        }

        $productsById = [];
        foreach ($state['products'] as $p) {
            $productsById[$p['id']] = $p;
            if (!empty($p['code'])) {
                $productsById[$p['code']] = $p;
            }
        }

        $items = [];
        foreach ($rows as $row) {
            $pid = (string) ($row['productId'] ?? '');
            $product = $productsById[$pid] ?? null;
            if (!$product) {
                continue;
            }
            $items[] = [
                'productId' => $product['id'],
                'quantity' => (int) ($row['quantity'] ?? 0),
                'product' => $product,
            ];
        }

        return $items;
    }

    public function addItem(?array $user, string $guestKey, ?array $product, mixed $quantity): array
    {
        if (!$product || empty($product['active'])) {
            return $this->fail('Produk ini tidak tersedia.');
        }

        if (!is_int($quantity) && !(is_numeric($quantity) && (int) $quantity == $quantity)) {
            return $this->fail('Masukkan jumlah dengan angka bulat.');
        }

        $qty = (int) $quantity;
        $actor = $this->actorKey($user, $guestKey);
        if ($actor === '') {
            return $this->fail('Sesi keranjang tidak valid.');
        }

        return $this->repo->transaction(function (array &$state) use ($actor, $product, $qty): array {
            $freshProduct = null;
            foreach ($state['products'] as $p) {
                if (($p['id'] ?? null) === $product['id']) {
                    $freshProduct = $p;
                    break;
                }
            }

            $cart = $state['carts'][$actor] ?? [];
            $existingIdx = null;
            foreach ($cart as $idx => $row) {
                if (($row['productId'] ?? null) === $product['id']) {
                    $existingIdx = $idx;
                    break;
                }
            }

            $existingQty = $existingIdx !== null ? (int) $cart[$existingIdx]['quantity'] : 0;
            $totalQty = $existingQty + $qty;

            $valid = $this->checkQuantity($freshProduct, $totalQty);
            if (!$valid['ok']) {
                return $valid;
            }

            if ($existingIdx !== null) {
                $cart[$existingIdx]['quantity'] = $totalQty;
            } else {
                $cart[] = [
                    'productId' => $product['id'],
                    'quantity' => $totalQty,
                ];
            }

            $state['carts'][$actor] = array_values($cart);
            return $valid;
        });
    }

    public function setQuantity(?array $user, string $guestKey, ?array $product, mixed $quantity): array
    {
        $valid = $this->checkQuantity($product, $quantity);
        if (!$valid['ok']) {
            return $valid;
        }

        $actor = $this->actorKey($user, $guestKey);
        if ($actor === '') {
            return $this->fail('Sesi keranjang tidak valid.');
        }

        $qty = (int) $quantity;
        $this->repo->transaction(function (array &$state) use ($actor, $product, $qty): void {
            $cart = $state['carts'][$actor] ?? [];
            foreach ($cart as $idx => $row) {
                if (($row['productId'] ?? null) === $product['id']) {
                    $cart[$idx]['quantity'] = $qty;
                    break;
                }
            }
            $state['carts'][$actor] = array_values($cart);
        });

        return $valid;
    }

    public function removeItem(?array $user, string $guestKey, string $productId): void
    {
        $actor = $this->actorKey($user, $guestKey);
        if ($actor === '') {
            return;
        }

        $this->repo->transaction(function (array &$state) use ($actor, $productId): void {
            $cart = $state['carts'][$actor] ?? [];
            $state['carts'][$actor] = array_values(array_filter(
                $cart,
                fn (array $row) => ($row['productId'] ?? null) !== $productId
            ));
        });
    }

    public function clear(?array $user, string $guestKey): void
    {
        $actor = $this->actorKey($user, $guestKey);
        if ($actor === '') {
            return;
        }

        $this->repo->transaction(function (array &$state) use ($actor): void {
            unset($state['carts'][$actor]);
        });
    }

    public function summary(?array $user, string $guestKey): array
    {
        $items = $this->getItems($user, $guestKey);
        $subtotal = 0;
        $fish = 0;

        foreach ($items as $item) {
            if (!empty($item['product'])) {
                $subtotal += (int) $item['product']['pricePerFish'] * (int) $item['quantity'];
                $fish += (int) $item['quantity'];
            }
        }

        return [
            'subtotal' => $subtotal,
            'fish' => $fish,
            'lines' => count($items),
        ];
    }

    public function getFavoriteIds(?array $user, string $guestKey): array
    {
        $actor = $this->actorKey($user, $guestKey);
        if ($actor === '') {
            return [];
        }

        $state = $this->repo->getState();
        return array_values($state['favorites'][$actor] ?? []);
    }

    public function toggleFavorite(?array $user, string $guestKey, string $productId): array
    {
        $actor = $this->actorKey($user, $guestKey);
        if ($actor === '') {
            return ['isFavorite' => false, 'favoriteIds' => []];
        }

        return $this->repo->transaction(function (array &$state) use ($actor, $productId): array {
            $favs = array_values($state['favorites'][$actor] ?? []);
            if (in_array($productId, $favs, true)) {
                $favs = array_values(array_filter($favs, fn ($id) => $id !== $productId));
                $isFavorite = false;
            } else {
                $favs[] = $productId;
                $isFavorite = true;
            }

            $state['favorites'][$actor] = $favs;

            return [
                'isFavorite' => $isFavorite,
                'favoriteIds' => $favs,
            ];
        });
    }

    public function mergeGuestToUser(string $userId, string $oldGuestKey): void
    {
        if ($oldGuestKey === '') {
            return;
        }

        $guestActor = 'g:' . $oldGuestKey;
        $userActor = 'u:' . $userId;

        $this->repo->transaction(function (array &$state) use ($guestActor, $userActor): void {
            $productsById = [];
            foreach ($state['products'] as $p) {
                $productsById[$p['id']] = $p;
            }

            $guestCart = $state['carts'][$guestActor] ?? [];
            if (!empty($guestCart)) {
                $userCart = $state['carts'][$userActor] ?? [];
                foreach ($guestCart as $guestItem) {
                    $pid = $guestItem['productId'];
                    $qty = (int) $guestItem['quantity'];
                    $found = false;
                    foreach ($userCart as $idx => $uItem) {
                        if (($uItem['productId'] ?? null) === $pid) {
                            $maxStock = isset($productsById[$pid])
                                ? (int) $productsById[$pid]['stockCount']
                                : ((int) $uItem['quantity'] + $qty);
                            $userCart[$idx]['quantity'] = min($maxStock, (int) $uItem['quantity'] + $qty);
                            $found = true;
                            break;
                        }
                    }
                    if (!$found) {
                        $userCart[] = ['productId' => $pid, 'quantity' => $qty];
                    }
                }
                $state['carts'][$userActor] = array_values($userCart);
                unset($state['carts'][$guestActor]);
            }

            $guestFavs = $state['favorites'][$guestActor] ?? [];
            if (!empty($guestFavs)) {
                $userFavs = $state['favorites'][$userActor] ?? [];
                $state['favorites'][$userActor] = array_values(array_unique(array_merge($userFavs, $guestFavs)));
                unset($state['favorites'][$guestActor]);
            }
        });
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'error' => $message, 'reason' => $message];
    }
}
