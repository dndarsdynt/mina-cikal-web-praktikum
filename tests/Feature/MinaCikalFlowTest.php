<?php

namespace Tests\Feature;

use App\Repositories\JsonStateRepository;
use App\Services\AuthService;
use App\Services\DemoDataService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\ReviewService;
use Tests\TestCase;

class MinaCikalFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app(DemoDataService::class)->loadDemoPreset();
    }

    public function test_public_pages_render_successfully_with_bootstrap_and_jquery_without_database(): void
    {
        $this->assertFileDoesNotExist(database_path('database.sqlite'));
        $this->assertFileExists(app(JsonStateRepository::class)->filePath());

        $this->get('/')
            ->assertOk()
            ->assertSee('Mina Cikal')
            ->assertSee('vendor/bootstrap/css/bootstrap.min.css')
            ->assertSee('vendor/jquery/jquery.min.js');

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('Lele Mutiara')
            ->assertSee('Lele Masamo');

        $this->get('/produk/p-mutiara-bak1')
            ->assertOk()
            ->assertSee('Bak 1')
            ->assertSee('Tambah ke Keranjang');

        $this->get('/produk/non-existent-code')
            ->assertOk()
            ->assertSee('Produk Tidak Ditemukan');
    }

    public function test_customer_registration_login_profile_address_and_password_flow(): void
    {
        $authService = app(AuthService::class);
        $regResponse = $this->postJson('/daftar', [
            'name' => 'Siti Rahma',
            'email' => 'siti@example.com',
            'phone' => '0812-3456-7899',
            'password' => 'rahasia123',
        ]);

        $regResponse->assertOk()->assertJson(['ok' => true]);
        $user = $authService->findUserByEmail('siti@example.com');
        $this->assertNotNull($user);
        $this->assertSame($user['id'], session(AuthService::SESSION_KEY));

        // Update profile
        $this->patchJson('/akun/profil', [
            'name' => 'Siti Rahma Update',
            'email' => 'siti@example.com',
            'phone' => '081234567899',
        ])->assertOk()->assertJson(['ok' => true]);
        $updatedUser = $authService->findUserById($user['id']);
        $this->assertSame('Siti Rahma Update', $updatedUser['name']);

        // Save address
        $addrRes = $this->postJson('/akun/alamat', [
            'label' => 'Kolam Utama',
            'recipientName' => 'Siti Rahma',
            'phone' => '081234567899',
            'street' => 'Jl. Raya Cigugur No. 8',
            'village' => 'Cigugur',
            'district' => 'Cigugur',
            'regency' => 'Kabupaten Kuningan',
            'isDefault' => true,
        ]);
        $addrRes->assertOk()->assertJson(['ok' => true]);
        $addresses = $addrRes->json('addresses');
        $this->assertCount(1, $addresses);
        $addrId = $addresses[0]['id'];

        // Delete address
        $this->deleteJson("/akun/alamat/{$addrId}")
            ->assertOk()
            ->assertJson(['ok' => true, 'addresses' => []]);

        // Change password
        $this->postJson('/akun/password', [
            'old_password' => 'rahasia123',
            'new_password' => 'baru12345',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->post('/keluar')->assertRedirect('/');
        $this->assertNull(session(AuthService::SESSION_KEY));

        // Login with new password
        $this->postJson('/masuk', [
            'email' => 'siti@example.com',
            'password' => 'baru12345',
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame($user['id'], session(AuthService::SESSION_KEY));
    }

    public function test_favorites_and_cart_validation_rules(): void
    {
        $product = app(ProductService::class)->findByIdentifier('p-mutiara-bak1');
        $this->assertNotNull($product);

        // Toggle favorite
        $this->postJson('/favorit/toggle', ['product_id' => $product['id']])
            ->assertOk()
            ->assertJson(['ok' => true, 'isFavorite' => true, 'count' => 1]);
        $this->postJson('/favorit/toggle', ['product_id' => $product['id']])
            ->assertOk()
            ->assertJson(['ok' => true, 'isFavorite' => false, 'count' => 0]);

        // Below minimum 500
        $this->postJson('/keranjang/tambah', [
            'product_id' => $product['id'],
            'quantity' => 400,
        ])->assertStatus(422)->assertJson(['ok' => false]);

        // Exceeds stock
        $this->postJson('/keranjang/tambah', [
            'product_id' => $product['id'],
            'quantity' => $product['stockCount'] + 500,
        ])->assertStatus(422)->assertJson(['ok' => false]);

        // Valid add (guest)
        $this->postJson('/keranjang/tambah', [
            'product_id' => $product['id'],
            'quantity' => 500,
        ])->assertOk()->assertJson(['ok' => true, 'cartCount' => 1]);

        // Login as Budi -> guest cart merges (500 + 500 = 1000), test update/delete
        $this->postJson('/masuk', [
            'email' => 'budi@mail.com',
            'password' => 'budi123',
        ])->assertOk();

        $this->patchJson("/keranjang/{$product['id']}", ['quantity' => 1000])
            ->assertOk()
            ->assertJson(['ok' => true, 'quantity' => 1000]);

        $this->deleteJson("/keranjang/{$product['id']}")
            ->assertOk()
            ->assertJson(['ok' => true, 'cartCount' => 0]);
    }

    public function test_checkout_delivery_pickup_admin_block_and_expiration_sweep(): void
    {
        $repo = app(JsonStateRepository::class);
        $productService = app(ProductService::class);
        $orderService = app(OrderService::class);

        $bak1 = $productService->findByIdentifier('p-mutiara-bak1');
        $initialStock = $bak1['stockCount'];

        // Admin blocked from checkout
        $this->withSession([AuthService::SESSION_KEY => 'admin-1'])
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Akun admin tidak dapat memesan');

        // Customer checkout delivery Cirebon (+Rp75.000)
        $this->withSession([AuthService::SESSION_KEY => 'c-demo-1']);
        $this->postJson('/keranjang/tambah', ['product_id' => $bak1['id'], 'quantity' => 1000])->assertOk();

        $tomorrow = now()->addDay()->format('Y-m-d');
        $coRes = $this->postJson('/checkout', [
            'method' => 'delivery',
            'name' => 'Budi Santoso',
            'phone' => '081234567891',
            'street' => 'Jl. Cipto Mangunkusumo No. 5',
            'village' => 'Kesambi',
            'district' => 'Kesambi',
            'regency' => 'Kabupaten Cirebon',
            'date' => $tomorrow,
            'time' => '08.00–10.00 WIB',
        ]);

        $coRes->assertOk()->assertJson(['ok' => true]);
        $orderCode = $coRes->json('orderCode');
        $order = $orderService->findByCode($orderCode);

        $this->assertNotNull($order);
        $this->assertSame(150000, $order['subtotal']);
        $this->assertSame(75000, $order['shippingFee']);
        $this->assertSame(225000, $order['total']);
        $this->assertSame($initialStock - 1000, $productService->findByIdentifier('p-mutiara-bak1')['stockCount']);

        // Expire unpaid order via sweep
        $repo->transaction(function (array &$state) use ($orderCode): void {
            foreach ($state['orders'] as $idx => $o) {
                if (($o['orderCode'] ?? null) === $orderCode) {
                    $state['orders'][$idx]['paymentDeadline'] = now()->subMinute()->toIso8601String();
                    break;
                }
            }
        });
        $orderService->sweep();

        $expiredOrder = $orderService->findByCode($orderCode);
        $this->assertSame('expired', $expiredOrder['paymentStatus']);
        $this->assertSame('cancelled', $expiredOrder['orderStatus']);
        $this->assertTrue($expiredOrder['stockRestored']);
        $this->assertSame($initialStock, $productService->findByIdentifier('p-mutiara-bak1')['stockCount']);

        // Pickup order (Rp0 shipping)
        $this->postJson('/keranjang/tambah', ['product_id' => $bak1['id'], 'quantity' => 500])->assertOk();
        $pickupRes = $this->postJson('/checkout', [
            'method' => 'pickup',
            'name' => 'Budi Santoso',
            'phone' => '081234567891',
            'date' => $tomorrow,
            'time' => '10.00–12.00 WIB',
        ])->assertOk();

        $pickupOrder = $orderService->findByCode($pickupRes->json('orderCode'));
        $this->assertSame(0, $pickupOrder['shippingFee']);
        $this->assertSame(75000, $pickupOrder['total']);
    }

    public function test_full_end_to_end_order_reschedule_advance_review_and_reply(): void
    {
        $orderService = app(OrderService::class);
        $reviewService = app(ReviewService::class);
        $bak3 = app(ProductService::class)->findByIdentifier('p-mutiara-bak3');
        $tomorrow = now()->addDay()->format('Y-m-d');
        $nextDay = now()->addDays(2)->format('Y-m-d');

        // 1. Buyer adds to cart, checks out, and pays
        $this->withSession([AuthService::SESSION_KEY => 'c-demo-1']);
        $this->postJson('/keranjang/tambah', ['product_id' => $bak3['id'], 'quantity' => 500])->assertOk();
        $coRes = $this->postJson('/checkout', [
            'method' => 'delivery',
            'name' => 'Budi Santoso',
            'phone' => '081234567891',
            'street' => 'Jl. Siliwangi 12',
            'village' => 'Cigugur',
            'district' => 'Cigugur',
            'regency' => 'Kabupaten Kuningan',
            'date' => $tomorrow,
            'time' => '08.00–10.00 WIB',
        ])->assertOk();

        $code = $coRes->json('orderCode');
        $this->postJson("/pembayaran/{$code}/simulasi")->assertOk()->assertJson(['ok' => true]);

        // 2. Admin proposes reschedule
        $this->withSession([AuthService::SESSION_KEY => 'admin-1']);
        $this->postJson("/admin/pesanan/{$code}/usulkan-jadwal", [
            'date' => $nextDay,
            'time' => '10:00',
            'note' => 'Sortir kolam pagi penuh',
        ])->assertOk();

        // 3. Buyer rejects proposal -> needsFollowUp = true
        $this->withSession([AuthService::SESSION_KEY => 'c-demo-1']);
        $this->postJson("/pesanan/{$code}/jadwal/respon", ['accepted' => false])->assertOk();
        $this->assertTrue($orderService->findByCode($code)['needsFollowUp']);

        // 4. Admin records follow-up note, confirms with agreed schedule, advances to completed
        $this->withSession([AuthService::SESSION_KEY => 'admin-1']);
        $this->postJson("/admin/pesanan/{$code}/catatan", [
            'note' => 'Sepakat diantar siang via WA',
        ])->assertOk();

        $this->postJson("/admin/pesanan/{$code}/konfirmasi", [
            'date' => $nextDay,
            'time' => '13:00',
        ])->assertOk();

        foreach (range(1, 4) as $step) {
            $this->postJson("/admin/pesanan/{$code}/lanjut")->assertOk();
        }

        $completedOrder = $orderService->findByCode($code);
        $this->assertSame('completed', $completedOrder['orderStatus']);

        // 5. Buyer submits review
        $this->withSession([AuthService::SESSION_KEY => 'c-demo-1']);
        $this->postJson("/pesanan/{$code}/ulasan", [
            'rating' => 5,
            'comment' => 'Bibit sangat sehat dan cepat besar!',
        ])->assertOk();

        $review = $reviewService->findForOrder($code);
        $this->assertNotNull($review);

        // 6. Admin replies to review
        $this->withSession([AuthService::SESSION_KEY => 'admin-1']);
        $this->postJson("/admin/ulasan/{$review['id']}/balas", [
            'admin_reply' => 'Terima kasih Pak Budi atas kepercayaannya!',
        ])->assertOk();

        $updatedReview = $reviewService->findForOrder($code);
        $this->assertSame('Terima kasih Pak Budi atas kepercayaannya!', $updatedReview['adminReply']);
    }

    public function test_admin_product_crud_schedules_customers_reports_and_settings(): void
    {
        $repo = app(JsonStateRepository::class);
        $authService = app(AuthService::class);
        $this->withSession([AuthService::SESSION_KEY => 'admin-1']);

        // Dashboard & views load cleanly
        $this->get('/admin/ringkasan')->assertOk()->assertSee('Pantau kegiatan operasional Mina Cikal.');
        $this->get('/admin/jadwal-pengiriman')->assertOk();
        $this->get('/admin/pelanggan')->assertOk()->assertSee('Budi Santoso');
        $this->get('/admin/ulasan')->assertOk();
        $this->get('/admin/laporan')->assertOk();
        $this->get('/admin/pengaturan')->assertOk();

        // Product validation: duplicate bakNumber (1 is occupied)
        $this->postJson('/admin/produk-stok', [
            'type' => 'mutiara',
            'bakNumber' => 1,
            'sizeMinCm' => 2,
            'sizeMaxCm' => 3,
            'pricePerFish' => 200,
            'stockCount' => 1000,
            'active' => 1,
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['bakNumber']]);

        // Product CRUD on free bak after deleting bak 10
        $bak10 = app(ProductService::class)->findByIdentifier('p-mutiara-bak10');
        $this->deleteJson("/admin/produk-stok/{$bak10['id']}")->assertOk();

        $createRes = $this->postJson('/admin/produk-stok', [
            'type' => 'masamo',
            'bakNumber' => 10,
            'sizeMinCm' => 11,
            'sizeMaxCm' => 13,
            'pricePerFish' => 1100,
            'stockCount' => 2500,
            'certificateNumber' => 'SK-TEST-10',
            'active' => 1,
        ])->assertOk();

        $newProductId = $createRes->json('product.id');

        $this->patchJson("/admin/produk-stok/{$newProductId}/stok", ['stockCount' => 3500])
            ->assertOk()
            ->assertJsonPath('product.stockCount', 3500);

        $this->patchJson("/admin/produk-stok/{$newProductId}/toggle")
            ->assertOk()
            ->assertJsonPath('product.active', false);

        // Reports JSON & CSV
        $this->getJson('/admin/laporan/data?preset=all')
            ->assertOk()
            ->assertJson(['ok' => true, 'count' => 1, 'completed' => 1]);

        $csvResponse = $this->get('/admin/laporan/export?preset=all');
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));

        // Settings update & geocode shortcut
        $this->postJson('/admin/pengaturan/usaha', [
            'name' => 'Mina Cikal Jaya',
            'whatsappNumber' => '081299998888',
            'latitude' => '-6.9812',
            'longitude' => '108.6410',
            'lowStockThreshold' => '1500',
            'operatingHours' => '08:00 - 17:00 WIB',
            'address' => 'Desa Nanggela, Cidahu, Kuningan',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->postJson('/admin/pengaturan/geocode', ['address' => 'Desa Nanggela, Cidahu'])
            ->assertOk()
            ->assertJsonPath('result.lat', -6.9812);

        $this->postJson('/admin/pengaturan/tarif', [
            'fee_kuningan' => 45000,
            'fee_cirebon' => 80000,
        ])->assertOk();

        $this->postJson('/admin/pengaturan/bank', [
            'bankName' => 'BRI',
            'bankAccountNumber' => '9988 7766 5544',
            'bankAccountHolder' => 'Mina Cikal Jaya',
        ])->assertOk();

        // Reset & reload demo preset (admin remains intact)
        $this->postJson('/admin/pengaturan/reset-data')->assertOk();
        $emptyState = $repo->getState();
        $this->assertCount(0, $emptyState['products']);
        $this->assertNotNull($authService->findUserByEmail('admin@minacikal.demo'));

        $this->postJson('/admin/pengaturan/preset-demo')->assertOk();
        $demoState = $repo->getState();
        $this->assertCount(10, $demoState['products']);
        $this->assertCount(1, $demoState['orders']);
    }
}
