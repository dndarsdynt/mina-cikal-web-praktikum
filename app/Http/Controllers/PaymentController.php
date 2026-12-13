<?php

namespace App\Http\Controllers;

use App\Repositories\JsonStateRepository;
use App\Services\AuthService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private AuthService $authService,
        private OrderService $orderService
    ) {}

    public function show(string $orderCode): View
    {
        $user = $this->authService->currentUser();
        $order = $this->orderService->findByCode($orderCode);

        if (!$order || (!$this->authService->isAdmin($user) && ($order['customerId'] ?? null) !== ($user['id'] ?? null))) {
            abort(404);
        }

        return view('pembayaran', [
            'order' => $order,
            'settings' => $this->repo->getSettings(),
        ]);
    }

    public function simulate(Request $request, string $orderCode): JsonResponse
    {
        $user = $this->authService->currentUser();
        $order = $this->orderService->findByCode($orderCode);

        if (!$order || (!$this->authService->isAdmin($user) && ($order['customerId'] ?? null) !== ($user['id'] ?? null))) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        $result = $this->orderService->pay($orderCode);
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json([
            'ok' => true,
            'orderCode' => $result['order']['orderCode'],
            'redirect' => route('pesanan.show', $result['order']['orderCode']),
        ]);
    }
}
