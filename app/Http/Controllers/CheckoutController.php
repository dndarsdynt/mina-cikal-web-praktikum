<?php

namespace App\Http\Controllers;

use App\Repositories\JsonStateRepository;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private AuthService $authService,
        private CartService $cartService,
        private OrderService $orderService
    ) {}

    public function index(): View
    {
        $user = $this->authService->currentUser();
        $settings = $this->repo->getSettings();
        $guestKey = $this->cartService->getGuestKey();

        $blockedReason = null;
        if ($this->authService->isAdmin($user)) {
            $blockedReason = 'admin';
        }

        $cartItems = $this->cartService->getItems($user, $guestKey);
        $hasInvalidItem = false;
        foreach ($cartItems as $item) {
            if (!$this->cartService->checkQuantity($item['product'], $item['quantity'])['ok']) {
                $hasInvalidItem = true;
                break;
            }
        }

        if (!$blockedReason && (empty($cartItems) || $hasInvalidItem)) {
            $blockedReason = 'invalid';
        }

        $supportedRegencies = $settings['supportedRegencies'] ?? ['Kabupaten Kuningan', 'Kabupaten Cirebon'];
        $regencyFees = $settings['regencyDeliveryFees'] ?? JsonStateRepository::defaultDeliveryFees();

        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += (int) ($item['product']['pricePerFish'] ?? 0) * (int) $item['quantity'];
        }

        return view('checkout', [
            'user' => $user,
            'settings' => $settings,
            'blockedReason' => $blockedReason,
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'supportedRegencies' => $supportedRegencies,
            'regencyFees' => $regencyFees,
            'addresses' => $user['addresses'] ?? [],
            'tomorrowDate' => now()->addDay()->format('Y-m-d'),
            'timeOptions' => [
                '08.00–10.00 WIB',
                '10.00–12.00 WIB',
                '13.00–15.00 WIB',
                '15.00–17.00 WIB',
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->authService->currentUser();
        if ($this->authService->isAdmin($user)) {
            return response()->json([
                'ok' => false,
                'error' => 'Akun admin tidak dapat memesan.',
            ], 403);
        }

        $method = (string) $request->input('method', '');
        $phone = preg_replace('/[\s-]+/', '', (string) $request->input('phone', ''));
        $name = trim((string) $request->input('name', ''));
        $date = trim((string) $request->input('date', ''));
        $time = trim((string) $request->input('time', ''));
        $tomorrow = now()->addDay()->format('Y-m-d');

        $address = [
            'street' => trim((string) $request->input('street', '')),
            'village' => trim((string) $request->input('village', '')),
            'district' => trim((string) $request->input('district', '')),
            'regency' => trim((string) $request->input('regency', '')),
        ];

        $errors = [];
        if (!preg_match('/^\+?\d{9,15}$/', $phone)) {
            $errors['phone'] = 'Isi nomor telepon dengan angka, 9 sampai 15 digit.';
        }
        if (!in_array($method, ['delivery', 'pickup'], true)) {
            $errors['method'] = 'Pilih cara menerima bibit.';
        }
        if ($method === 'delivery') {
            if ($address['street'] === '') {
                $errors['street'] = 'Alamat belum dilengkapi. Isi nama jalan / patokan penerima.';
            }
            if ($address['village'] === '') {
                $errors['village'] = 'Isi desa/kelurahan penerima.';
            }
            if ($address['district'] === '') {
                $errors['district'] = 'Isi kecamatan penerima.';
            }
            if ($address['regency'] === '') {
                $errors['regency'] = 'Pilih kabupaten/kota.';
            }
        }
        if ($date === '' || $date < $tomorrow) {
            $errors['date'] = 'Pilih tanggal mulai besok.';
        }
        if ($time === '') {
            $errors['time'] = 'Pilih jam.';
        }

        if (!empty($errors)) {
            return response()->json(['ok' => false, 'errors' => $errors], 422);
        }

        $result = $this->orderService->create($user, [
            'name' => $name,
            'phone' => $phone,
            'deliveryMethod' => $method,
            'address' => $address,
            'requestedDate' => $date,
            'requestedTime' => $time,
        ]);

        if (!$result['ok']) {
            return response()->json(['ok' => false, 'error' => $result['error']], 422);
        }

        return response()->json([
            'ok' => true,
            'orderCode' => $result['order']['orderCode'],
            'redirect' => route('pembayaran.show', $result['order']['orderCode']),
        ]);
    }
}
