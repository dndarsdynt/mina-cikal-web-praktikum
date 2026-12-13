<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function __construct(private AuthService $authService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->authService->currentUser();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Silakan masuk terlebih dahulu.'], 401);
            }
            return redirect()->route('login', ['next' => ltrim($request->path(), '/')]);
        }

        if (!$this->authService->isAdmin($user)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Akses admin diperlukan.'], 403);
            }
            return redirect()->route('home');
        }

        return $next($request);
    }
}
