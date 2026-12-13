<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CustomerAuthMiddleware;
use App\Http\Middleware\SweepOrdersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'mc.auth' => CustomerAuthMiddleware::class,
        ]);

        $middleware->web(append: [
            SweepOrdersMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
