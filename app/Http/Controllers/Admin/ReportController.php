<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reportService,
        private OrderService $orderService
    ) {}

    public function index(Request $request): View
    {
        $preset = (string) $request->query('preset', 'all');
        $fromStr = $request->query('from');
        $toStr = $request->query('to');

        [$from, $to] = $this->reportService->range($preset, now(), $fromStr, $toStr);
        $report = $this->reportService->build($from, $to);

        return view('admin.laporan', [
            'preset' => $preset,
            'fromStr' => $fromStr,
            'toStr' => $toStr,
            'report' => $report,
            'orderService' => $this->orderService,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $preset = (string) $request->query('preset', 'all');
        $fromStr = $request->query('from');
        $toStr = $request->query('to');

        [$from, $to] = $this->reportService->range($preset, now(), $fromStr, $toStr);
        $report = $this->reportService->build($from, $to);

        $ordersPayload = array_map(function (array $order): array {
            $payStatus = $order['paymentStatus'] ?? 'pending';
            $ordStatus = $order['orderStatus'] ?? 'awaiting_confirmation';

            return [
                'orderCode' => $order['orderCode'],
                'dateFormatted' => format_date_id($order['createdAt'] ?? null),
                'customerName' => $order['customer']['name'] ?? '-',
                'totalFormatted' => format_rupiah($order['total'] ?? 0),
                'paymentStatus' => $payStatus,
                'payBadgeClass' => $this->orderService->getPaymentBadgeClass($payStatus),
                'payLabel' => OrderService::PAY_LABEL[$payStatus] ?? $payStatus,
                'orderStatus' => $ordStatus,
                'statusBadgeClass' => $this->orderService->getStatusBadgeClass($ordStatus),
                'statusLabel' => OrderService::ORDER_LABEL[$ordStatus] ?? $ordStatus,
                'detailUrl' => route('admin.pesanan.show', $order['orderCode']),
            ];
        }, $report['orders']);

        $topPayload = array_map(function (array $item): array {
            return [
                'jenisLabel' => format_jenis($item['type']),
                'bakNumber' => $item['bakNumber'],
                'quantityFormatted' => format_num($item['quantity']),
                'revenueFormatted' => format_rupiah($item['revenue']),
            ];
        }, $report['top']);

        $stockPayload = array_map(function (array $product): array {
            return [
                'bakNumber' => (int) ($product['bakNumber'] ?? 0),
                'jenisLabel' => format_jenis($product['type'] ?? 'mutiara'),
                'sizeLabel' => format_size($product['sizeMinCm'] ?? 0, $product['sizeMaxCm'] ?? 0),
                'stockFormatted' => format_num($product['stockCount'] ?? 0),
                'active' => !empty($product['active']),
            ];
        }, $report['stock']);

        return response()->json([
            'ok' => true,
            'count' => $report['count'],
            'revenueFormatted' => format_rupiah($report['revenue']),
            'completed' => $report['completed'],
            'cancelledCount' => $report['cancelledCount'],
            'orders' => $ordersPayload,
            'top' => $topPayload,
            'stock' => $stockPayload,
            'reasons' => $report['reasons'],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse|JsonResponse
    {
        $preset = (string) $request->query('preset', 'all');
        $fromStr = $request->query('from');
        $toStr = $request->query('to');

        [$from, $to] = $this->reportService->range($preset, now(), $fromStr, $toStr);
        $report = $this->reportService->build($from, $to);

        $filename = 'laporan_penjualan_minacikal_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID Pesanan',
                'Tanggal',
                'Nama Pelanggan',
                'Metode',
                'Total Belanja (Rp)',
                'Status Bayar',
                'Status Pesanan',
            ]);

            foreach ($report['orders'] as $order) {
                $createdDate = !empty($order['createdAt']) ? Carbon::parse($order['createdAt'])->format('Y-m-d') : '';
                fputcsv($out, [
                    $order['orderCode'],
                    $createdDate,
                    $order['customer']['name'] ?? 'Pelanggan',
                    ($order['deliveryMethod'] ?? '') === 'delivery' ? 'Diantar' : 'Ambil di Kolam',
                    $order['total'] ?? 0,
                    OrderService::PAY_LABEL[$order['paymentStatus'] ?? ''] ?? ($order['paymentStatus'] ?? ''),
                    OrderService::ORDER_LABEL[$order['orderStatus'] ?? ''] ?? ($order['orderStatus'] ?? ''),
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
