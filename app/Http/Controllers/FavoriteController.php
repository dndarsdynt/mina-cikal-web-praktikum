<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\CartService;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private CartService $cartService,
        private ProductService $productService
    ) {}

    public function toggle(Request $request): JsonResponse
    {
        $identifier = (string) $request->input('product_id', '');
        $product = $this->productService->findByIdentifier($identifier);

        if (!$product) {
            return response()->json(['ok' => false, 'error' => 'Produk tidak ditemukan.'], 404);
        }

        $user = $this->authService->currentUser();
        $guestKey = $user ? '' : $this->cartService->getOrCreateGuestKey();
        $res = $this->cartService->toggleFavorite($user, $guestKey, $product['id']);

        return response()->json([
            'ok' => true,
            'isFavorite' => $res['isFavorite'],
            'count' => count($res['favoriteIds']),
            'favoriteIds' => $res['favoriteIds'],
        ]);
    }
}
