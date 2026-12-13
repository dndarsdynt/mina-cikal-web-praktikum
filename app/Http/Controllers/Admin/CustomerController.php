<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\JsonStateRepository;
use App\Services\OrderService;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private JsonStateRepository $repo) {}

    public function index(): View
    {
        $state = $this->repo->getState();
        $customers = array_values(array_filter($state['users'], fn (array $u) => ($u['role'] ?? '') !== 'admin'));

        $ordersByCustomer = [];
        foreach ($state['orders'] as $o) {
            $cid = $o['customerId'] ?? '';
            $ordersByCustomer[$cid][] = $o;
        }

        $totalSpentAll = 0;
        $activeBuyersCount = 0;

        $customerRows = array_map(function (array $customer) use ($ordersByCustomer, &$totalSpentAll, &$activeBuyersCount): array {
            $orders = $ordersByCustomer[$customer['id']] ?? [];
            usort($orders, fn (array $a, array $b) => strcmp((string) ($b['createdAt'] ?? ''), (string) ($a['createdAt'] ?? '')));

            $spent = 0;
            foreach ($orders as $o) {
                if (($o['paymentStatus'] ?? '') === 'paid' && ($o['orderStatus'] ?? '') !== 'cancelled') {
                    $spent += (int) ($o['total'] ?? 0);
                }
            }

            $totalSpentAll += $spent;
            if ($spent > 0) {
                $activeBuyersCount++;
            }

            $addresses = $customer['addresses'] ?? [];
            $defaultAddress = null;
            foreach ($addresses as $a) {
                if (!empty($a['isDefault'])) {
                    $defaultAddress = $a;
                    break;
                }
            }
            if (!$defaultAddress && !empty($addresses)) {
                $defaultAddress = $addresses[0];
            }

            $primaryAddress = '-';
            if ($defaultAddress) {
                $primaryAddress = format_address([
                    'street' => $defaultAddress['street'] ?? '',
                    'village' => $defaultAddress['village'] ?? '',
                    'district' => $defaultAddress['district'] ?? '',
                    'regency' => $defaultAddress['regency'] ?? '',
                ]);
            } else {
                foreach ($orders as $o) {
                    if (!empty($o['deliveryAddress'])) {
                        $primaryAddress = format_address($o['deliveryAddress']);
                        break;
                    }
                }
            }

            return [
                'user' => $customer,
                'orders' => $orders,
                'totalSpent' => $spent,
                'primaryAddress' => $primaryAddress,
            ];
        }, $customers);

        return view('admin.pelanggan', [
            'customers' => $customerRows,
            'totalCustomers' => count($customers),
            'activeBuyersCount' => $activeBuyersCount,
            'totalSpentAll' => $totalSpentAll,
            'orderLabels' => OrderService::ORDER_LABEL,
        ]);
    }
}
