<?php

namespace App\Services;

use App\Repositories\JsonStateRepository;
use Carbon\Carbon;

class ReviewService
{
    public function __construct(private JsonStateRepository $repo) {}

    public function create(string|array $orderOrCode, array $user, mixed $rating, ?string $commentText): array
    {
        $orderCode = is_array($orderOrCode) ? ($orderOrCode['orderCode'] ?? $orderOrCode['id']) : $orderOrCode;

        $ratingInt = filter_var($rating, FILTER_VALIDATE_INT);
        if ($ratingInt === false || $ratingInt < 1 || $ratingInt > 5) {
            return $this->fail('Pilih jumlah bintang 1 sampai 5.');
        }

        $cleanComment = trim((string) ($commentText ?? ''));
        if (mb_strlen($cleanComment) > 500) {
            return $this->fail('Komentar maksimal 500 karakter.');
        }

        return $this->repo->transaction(function (array &$state) use ($orderCode, $user, $ratingInt, $cleanComment): array {
            $order = null;
            foreach ($state['orders'] as $o) {
                if (($o['orderCode'] ?? $o['id'] ?? null) === $orderCode) {
                    $order = $o;
                    break;
                }
            }

            if (!$order || ($order['customerId'] ?? null) !== ($user['id'] ?? null)) {
                return $this->fail('Pesanan tidak ditemukan.');
            }
            if (($order['orderStatus'] ?? '') !== 'completed') {
                return $this->fail('Ulasan hanya bisa diberikan setelah pesanan selesai.');
            }

            foreach ($state['reviews'] as $rev) {
                if (($rev['orderId'] ?? null) === ($order['orderCode'] ?? $order['id'])) {
                    return $this->fail('Pesanan ini sudah diulas.');
                }
            }

            $review = [
                'id' => 'rev-' . round(microtime(true) * 1000) . '-' . count($state['reviews']),
                'orderId' => $order['orderCode'] ?? $order['id'],
                'customerId' => $user['id'],
                'rating' => $ratingInt,
                'comment' => $cleanComment,
                'adminReply' => null,
                'repliedAt' => null,
                'createdAt' => Carbon::now()->toIso8601String(),
            ];

            $state['reviews'][] = $review;
            return ['ok' => true, 'review' => $review];
        });
    }

    public function findForOrder(string $orderCode): ?array
    {
        $state = $this->repo->getState();
        foreach ($state['reviews'] as $rev) {
            if (($rev['orderId'] ?? null) === $orderCode) {
                return $rev;
            }
        }
        return null;
    }

    public function average(): float
    {
        $state = $this->repo->getState();
        $reviews = $state['reviews'];
        $count = count($reviews);
        if ($count === 0) {
            return 0.0;
        }
        $sum = array_sum(array_map(fn (array $r) => (int) ($r['rating'] ?? 0), $reviews));
        return $sum / $count;
    }

    public function renderStarsHtml(int $ratingCount): string
    {
        $html = '';
        for ($star = 1; $star <= 5; $star++) {
            $activeClass = $star <= $ratingCount ? 'on' : '';
            $html .= '<span class="' . $activeClass . '">' . svg_icon('star') . '</span>';
        }
        return '<span class="stars" role="img" aria-label="' . $ratingCount . ' dari 5 bintang">' . $html . '</span>';
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'error' => $message, 'reason' => $message];
    }
}
