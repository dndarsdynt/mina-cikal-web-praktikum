<?php

namespace App\Repositories;

use Illuminate\Support\Facades\Hash;

class JsonStateRepository
{
    public const SCHEMA_VERSION = 1;

    private static ?array $defaultAdminTemplate = null;

    public function filePath(): string
    {
        if (app()->environment('testing') || app()->runningUnitTests()) {
            return storage_path('framework/testing/mina_cikal_state.json');
        }

        return storage_path('app/mina_cikal_state.json');
    }

    public static function defaultBanners(): array
    {
        return [
            'hero' => [
                'badgeText' => 'Bibit lele • Kuningan—Cirebon',
                'title' => 'Pilih bibit lele untuk kebutuhan kolam Anda.',
                'subtitle' => 'Lihat pilihan Mutiara dan Masamo, ukuran yang tersedia, serta informasi stok dalam satu katalog.',
                'buttonText' => 'Lihat Bibit',
                'imageUrl' => 'assets/images/hero-budidaya.jpg',
                'overlayOpacity' => 0.55,
            ],
            'promo' => [
                'active' => false,
                'badge' => 'INFO PENGANTARAN',
                'text' => 'Pilihan pengantaran langsung wilayah Kabupaten Kuningan dan Kabupaten Cirebon tersedia setiap hari!',
                'linkText' => 'Pelajari',
                'linkUrl' => '#area-layanan',
            ],
            'consultation' => [
                'kicker' => 'Butuh Bantuan?',
                'title' => 'Konsultasikan kebutuhan kolam atau ukuran bibit dengan pengelola Mina Cikal.',
                'subtitle' => 'Tanyakan ketersediaan stok bak, kesiapan kolam terpal atau tanah, hingga jadwal pengantaran langsung melalui chat WhatsApp.',
                'buttonText' => 'Chat WhatsApp Admin',
            ],
        ];
    }

    public static function defaultDeliveryFees(): array
    {
        return [
            'Kabupaten Kuningan' => 50000,
            'Kabupaten Cirebon' => 75000,
        ];
    }

    public static function defaultBankAccounts(): array
    {
        return [
            [
                'id' => 'bank-1',
                'bankName' => 'BCA',
                'bankAccountNumber' => '1234 5678 9012',
                'bankAccountHolder' => 'Suhadi',
            ],
            [
                'id' => 'bank-2',
                'bankName' => 'BRI',
                'bankAccountNumber' => '0099 0100 1234 567',
                'bankAccountHolder' => 'Suhadi',
            ],
        ];
    }

    public static function defaultShippingZones(): array
    {
        return [
            ['id' => 'z-1', 'minDistanceKm' => 0, 'maxDistanceKm' => 10, 'fee' => 50000, 'active' => true],
            ['id' => 'z-2', 'minDistanceKm' => 10, 'maxDistanceKm' => 20, 'fee' => 75000, 'active' => true],
            ['id' => 'z-3', 'minDistanceKm' => 20, 'maxDistanceKm' => 35, 'fee' => 100000, 'active' => true],
        ];
    }

    public static function defaultEmptySettings(): array
    {
        return [
            'name' => 'Mina Cikal',
            'ownerName' => 'Suhadi',
            'address' => '',
            'latitude' => null,
            'longitude' => null,
            'whatsappNumber' => '',
            'operatingHours' => '',
            'lowStockThreshold' => 1000,
            'supportedRegencies' => ['Kabupaten Kuningan', 'Kabupaten Cirebon'],
            'regencyDeliveryFees' => self::defaultDeliveryFees(),
            'bankName' => 'BCA',
            'bankAccountNumber' => '1234 5678 9012',
            'bankAccountHolder' => 'Suhadi',
            'bankAccounts' => self::defaultBankAccounts(),
            'banners' => self::defaultBanners(),
        ];
    }

