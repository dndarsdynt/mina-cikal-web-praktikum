<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;
use Carbon\Carbon;

class OrderService
{
    public const ORDER_LABEL = [
        'awaiting_confirmation' => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'preparing' => 'Persiapan',
        'on_the_way' => 'Berangkat',
        'arrived' => 'Tiba',
        'ready_for_pickup' => 'Siap Diambil',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const PAY_LABEL = [
        'pending' => 'Menunggu Pembayaran',
        'awaiting_verification' => 'Menunggu Verifikasi',
        'rejected' => 'Bukti Ditolak',
        'paid' => 'Berhasil',
        'expired' => 'Kedaluwarsa',
    ];

    public const HIST_LABEL = [
        'awaiting_confirmation' => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'preparing' => 'Persiapan',
        'on_the_way' => 'Berangkat',
        'arrived' => 'Tiba',
        'ready_for_pickup' => 'Siap Diambil',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'payment_proof_uploaded' => 'Bukti transfer diunggah pembeli',
        'payment_rejected' => 'Bukti transfer ditolak admin',
        'paid' => 'Pembayaran diverifikasi',
        'reschedule_proposed' => 'Usulan jadwal baru dari admin',
        'reschedule_accepted' => 'Jadwal baru disetujui pembeli',
        'reschedule_rejected' => 'Jadwal baru ditolak pembeli',
        'schedule_changed_by_buyer' => 'Jadwal diubah oleh pembeli',
        'followup_noted' => 'Catatan tindak lanjut WhatsApp',
    ];

    public const STAGE_DETAILS = [
        'awaiting_confirmation' => [
            'icon' => 'clock',
            'label' => 'Menunggu konfirmasi',
            'sub' => 'Menunggu peninjauan pengelola',
        ],
        'confirmed' => [
            'icon' => 'check',
            'label' => 'Dikonfirmasi',
            'sub' => 'Jadwal telah disetujui',
        ],
        'preparing' => [
            'icon' => 'fish',
            'label' => 'Persiapan',
            'sub' => 'Bibit disortir dan dipuasakan di kolam',
        ],
        'on_the_way' => [
            'icon' => 'truck',
            'label' => 'Berangkat',
            'sub' => 'Bibit dalam perjalanan diantar',
        ],
        'ready_for_pickup' => [
            'icon' => 'store',
            'label' => 'Siap Diambil',
            'sub' => 'Bibit siap diambil di kolam Mina Cikal',
        ],
        'arrived' => [
            'icon' => 'pin',
            'label' => 'Tiba',
            'sub' => 'Bibit telah sampai di lokasi tujuan',
        ],
        'completed' => [
            'icon' => 'done',
            'label' => 'Selesai',
            'sub' => 'Pesanan telah selesai',
        ],
    ];

    public function __construct(
        private JsonStateRepository $repo,
        private CartService $cartService,
        private DistanceService $distanceService
    ) {}

    public function findByCode(string $orderCode): ?array
    {
        $state = $this->repo->getState();
        foreach ($state['orders'] as $order) {
            if (($order['orderCode'] ?? $order['id'] ?? null) === $orderCode) {
                return $order;
            }
        }
        return null;
    }

    public function timeline(array $order): array
    {
        if (($order['deliveryMethod'] ?? '') === 'delivery') {
            return [
                'awaiting_confirmation',
                'confirmed',
                'preparing',
                'on_the_way',
                'arrived',
                'completed',
            ];
        }

        return [
            'awaiting_confirmation',
            'confirmed',
            'preparing',
            'ready_for_pickup',
            'completed',
        ];
    }

    public function getStatusBadgeClass(string $orderStatus): string
    {
        if ($orderStatus === 'completed') {
            return 'badge--ok';
        }
        if ($orderStatus === 'cancelled') {
            return 'badge--out';
        }
        return 'badge--pill-brand';
    }

    public function getPaymentBadgeClass(string $paymentStatus): string
    {
        if ($paymentStatus === 'paid') {
            return 'badge--ok';
        }
        if ($paymentStatus === 'expired' || $paymentStatus === 'rejected') {
            return 'badge--out';
        }
        return 'badge--warn';
    }

    public function buildTimelineStages(array $order, string $timeStyle = 'datetime'): array
    {
        $activeKeys = $this->timeline($order);
        $historyMap = [];
        foreach ($order['statusHistory'] ?? [] as $entry) {
            if (!empty($entry['status'])) {
                $historyMap[$entry['status']] = $entry['at'] ?? null;
            }
        }

        $status = $order['orderStatus'] ?? 'awaiting_confirmation';
        $isDone = $status === 'completed';
        $isCancelled = $status === 'cancelled';

        $currentStageIndex = array_search($status, $activeKeys, true);
        if ($currentStageIndex === false) {
            $currentStageIndex = -1;
        }
        if ($isCancelled) {
            $currentStageIndex = -1;
        } elseif ($isDone) {
            $currentStageIndex = count($activeKeys);
        }

        $stages = [];
        foreach ($activeKeys as $index => $key) {
            $isPast = !$isCancelled && ($isDone || $index < $currentStageIndex);
            $isCurrent = !$isCancelled && !$isDone && $index === $currentStageIndex;
            $isPending = $isCancelled || (!$isDone && $index > $currentStageIndex);
            $info = self::STAGE_DETAILS[$key] ?? [];
            $timeIso = $historyMap[$key] ?? null;

            $subtitleText = 'Menunggu tahap sebelumnya';
            if ($isPast) {
                $subtitleText = $info['sub'] ?? 'Selesai';
            } elseif ($isCurrent) {
                $subtitleText = $info['sub'] ?? 'Sedang berlangsung';
            }

            $timeText = $timeIso ? format_date_id($timeIso, $timeStyle) : '—';

            $stages[] = [
                'key' => $key,
                'icon' => $info['icon'] ?? 'check',
                'label' => $info['label'] ?? $key,
                'sub' => $subtitleText,
                'time' => $timeText,
                'isPast' => $isPast,
                'isCurrent' => $isCurrent,
                'isPending' => $isPending,
            ];
        }

        return $stages;
    }

    public function isValidSchedule(?string $dateStr, ?string $timeStr, ?Carbon $now = null): bool
    {
        $now = $now ?? now();
        $validDate = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr ?? '');
        $validTime = (bool) preg_match('/^\d{2}:\d{2}/', $timeStr ?? '');
        $today = $now->format('Y-m-d');

        return $validDate && $validTime && $dateStr >= $today;
    }

