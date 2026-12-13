<?php

use Carbon\Carbon;

if (!function_exists('format_rupiah')) {
    function format_rupiah(int|float|null $amount): string
    {
        return 'Rp' . format_num($amount ?? 0);
    }
}

if (!function_exists('format_num')) {
    function format_num(int|float|null $num): string
    {
        return number_format((float) ($num ?? 0), 0, ',', '.');
    }
}

if (!function_exists('format_jenis')) {
    function format_jenis(?string $type): string
    {
        return $type === 'masamo' ? 'Lele Masamo' : 'Lele Mutiara';
    }
}

if (!function_exists('format_size')) {
    function format_size(int|float|string $min, int|float|string $max): string
    {
        $minStr = rtrim(rtrim(number_format((float) $min, 2, '.', ''), '0'), '.');
        $maxStr = rtrim(rtrim(number_format((float) $max, 2, '.', ''), '0'), '.');
        return "{$minStr}–{$maxStr} cm";
    }
}

if (!function_exists('format_address')) {
    function format_address(mixed $addressData): string
    {
        if (!$addressData) {
            return '-';
        }
        if (is_string($addressData)) {
            return $addressData !== '' ? $addressData : '-';
        }
        if (is_array($addressData)) {
            if (!empty($addressData['detail'])) {
                $parts = array_filter([
                    $addressData['detail'] ?? null,
                    $addressData['regency'] ?? null,
                ]);
                return implode(', ', $parts) ?: '-';
            }

            $parts = array_filter([
                $addressData['street'] ?? null,
                !empty($addressData['village']) ? 'Desa ' . $addressData['village'] : null,
                !empty($addressData['district']) ? 'Kec. ' . $addressData['district'] : null,
                $addressData['regency'] ?? null,
            ]);
            return implode(', ', $parts) ?: '-';
        }
        return '-';
    }
}

if (!function_exists('whatsapp_url')) {
    function whatsapp_url(?string $phone, ?string $message = null): string
    {
        $digits = preg_replace('/\D+/', '', (string) ($phone ?? ''));
        $cleanPhone = preg_replace('/^0/', '62', $digits);
        $baseUrl = 'https://wa.me/' . $cleanPhone;
        if ($message !== null && $message !== '') {
            return $baseUrl . '?text=' . rawurlencode($message);
        }
        return $baseUrl;
    }
}

if (!function_exists('svg_icon')) {
    function svg_icon(string $name): string
    {
        $safe = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        return '<svg class="icon icon-' . $safe . '" aria-hidden="true" focusable="false"><use href="#i-' . $safe . '"></use></svg>';
    }
}

if (!function_exists('format_date_id')) {
    function format_date_id(mixed $date, string $style = 'medium'): string
    {
        if (!$date) {
            return '-';
        }

        try {
            $dt = $date instanceof \DateTimeInterface
                ? Carbon::instance($date)->timezone(config('app.timezone', 'Asia/Jakarta'))
                : Carbon::parse($date)->timezone(config('app.timezone', 'Asia/Jakarta'));
        } catch (\Throwable) {
            return '-';
        }

        $monthsFull = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $monthsShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $weekdays = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];

        $day = $dt->day;
        $monthNum = $dt->month;
        $year = $dt->year;
        $time = $dt->format('H.i');

        return match ($style) {
            'long' => "{$day} {$monthsFull[$monthNum]} {$year}",
            'full' => "{$weekdays[$dt->dayOfWeek]}, {$day} {$monthsFull[$monthNum]} {$year}",
            'short_day' => "{$day} {$monthsShort[$monthNum]}",
            'timeline' => "{$day} {$monthsShort[$monthNum]} · {$time}",
            'time' => $time,
            'datetime' => "{$day} {$monthsShort[$monthNum]} {$year}, {$time}",
            default => "{$day} {$monthsShort[$monthNum]} {$year}",
        };
    }
}

if (!function_exists('product_image_url')) {
    function product_image_url(array $product): string
    {
        if (!empty($product['photo'])) {
            return (string) $product['photo'];
        }
        $type = ($product['type'] ?? 'mutiara') === 'masamo' ? 'masamo' : 'mutiara';
        return asset("assets/images/lele-{$type}.jpg");
    }
}

if (!function_exists('product_stock_status')) {
    function product_stock_status(array $product, int $threshold = 1000): array
    {
        $stock = (int) ($product['stockCount'] ?? 0);
        if ($stock <= 0) {
            return ['cls' => 'out', 'label' => 'Habis', 'badgeClass' => 'badge--out'];
        }
        if ($stock < $threshold) {
            return ['cls' => 'low', 'label' => 'Stok menipis', 'badgeClass' => 'badge--warn'];
        }
        return ['cls' => 'ok', 'label' => 'Tersedia', 'badgeClass' => 'badge--ok'];
    }
}

if (!function_exists('product_advantages_list')) {
    function product_advantages_list(array $product): array
    {
        $adv = $product['advantages'] ?? [];
        if (is_array($adv)) {
            return array_values(array_filter(array_map('trim', $adv), fn ($v) => $v !== ''));
        }
        if (is_string($adv)) {
            return array_values(array_filter(array_map('trim', explode("\n", $adv)), fn ($v) => $v !== ''));
        }
        return [];
    }
}

if (!function_exists('product_has_certificate')) {
    function product_has_certificate(array $product): bool
    {
        return ($product['type'] ?? '') === 'masamo' && trim((string) ($product['certificateNumber'] ?? '')) !== '';
    }
}

if (!function_exists('order_proposal_pending')) {
    function order_proposal_pending(array $order): bool
    {
        return (($order['rescheduleProposal']['status'] ?? null) === 'pending')
            && (($order['orderStatus'] ?? '') !== 'cancelled');
    }
}
