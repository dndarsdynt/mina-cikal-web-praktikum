@extends('layouts.app')

@section('title', 'Keranjang Belanja | Mina Cikal')

@section('content')
  <main class="page-shell">
    <div class="container stack">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span class="breadcrumb-sep">/</span>
        <span class="breadcrumb-current">Keranjang</span>
      </nav>

      <div class="page-header-plain">
        <h1 class="page-title">Pesananmu Hampir Siap</h1>
        <p class="muted page-subtitle">
          Periksa jenis, ukuran, dan jumlah bibit lele sebelum melanjutkan ke proses pembayaran.
        </p>
      </div>

      <div class="card empty-state-card empty-box" id="cart-empty" @if(!empty($cartItems)) hidden @endif>
        <div class="empty-icon">
          {!! svg_icon('cart') !!}
        </div>
        <h2 class="empty-box__title">Keranjang Belanja Masih Kosong</h2>
        <p class="muted empty-box__desc">
          Pilih bibit Lele Mutiara atau Masamo berkualitas di katalog kami.
        </p>
        <a class="btn btn--primary" href="{{ route('katalog') }}">Jelajahi Katalog Bibit</a>
      </div>

      <div class="cart-split-layout" id="cart-layout" @if(empty($cartItems)) hidden @endif>
        <div class="cart-items-col">
          <div class="cart-items-list stack" id="cart-items-container">
            @foreach ($cartItems as $item)
              @php
                $product = $item['product'] ?? null;
                $pid = $item['productId'] ?? '';
                $qty = (int) ($item['quantity'] ?? 0);
              @endphp
              @if (!$product || empty($product['active']))
                <article class="cart-item-card card" data-cart-product-id="{{ $pid }}">
                  <p class="muted">Produk ini tidak lagi aktif di katalog.</p>
                  <div>
                    <button type="button" class="btn btn--danger btn--sm" data-del="{{ $pid }}">
                      {!! svg_icon('trash') !!} Hapus
                    </button>
                  </div>
                </article>
              @else
                @php
                  $stockCheck = $cartService->checkQuantity($product, $qty);
                  $errMsg = $stockCheck['ok'] ? '' : $stockCheck['error'];
                  $jenisLabel = format_jenis($product['type'] ?? 'mutiara');
                  $sizeLabel = format_size($product['sizeMinCm'] ?? 0, $product['sizeMaxCm'] ?? 0);
                @endphp
                <article class="cart-item-card card" data-cart-product-id="{{ $product['id'] }}">
                  <div class="cart-item-main">
                    <div class="cart-item-thumb">
                      <img src="{{ product_image_url($product) }}" alt="{{ $jenisLabel }} Bak {{ $product['bakNumber'] }}">
                    </div>
                    <div class="cart-item-details">
                      <div class="cart-item-head">
                        <div>
                          <h3 class="cart-item-title">{{ $jenisLabel }}</h3>
                          <p class="cart-item-sub">Bak {{ $product['bakNumber'] }} · ukuran {{ $sizeLabel }}</p>
                          <p class="cart-item-unit-price">{{ format_rupiah($product['pricePerFish']) }} / ekor</p>
                        </div>
                        <button
                          type="button"
                          class="btn-icon-del btn btn--outline btn--sm"
                          data-del="{{ $product['id'] }}"
                          title="Hapus dari keranjang"
                          aria-label="Hapus dari keranjang"
                        >
                          {!! svg_icon('trash') !!}
                        </button>
                      </div>

                      <div class="cart-item-ctrls">
                        <div class="cart-qty-block">
                          <span class="ctrl-label">Jumlah:</span>
                          <div class="stepper-pill">
                            <button type="button" class="stepper-btn" data-adj="-100" data-id="{{ $product['id'] }}" aria-label="Kurangi 100 ekor">-</button>
                            <input
                              type="number"
                              inputmode="numeric"
                              min="500"
                              step="100"
                              class="stepper-input stepper-input--sm"
                              data-qty-val="{{ $product['id'] }}"
                              data-raw-qty="{{ $qty }}"
                              data-stock-count="{{ $product['stockCount'] }}"
                              value="{{ $qty }}"
                              aria-label="Jumlah pembelian {{ $jenisLabel }}"
                            />
                            <button type="button" class="stepper-btn" data-adj="100" data-id="{{ $product['id'] }}" aria-label="Tambah 100 ekor">+</button>
                          </div>
                        </div>

                        <div class="cart-subtotal-block">
                          <span class="ctrl-label">Subtotal</span>
                          <strong class="cart-subtotal-val" data-item-subtotal="{{ $product['id'] }}">{{ format_rupiah($product['pricePerFish'] * $qty) }}</strong>
                        </div>
                      </div>

                      <p class="error-msg-pill notice notice--warn" role="alert" data-item-err="{{ $product['id'] }}" @if(!$errMsg) hidden @endif>{{ $errMsg }}</p>
                    </div>
                  </div>
                  <div class="cart-item-notice">
                    <span>Minimal pemesanan: <strong>500 ekor</strong> per variasi bak lele (kelipatan <strong>100 ekor</strong>, dapat diketik langsung).</span>
                  </div>
                </article>
              @endif
            @endforeach
          </div>
        </div>

        <aside class="cart-summary-col">
          <div class="cart-summary-card">
            <span class="summary-kicker">Ringkasan Pesanan</span>
            <h2 class="summary-title">Total Keranjang</h2>

            <div class="summary-rows">
              <div class="summary-row">
                <span id="cart-lines-fish" class="muted">{{ $summary['lines'] }} variasi · {{ format_num($summary['fish']) }} ekor</span>
                <span class="font-medium" id="cart-subtotal-text">{{ format_rupiah($summary['subtotal']) }}</span>
              </div>
              <div class="summary-row small">
                <span class="muted">Biaya Pengantaran</span>
                <span class="muted">Dihitung saat checkout</span>
              </div>
            </div>

            <div class="summary-row summary-row--total">
              <div>
                <span class="total-label">Perkiraan Total</span>
                <span class="muted small">Belum termasuk ongkir</span>
              </div>
              <strong class="total-val" id="cart-total-val">{{ format_rupiah($summary['subtotal']) }}</strong>
            </div>

            <div class="summary-cta-wrap">
              <a class="btn btn--primary-full" id="cart-btn-checkout" href="{{ route('checkout') }}">
                <span>Lanjutkan ke Checkout</span>
                <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
              </a>
            </div>

            <div class="summary-assurance">
              <p>
                Metode penerimaan (Ambil di Kolam atau Diantar Kurir) serta pemilihan jadwal dapat
                ditentukan pada halaman berikutnya.
              </p>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/pages/keranjang.js') }}"></script>
@endpush