    public function proposalPending(array $order): bool
    {
        return order_proposal_pending($order);
    }

    public function nextStatus(array $order): ?string
    {
        $steps = $this->timeline($order);
        $currentIndex = array_search($order['orderStatus'] ?? '', $steps, true);
        if ($currentIndex !== false && $currentIndex >= 1 && $currentIndex < count($steps) - 1) {
            return $steps[$currentIndex + 1];
        }
        return null;
    }

    public function create(array $user, array $input, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $actorKey = 'u:' . $user['id'];

        return $this->repo->transaction(function (array &$state) use ($user, $input, $now, $actorKey): array {
            $cartItems = $this->cartService->hydrateCartItems($state, $actorKey);
            if (empty($cartItems)) {
                return $this->fail('Keranjang kosong.');
            }

            $productIndexMap = [];
            foreach ($state['products'] as $idx => $prod) {
                $productIndexMap[$prod['id']] = $idx;
            }

            $validatedItems = [];
            foreach ($cartItems as $cartItem) {
                $pid = $cartItem['productId'];
                $pIdx = $productIndexMap[$pid] ?? null;
                $product = $pIdx !== null ? $state['products'][$pIdx] : null;
                $check = $this->cartService->checkQuantity($product, $cartItem['quantity']);
                if (!$check['ok']) {
                    return $this->fail($check['error']);
                }
                $validatedItems[] = ['index' => $pIdx, 'product' => $product, 'quantity' => (int) $cartItem['quantity']];
            }

            $settings = $state['settings'];
            $deliveryMethod = $input['deliveryMethod'] ?? '';
            $shippingFee = 0;
            $shippingDetails = [
                'deliveryAddress' => null,
                'pickupLocation' => null,
                'regency' => null,
                'distanceKm' => null,
                'distanceMethod' => null,
            ];

            if ($deliveryMethod === 'delivery') {
                $addr = $input['address'] ?? $input['deliveryAddress'] ?? null;
                $regencyName = ($addr['regency'] ?? null) ?: ($input['regency'] ?? 'Kabupaten Kuningan');
                $fees = $settings['regencyDeliveryFees'] ?? JsonStateRepository::defaultDeliveryFees();

                if ($addr || !empty($input['regency'])) {
                    $shippingFee = (int) ($fees[$regencyName] ?? 50000);
                    $shippingDetails['deliveryAddress'] = $addr;
                    $shippingDetails['regency'] = $regencyName;
                } elseif (!empty($input['location'])) {
                    $zones = $state['shippingZones'] ?? [];
                    $evalRes = $this->distanceService->evaluateDelivery($settings, $zones, $input['location']);
                    if (!$evalRes['available']) {
                        return $this->fail('Pengantaran tidak tersedia untuk alamat ini. Pilih Ambil di Lokasi.');
                    }
                    $shippingFee = (int) $evalRes['fee'];
                    $shippingDetails['deliveryAddress'] = $addr;
                    $shippingDetails['regency'] = $regencyName;
                    $shippingDetails['distanceKm'] = $evalRes['distanceKm'];
                    $shippingDetails['distanceMethod'] = 'straight_line';
                } else {
                    $shippingFee = (int) ($fees[$regencyName] ?? 50000);
                    $shippingDetails['deliveryAddress'] = $addr;
                    $shippingDetails['regency'] = $regencyName;
                }
            } elseif ($deliveryMethod === 'pickup') {
                $shippingFee = 0;
                $shippingDetails['pickupLocation'] = 'Kolam Budidaya Mina Cikal, Cigugur, Kabupaten Kuningan';
            } else {
                return $this->fail('Pilih cara menerima bibit.');
            }

            $subtotal = 0;
            foreach ($validatedItems as $entry) {
                $subtotal += (int) $entry['product']['pricePerFish'] * $entry['quantity'];
            }

            foreach ($validatedItems as $entry) {
                $idx = $entry['index'];
                $state['products'][$idx]['stockCount'] = max(0, (int) $state['products'][$idx]['stockCount'] - $entry['quantity']);
            }

            $orderSequence = count($state['orders']) + 1;
            $sequenceSuffix = $orderSequence > 1 ? (string) $orderSequence : '';
            $nowMs = (int) round($now->getTimestampMs());
            $generatedId = 'MC-' . strtoupper(base_convert((string) $nowMs, 10, 36)) . $sequenceSuffix;
            while ($this->orderCodeExists($state['orders'], $generatedId)) {
                $generatedId .= 'X';
            }

            $orderItems = [];
            foreach ($validatedItems as $entry) {
                $p = $entry['product'];
                $qty = $entry['quantity'];
                $orderItems[] = [
                    'productId' => $p['id'],
                    'productCode' => $p['code'],
                    'type' => $p['type'],
                    'bakNumber' => (int) $p['bakNumber'],
                    'sizeMinCm' => (float) $p['sizeMinCm'],
                    'sizeMaxCm' => (float) $p['sizeMaxCm'],
                    'pricePerFish' => (int) $p['pricePerFish'],
                    'quantity' => $qty,
                    'subtotal' => (int) $p['pricePerFish'] * $qty,
                ];
            }

            $newOrder = [
                'id' => $generatedId,
                'orderCode' => $generatedId,
                'customerId' => $user['id'],
                'items' => $orderItems,
                'subtotal' => $subtotal,
                'deliveryMethod' => $deliveryMethod,
                'shippingFee' => $shippingFee,
                'total' => $subtotal + $shippingFee,
                'deliveryAddress' => $shippingDetails['deliveryAddress'],
                'pickupLocation' => $shippingDetails['pickupLocation'],
                'regency' => $shippingDetails['regency'],
                'distanceKm' => $shippingDetails['distanceKm'],
                'distanceMethod' => $shippingDetails['distanceMethod'],
                'requestedDate' => $input['requestedDate'],
                'requestedTime' => $input['requestedTime'],
                'paymentStatus' => 'pending',
                'orderStatus' => 'awaiting_confirmation',
                'createdAt' => $now->toIso8601String(),
                'paidAt' => null,
                'completedAt' => null,
                'cancelledAt' => null,
                'cancelledBy' => null,
                'cancellationReason' => null,
                'paymentDeadline' => $now->copy()->addDay()->toIso8601String(),
                'statusHistory' => [
                    ['status' => 'awaiting_confirmation', 'at' => $now->toIso8601String()],
                ],
                'rescheduleProposal' => null,
                'needsFollowUp' => false,
                'followUpNote' => null,
                'stockRestored' => false,
            ];

            $state['orders'][] = $newOrder;
            unset($state['carts'][$actorKey]);

            foreach ($state['users'] as $uIdx => $storedUser) {
                if (($storedUser['id'] ?? null) === $user['id']) {
                    if (!empty($input['phone'])) {
                        $state['users'][$uIdx]['phone'] = $input['phone'];
                    }
                    if (!empty($input['name'])) {
                        $state['users'][$uIdx]['name'] = trim($input['name']);
                    }

                    $addresses = $state['users'][$uIdx]['addresses'] ?? [];
                    if ($deliveryMethod === 'delivery' && empty($addresses) && !empty($shippingDetails['deliveryAddress'])) {
                        $addr = $shippingDetails['deliveryAddress'];
                        $state['users'][$uIdx]['addresses'] = [[
                            'id' => 'addr-' . $nowMs,
                            'label' => 'Alamat Utama',
                            'recipientName' => $state['users'][$uIdx]['name'] ?: 'Penerima',
                            'phone' => $state['users'][$uIdx]['phone'] ?: ($input['phone'] ?? ''),
                            'street' => $addr['street'] ?? '',
                            'village' => $addr['village'] ?? '',
                            'district' => $addr['district'] ?? '',
                            'regency' => $addr['regency'] ?? 'Kabupaten Kuningan',
                            'isDefault' => true,
                        ]];
                    }
                    break;
                }
            }

            return ['ok' => true, 'order' => $newOrder];
        });
    }

