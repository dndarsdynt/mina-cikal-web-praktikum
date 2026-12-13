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

    public function uploadProof(Request $request, string $orderCode): JsonResponse
    {
        $user = $this->authService->currentUser();
        $order = $this->orderService->findByCode($orderCode);

        if (!$order || (!$this->authService->isAdmin($user) && ($order['customerId'] ?? null) !== ($user['id'] ?? null))) {
            return response()->json(['ok' => false, 'reason' => 'Pesanan tidak ditemukan.'], 404);
        }

        if (!$request->hasFile('proof')) {
            return response()->json(['ok' => false, 'reason' => 'Pilih foto bukti transfer terlebih dahulu.'], 422);
        }

        $file = $request->file('proof');
        if (!$file->isValid() || !str_starts_with((string) $file->getMimeType(), 'image/')) {
            return response()->json(['ok' => false, 'reason' => 'File harus berupa gambar (JPG/PNG/WEBP).'], 422);
        }

        $uploadDir = public_path('uploads/proofs');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', $orderCode);
        $filename = $safeCode . '-' . time() . '.' . $ext;
        $file->move($uploadDir, $filename);

        $result = $this->orderService->uploadPaymentProof($orderCode, [
            'bankId' => (string) $request->input('bankId', ''),
            'bankName' => trim((string) $request->input('bankName', '')),
            'bankAccountNumber' => trim((string) $request->input('bankAccountNumber', '')),
            'bankAccountHolder' => trim((string) $request->input('bankAccountHolder', 'Suhadi')),
            'url' => '/uploads/proofs/' . $filename,
            'fileName' => $file->getClientOriginalName(),
        ]);

        if (!$result['ok']) {
            return response()->json($result, 422);
        }

        return response()->json([
            'ok' => true,
            'order' => $result['order'],
            'proofUrl' => '/uploads/proofs/' . $filename,
            'redirect' => route('pesanan.show', $result['order']['orderCode']),
        ]);
    }
}
