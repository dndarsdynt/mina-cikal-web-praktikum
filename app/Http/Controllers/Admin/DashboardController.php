<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\JsonStateRepository;
use App\Services\OrderService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private ReportService $reportService,
        private OrderService $orderService
    ) {}

    public function index(): View
    {
        $state = $this->repo->getState();
        $settings = $state['settings'];

        $products = $state['products'];
        usort($products, fn (array $a, array $b) => (int) ($a['bakNumber'] ?? 0) <=> (int) ($b['bakNumber'] ?? 0));

        $usersById = [];
        foreach ($state['users'] as $u) {
            $usersById[$u['id']] = $u;
        }

        $orders = array_map(function (array $o) use ($usersById): array {
            $o['customer'] = $usersById[$o['customerId'] ?? ''] ?? null;
            return $o;
        }, $state['orders']);

        $lowThreshold = (int) ($settings['lowStockThreshold'] ?? 1000);

        $warnings = [];
        $hasCoords = is_numeric($settings['latitude'] ?? null) && is_numeric($settings['longitude'] ?? null);
        $fees = $settings['regencyDeliveryFees'] ?? [];
        $hasRegencies = is_array($fees) && count($fees) > 0;

        if (!$hasCoords || !$hasRegencies) {
            $missingParts = array_filter([
                !$hasCoords ? 'koordinat usaha' : null,
                !$hasRegencies ? 'tarif wilayah pengiriman' : null,
            ]);
            $warnings[] = [
                'message' => 'Pengiriman belum aktif: ' . implode(' dan ', $missingParts) . ' belum diatur.',
                'href' => route('admin.pengaturan'),
            ];
        }
        if (empty($settings['whatsappNumber'])) {
            $warnings[] = [
                'message' => 'Nomor WhatsApp belum diatur.',
                'href' => route('admin.pengaturan'),
            ];
        }
        if (empty($products)) {
            $warnings[] = [
                'message' => 'Belum ada produk di katalog.',
                'href' => route('admin.produk'),
            ];
        }

        [$todayStart, $todayEnd] = $this->reportService->range('today', now());
        $todayReport = $this->reportService->build($todayStart, $todayEnd);

        $waitingOrders = array_values(array_filter(
            $orders,
            fn (array $o) => ($o['orderStatus'] ?? '') === 'awaiting_confirmation'
                && ($o['paymentStatus'] ?? '') === 'paid'
                && !$this->orderService->proposalPending($o)
        ));
        $followUpOrders = array_values(array_filter($orders, fn (array $o) => !empty($o['needsFollowUp'])));
        $lowStockProducts = array_values(array_filter($products, fn (array $p) => !empty($p['active']) && (int) ($p['stockCount'] ?? 0) <= $lowThreshold));
        $pendingSchedules = array_values(array_filter(
            $orders,
            fn (array $o) => $this->orderService->proposalPending($o)
                || (($o['orderStatus'] ?? '') === 'confirmed' && ($o['deliveryMethod'] ?? '') === 'delivery')
        ));

        $dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $last7Days = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $targetDate = now()->subDays($offset);
            $dayStart = $targetDate->copy()->startOfDay();
            $dayEnd = $dayStart->copy()->addDay();

            $dailyCount = 0;
            foreach ($orders as $o) {
                if (!empty($o['createdAt'])) {
                    $dt = Carbon::parse($o['createdAt']);
                    if ($dt->gte($dayStart) && $dt->lt($dayEnd)) {
                        $dailyCount++;
                    }
                }
            }

            $last7Days[] = [
                'label' => $dayLabels[$targetDate->dayOfWeek],
                'count' => $dailyCount,
            ];
        }

        $totalChartOrders = array_sum(array_column($last7Days, 'count'));
        $maxChartCount = max(array_merge([5], array_column($last7Days, 'count')));

        $actionItems = [];
        if (count($waitingOrders) > 0) {
            $actionItems[] = [
                'title' => count($waitingOrders) . ' pesanan baru',
                'desc' => 'Telah dibayar & menunggu konfirmasi jadwal',
                'link' => route('admin.pesanan', ['g' => 'tindakan']),
            ];
        }
        if (count($followUpOrders) > 0) {
            $actionItems[] = [
                'title' => count($followUpOrders) . ' tindak lanjut WhatsApp',
                'desc' => 'Perlu koordinasi langsung via chat',
                'link' => route('admin.pesanan', ['g' => 'tindakan']),
            ];
        }
        if (count($lowStockProducts) > 0) {
            $actionItems[] = [
                'title' => count($lowStockProducts) . ' produk menipis',
                'desc' => 'Stok berada di bawah batas ' . format_num($lowThreshold) . ' ekor',
                'link' => route('admin.produk'),
            ];
        }
        if (count($pendingSchedules) > 0) {
            $actionItems[] = [
                'title' => count($pendingSchedules) . ' pengantaran / usulan jadwal',
                'desc' => 'Pantau kesiapan bibit & rute kurir',
                'link' => route('admin.jadwal'),
            ];
        }

        $recentOrders = $orders;
        usort($recentOrders, fn (array $a, array $b) => strcmp((string) ($b['createdAt'] ?? ''), (string) ($a['createdAt'] ?? '')));
        $recentOrders = array_slice($recentOrders, 0, 5);

        $lowestProducts = array_values(array_filter($products, fn (array $p) => !empty($p['active'])));
        usort($lowestProducts, fn (array $a, array $b) => (int) ($a['stockCount'] ?? 0) <=> (int) ($b['stockCount'] ?? 0));
        $lowestProducts = array_slice($lowestProducts, 0, 4);

        $upcomingOrders = array_values(array_filter($orders, fn (array $o) => !in_array($o['orderStatus'] ?? '', ['completed', 'cancelled'], true)));
        usort($upcomingOrders, fn (array $a, array $b) => strcmp(
            (string) (($a['requestedDate'] ?? '') . ($a['requestedTime'] ?? '')),
            (string) (($b['requestedDate'] ?? '') . ($b['requestedTime'] ?? ''))
        ));
        $upcomingOrders = array_slice($upcomingOrders, 0, 4);

        return view('admin.ringkasan', [
            'warnings' => $warnings,
            'todayReport' => $todayReport,
            'totalOrdersCount' => count($orders),
            'waitingOrdersCount' => count($waitingOrders),
            'lowStockCount' => count($lowStockProducts),
            'lowThreshold' => $lowThreshold,
            'last7Days' => $last7Days,
            'totalChartOrders' => $totalChartOrders,
            'maxChartCount' => $maxChartCount,
            'actionItems' => $actionItems,
            'recentOrders' => $recentOrders,
            'lowestProducts' => $lowestProducts,
            'upcomingOrders' => $upcomingOrders,
            'orderService' => $this->orderService,
        ]);
    }
}