    public function pay(string|array $orderOrCode, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $now): array {
            $this->sweepInState($state, $now);

            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['orderStatus'] ?? '') === 'cancelled') {
                return $this->fail('Pesanan sudah dibatalkan, jadi tidak bisa dibayar.');
            }
            if (($order['paymentStatus'] ?? '') !== 'pending') {
                return $this->fail('Pesanan ini sudah dibayar.');
            }

            $order['paymentStatus'] = 'paid';
            $order['paidAt'] = $now->toIso8601String();
            $this->appendHistory($order, 'paid', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function uploadPaymentProof(string|array $orderOrCode, array $proofData, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $proofData, $now): array {
            $this->sweepInState($state, $now);

            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['orderStatus'] ?? '') === 'cancelled') {
                return $this->fail('Pesanan sudah dibatalkan, jadi tidak bisa mengunggah bukti transfer.');
            }
            if (($order['paymentStatus'] ?? '') === 'paid') {
                return $this->fail('Pembayaran pesanan ini sudah diverifikasi.');
            }
            if (empty($proofData['url'])) {
                return $this->fail('Pilih foto bukti transfer terlebih dahulu.');
            }
            if (empty($proofData['bankName']) || empty($proofData['bankAccountNumber'])) {
                return $this->fail('Pilih bank tujuan transfer terlebih dahulu.');
            }

            $order['selectedBank'] = [
                'id' => (string) ($proofData['bankId'] ?? ''),
                'bankName' => (string) $proofData['bankName'],
                'bankAccountNumber' => (string) $proofData['bankAccountNumber'],
                'bankAccountHolder' => (string) ($proofData['bankAccountHolder'] ?? 'Suhadi'),
            ];
            $order['paymentProof'] = [
                'url' => (string) $proofData['url'],
                'fileName' => (string) ($proofData['fileName'] ?? 'bukti-transfer.jpg'),
                'uploadedAt' => $now->toIso8601String(),
            ];
            $order['paymentRejectionReason'] = null;
            $order['paymentStatus'] = 'awaiting_verification';
            $this->appendHistory($order, 'payment_proof_uploaded', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function adminVerifyPayment(string|array $orderOrCode, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['orderStatus'] ?? '') === 'cancelled') {
                return $this->fail('Pesanan yang sudah dibatalkan tidak bisa diverifikasi.');
            }
            if (($order['paymentStatus'] ?? '') === 'paid') {
                return $this->fail('Pembayaran pesanan ini sudah diverifikasi.');
            }

            $order['paymentStatus'] = 'paid';
            $order['paidAt'] = $now->toIso8601String();
            $order['paymentVerifiedAt'] = $now->toIso8601String();
            $order['paymentRejectionReason'] = null;
            $this->appendHistory($order, 'paid', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function adminRejectPayment(string|array $orderOrCode, string $reason, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $reason, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['orderStatus'] ?? '') === 'cancelled') {
                return $this->fail('Pesanan sudah dibatalkan.');
            }
            if (($order['paymentStatus'] ?? '') === 'paid') {
                return $this->fail('Pembayaran yang sudah terverifikasi tidak bisa ditolak.');
            }

            $cleanReason = trim($reason);
            if ($cleanReason === '') {
                return $this->fail('Isi alasan penolakan bukti transfer.');
            }

            $order['paymentStatus'] = 'rejected';
            $order['paymentRejectionReason'] = $cleanReason;
            $this->appendHistory($order, 'payment_rejected', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function cancelByBuyer(string|array $orderOrCode, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (!in_array($order['orderStatus'] ?? '', ['awaiting_confirmation', 'confirmed'], true)) {
                return $this->fail('Pesanan tidak bisa dibatalkan lagi karena sudah masuk tahap persiapan atau selesai.');
            }

            $this->cancelOrderInState($state, $idx, 'Dibatalkan oleh pembeli', $now);
            return ['ok' => true, 'order' => $state['orders'][$idx]];
        });
    }

    public function sweep(?Carbon $now = null): bool
    {
        $now = $now ?? now();
        $path = $this->repo->filePath();
        if (!file_exists($path)) {
            $this->repo->getState();
        }

        return $this->repo->transaction(function (array &$state) use ($now): bool {
            return $this->sweepInState($state, $now);
        });
    }

    public function adminConfirm(string|array $orderOrCode, array $opts = [], ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $opts, $now): array {
            $this->sweepInState($state, $now);

            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['orderStatus'] ?? '') !== 'awaiting_confirmation') {
                return $this->fail('Pesanan ini tidak sedang menunggu konfirmasi.');
            }
            if (($order['paymentStatus'] ?? '') !== 'paid') {
                return $this->fail('Pesanan belum dibayar, jadi belum bisa dikonfirmasi.');
            }
            if ($this->proposalPending($order)) {
                return $this->fail('Masih menunggu persetujuan pembeli atas jadwal baru.');
            }

            if (!empty($opts['date'])) {
                if (!$this->isValidSchedule($opts['date'], $opts['time'] ?? '', $now)) {
                    return $this->fail('Isi tanggal (mulai hari ini) dan jam dengan benar.');
                }
                $order['requestedDate'] = $opts['date'];
                $order['requestedTime'] = $opts['time'];
            }

            $order['needsFollowUp'] = false;
            $order['orderStatus'] = 'confirmed';
            $this->appendHistory($order, 'confirmed', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function adminCancel(string|array $orderOrCode, string $reason, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            return $this->fail('Isi alasan pembatalan.');
        }

        return $this->repo->transaction(function (array &$state) use ($code, $cleanReason, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (!in_array($order['orderStatus'] ?? '', ['awaiting_confirmation', 'confirmed', 'preparing'], true)) {
                return $this->fail('Pesanan ini tidak bisa dibatalkan lagi.');
            }

            $order['cancelledBy'] = 'admin';
            $order['needsFollowUp'] = false;
            $this->cancelOrderInState($state, $idx, $cleanReason, $now);

            return ['ok' => true, 'order' => $state['orders'][$idx]];
        });
    }

    public function proposeReschedule(string|array $orderOrCode, string $newDate, string $newTime, string $note = '', ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $newDate, $newTime, $note, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['orderStatus'] ?? '') !== 'awaiting_confirmation') {
                return $this->fail('Jadwal baru hanya bisa ditawarkan sebelum pesanan dikonfirmasi.');
            }
            if ($this->proposalPending($order)) {
                return $this->fail('Masih ada usulan jadwal yang menunggu jawaban pembeli.');
            }
            if (!$this->isValidSchedule($newDate, $newTime, $now)) {
                return $this->fail('Isi tanggal (mulai hari ini) dan jam dengan benar.');
            }

            $order['rescheduleProposal'] = [
                'date' => $newDate,
                'time' => $newTime,
                'note' => trim($note),
                'status' => 'pending',
                'proposedAt' => $now->toIso8601String(),
            ];
            $order['needsFollowUp'] = false;
            $this->appendHistory($order, 'reschedule_proposed', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function respondReschedule(string|array $orderOrCode, bool|string $accepted, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $accepted, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (!$this->proposalPending($order)) {
                return $this->fail('Tidak ada usulan jadwal yang menunggu jawaban.');
            }

            $isAccepted = $accepted === true || $accepted === 'accept' || $accepted === 'yes' || $accepted === '1' || $accepted === 1;
            $proposal = $order['rescheduleProposal'];

            if ($isAccepted) {
                $proposal['status'] = 'accepted';
                $order['rescheduleProposal'] = $proposal;
                $order['requestedDate'] = $proposal['date'];
                $order['requestedTime'] = $proposal['time'];
                $this->appendHistory($order, 'reschedule_accepted', $now);

                if (($order['paymentStatus'] ?? '') === 'paid' && ($order['orderStatus'] ?? '') === 'awaiting_confirmation') {
                    $order['orderStatus'] = 'confirmed';
                    $this->appendHistory($order, 'confirmed', $now);
                }
            } else {
                $proposal['status'] = 'rejected';
                $order['rescheduleProposal'] = $proposal;
                $order['needsFollowUp'] = true;
                $this->appendHistory($order, 'reschedule_rejected', $now);
            }

            return ['ok' => true, 'order' => $order];
        });
    }

    public function rescheduleByBuyer(string|array $orderOrCode, array $user, string $newDate, string $newTime, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $user, $newDate, $newTime, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['customerId'] ?? null) !== ($user['id'] ?? null)) {
                return $this->fail('Akses ditolak.');
            }
            if (!in_array($order['orderStatus'] ?? '', ['awaiting_confirmation', 'confirmed', 'preparing'], true)) {
                return $this->fail('Jadwal hanya bisa diubah selagi pesanan masih disiapkan.');
            }

            $today = $now->format('Y-m-d');
            if ($newDate === '' || $newDate < $today) {
                return $this->fail('Pilih tanggal mulai hari ini.');
            }
            if ($newTime === '') {
                return $this->fail('Pilih jam penerimaan.');
            }

            $order['requestedDate'] = $newDate;
            $order['requestedTime'] = $newTime;
            $this->appendHistory($order, 'schedule_changed_by_buyer', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function recordFollowUp(string|array $orderOrCode, string $note, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $note, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (empty($order['needsFollowUp'])) {
                return $this->fail('Pesanan ini tidak memerlukan tindak lanjut.');
            }

            $cleanNote = trim($note);
            if ($cleanNote === '') {
                return $this->fail('Isi catatan hasil pembicaraan.');
            }

            $order['followUpNote'] = $cleanNote;
            $this->appendHistory($order, 'followup_noted', $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    public function adminAdvance(string|array $orderOrCode, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $code = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        return $this->repo->transaction(function (array &$state) use ($code, $now): array {
            $idx = $this->findOrderIndex($state['orders'], $code);
            if ($idx === null) {
                return $this->fail('Pesanan tidak ditemukan.');
            }

            $order = &$state['orders'][$idx];
            if (($order['paymentStatus'] ?? '') !== 'paid') {
                return $this->fail('Pesanan belum dibayar.');
            }

            $next = $this->nextStatus($order);
            if (!$next) {
                return $this->fail('Tidak ada tahap berikutnya.');
            }

            $order['orderStatus'] = $next;
            if ($next === 'completed') {
                $order['completedAt'] = $now->toIso8601String();
            }
            $this->appendHistory($order, $next, $now);

            return ['ok' => true, 'order' => $order];
        });
    }

    private function sweepInState(array &$state, Carbon $now): bool
    {
        $changed = false;

        foreach ($state['orders'] as $idx => &$order) {
            $orderStatus = $order['orderStatus'] ?? '';
            $paymentStatus = $order['paymentStatus'] ?? '';
            $deadline = $order['paymentDeadline'] ?? null;

            if ($orderStatus !== 'cancelled' && $paymentStatus === 'pending' && $deadline) {
                if (Carbon::parse($deadline)->lessThanOrEqualTo($now)) {
                    $order['paymentStatus'] = 'expired';
                    $this->cancelOrderInState($state, $idx, 'Pembayaran melewati batas 24 jam', $now);
                    $changed = true;
                    continue;
                }
            }

            if (in_array($orderStatus, ['arrived', 'ready_for_pickup'], true)) {
                $history = array_reverse($order['statusHistory'] ?? []);
                $lastArrival = null;
                foreach ($history as $entry) {
                    if (($entry['status'] ?? null) === $orderStatus) {
                        $lastArrival = $entry;
                        break;
                    }
                }

                if ($lastArrival && !empty($lastArrival['at'])) {
                    $dueAt = Carbon::parse($lastArrival['at'])->addDay();
                    if ($dueAt->lessThanOrEqualTo($now)) {
                        $order['orderStatus'] = 'completed';
                        $order['completedAt'] = $dueAt->toIso8601String();
                        $this->appendHistory($order, 'completed', $dueAt);
                        $changed = true;
                    }
                }
            }
        }
        unset($order);

        return $changed;
    }

    private function cancelOrderInState(array &$state, int $orderIdx, string $reason, Carbon $now): void
    {
        $order = &$state['orders'][$orderIdx];
        $order['orderStatus'] = 'cancelled';
        $order['cancellationReason'] = $reason;
        $order['cancelledAt'] = $now->toIso8601String();
        $this->appendHistory($order, 'cancelled', $now);

        if (empty($order['stockRestored'])) {
            $items = $order['items'] ?? [];
            foreach ($items as $item) {
                $pid = $item['productId'] ?? $item['productCode'] ?? null;
                $qty = (int) ($item['quantity'] ?? 0);
                if (!$pid || $qty <= 0) {
                    continue;
                }
                foreach ($state['products'] as $pIdx => $prod) {
                    if (($prod['id'] ?? null) === $pid || ($prod['code'] ?? null) === $pid) {
                        $state['products'][$pIdx]['stockCount'] = (int) $prod['stockCount'] + $qty;
                        break;
                    }
                }
            }
            $order['stockRestored'] = true;
        }
    }

    private function appendHistory(array &$order, string $status, Carbon $at): void
    {
        $history = $order['statusHistory'] ?? [];
        $history[] = [
            'status' => $status,
            'at' => $at->toIso8601String(),
        ];
        $order['statusHistory'] = $history;
    }

    private function findOrderIndex(array $orders, string $code): ?int
    {
        foreach ($orders as $idx => $order) {
            if (($order['orderCode'] ?? $order['id'] ?? null) === $code) {
                return $idx;
            }
        }
        return null;
    }

    private function orderCodeExists(array $orders, string $code): bool
    {
        return $this->findOrderIndex($orders, $code) !== null;
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'error' => $message, 'reason' => $message];
    }
}