    public static function defaultDemoSettings(): array
    {
        return [
            'name' => 'Mina Cikal',
            'ownerName' => 'Suhadi',
            'address' => 'Desa Nanggela, Dusun Pahing, Blok, Jl. Cireja Belakang SDN 2, RT.014/RW.003, Nanggela, Kec. Cidahu, Kabupaten Kuningan, Jawa Barat 45595',
            'latitude' => -6.9812,
            'longitude' => 108.6410,
            'whatsappNumber' => '6281234567890',
            'operatingHours' => 'Senin - Minggu: 08:00 - 17:00 WIB',
            'lowStockThreshold' => 1000,
            'supportedRegencies' => ['Kabupaten Kuningan', 'Kabupaten Cirebon'],
            'regencyDeliveryFees' => self::defaultDeliveryFees(),
            'bankName' => 'BCA',
            'bankAccountNumber' => '1234 5678 9012',
            'bankAccountHolder' => 'Suhadi',
            'bankAccounts' => self::defaultBankAccounts(),
            'banners' => self::defaultBanners(),
        ];
    }

    public static function defaultAdmin(): array
    {
        if (self::$defaultAdminTemplate === null) {
            self::$defaultAdminTemplate = [
                'id' => 'admin-1',
                'code' => 'admin-1',
                'name' => 'Suhadi',
                'email' => 'admin@minacikal.demo',
                'phone' => '6281234567890',
                'passwordHash' => Hash::make('admin123'),
                'role' => 'admin',
                'demoAuthProvider' => 'local',
                'createdAt' => '2026-01-01T00:00:00+07:00',
                'addresses' => [],
            ];
        }

        return self::$defaultAdminTemplate;
    }

