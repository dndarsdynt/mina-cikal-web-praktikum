<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\JsonStateRepository;
use App\Services\DemoDataService;
use App\Services\DistanceService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private DistanceService $distanceService,
        private GeocodingService $geocodingService,
        private DemoDataService $demoDataService
    ) {}

    public function index(): View
    {
        $settings = $this->repo->getSettings();
        $fees = $settings['regencyDeliveryFees'] ?? JsonStateRepository::defaultDeliveryFees();

        return view('admin.pengaturan', [
            'settings' => $settings,
            'feeKuningan' => $fees['Kabupaten Kuningan'] ?? 50000,
            'feeCirebon' => $fees['Kabupaten Cirebon'] ?? 75000,
        ]);
    }

    public function updateBusiness(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        $address = trim((string) $request->input('address', ''));
        $operatingHours = trim((string) $request->input('operatingHours', ''));
        $waRaw = preg_replace('/[\s-]+/', '', trim((string) $request->input('whatsappNumber', '')));
        if (str_starts_with($waRaw, '0')) {
            $waRaw = '62' . substr($waRaw, 1);
        }

        $latText = str_replace(',', '.', trim((string) $request->input('latitude', '')));
        $lngText = str_replace(',', '.', trim((string) $request->input('longitude', '')));
        $thresholdText = trim((string) $request->input('lowStockThreshold', ''));

        $errors = [];
        $warningNote = '';

        if ($name === '') {
            $errors['name'] = 'Isi nama usaha.';
        }

        if ($waRaw !== '' && !preg_match('/^\d{9,15}$/', $waRaw)) {
            $errors['whatsappNumber'] = 'Gunakan angka saja, 9 sampai 15 digit (contoh: 0812... atau 628...).';
        }

        $parsedLat = null;
        $parsedLng = null;
        if ($latText !== '' || $lngText !== '') {
            $parsedLat = is_numeric($latText) ? (float) $latText : null;
            $parsedLng = is_numeric($lngText) ? (float) $lngText : null;

            if ($latText === '' || $lngText === '' || !$this->distanceService->validCoord($parsedLat, $parsedLng)) {
                $errors['latitude'] = 'Isi latitude (−90 sampai 90) dan longitude (−180 sampai 180) dengan angka.';
            } elseif ($parsedLat < -11 || $parsedLat > 6 || $parsedLng < 95 || $parsedLng > 141) {
                $warningNote = 'Koordinat berada di luar wilayah Indonesia. Pastikan latitude dan longitude tidak tertukar.';
            }
        }

        if ($thresholdText !== '') {
            $thresholdInt = filter_var($thresholdText, FILTER_VALIDATE_INT);
            if ($thresholdInt === false || $thresholdInt < 0) {
                $errors['lowStockThreshold'] = 'Isi dengan angka bulat, minimal 0.';
            }
        } else {
            $thresholdInt = null;
        }

        if (!empty($errors)) {
            return response()->json([
                'ok' => false,
                'errors' => $errors,
                'message' => 'Periksa kolom yang bertanda salah.',
            ], 422);
        }

        $this->repo->transaction(function (array &$state) use (
            $name, $address, $operatingHours, $waRaw, $parsedLat, $parsedLng, $thresholdInt
        ): void {
            $state['settings']['name'] = $name;
            $state['settings']['address'] = $address;
            $state['settings']['operatingHours'] = $operatingHours;
            $state['settings']['whatsappNumber'] = $waRaw;
            $state['settings']['latitude'] = $parsedLat;
            $state['settings']['longitude'] = $parsedLng;
            $state['settings']['lowStockThreshold'] = $thresholdInt;
        });

        return response()->json([
            'ok' => true,
            'message' => 'Pengaturan berhasil disimpan. ' . $warningNote,
        ]);
    }

    public function geocode(Request $request): JsonResponse
    {
        $address = trim((string) $request->input('address', ''));
        if ($address === '') {
            return response()->json(['ok' => false, 'message' => 'Tuliskan alamat lengkap usaha terlebih dahulu.'], 422);
        }

        $result = $this->geocodingService->search($address);
        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function updateRegencyFees(Request $request): JsonResponse
    {
        $kuninganRaw = $request->input('fee_kuningan');
        $cirebonRaw = $request->input('fee_cirebon');

        if (!is_numeric($kuninganRaw) || (int) $kuninganRaw < 0) {
            return response()->json([
                'ok' => false,
                'message' => 'Tarif ongkir Kabupaten Kuningan harus angka valid (minimal Rp0).',
            ], 422);
        }

        if (!is_numeric($cirebonRaw) || (int) $cirebonRaw < 0) {
            return response()->json([
                'ok' => false,
                'message' => 'Tarif ongkir Kabupaten Cirebon harus angka valid (minimal Rp0).',
            ], 422);
        }

        $this->repo->transaction(function (array &$state) use ($kuninganRaw, $cirebonRaw): void {
            $state['settings']['supportedRegencies'] = ['Kabupaten Kuningan', 'Kabupaten Cirebon'];
            $state['settings']['regencyDeliveryFees'] = [
                'Kabupaten Kuningan' => (int) $kuninganRaw,
                'Kabupaten Cirebon' => (int) $cirebonRaw,
            ];
        });

        return response()->json([
            'ok' => true,
            'message' => 'Tarif pengantaran Kabupaten Kuningan dan Cirebon berhasil disimpan.',
        ]);
    }

    public function updateBank(Request $request): JsonResponse
    {
        $bankName = trim((string) $request->input('bankName', ''));
        $bankAccountNumber = trim((string) $request->input('bankAccountNumber', ''));
        $bankAccountHolder = trim((string) $request->input('bankAccountHolder', ''));

        $errors = [];
        if ($bankName === '') {
            $errors['bankName'] = 'Isi nama bank.';
        }
        if ($bankAccountNumber === '') {
            $errors['bankAccountNumber'] = 'Isi nomor rekening bank.';
        }
        if ($bankAccountHolder === '') {
            $errors['bankAccountHolder'] = 'Isi nama pemilik rekening.';
        }

        if (!empty($errors)) {
            return response()->json([
                'ok' => false,
                'errors' => $errors,
                'message' => 'Periksa kolom yang bertanda salah.',
            ], 422);
        }

        $newBank = [
            'id' => 'bank-' . (int) round(microtime(true) * 1000),
            'bankName' => $bankName,
            'bankAccountNumber' => $bankAccountNumber,
            'bankAccountHolder' => $bankAccountHolder,
        ];

        $updatedAccounts = [];
        $this->repo->transaction(function (array &$state) use ($bankName, $bankAccountNumber, $bankAccountHolder, $newBank, &$updatedAccounts): void {
            $accounts = $state['settings']['bankAccounts'] ?? JsonStateRepository::defaultBankAccounts();
            $accounts[] = $newBank;
            $state['settings']['bankAccounts'] = array_values($accounts);
            $state['settings']['bankName'] = $bankName;
            $state['settings']['bankAccountNumber'] = $bankAccountNumber;
            $state['settings']['bankAccountHolder'] = $bankAccountHolder;
            $updatedAccounts = $state['settings']['bankAccounts'];
        });

        return response()->json([
            'ok' => true,
            'message' => 'Rekening bank baru berhasil ditambahkan.',
            'bankAccounts' => $updatedAccounts,
        ]);
    }

    public function deleteBank(string $bankId): JsonResponse
    {
        $errorMsg = null;
        $updatedAccounts = [];

        $this->repo->transaction(function (array &$state) use ($bankId, &$errorMsg, &$updatedAccounts): void {
            $accounts = $state['settings']['bankAccounts'] ?? JsonStateRepository::defaultBankAccounts();
            if (count($accounts) <= 1) {
                $errorMsg = 'Minimal harus tersedia 1 rekening bank.';
                return;
            }
            $filtered = array_values(array_filter($accounts, fn (array $b) => ($b['id'] ?? '') !== $bankId));
            if (empty($filtered)) {
                $errorMsg = 'Minimal harus tersedia 1 rekening bank.';
                return;
            }
            $state['settings']['bankAccounts'] = $filtered;
            $first = $filtered[0];
            $state['settings']['bankName'] = $first['bankName'];
            $state['settings']['bankAccountNumber'] = $first['bankAccountNumber'];
            $state['settings']['bankAccountHolder'] = $first['bankAccountHolder'];
            $updatedAccounts = $filtered;
        });

        if ($errorMsg !== null) {
            return response()->json(['ok' => false, 'message' => $errorMsg], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Rekening bank berhasil dihapus.',
            'bankAccounts' => $updatedAccounts,
        ]);
    }

    public function loadPreset(): JsonResponse
    {
        $this->demoDataService->loadDemoPreset();
        return response()->json(['ok' => true]);
    }

    public function resetData(): JsonResponse
    {
        $this->demoDataService->resetDemoData();
        return response()->json(['ok' => true]);
    }
}
