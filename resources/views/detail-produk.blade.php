@extends('layouts.app')

@php
  $typeLabel = $product ? format_jenis($product['type'] ?? 'mutiara') : '';
  $sizeLabel = $product ? format_size($product['sizeMinCm'] ?? 0, $product['sizeMaxCm'] ?? 0) : '';
@endphp

@section('title', $product ? ($typeLabel . ' Bak ' . $product['bakNumber'] . ' | Mina Cikal') : 'Detail Produk | Mina Cikal')

@section('content')
  <main class="section">
    <div class="container stack">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span class="breadcrumb-sep">/</span>
        <a href="{{ route('katalog') }}">Katalog</a>
        <span class="breadcrumb-sep">/</span>
        <span class="breadcrumb-current" id="breadcrumb-current-product">
          {{ $product ? ($typeLabel . ' · Bak ' . $product['bakNumber']) : 'Tidak Ditemukan' }}
        </span>
      </nav>

      @if (!$product)
        <div id="detail-not-found" class="card empty-box">
          <div class="empty-box__inner">
            <span class="empty-box__icon">{!! svg_icon('box') !!}</span>
            <h2 class="empty-box__title">Produk Tidak Ditemukan</h2>
            <p class="muted empty-box__desc">
              Bibit lele mungkin sudah tidak dijual, dinonaktifkan, atau ID bak tidak valid.
            </p>
            <a class="btn btn--primary" href="{{ route('katalog') }}">Kembali ke Katalog Bibit</a>
          </div>
        </div>
      @else
        @php
          $stockInfo = product_stock_status($product, $lowStockThreshold);
          $advantages = product_advantages_list($product);
          $hasCert = ($product['type'] ?? '') === 'masamo' && (!empty($product['certificateNumber']) || !empty($product['certificatePhoto']));
          $desc = !empty($product['description'])
              ? $product['description']
              : "Bibit ikan lele unggul jenis {$typeLabel} ukuran {$sizeLabel} hasil seleksi kolam Mina Cikal. Sehat, lincah, dan memiliki laju pertumbuhan optimal.";
        @endphp

        <div id="detail-content-wrap" class="detail-product-layout">
          <div class="detail-product-media-col">
            <div class="detail-photo-card" id="detail-photo-wrap">
              <img
                id="detail-main-img"
                src="{{ product_image_url($product) }}"
                alt="{{ $typeLabel }} · Bak {{ $product['bakNumber'] }}"
                class="detail-photo-img"
              />
              <div class="detail-media-badges">
                <span class="badge {{ $stockInfo['badgeClass'] }}" id="detail-stock-badge">
                  {{ $stockInfo['cls'] === 'low' ? 'Stok Menipis' : $stockInfo['label'] }}
                </span>
              </div>
            </div>

            @if ($hasCert)
              <div class="cert-card-box" id="detail-cert-box">
                <div class="cert-card-head">
                  <span class="cert-icon">{!! svg_icon('shield') !!}</span>
                  <strong class="cert-card-title">Sertifikat Mutu Benih Lele</strong>
                </div>
                @if (!empty($product['certificateNumber']))
                  <p class="muted small cert-num-text" id="detail-cert-num">
                    Nomor Sertifikat: <strong>{{ $product['certificateNumber'] }}</strong>
                  </p>
                @endif
                @if (!empty($product['certificatePhoto']))
                  <img
                    id="detail-cert-img"
                    src="{{ $product['certificatePhoto'] }}"
                    alt="Dokumen Sertifikat"
                    class="cert-img-preview"
                  />
                @endif
              </div>
            @endif

            <div class="card guarantee-card">
              <strong class="guarantee-title">Jaminan Kualitas Mina Cikal:</strong>
              <ul class="checklist">
                <li>
                  {!! svg_icon('check') !!}
                  <span>Garansi hidup &amp; sehat sampai kolam pembeli</span>
                </li>
                <li>
                  {!! svg_icon('check') !!}
                  <span>Bibit disortir manual keseragaman ukurannya</span>
                </li>
                <li>
                  {!! svg_icon('check') !!}
                  <span>Pengantaran armada beroksigen ke seluruh Kuningan &amp; Cirebon</span>
                </li>
              </ul>
            </div>
          </div>

          <div class="detail-product-info-col stack">
            <div class="detail-info-header">
              <h1 class="detail-product-title" id="detail-title">{{ $typeLabel }}</h1>
              <p class="detail-product-bak" id="detail-subtitle">Bak {{ $product['bakNumber'] }} · Ukuran {{ $sizeLabel }}</p>
            </div>

            <div class="detail-price-box">
              <p class="detail-price-main">
                <strong id="detail-price">{{ format_rupiah($product['pricePerFish']) }}</strong>
                <span class="muted detail-price-unit">/ ekor</span>
              </p>
              <p class="detail-stock-count">
                Stok siap panen di kolam: <strong id="detail-stock-count">{{ format_num($product['stockCount']) }} ekor</strong>
              </p>
            </div>

            <div id="detail-desc-wrap">
              <p class="detail-desc-text" id="detail-desc">{{ $desc }}</p>
            </div>

            @if (!empty($advantages))
              <div class="detail-adv-list" id="detail-adv-box">
                <strong class="detail-adv-title">Karakteristik &amp; Keunggulan:</strong>
                <ul class="checklist" id="detail-adv-list">
                  @foreach ($advantages as $adv)
                    <li>
                      <span>{!! svg_icon('check') !!}</span>
                      <span>{{ $adv }}</span>
                    </li>
                  @endforeach
                </ul>
              </div>
            @endif

            <div class="detail-buybox-card">
              <div class="field">
                <label for="qty" class="buybox-label">Jumlah Pembelian Bibit (Ekor)</label>
                <div class="stepper-pill stepper-pill--lg">
                  <button
                    type="button"
                    class="stepper-btn btn btn--outline stepper-btn--square"
                    id="btn-qty-minus"
                    aria-label="Kurangi 100 ekor"
                  >
                    -
                  </button>
                  <input
                    id="qty"
                    type="number"
                    inputmode="numeric"
                    min="500"
                    step="100"
                    value="500"
                    class="stepper-input"
                  />
                  <button
                    type="button"
                    class="stepper-btn btn btn--outline stepper-btn--square"
                    id="btn-qty-plus"
                    aria-label="Tambah 100 ekor"
                  >
                    +
                  </button>
                </div>
                <span class="muted small buybox-min-hint">
                  Minimal pemesanan: <strong>500 ekor</strong> dan kelipatan <strong>100 ekor</strong> (dapat diketik langsung).
                </span>
                <span id="qty-err" class="notice notice--warn" role="alert" hidden></span>
              </div>

              <div class="buybox-subtotal-row">
                <span class="muted">Estimasi Subtotal:</span>
                <strong id="sub" class="buybox-subtotal-val">{{ format_rupiah($product['pricePerFish'] * 500) }}</strong>
              </div>

              <button
                type="button"
                class="btn btn--primary buybox-add-btn"
                id="add"
                @disabled($stockInfo['cls'] === 'out')
              >
                @if ($stockInfo['cls'] === 'out')
                  Stok Habis
                @else
                  {!! svg_icon('cart') !!}
                  <span>Tambah ke Keranjang</span>
                @endif
              </button>

              <div id="ok" class="buybox-feedback" role="status"></div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection

@if ($product)
  @php
    $detailCartUrl = !empty($currentUser) ? route('keranjang') : route('login', ['next' => 'keranjang']);
  @endphp
  @push('scripts')
    <script>
      window.__DETAIL_PRODUCT__ = {
        id: {{ \Illuminate\Support\Js::from($product['id']) }},
        pricePerFish: {{ \Illuminate\Support\Js::from($product['pricePerFish']) }},
        stockCount: {{ \Illuminate\Support\Js::from($product['stockCount']) }},
        minQty: 500,
        cartUrl: {{ \Illuminate\Support\Js::from($detailCartUrl) }}
      };
    </script>
    <script src="{{ asset('js/pages/detail.js') }}"></script>
  @endpush
@endif
