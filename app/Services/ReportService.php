<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;
use Carbon\Carbon;

class ReportService
{
    public function __construct(private JsonStateRepository $repo) {}

    public function range(string $preset, ?Carbon $now = null, ?string $fromStr = null, ?string $toStr = null): array
    {
        $now = ($now ?? now())->copy();
        $todayStart = $now->copy()->startOfDay();

        return match ($preset) {
            'today' => [$todayStart, $todayStart->copy()->addDay()],
            '7d' => [$todayStart->copy()->subDays(6), $todayStart->copy()->addDay()],
            '30d' => [$todayStart->copy()->subDays(29), $todayStart->copy()->addDay()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->startOfMonth()->addMonth()],
            'custom' => [
                $fromStr ? Carbon::parse($fromStr . ' 00:00:00') : null,
                $toStr ? Carbon::parse($toStr . ' 00:00:00')->addDay() : null,
            ],
            default => [null, null],
        };
    }

    public function build(?Carbon $from, ?Carbon $to): array
    {
        $state = $this->repo->getState();

        $usersById = [];
        foreach ($state['users'] as $u) {
            $usersById[$u['id']] = $u;
        }

        $ordersInRange = [];
        foreach ($state['orders'] as $order) {
            $createdAt = !empty($order['createdAt']) ? Carbon::parse($order['createdAt']) : null;
            if ($from && $createdAt && $createdAt->lt($from)) {
                continue;
            }
            if ($to && $createdAt && $createdAt->gte($to)) {
                continue;
            }
            $order['customer'] = $usersById[$order['customerId'] ?? ''] ?? null;
            $ordersInRange[] = $order;
        }

        usort($ordersInRange, fn (array $a, array $b) => strcmp((string) ($b['createdAt'] ?? ''), (string) ($a['createdAt'] ?? '')));

        $revenueOrders = array_values(array_filter(
            $ordersInRange,
            fn (array $o) => ($o['paymentStatus'] ?? '') === 'paid' && ($o['orderStatus'] ?? '') !== 'cancelled'
        ));
        $cancelledOrders = array_values(array_filter(
            $ordersInRange,
            fn (array $o) => ($o['orderStatus'] ?? '') === 'cancelled'
        ));

        $topProductMap = [];
        foreach ($revenueOrders as $order) {
            foreach ($order['items'] ?? [] as $item) {
                $key = ($item['type'] ?? '') . '|' . ($item['bakNumber'] ?? '');
                if (!isset($topProductMap[$key])) {
                    $topProductMap[$key] = [
                        'type' => $item['type'] ?? 'mutiara',
                        'bakNumber' => (int) ($item['bakNumber'] ?? 0),
                        'quantity' => 0,
                        'revenue' => 0,
                    ];
                }
                $topProductMap[$key]['quantity'] += (int) ($item['quantity'] ?? 0);
                $topProductMap[$key]['revenue'] += (int) ($item['subtotal'] ?? 0);
            }
        }

        $topProducts = array_values($topProductMap);
        usort($topProducts, fn (array $a, array $b) => $b['quantity'] <=> $a['quantity']);

        $reasonsMap = [];
        foreach ($cancelledOrders as $order) {
            $reason = !empty($order['cancellationReason']) ? $order['cancellationReason'] : 'Tanpa alasan';
            $reasonsMap[$reason] = ($reasonsMap[$reason] ?? 0) + 1;
        }
        arsort($reasonsMap);

        $reasons = [];
        foreach ($reasonsMap as $reason => $count) {
            $reasons[] = [$reason, $count];
        }

        $revenue = array_sum(array_map(fn (array $o) => (int) ($o['total'] ?? 0), $revenueOrders));
        $completedCount = count(array_filter($ordersInRange, fn (array $o) => ($o['orderStatus'] ?? '') === 'completed'));

        $stockList = $state['products'];
        usort($stockList, fn (array $a, array $b) => (int) ($a['bakNumber'] ?? 0) <=> (int) ($b['bakNumber'] ?? 0));

        return [
            'orders' => $ordersInRange,
            'count' => count($ordersInRange),
            'revenue' => (int) $revenue,
            'completed' => $completedCount,
            'cancelled' => $cancelledOrders,
            'cancelledCount' => count($cancelledOrders),
            'top' => $topProducts,
            'topProducts' => $topProducts,
            'reasons' => $reasons,
            'stock' => $stockList,
        ];
    }
}
