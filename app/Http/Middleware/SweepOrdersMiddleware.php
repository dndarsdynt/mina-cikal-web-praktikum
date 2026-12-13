<?php

namespace App\Http\Middleware;

use App\Services\OrderService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SweepOrdersMiddleware
{
    private static bool $sweptThisRequest = false;

    public function __construct(private OrderService $orderService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!self::$sweptThisRequest) {
            self::$sweptThisRequest = true;
            $this->orderService->sweep();
        }

        return $next($request);
    }
}
