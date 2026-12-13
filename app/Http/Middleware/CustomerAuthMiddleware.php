<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerAuthMiddleware
{
    public function __construct(private AuthService $authService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->authService->isAuthenticated()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Silakan masuk terlebih dahulu.'], 401);
            }
            $nextPath = ltrim($request->getRequestUri(), '/');
            return redirect()->route('login', $nextPath !== '' ? ['next' => $nextPath] : []);
        }

        return $next($request);
    }
}
