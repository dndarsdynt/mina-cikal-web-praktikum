<?php

namespace App\Providers;

use App\Repositories\JsonStateRepository;
use App\Services\AuthService;
use App\Services\CartService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(JsonStateRepository::class);
    }

    public function boot(): void
    {
        View::composer(['layouts.app', 'partials.header', 'partials.footer', 'detail-produk'], function ($view): void {
            $repo = app(JsonStateRepository::class);
            $authService = app(AuthService::class);
            $cartService = app(CartService::class);

            $user = $authService->currentUser();
            $guestKey = $cartService->getGuestKey();
            $summary = $cartService->summary($user, $guestKey);

            $view->with([
                'siteSettings' => $repo->getSettings(),
                'currentUser' => $user,
                'cartCount' => $summary['lines'],
                'favoriteIds' => $cartService->getFavoriteIds($user, $guestKey),
            ]);
        });

        View::composer(['katalog', 'detail-produk'], function ($view): void {
            $authService = app(AuthService::class);
            $cartService = app(CartService::class);
            $user = $authService->currentUser();
            $guestKey = $cartService->getGuestKey();

            $view->with([
                'favoriteIds' => $cartService->getFavoriteIds($user, $guestKey),
            ]);
        });

        View::composer(['layouts.admin', 'partials.admin-sidebar'], function ($view): void {
            $repo = app(JsonStateRepository::class);
            $state = $repo->getState();
            $settings = $state['settings'];
            $threshold = (int) ($settings['lowStockThreshold'] ?? 1000);

            $lowStock = 0;
            foreach ($state['products'] as $p) {
                if (!empty($p['active']) && (int) ($p['stockCount'] ?? 0) < $threshold) {
                    $lowStock++;
                }
            }

            $pendingOrders = 0;
            foreach ($state['orders'] as $o) {
                if (($o['orderStatus'] ?? '') === 'awaiting_confirmation') {
                    $pendingOrders++;
                }
            }

            $unrepliedReviews = 0;
            foreach ($state['reviews'] as $r) {
                if (trim((string) ($r['adminReply'] ?? '')) === '') {
                    $unrepliedReviews++;
                }
            }

            $view->with([
                'siteSettings' => $settings,
                'adminMenuCounts' => [
                    'lowStock' => $lowStock,
                    'pendingOrders' => $pendingOrders,
                    'reviews' => $unrepliedReviews,
                ],
            ]);
        });
    }
}
