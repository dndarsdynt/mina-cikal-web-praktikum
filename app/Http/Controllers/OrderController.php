<?php

namespace App\Http\Controllers;

use App\Repositories\JsonStateRepository;
use App\Services\AuthService;
use App\Services\OrderService;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private AuthService $authService,
        private OrderService $orderService,
        private ReviewService $reviewService
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($orderId = $request->query('id')) {
            return redirect()->route('pesanan.show', $orderId);
        }

        $user = $this->authService->currentUser();
        $state = $this->repo->getState();

        $orders = array_values(array_filter(
            $state['orders'],
            fn (array $o) => ($o['customerId'] ?? null) === ($user['id'] ?? null)
        ));
        usort($orders, fn (array $a, array $b) => strcmp((string) ($b['createdAt'] ?? ''), (string) ($a['createdAt'] ?? '')));

        $counts = [
            'all' => count($orders),
            'unpaid' => count(array_filter($orders, fn (array $o) => ($o['paymentStatus'] ?? '') === 'pending' && ($o['orderStatus'] ?? '') !== 'cancelled')),
            'processing' => count(array_filter($orders, fn (array $o) => ($o['paymentStatus'] ?? '') === 'paid' && !in_array($o['orderStatus'] ?? '', ['completed', 'cancelled'], true))),
            'done' => count(array_filter($orders, fn (array $o) => ($o['orderStatus'] ?? '') === 'completed')),
            'cancelled' => count(array_filter($orders, fn (array $o) => ($o['orderStatus'] ?? '') === 'cancelled' || ($o['paymentStatus'] ?? '') === 'expired')),
        ];

        return view('pesanan.index', [
            'orders' => $orders,
            'counts' => $counts,
            'orderService' => $this->orderService,
        ]);
    }

    public function show(string $orderCode): View
    {
        $user = $this->authService->currentUser();
        $order = $this->orderService->findByCode($orderCode);

        if (!$order || ($order['customerId'] ?? null) !== ($user['id'] ?? null)) {
            abort(404);
        }

        $stages = $this->orderService->buildTimelineStages($order, 'timeline');
        $review = $this->reviewService->findForOrder($orderCode);

        return view('pesanan.show', [
            'order' => $order,
            'review' => $review,
            'stages' => $stages,
            'orderService' => $this->orderService,
            'reviewService' => $this->reviewService,
        ]);
    }

    public function respondReschedule(Request $request, string $orderCode): JsonResponse
    {
        $user = $this->authService->currentUser();
        $order = $this->orderService->findByCode($orderCode);

        if (!$order || ($order['customerId'] ?? null) !== ($user['id'] ?? null)) {
            return response()->json(['ok' => false, 'error' => 'Pesanan tidak ditemukan.'], 404);
        }

        $accepted = $request->input('accepted');
        $result = $this->orderService->respondReschedule($orderCode, $accepted);

        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function storeReview(Request $request, string $orderCode): JsonResponse
    {
        $user = $this->authService->currentUser();
        $order = $this->orderService->findByCode($orderCode);

        if (!$order || ($order['customerId'] ?? null) !== ($user['id'] ?? null)) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        $result = $this->reviewService->create(
            $orderCode,
            $user,
            $request->input('rating'),
            $request->input('comment')
        );

        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true, 'review' => $result['review']]);
    }
}
