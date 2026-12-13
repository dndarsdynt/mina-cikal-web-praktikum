<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\JsonStateRepository;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        private JsonStateRepository $repo,
        private ReviewService $reviewService
    ) {}

    public function index(): View
    {
        $state = $this->repo->getState();

        $usersById = [];
        foreach ($state['users'] as $u) {
            $usersById[$u['id']] = $u;
        }
        $ordersByCode = [];
        foreach ($state['orders'] as $o) {
            $ordersByCode[$o['orderCode'] ?? $o['id']] = $o;
        }

        $reviews = array_map(function (array $r) use ($usersById, $ordersByCode): array {
            $r['customer'] = $usersById[$r['customerId'] ?? ''] ?? null;
            $r['order'] = $ordersByCode[$r['orderId'] ?? ''] ?? null;
            return $r;
        }, $state['reviews']);
        usort($reviews, fn (array $a, array $b) => strcmp((string) ($b['createdAt'] ?? ''), (string) ($a['createdAt'] ?? '')));

        $totalCount = count($reviews);
        $avgRating = $totalCount > 0 ? $this->reviewService->average() : 0.0;

        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($reviews as $review) {
            $star = min(max((int) round($review['rating'] ?? 5), 1), 5);
            $counts[$star] = ($counts[$star] ?? 0) + 1;
        }

        return view('admin.ulasan', [
            'reviews' => $reviews,
            'totalCount' => $totalCount,
            'avgRating' => $avgRating,
            'counts' => $counts,
            'reviewService' => $this->reviewService,
        ]);
    }

    public function reply(Request $request, string $review): JsonResponse
    {
        $replyText = trim((string) $request->input('admin_reply', ''));

        $res = $this->repo->transaction(function (array &$state) use ($review, $replyText): array {
            foreach ($state['reviews'] as $idx => $r) {
                if (($r['id'] ?? null) === $review) {
                    $state['reviews'][$idx]['adminReply'] = $replyText;
                    $state['reviews'][$idx]['repliedAt'] = now()->toIso8601String();
                    return ['ok' => true, 'adminReply' => $replyText];
                }
            }
            return ['ok' => false, 'error' => 'Ulasan tidak ditemukan.'];
        });

        return response()->json($res, $res['ok'] ? 200 : 404);
    }
}
