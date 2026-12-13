<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\JsonStateRepository;
use App\Services\OrderService;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private OrderService $orderService
    ) {}

    public function index(): View
    {
        $todayStr = now()->format('Y-m-d');
        $state = $this->repo->getState();

        $usersById = [];
        foreach ($state['users'] as $u) {
            $usersById[$u['id']] = $u;
        }

        $activeOrders = [];
        foreach ($state['orders'] as $o) {
            if (!in_array($o['orderStatus'] ?? '', ['cancelled', 'completed'], true)) {
                $o['customer'] = $usersById[$o['customerId'] ?? ''] ?? null;
                $activeOrders[] = $o;
            }
        }

        usort($activeOrders, fn (array $a, array $b) => strcmp(
            (string) (($a['requestedDate'] ?? '') . ($a['requestedTime'] ?? '')),
            (string) (($b['requestedDate'] ?? '') . ($b['requestedTime'] ?? ''))
        ));

        $kpis = [
            'total' => count($activeOrders),
            'today' => count(array_filter($activeOrders, fn (array $o) => ($o['requestedDate'] ?? '') === $todayStr)),
            'delivery' => count(array_filter($activeOrders, fn (array $o) => ($o['deliveryMethod'] ?? '') === 'delivery')),
            'pickup' => count(array_filter($activeOrders, fn (array $o) => ($o['deliveryMethod'] ?? '') === 'pickup')),
        ];

        return view('admin.jadwal-pengiriman', [
            'orders' => $activeOrders,
            'kpis' => $kpis,
            'todayStr' => $todayStr,
            'orderService' => $this->orderService,
        ]);
    }
}
