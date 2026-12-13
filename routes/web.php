<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [CatalogController::class, 'index'])->name('katalog');
Route::get('/produk/{code}', [CatalogController::class, 'show'])->name('produk.show');
Route::post('/favorit/toggle', [FavoriteController::class, 'toggle'])->name('favorit.toggle');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('keranjang.add');

// Auth routes
Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->name('login.post');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->name('register.post');
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

// Authenticated customer routes
Route::middleware('mc.auth')->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('keranjang');
    Route::patch('/keranjang/{product}', [CartController::class, 'update'])->name('keranjang.update');
    Route::delete('/keranjang/{product}', [CartController::class, 'remove'])->name('keranjang.remove');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pembayaran/{orderCode}', [PaymentController::class, 'show'])->name('pembayaran.show');
    Route::post('/pembayaran/{orderCode}/simulasi', [PaymentController::class, 'simulate'])->name('pembayaran.simulate');
    Route::post('/pembayaran/{orderCode}/upload-bukti', [PaymentController::class, 'uploadProof'])->name('pembayaran.upload');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('pesanan');
    Route::get('/pesanan/{orderCode}', [OrderController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{orderCode}/jadwal/respon', [OrderController::class, 'respondReschedule'])->name('pesanan.reschedule.respond');
    Route::post('/pesanan/{orderCode}/ulasan', [OrderController::class, 'storeReview'])->name('pesanan.review.store');

    Route::get('/akun', [AccountController::class, 'index'])->name('akun');
    Route::patch('/akun/profil', [AccountController::class, 'updateProfile'])->name('akun.profil');
    Route::post('/akun/alamat', [AccountController::class, 'saveAddress'])->name('akun.alamat.save');
    Route::delete('/akun/alamat/{address}', [AccountController::class, 'deleteAddress'])->name('akun.alamat.delete');
    Route::post('/akun/password', [AccountController::class, 'changePassword'])->name('akun.password');
});

// Admin routes
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.ringkasan'));
    Route::get('/ringkasan', [AdminDashboardController::class, 'index'])->name('ringkasan');

    Route::get('/produk-stok', [AdminProductController::class, 'index'])->name('produk');
    Route::post('/produk-stok', [AdminProductController::class, 'store'])->name('produk.store');
    Route::put('/produk-stok/{product}', [AdminProductController::class, 'update'])->name('produk.update');
    Route::patch('/produk-stok/{product}/stok', [AdminProductController::class, 'quickStock'])->name('produk.stok');
    Route::patch('/produk-stok/{product}/toggle', [AdminProductController::class, 'toggle'])->name('produk.toggle');
    Route::delete('/produk-stok/kosongkan', [AdminProductController::class, 'clearAll'])->name('produk.clear');
    Route::delete('/produk-stok/{product}', [AdminProductController::class, 'destroy'])->name('produk.destroy');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('pesanan');
    Route::get('/pesanan/{orderCode}', [AdminOrderController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{orderCode}/konfirmasi', [AdminOrderController::class, 'confirm'])->name('pesanan.confirm');
    Route::post('/pesanan/{orderCode}/verifikasi-pembayaran', [AdminOrderController::class, 'verifyPayment'])->name('pesanan.verify_payment');
    Route::post('/pesanan/{orderCode}/tolak-pembayaran', [AdminOrderController::class, 'rejectPayment'])->name('pesanan.reject_payment');
    Route::post('/pesanan/{orderCode}/lanjut', [AdminOrderController::class, 'advance'])->name('pesanan.advance');
    Route::post('/pesanan/{orderCode}/usulkan-jadwal', [AdminOrderController::class, 'proposeReschedule'])->name('pesanan.propose');
    Route::post('/pesanan/{orderCode}/catatan', [AdminOrderController::class, 'recordFollowUp'])->name('pesanan.followup');
    Route::post('/pesanan/{orderCode}/batalkan', [AdminOrderController::class, 'cancel'])->name('pesanan.cancel');

    Route::get('/jadwal-pengiriman', [AdminScheduleController::class, 'index'])->name('jadwal');
    Route::get('/pelanggan', [AdminCustomerController::class, 'index'])->name('pelanggan');

    Route::get('/ulasan', [AdminReviewController::class, 'index'])->name('ulasan');
    Route::post('/ulasan/{review}/balas', [AdminReviewController::class, 'reply'])->name('ulasan.reply');

    Route::get('/laporan', [AdminReportController::class, 'index'])->name('laporan');
    Route::get('/laporan/data', [AdminReportController::class, 'data'])->name('laporan.data');
    Route::get('/laporan/export', [AdminReportController::class, 'exportCsv'])->name('laporan.export');

    Route::get('/pengaturan', [AdminSettingController::class, 'index'])->name('pengaturan');
    Route::post('/pengaturan/usaha', [AdminSettingController::class, 'updateBusiness'])->name('pengaturan.usaha');
    Route::post('/pengaturan/geocode', [AdminSettingController::class, 'geocode'])->name('pengaturan.geocode');
    Route::post('/pengaturan/tarif', [AdminSettingController::class, 'updateRegencyFees'])->name('pengaturan.tarif');
    Route::post('/pengaturan/bank', [AdminSettingController::class, 'updateBank'])->name('pengaturan.bank');
    Route::delete('/pengaturan/bank/{bankId}', [AdminSettingController::class, 'deleteBank'])->name('pengaturan.bank.delete');
    Route::post('/pengaturan/preset-demo', [AdminSettingController::class, 'loadPreset'])->name('pengaturan.preset');
    Route::post('/pengaturan/reset-data', [AdminSettingController::class, 'resetData'])->name('pengaturan.reset');
});
