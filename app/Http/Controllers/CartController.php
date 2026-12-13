<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\CartService;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private CartService $cartService,
        private ProductService $productService
    ) {}

    public function index(): View
    {
        $user = $this->authService->currentUser();
        $guestKey = $this->cartService->getGuestKey();
        $items = $this->cartService->getItems($user, $guestKey);
        $summary = $this->cartService->summary($user, $guestKey);

        return view('keranjang', [
            'cartItems' => $items,
            'summary' => $summary,
            'cartService' => $this->cartService,
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $identifier = (string) $request->input('product_id', '');
        $product = $this->productService->findByIdentifier($identifier);

        $quantity = $request->input('quantity');
        $user = $this->authService->currentUser();
        $guestKey = $user ? '' : $this->cartService->getOrCreateGuestKey();

        $result = $this->cartService->addItem($user, $guestKey, $product, $quantity);
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        $summary = $this->cartService->summary($user, $guestKey);

        return response()->json([
            'ok' => true,
            'cartCount' => $summary['lines'],
            'summary' => $summary,
        ]);
    }

    public function update(Request $request, string $product): JsonResponse
    {
        $prod = $this->productService->findByIdentifier($product);
        if (!$prod) {
            return response()->json(['ok' => false, 'error' => 'Produk tidak ditemukan.'], 404);
        }

        $user = $this->authService->currentUser();
        $guestKey = $this->cartService->getGuestKey();
        $quantity = $request->input('quantity');

        $result = $this->cartService->setQuantity($user, $guestKey, $prod, $quantity);
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        $summary = $this->cartService->summary($user, $guestKey);

        return response()->json([
            'ok' => true,
            'cartCount' => $summary['lines'],
            'summary' => $summary,
            'quantity' => (int) $quantity,
            'itemSubtotal' => (int) $prod['pricePerFish'] * (int) $quantity,
        ]);
    }

    public function remove(string $product): JsonResponse
    {
        $prod = $this->productService->findByIdentifier($product);
        $user = $this->authService->currentUser();
        $guestKey = $this->cartService->getGuestKey();

        $this->cartService->removeItem($user, $guestKey, $prod ? $prod['id'] : $product);
        $summary = $this->cartService->summary($user, $guestKey);

        return response()->json([
            'ok' => true,
            'cartCount' => $summary['lines'],
            'summary' => $summary,
        ]);
    }
}
