<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function showLogin(Request $request): View|RedirectResponse
    {
        $user = $this->authService->currentUser();
        if ($user) {
            return redirect($this->resolveDestination($user, $request->query('next')));
        }

        return view('auth.masuk', [
            'next' => $this->safeNext($request->query('next')),
        ]);
    }

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $next = $this->safeNext($request->input('next') ?? $request->query('next'));

        $user = $this->authService->attempt($email, $password);
        if (!$user) {
            $msg = 'Email atau password salah. Periksa lagi atau daftar akun baru.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'errors' => ['form' => $msg]], 422);
            }
            return back()->withErrors(['form' => $msg])->withInput(['email' => $email]);
        }

        $redirect = $this->resolveDestination($user, $next);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect' => $redirect]);
        }
        return redirect($redirect);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        $user = $this->authService->currentUser();
        if ($user) {
            return redirect($this->resolveDestination($user, $request->query('next')));
        }

        return view('auth.daftar', [
            'next' => $this->safeNext($request->query('next')),
        ]);
    }

    public function register(Request $request): JsonResponse|RedirectResponse
    {
        $next = $this->safeNext($request->input('next') ?? $request->query('next'));

        $result = $this->authService->registerCustomer([
            'name' => $request->input('name', ''),
            'email' => $request->input('email', ''),
            'phone' => $request->input('phone', ''),
            'password' => $request->input('password', ''),
        ]);

        if (!$result['ok']) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'errors' => $result['errors']], 422);
            }
            return back()->withErrors($result['errors'])->withInput();
        }

        $redirect = $this->resolveDestination($result['user'], $next);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect' => $redirect]);
        }
        return redirect($redirect);
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        $this->authService->logout();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect' => route('home')]);
        }

        return redirect()->route('home');
    }

    private function safeNext(?string $candidate): ?string
    {
        if (!is_string($candidate)) {
            return null;
        }
        $clean = ltrim(trim($candidate), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }
        if (preg_match('/^[a-z0-9\-\/]+(?:\?.*)?$/i', $clean) && !str_contains($clean, '://')) {
            return $clean;
        }
        return null;
    }

    private function resolveDestination(array $user, ?string $next): string
    {
        $isAdmin = $this->authService->isAdmin($user);
        if ($next) {
            if ($isAdmin && str_starts_with($next, 'admin')) {
                return '/' . $next;
            }
            if (!$isAdmin && !str_starts_with($next, 'admin')) {
                return '/' . $next;
            }
        }

        return $isAdmin ? route('admin.ringkasan') : route('akun');
    }
}
