<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public const SESSION_KEY = 'mc_auth_user_id';

    public function __construct(
        private JsonStateRepository $repo,
        private CartService $cartService
    ) {}

    public function currentUser(): ?array
    {
        $userId = session(self::SESSION_KEY);
        if (!is_string($userId) || $userId === '') {
            return null;
        }

        return $this->findUserById($userId);
    }

    public function isAuthenticated(): bool
    {
        return $this->currentUser() !== null;
    }

    public function isAdmin(?array $user = null): bool
    {
        $target = $user ?? $this->currentUser();
        return ($target['role'] ?? null) === 'admin';
    }

    public function findUserById(string $id): ?array
    {
        $state = $this->repo->getState();
        foreach ($state['users'] as $user) {
            if (($user['id'] ?? null) === $id) {
                return $user;
            }
        }
        return null;
    }

    public function findUserByEmail(string $email): ?array
    {
        $needle = mb_strtolower(trim($email));
        if ($needle === '') {
            return null;
        }

        $state = $this->repo->getState();
        foreach ($state['users'] as $user) {
            if (mb_strtolower((string) ($user['email'] ?? '')) === $needle) {
                return $user;
            }
        }
        return null;
    }

    public function attempt(string $email, string $password): ?array
    {
        $user = $this->findUserByEmail($email);
        if (!$user || empty($user['passwordHash'])) {
            return null;
        }

        if (!Hash::check($password, $user['passwordHash'])) {
            return null;
        }

        $this->loginUser($user);
        return $user;
    }

    public function loginUser(array $user): void
    {
        $guestKey = $this->cartService->getGuestKey();
        session([self::SESSION_KEY => $user['id']]);
        session()->regenerate();

        if ($guestKey !== '' && ($user['role'] ?? '') !== 'admin') {
            $this->cartService->mergeGuestToUser($user['id'], $guestKey);
        }
        session()->forget('mc_guest_id');
    }

    public function registerCustomer(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        $phone = preg_replace('/[\s-]+/', '', (string) ($input['phone'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Isi nama lengkap.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Isi email dengan format yang benar, misalnya nama@contoh.com.';
        } elseif ($email === 'admin@minacikal.demo' || $this->findUserByEmail($email)) {
            $errors['email'] = 'Email ini sudah terdaftar. Silakan masuk.';
        }

        if (!preg_match('/^\+?\d{9,15}$/', $phone)) {
            $errors['phone'] = 'Isi nomor telepon dengan angka, 9 sampai 15 digit.';
        }

        if (mb_strlen($password) < 6) {
            $errors['password'] = 'Password minimal 6 karakter.';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        $user = $this->repo->transaction(function (array &$state) use ($name, $email, $phone, $password): array {
            foreach ($state['users'] as $existing) {
                if (mb_strtolower((string) ($existing['email'] ?? '')) === $email) {
                    return ['__duplicate' => true];
                }
            }

            $id = 'c-' . time();
            while ($this->idExists($state['users'], $id)) {
                $id .= 'x';
            }

            $newUser = [
                'id' => $id,
                'code' => $id,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'passwordHash' => Hash::make($password),
                'role' => 'customer',
                'demoAuthProvider' => 'email',
                'createdAt' => now()->toIso8601String(),
                'addresses' => [],
            ];

            $state['users'][] = $newUser;
            return $newUser;
        });

        if (!empty($user['__duplicate'])) {
            return ['ok' => false, 'errors' => ['email' => 'Email ini sudah terdaftar. Silakan masuk.']];
        }

        $this->loginUser($user);
        return ['ok' => true, 'user' => $user];
    }

    public function logout(): void
    {
        session()->forget(self::SESSION_KEY);
        session()->invalidate();
        session()->regenerateToken();
    }

    private function idExists(array $users, string $id): bool
    {
        foreach ($users as $u) {
            if (($u['id'] ?? null) === $id) {
                return true;
            }
        }
        return false;
    }
}