    public static function bakCatalog(): array
    {
        return [
            [
                'id' => 'p-mutiara-bak1',
                'code' => 'p-mutiara-bak1',
                'type' => 'mutiara',
                'bakNumber' => 1,
                'sizeMinCm' => 1,
                'sizeMaxCm' => 2,
                'pricePerFish' => 150,
                'stockCount' => 15000,
                'photo' => '/assets/images/products/bak-1.jpg',
                'description' => 'Bibit lele Mutiara ukuran 1-2 cm di Bak 1. Lincah, sehat, seragam, dan adaptif terhadap air kolam terpal maupun tanah.',
                'advantages' => [
                    'Pertumbuhan cepat dan seragam',
                    'Daya tahan tubuh tinggi terhadap fluktuasi cuaca',
                    'Nafsu makan sangat aktif sejak awal tebar',
                ],
                'certificateNumber' => '',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-mutiara-bak2',
                'code' => 'p-mutiara-bak2',
                'type' => 'mutiara',
                'bakNumber' => 2,
                'sizeMinCm' => 2,
                'sizeMaxCm' => 3,
                'pricePerFish' => 200,
                'stockCount' => 12000,
                'photo' => '/assets/images/products/bak-2.jpg',
                'description' => 'Bibit lele Mutiara ukuran 2-3 cm di Bak 2. Siap tebar di kolam pendederan maupun kolam pembesaran.',
                'advantages' => [
                    'Keseragaman ukuran terjamin',
                    'Mudah beradaptasi dengan pakan pelet mikro',
                    'Tingkat kelangsungan hidup (SR) tinggi',
                ],
                'certificateNumber' => '',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-mutiara-bak3',
                'code' => 'p-mutiara-bak3',
                'type' => 'mutiara',
                'bakNumber' => 3,
                'sizeMinCm' => 3,
                'sizeMaxCm' => 4,
                'pricePerFish' => 250,
                'stockCount' => 8000,
                'photo' => '/assets/images/products/bak-3.jpg',
                'description' => 'Bibit lele Mutiara ukuran 3-4 cm di Bak 3. Telah lolos sortir ketat dengan stamina fisik prima dan gerakan lincah.',
                'advantages' => [
                    'Efisiensi konversi pakan (FCR) hemat dan optimal',
                    'Tahan terhadap fluktuasi suhu air kolam',
                    'Laju pertumbuhan harian terbukti cepat',
                ],
                'certificateNumber' => '',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-masamo-bak4',
                'code' => 'p-masamo-bak4',
                'type' => 'masamo',
                'bakNumber' => 4,
                'sizeMinCm' => 4,
                'sizeMaxCm' => 5,
                'pricePerFish' => 300,
                'stockCount' => 10000,
                'photo' => '/assets/images/products/bak-4.jpg',
                'description' => 'Bibit lele Masamo bersertifikat resmi di Bak 4. Ciri khas kepala lonjong, sungut panjang, dan bentuk tubuh padat berotot.',
                'advantages' => [
                    'Laju pertumbuhan pesat dan agresif terhadap pakan',
                    'Toleran terhadap tingkat kepadatan tebar tinggi',
                    'Tersertifikasi resmi BBPBL Sukamandi',
                ],
                'certificateNumber' => 'SK-BBPBL-MSM-2024-08',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-masamo-bak5',
                'code' => 'p-masamo-bak5',
                'type' => 'masamo',
                'bakNumber' => 5,
                'sizeMinCm' => 5,
                'sizeMaxCm' => 6,
                'pricePerFish' => 350,
                'stockCount' => 6000,
                'photo' => '/assets/images/products/bak-5.jpg',
                'description' => 'Bibit lele Masamo bersertifikat resmi di Bak 5. Ukuran ideal untuk akselerasi panen pada kolam terpal bioflok maupun kolam tanah.',
                'advantages' => [
                    'Tingkat kanibalisme sangat rendah saat ukuran seragam',
                    'Nafsu makan tinggi dengan pakan pelet standar',
                    'Pertumbuhan daging tebal dan padat merata',
                ],
                'certificateNumber' => 'SK-BBPBL-MSM-2024-08',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-mutiara-bak6',
                'code' => 'p-mutiara-bak6',
                'type' => 'mutiara',
                'bakNumber' => 6,
                'sizeMinCm' => 6,
                'sizeMaxCm' => 7,
                'pricePerFish' => 400,
                'stockCount' => 4500,
                'photo' => '/assets/images/products/bak-6.jpg',
                'description' => 'Bibit lele Mutiara ukuran 6-7 cm di Bak 6. Bibit remaja yang tangguh dan siap dipacu hingga ukuran konsumsi dalam waktu singkat.',
                'advantages' => [
                    'Waktu pembesaran hingga panen sangat singkat (40-50 hari)',
                    'Daya tahan fisik sangat kuat terhadap perubahan cuaca ekstrem',
                    'Keseragaman ukuran sortir akurat',
                ],
                'certificateNumber' => '',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-masamo-bak7',
                'code' => 'p-masamo-bak7',
                'type' => 'masamo',
                'bakNumber' => 7,
                'sizeMinCm' => 7,
                'sizeMaxCm' => 8,
                'pricePerFish' => 500,
                'stockCount' => 3500,
                'photo' => '/assets/images/products/bak-7.jpg',
                'description' => 'Bibit lele Masamo bersertifikat resmi di Bak 7. Kondisi tubuh tebal, sangat aktif bergerak, dan responsif terhadap pakan apung.',
                'advantages' => [
                    'Toleransi tinggi terhadap kadar amoniak dan fluktuasi air kolam',
                    'Sangat cocok untuk tebar padat sistem resirkulasi/bioflok',
                    'Sertifikasi resmi galur murni Masamo',
                ],
                'certificateNumber' => 'SK-BBPBL-MSM-2024-09',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-mutiara-bak8',
                'code' => 'p-mutiara-bak8',
                'type' => 'mutiara',
                'bakNumber' => 8,
                'sizeMinCm' => 8,
                'sizeMaxCm' => 9,
                'pricePerFish' => 600,
                'stockCount' => 5000,
                'photo' => '/assets/images/products/bak-8.jpg',
                'description' => 'Bibit lele Mutiara ukuran 8-9 cm di Bak 8. Ukuran semi-konsumsi (sangkal) dengan ketahanan tubuh maksimal dan minim risiko kematian.',
                'advantages' => [
                    'Tingkat mortalitas mendekati 0% saat adaptasi di kolam baru',
                    'Pertambahan bobot harian sangat signifikan',
                    'Dapat langsung memakan pakan apung butiran medium-besar',
                ],
                'certificateNumber' => '',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-masamo-bak9',
                'code' => 'p-masamo-bak9',
                'type' => 'masamo',
                'bakNumber' => 9,
                'sizeMinCm' => 9,
                'sizeMaxCm' => 10,
                'pricePerFish' => 750,
                'stockCount' => 4000,
                'photo' => '/assets/images/products/bak-9.jpg',
                'description' => 'Bibit lele Masamo bersertifikat resmi ukuran 9-10 cm di Bak 9. Kualitas super untuk pembudidaya yang menginginkan target panen kilat 3-4 minggu.',
                'advantages' => [
                    'Siap panen konsumsi dalam tempo 25-30 hari',
                    'Struktur daging padat dan tidak mudah susut saat panen',
                    'Sertifikasi resmi keaslian galur bibit Masamo',
                ],
                'certificateNumber' => 'SK-BBPBL-MSM-2024-10',
                'certificatePhoto' => null,
                'active' => true,
            ],
            [
                'id' => 'p-mutiara-bak10',
                'code' => 'p-mutiara-bak10',
                'type' => 'mutiara',
                'bakNumber' => 10,
                'sizeMinCm' => 10,
                'sizeMaxCm' => 12,
                'pricePerFish' => 950,
                'stockCount' => 3000,
                'photo' => '/assets/images/products/bak-10.jpg',
                'description' => 'Lele Mutiara grade calon indukan muda / sangkal besar ukuran 10-12 cm di Bak 10. Cocok untuk stok bibit premium atau calon indukan pemijahan berkualitas.',
                'advantages' => [
                    'Dapat difungsikan sebagai calon indukan seleksi trah unggul',
                    'Struktur fisik proporsional dan sehat tanpa cacat',
                    'Sangat tangguh dan tahan terhadap berbagai kondisi air kolam',
                ],
                'certificateNumber' => '',
                'certificatePhoto' => null,
                'active' => true,
            ],
        ];
    }

