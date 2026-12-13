<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\JsonStateRepository;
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
        private OrderService $orderService,
        private ReviewService $reviewService
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($orderId = $request->query('id')) {
            return redirect()->route('admin.pesanan.show', $orderId);
        }

        $state = $this->repo->getState();
        $usersById = [];
        foreach ($state['users'] as $u) {
            $usersById[$u['id']] = $u;
        }

        $orders = array_map(function (array $o) use ($usersById): array {
            $o['customer'] = $usersById[$o['customerId'] ?? ''] ?? null;
            return $o;
        }, $state['orders']);
        usort($orders, fn (array $a, array $b) => strcmp((string) ($b['createdAt'] ?? ''), (string) ($a['createdAt'] ?? '')));

        $needsActionFn = function (array $o): bool {
            $waitingPaymentVerify = ($o['paymentStatus'] ?? '') === 'awaiting_verification';
            $readyToConfirm = ($o['orderStatus'] ?? '') === 'awaiting_confirmation'
                && ($o['paymentStatus'] ?? '') === 'paid'
                && !$this->orderService->proposalPending($o);
            return $waitingPaymentVerify || $readyToConfirm || !empty($o['needsFollowUp']);
        };

        $groupCounts = [
            'semua' => count($orders),
            'tindakan' => count(array_filter($orders, $needsActionFn)),
            'berjalan' => count(array_filter($orders, fn (array $o) => in_array($o['orderStatus'] ?? '', ['confirmed', 'preparing', 'on_the_way', 'arrived', 'ready_for_pickup'], true))),
            'belum' => count(array_filter($orders, fn (array $o) => ($o['orderStatus'] ?? '') === 'awaiting_confirmation' && in_array($o['paymentStatus'] ?? '', ['pending', 'awaiting_verification', 'rejected'], true))),
            'selesai' => count(array_filter($orders, fn (array $o) => ($o['orderStatus'] ?? '') === 'completed')),
            'batal' => count(array_filter($orders, fn (array $o) => ($o['orderStatus'] ?? '') === 'cancelled')),
        ];

        $hasAnyAction = false;
        foreach ($orders as $o) {
            if ($needsActionFn($o)) {
                $hasAnyAction = true;
                break;
            }
        }

        $defaultGroup = $hasAnyAction ? 'tindakan' : 'semua';
        $activeGroup = (string) $request->query('g', $defaultGroup);
        if (!array_key_exists($activeGroup, $groupCounts)) {
            $activeGroup = 'semua';
        }

        return view('admin.pesanan.index', [
            'orders' => $orders,
            'groupCounts' => $groupCounts,
            'activeGroup' => $activeGroup,
            'searchQuery' => trim((string) $request->query('q', '')),
            'orderService' => $this->orderService,
        ]);
    }

    public function show(string $orderCode): View
    {
        $state = $this->repo->getState();
        $order = $this->orderService->findByCode($orderCode);
        if (!$order) {
            abort(404);
        }

        $customer = null;
        foreach ($state['users'] as $u) {
            if (($u['id'] ?? null) === ($order['customerId'] ?? null)) {
                $customer = $u;
                break;
            }
        }
        $order['customer'] = $customer;
        $review = $this->reviewService->findForOrder($orderCode);

        $stages = $this->orderService->buildTimelineStages($order, 'datetime');
        $nextStatus = $this->orderService->nextStatus($order);

        return view('admin.pesanan.show', [
            'order' => $order,
            'review' => $review,
            'stages' => $stages,
            'nextStatus' => $nextStatus,
            'orderService' => $this->orderService,
        ]);
    }

    public function confirm(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->orderService->findByCode($orderCode);
        if (!$order) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        $opts = [];
        if ($request->filled('date')) {
            $opts = [
                'date' => (string) $request->input('date'),
                'time' => (string) $request->input('time', ''),
                'note' => (string) $request->input('note', ''),
            ];
        }

        $result = $this->orderService->adminConfirm($orderCode, $opts);
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function verifyPayment(string $orderCode): JsonResponse
    {
        $result = $this->orderService->adminVerifyPayment($orderCode);
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function rejectPayment(Request $request, string $orderCode): JsonResponse
    {
        $reason = (string) $request->input('reason', '');
        $result = $this->orderService->adminRejectPayment($orderCode, $reason);
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function advance(string $orderCode): JsonResponse
    {
        $order = $this->orderService->findByCode($orderCode);
        if (!$order) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        $result = $this->orderService->adminAdvance($orderCode);
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function proposeReschedule(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->orderService->findByCode($orderCode);
        if (!$order) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        $result = $this->orderService->proposeReschedule(
            $orderCode,
            (string) $request->input('date', ''),
            (string) $request->input('time', ''),
            (string) $request->input('note', '')
        );

        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function recordFollowUp(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->orderService->findByCode($orderCode);
        if (!$order) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        $result = $this->orderService->recordFollowUp($orderCode, (string) $request->input('note', ''));
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }

    public function cancel(Request $request, string $orderCode): JsonResponse
    {
        $order = $this->orderService->findByCode($orderCode);
        if (!$order) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        $result = $this->orderService->adminCancel($orderCode, (string) $request->input('reason', ''));
        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json(['ok' => true]);
    }
}
