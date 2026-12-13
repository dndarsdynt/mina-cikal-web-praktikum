<?php

namespace App\Http\Controllers;

use App\Repositories\JsonStateRepository;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private AuthService $authService
    ) {}

    public function index(): View
    {
        $user = $this->authService->currentUser();
        $settings = $this->repo->getSettings();
        $supportedRegencies = $settings['supportedRegencies'] ?? ['Kabupaten Kuningan', 'Kabupaten Cirebon'];

        $addresses = array_values($user['addresses'] ?? []);
        $defaultAddress = null;
        foreach ($addresses as $addr) {
            if (!empty($addr['isDefault'])) {
                $defaultAddress = $addr;
                break;
            }
        }
        if (!$defaultAddress && !empty($addresses)) {
            $defaultAddress = $addresses[0];
        }

        return view('akun', [
            'user' => $user,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'supportedRegencies' => $supportedRegencies,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $this->authService->currentUser();
        $name = trim((string) $request->input('name', ''));
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $phone = preg_replace('/[\s-]+/', '', (string) $request->input('phone', ''));

        if ($name === '' || $email === '') {
            return response()->json(['ok' => false, 'error' => 'Nama dan email wajib diisi.'], 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['ok' => false, 'error' => 'Format email tidak valid.'], 422);
        }

        $res = $this->repo->transaction(function (array &$state) use ($user, $name, $email, $phone): array {
            foreach ($state['users'] as $u) {
                if (($u['id'] ?? null) !== $user['id'] && mb_strtolower((string) ($u['email'] ?? '')) === $email) {
                    return ['ok' => false, 'error' => 'Email sudah digunakan oleh akun lain.'];
                }
            }

            foreach ($state['users'] as $idx => $u) {
                if (($u['id'] ?? null) === $user['id']) {
                    $state['users'][$idx]['name'] = $name;
                    $state['users'][$idx]['email'] = $email;
                    $state['users'][$idx]['phone'] = $phone;
                    $safeUser = $state['users'][$idx];
                    unset($safeUser['passwordHash']);
                    return ['ok' => true, 'user' => $safeUser];
                }
            }

            return ['ok' => false, 'error' => 'Akun tidak ditemukan.'];
        });

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function saveAddress(Request $request): JsonResponse
    {
        $user = $this->authService->currentUser();
        $id = (string) $request->input('id', '');
        $label = trim((string) $request->input('label', '')) ?: 'Alamat';
        $recipientName = trim((string) $request->input('recipientName', ''));
        $phone = trim((string) $request->input('phone', ''));
        $street = trim((string) $request->input('street', ''));
        $village = trim((string) $request->input('village', ''));
        $district = trim((string) $request->input('district', ''));
        $regency = trim((string) $request->input('regency', '')) ?: 'Kabupaten Kuningan';
        $isDefault = filter_var($request->input('isDefault', false), FILTER_VALIDATE_BOOLEAN);

        if ($recipientName === '' || $phone === '' || $street === '' || $village === '') {
            return response()->json(['ok' => false, 'error' => 'Mohon lengkapi seluruh kolom alamat.'], 422);
        }

        $res = $this->repo->transaction(function (array &$state) use (
            $user, $id, $label, $recipientName, $phone, $street, $village, $district, $regency, $isDefault
        ): array {
            foreach ($state['users'] as $uIdx => $u) {
                if (($u['id'] ?? null) !== $user['id']) {
                    continue;
                }

                $addresses = array_values($u['addresses'] ?? []);
                if ($isDefault) {
                    foreach ($addresses as &$a) {
                        $a['isDefault'] = false;
                    }
                    unset($a);
                }

                if ($id !== '') {
                    $found = false;
                    foreach ($addresses as &$a) {
                        if ((string) ($a['id'] ?? '') === $id) {
                            $a['label'] = $label;
                            $a['recipientName'] = $recipientName;
                            $a['phone'] = $phone;
                            $a['street'] = $street;
                            $a['village'] = $village;
                            $a['district'] = $district;
                            $a['regency'] = $regency;
                            $a['isDefault'] = $isDefault;
                            $found = true;
                            break;
                        }
                    }
                    unset($a);
                    if (!$found) {
                        return ['ok' => false, 'status' => 404, 'error' => 'Alamat tidak ditemukan.'];
                    }
                } else {
                    $hasAny = count($addresses) > 0;
                    $addresses[] = [
                        'id' => 'addr-' . round(microtime(true) * 1000) . '-' . count($addresses),
                        'label' => $label,
                        'recipientName' => $recipientName,
                        'phone' => $phone,
                        'street' => $street,
                        'village' => $village,
                        'district' => $district,
                        'regency' => $regency,
                        'isDefault' => !$hasAny ? true : $isDefault,
                    ];
                }

                $hasDefault = false;
                foreach ($addresses as $a) {
                    if (!empty($a['isDefault'])) {
                        $hasDefault = true;
                        break;
                    }
                }
                if (!$hasDefault && !empty($addresses)) {
                    $addresses[0]['isDefault'] = true;
                }

                $state['users'][$uIdx]['addresses'] = array_values($addresses);
                return ['ok' => true, 'addresses' => $state['users'][$uIdx]['addresses']];
            }

            return ['ok' => false, 'status' => 404, 'error' => 'Akun tidak ditemukan.'];
        });

        if (!$res['ok']) {
            return response()->json(['ok' => false, 'error' => $res['error']], $res['status'] ?? 422);
        }

        return response()->json(['ok' => true, 'addresses' => $res['addresses']]);
    }

    public function deleteAddress(string $address): JsonResponse
    {
        $user = $this->authService->currentUser();

        $res = $this->repo->transaction(function (array &$state) use ($user, $address): array {
            foreach ($state['users'] as $uIdx => $u) {
                if (($u['id'] ?? null) !== $user['id']) {
                    continue;
                }

                $addresses = array_values($u['addresses'] ?? []);
                $found = false;
                $remaining = [];
                foreach ($addresses as $a) {
                    if ((string) ($a['id'] ?? '') === $address) {
                        $found = true;
                        continue;
                    }
                    $remaining[] = $a;
                }

                if (!$found) {
                    return ['ok' => false, 'status' => 404, 'error' => 'Alamat tidak ditemukan.'];
                }

                $hasDefault = false;
                foreach ($remaining as $a) {
                    if (!empty($a['isDefault'])) {
                        $hasDefault = true;
                        break;
                    }
                }
                if (!$hasDefault && !empty($remaining)) {
                    $remaining[0]['isDefault'] = true;
                }

                $state['users'][$uIdx]['addresses'] = array_values($remaining);
                return ['ok' => true, 'addresses' => $state['users'][$uIdx]['addresses']];
            }

            return ['ok' => false, 'status' => 404, 'error' => 'Akun tidak ditemukan.'];
        });

        if (!$res['ok']) {
            return response()->json(['ok' => false, 'error' => $res['error']], $res['status'] ?? 404);
        }

        return response()->json(['ok' => true, 'addresses' => $res['addresses']]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $this->authService->currentUser();
        $oldPassword = (string) $request->input('old_password', '');
        $newPassword = (string) $request->input('new_password', '');

        if (!empty($user['passwordHash']) && !Hash::check($oldPassword, $user['passwordHash'])) {
            return response()->json(['ok' => false, 'error' => 'Password saat ini salah.'], 422);
        }

        if (mb_strlen($newPassword) < 6) {
            return response()->json(['ok' => false, 'error' => 'Password baru minimal 6 karakter.'], 422);
        }

        $this->repo->transaction(function (array &$state) use ($user, $newPassword): void {
            foreach ($state['users'] as $uIdx => $u) {
                if (($u['id'] ?? null) === $user['id']) {
                    $state['users'][$uIdx]['passwordHash'] = Hash::make($newPassword);
                    break;
                }
            }
        });

        return response()->json(['ok' => true]);
    }
}