    public static function buildEmptyState(?array $existingAdmin = null): array
    {
        $admin = $existingAdmin ?: self::defaultAdmin();

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'settings' => self::defaultEmptySettings(),
            'shippingZones' => [],
            'products' => [],
            'users' => [$admin],
            'carts' => [],
            'favorites' => [],
            'orders' => [],
            'reviews' => [],
            'geocodeCache' => [],
        ];
    }

    public static function buildDefaultState(?array $existingAdmin = null): array
    {
        $admin = $existingAdmin ?: self::defaultAdmin();

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'settings' => self::defaultDemoSettings(),
            'shippingZones' => self::defaultShippingZones(),
            'products' => self::bakCatalog(),
            'users' => [$admin],
            'carts' => [],
            'favorites' => [],
            'orders' => [],
            'reviews' => [],
            'geocodeCache' => [],
        ];
    }

    public static function buildDemoState(?array $existingAdmin = null): array
    {
        $admin = $existingAdmin ?: self::defaultAdmin();
        $customer = [
            'id' => 'c-demo-1',
            'code' => 'c-demo-1',
            'name' => 'Budi Santoso',
            'email' => 'budi@mail.com',
            'phone' => '081234567891',
            'passwordHash' => Hash::make('budi123'),
            'role' => 'customer',
            'demoAuthProvider' => 'local',
            'createdAt' => '2026-11-01T08:00:00+07:00',
            'addresses' => [],
        ];

        $demoOrder = [
            'id' => 'MC-DEMO01',
            'orderCode' => 'MC-DEMO01',
            'customerId' => 'c-demo-1',
            'items' => [
                [
                    'productId' => 'p-mutiara-bak2',
                    'productCode' => 'p-mutiara-bak2',
                    'type' => 'mutiara',
                    'bakNumber' => 2,
                    'sizeMinCm' => 2,
                    'sizeMaxCm' => 3,
                    'pricePerFish' => 200,
                    'quantity' => 1000,
                    'subtotal' => 200000,
                ],
            ],
            'subtotal' => 200000,
            'deliveryMethod' => 'delivery',
            'shippingFee' => 50000,
            'total' => 250000,
            'deliveryAddress' => [
                'detail' => 'Jl. Siliwangi No. 12, Kuningan',
                'regency' => 'Kabupaten Kuningan',
            ],
            'pickupLocation' => null,
            'regency' => 'Kabupaten Kuningan',
            'distanceKm' => null,
            'distanceMethod' => null,
            'requestedDate' => '2026-11-10',
            'requestedTime' => '09:00',
            'paymentStatus' => 'paid',
            'orderStatus' => 'completed',
            'createdAt' => '2026-11-09T08:00:00+07:00',
            'paidAt' => '2026-11-09T08:30:00+07:00',
            'completedAt' => '2026-11-10T11:00:00+07:00',
            'cancelledAt' => null,
            'cancelledBy' => null,
            'cancellationReason' => null,
            'paymentDeadline' => '2026-11-10T08:00:00+07:00',
            'statusHistory' => [
                ['status' => 'awaiting_confirmation', 'at' => '2026-11-09T08:00:00.000Z'],
                ['status' => 'paid', 'at' => '2026-11-09T08:30:00.000Z'],
                ['status' => 'confirmed', 'at' => '2026-11-09T09:00:00.000Z'],
                ['status' => 'preparing', 'at' => '2026-11-10T07:30:00.000Z'],
                ['status' => 'on_the_way', 'at' => '2026-11-10T08:30:00.000Z'],
                ['status' => 'arrived', 'at' => '2026-11-10T09:30:00.000Z'],
                ['status' => 'completed', 'at' => '2026-11-10T11:00:00.000Z'],
            ],
            'rescheduleProposal' => null,
            'needsFollowUp' => false,
            'followUpNote' => null,
            'stockRestored' => false,
        ];

        $demoReview = [
            'id' => 'rev-demo-1',
            'orderId' => 'MC-DEMO01',
            'customerId' => 'c-demo-1',
            'rating' => 5,
            'comment' => 'Bibit Mutiara lincah dan seragam, pengantaran tepat waktu ke Kuningan. Sangat puas!',
            'adminReply' => null,
            'repliedAt' => null,
            'createdAt' => '2026-11-10T14:00:00+07:00',
        ];

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'settings' => self::defaultDemoSettings(),
            'shippingZones' => self::defaultShippingZones(),
            'products' => self::bakCatalog(),
            'users' => [$admin, $customer],
            'carts' => [],
            'favorites' => [],
            'orders' => [$demoOrder],
            'reviews' => [$demoReview],
            'geocodeCache' => [],
        ];
    }

    public function getState(): array
    {
        $path = $this->filePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        if (!file_exists($path)) {
            return $this->transaction(fn (array &$state) => $state);
        }

        $fp = fopen($path, 'rb');
        if ($fp === false) {
            return self::buildDefaultState();
        }

        try {
            flock($fp, LOCK_SH);
            $raw = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        $decoded = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
        if (!is_array($decoded) || !isset($decoded['schemaVersion'])) {
            return $this->transaction(fn (array &$state) => $state);
        }

        return $this->normalizeState($decoded);
    }

    public function transaction(callable $callback): mixed
    {
        $path = $this->filePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $fp = fopen($path, 'c+b');
        if ($fp === false) {
            throw new \RuntimeException("Unable to open JSON state file: {$path}");
        }

        try {
            flock($fp, LOCK_EX);
            rewind($fp);
            $raw = stream_get_contents($fp);
            $decoded = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;

            $state = (is_array($decoded) && isset($decoded['schemaVersion']))
                ? $this->normalizeState($decoded)
                : self::buildDefaultState();

            $result = $callback($state);

            $encoded = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                throw new \RuntimeException('Failed to encode Mina Cikal JSON state.');
            }

            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, $encoded);
            fflush($fp);
            flock($fp, LOCK_UN);

            return $result;
        } finally {
            if (is_resource($fp)) {
                fclose($fp);
            }
        }
    }

    public function getSettings(): array
    {
        $state = $this->getState();
        return $state['settings'];
    }

    public function resetToEmpty(): void
    {
        $this->transaction(function (array &$state): void {
            $admin = $this->extractAdmin($state);
            $state = self::buildEmptyState($admin);
        });
    }

    public function resetToDemoPreset(): void
    {
        $this->transaction(function (array &$state): void {
            $admin = $this->extractAdmin($state);
            $state = self::buildDemoState($admin);
        });
    }

    private function extractAdmin(array $state): ?array
    {
        foreach ($state['users'] ?? [] as $user) {
            if (($user['role'] ?? '') === 'admin') {
                return $user;
            }
        }
        return null;
    }

    private function normalizeState(array $state): array
    {
        $state['schemaVersion'] = $state['schemaVersion'] ?? self::SCHEMA_VERSION;
        $state['settings'] = array_merge(self::defaultDemoSettings(), $state['settings'] ?? []);
        $state['shippingZones'] = array_values($state['shippingZones'] ?? []);
        $state['products'] = array_values($state['products'] ?? []);
        $state['users'] = array_values($state['users'] ?? []);
        $state['carts'] = is_array($state['carts'] ?? null) ? $state['carts'] : [];
        $state['favorites'] = is_array($state['favorites'] ?? null) ? $state['favorites'] : [];
        $state['orders'] = array_values($state['orders'] ?? []);
        $state['reviews'] = array_values($state['reviews'] ?? []);
        $state['geocodeCache'] = is_array($state['geocodeCache'] ?? null) ? $state['geocodeCache'] : [];

        return $state;
    }
}
