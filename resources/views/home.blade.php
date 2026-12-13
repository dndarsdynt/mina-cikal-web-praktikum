@extends('layouts.app')

@section('title', 'Mina Cikal | Bibit Lele Lokal Kuningan—Cirebon')

@section('content')
  @php
    $hero = $banners['hero'] ?? [];
    $promo = $banners['promo'] ?? [];
    $consultation = $banners['consultation'] ?? [];
    $heroImg = !empty($hero['imageUrl']) ? asset($hero['imageUrl']) : asset('assets/images/hero-budidaya.jpg');
    $opacity = isset($hero['overlayOpacity']) && is_numeric($hero['overlayOpacity']) ? (float) $hero['overlayOpacity'] : 0.55;
    $midOpacity = min(1, $opacity * 0.9);
    $endOpacity = max(0.2, $opacity * 0.5);
    $waHref = !empty($settings['whatsappNumber']) ? whatsapp_url($settings['whatsappNumber']) : '#';
    $hasWa = !empty($settings['whatsappNumber']);
  @endphp

  @if (!empty($promo['active']) && !empty($promo['text']))
    <div id="landing-promo-bar" class="landing-promo-bar">
      <div class="container landing-promo-inner">
        <span class="badge badge--ok" id="promo-bar-badge">{{ $promo['badge'] ?? 'INFO' }}</span>
        <span id="promo-bar-text" class="promo-text">{{ $promo['text'] }}</span>
        <a href="{{ $promo['linkUrl'] ?? route('katalog') }}" id="promo-bar-link" class="promo-link">
          <span id="promo-bar-link-text">{{ $promo['linkText'] ?? 'Lihat' }}</span>
          {!! svg_icon('arrow') !!}
        </a>
      </div>
    </div>
  @endif

  <main>
    <section class="hero-wrap">
      <div class="container">
        <div class="hero-card">
          <div class="hero-bg-media">
            <img
              id="hero-bg-img"
              src="{{ $heroImg }}"
              alt="Budidaya Bibit Lele Mina Cikal"
              class="hero-bg-img"
            />
            <div
              class="hero-bg-overlay"
              id="hero-bg-overlay"
              style="background: linear-gradient(90deg, rgba(16, 59, 130, {{ $opacity }}) 0%, rgba(16, 59, 130, {{ $midOpacity }}) 55%, rgba(16, 59, 130, {{ $endOpacity }}) 100%);"
            ></div>
          </div>
          <div class="hero-content">
            <div class="hero-badge">
              <span class="hero-badge-dot"></span>
              <span id="hero-badge-text">{{ $hero['badgeText'] ?? 'Bibit lele • Kuningan—Cirebon' }}</span>
            </div>
            <h1 class="hero-title" id="hero-title">{{ $hero['title'] ?? 'Pilih bibit lele untuk kebutuhan kolam Anda.' }}</h1>
            <p class="hero-lead" id="hero-lead">
              {{ $hero['subtitle'] ?? 'Lihat pilihan Mutiara dan Masamo, ukuran yang tersedia, serta informasi stok dalam satu katalog.' }}
            </p>
            <div class="hero-actions">
              <a class="btn btn--primary" id="hero-btn" href="{{ route('katalog') }}">
                <span id="hero-btn-text">{{ $hero['buttonText'] ?? 'Lihat Bibit' }}</span>
                <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
              </a>
            </div>
          </div>
        </div>

        <div class="quick-grid">
          <a class="quick-card" href="{{ route('katalog', ['jenis' => 'mutiara']) }}">
            <span class="quick-icon">{!! svg_icon('fish') !!}</span>
            <div class="quick-info">
              <strong>Lele Mutiara</strong>
              <span class="quick-desc">Lihat pilihan ukuran per bak</span>
            </div>
          </a>
          <a class="quick-card" href="{{ route('katalog', ['jenis' => 'masamo']) }}">
            <span class="quick-icon">{!! svg_icon('scale') !!}</span>
            <div class="quick-info">
              <strong>Lele Masamo</strong>
              <span class="quick-desc">Bandingkan stok dan harga</span>
            </div>
          </a>
          <a class="quick-card" href="#area-layanan">
            <span class="quick-icon">{!! svg_icon('pin') !!}</span>
            <div class="quick-info">
              <strong>Area layanan</strong>
              <span class="quick-desc">Kuningan hingga Cirebon</span>
            </div>
          </a>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container stack">
        <div class="section-head-split">
          <div>
            <span class="section-kicker">Pilihan bibit</span>
            <h2 class="section-title">Mau Mutiara atau Masamo?</h2>
          </div>
        </div>

        <div class="grid-2 type-grid">
          <article class="type-card">
            <div class="type-card__media">
              <img
                id="type-img-masamo"
                src="{{ $typeMeta['masamo']['image'] }}"
                alt="Lele Masamo Mina Cikal"
                class="type-card__img"
              />
              <span class="badge badge--pill-brand">Masamo</span>
            </div>
            <div class="type-card__body">
              <div class="type-card__text">
                <h3 class="type-card__title">Lele Masamo</h3>
                <p class="type-card__desc" id="meta-masamo">{{ $typeMeta['masamo']['desc'] }}</p>
              </div>
              <a
                class="type-card__action"
                href="{{ route('katalog', ['jenis' => 'masamo']) }}"
                aria-label="Pilih Lele Masamo"
              >
                {!! svg_icon('arrow') !!}
              </a>
            </div>
          </article>

          <article class="type-card">
            <div class="type-card__media">
              <img
                id="type-img-mutiara"
                src="{{ $typeMeta['mutiara']['image'] }}"
                alt="Lele Mutiara Mina Cikal"
                class="type-card__img"
              />
              <span class="badge badge--pill-brand">Mutiara</span>
            </div>
            <div class="type-card__body">
              <div class="type-card__text">
                <h3 class="type-card__title">Lele Mutiara</h3>
                <p class="type-card__desc" id="meta-mutiara">{{ $typeMeta['mutiara']['desc'] }}</p>
              </div>
              <a
                class="type-card__action"
                href="{{ route('katalog', ['jenis' => 'mutiara']) }}"
                aria-label="Pilih Lele Mutiara"
              >
                {!! svg_icon('arrow') !!}
              </a>
            </div>
          </article>
        </div>
      </div>
    </section>

    @if (!empty($featuredProducts))
      <section id="featured" class="section section--subtle">
        <div class="container stack">
          <div class="section-head-split">
            <div>
              <span class="section-kicker">Katalog Pilihan</span>
              <h2 class="section-title">Bibit Siap Tebar di Kolam</h2>
            </div>
            <a class="btn btn--outline btn--sm" href="{{ route('katalog') }}">
              <span>Lihat Semua Bak</span>
              <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
            </a>
          </div>
          <div id="featured-grid" class="catalog-grid">
            @foreach ($featuredProducts as $product)
              @include('partials.product-card', ['product' => $product, 'lowStockThreshold' => $lowStockThreshold])
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <section class="section section--subtle">
      <div class="container">
        <div class="split-section">
          <div class="split-section__lead">
            <span class="section-kicker">Sebelum memesan</span>
            <h2 class="section-title">Siapkan kebutuhan kolam dengan lebih terarah.</h2>
            <p class="muted">
              Informasi singkat ini membantu Anda menentukan pilihan sebelum mengatur jumlah dan
              jadwal penerimaan bibit.
            </p>
          </div>
          <div class="split-section__content">
            <div class="guide-grid-2x2">
              <div class="guide-item">
                <span class="guide-num">01</span>
                <h3 class="guide-title">Kondisi kolam</h3>
                <p class="muted small">
                  Pastikan kolam dan air sudah dipersiapkan sebelum bibit diterima.
                </p>
              </div>
              <div class="guide-item">
                <span class="guide-num">02</span>
                <h3 class="guide-title">Pilihan ukuran</h3>
                <p class="muted small">
                  Cocokkan ukuran bibit dengan kebutuhan dan kondisi budidaya Anda.
                </p>
              </div>
              <div class="guide-item">
                <span class="guide-num">03</span>
                <h3 class="guide-title">Jumlah pesanan</h3>
                <p class="muted small">
                  Tentukan kebutuhan berdasarkan kapasitas kolam dan stok yang tersedia.
                </p>
              </div>
              <div class="guide-item">
                <span class="guide-num">04</span>
                <h3 class="guide-title">Waktu penerimaan</h3>
                <p class="muted small">
                  Pilih jadwal pengantaran atau pengambilan yang dapat Anda persiapkan.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="cara-pesan" class="section">
      <div class="container">
        <div class="split-section">
          <div class="split-section__lead">
            <span class="section-kicker">Cara pemesanan</span>
            <h2 class="section-title">Dari pilihan bibit ke jadwal penerimaan.</h2>
            <p class="muted">
              Proses dibuat singkat supaya detail pesanan mudah diperiksa sebelum dilanjutkan.
            </p>
          </div>
          <div class="split-section__content">
            <div class="steps-flow-v">
              <div class="step-v-card">
                <div class="step-v-icon">{!! svg_icon('fish') !!}</div>
                <div class="step-v-content">
                  <span class="step-v-num">01</span>
                  <h3 class="step-v-title">Pilih bibit</h3>
                  <p class="muted small">
                    Lihat jenis dan ukuran yang tersedia untuk kebutuhan kolam Anda.
                  </p>
                </div>
              </div>
              <div class="step-v-card">
                <div class="step-v-icon">{!! svg_icon('cart') !!}</div>
                <div class="step-v-content">
                  <span class="step-v-num">02</span>
                  <h3 class="step-v-title">Tentukan jumlah</h3>
                  <p class="muted small">
                    Pilih jumlah bibit, lalu periksa kembali detail pesanan.
                  </p>
                </div>
              </div>
              <div class="step-v-card">
                <div class="step-v-icon">{!! svg_icon('truck') !!}</div>
                <div class="step-v-content">
                  <span class="step-v-num">03</span>
                  <h3 class="step-v-title">Atur penerimaan</h3>
                  <p class="muted small">
                    Pilih diantar atau ambil di lokasi, kemudian tentukan jadwal.
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="area-layanan" class="section">
      <div class="container">
        <div class="service-area-grid">
          <div class="service-area-content">
            <span class="section-kicker">Area layanan</span>
            <h2 class="section-title">Sekitar Kabupaten Kuningan hingga Cirebon.</h2>
            <p class="muted">
              Pilihan pengiriman langsung dapat dipilih untuk wilayah Kabupaten Kuningan dan
              Cirebon. Anda juga dapat memilih ambil di lokasi saat membuat pesanan.
            </p>

            <div class="service-feature-list">
              <div class="service-feature-item">
                <div class="service-feature-icon">{!! svg_icon('truck') !!}</div>
                <div>
                  <h3 class="service-feature-title">Diantar atau ambil di lokasi</h3>
                  <p class="muted small">Pilih cara menerima bibit saat checkout.</p>
                </div>
              </div>

              <div class="service-feature-item">
                <div class="service-feature-icon">{!! svg_icon('chat') !!}</div>
                <div>
                  <h3 class="service-feature-title">Butuh bantuan memilih?</h3>
                  <p class="muted small">
                    Konsultasikan ukuran bibit dan persiapan kolam Anda langsung via WhatsApp.
                  </p>
                </div>
              </div>

              <div class="service-feature-item" id="service-address-box">
                <div class="service-feature-icon">{!! svg_icon('pin') !!}</div>
                <div>
                  <h3 class="service-feature-title">Alamat Kolam &amp; Operasional</h3>
                  <p class="muted small" id="service-address-text">{{ $serviceAddressText }}</p>
                </div>
              </div>
            </div>
          </div>

          <div class="service-area-img-box">
            <img
              src="{{ asset('assets/images/kolam.webp') }}"
              alt="Ilustrasi Area Budidaya Mina Cikal"
              class="service-area-img"
            />
            <div class="service-area-caption">
              <p>Foto kolam budidaya pembibitan lele Mina Cikal di Kabupaten Kuningan.</p>
            </div>
          </div>
        </div>

        <div class="map-embed-card">
          <div class="map-embed-header">
            <div class="map-embed-title-wrap">
              <span class="map-embed-icon">{!! svg_icon('pin') !!}</span>
              <div>
                <strong class="map-embed-title">Titik Lokasi Kolam Budidaya (Peta)</strong>
                <span class="muted small" id="map-coord-label">{{ $coordLabel }}</span>
              </div>
            </div>
            <a
              id="map-external-link"
              class="btn btn--outline btn--sm"
              href="https://www.google.com/maps?q={{ $mapQuery }}"
              target="_blank"
              rel="noopener"
            >
              <span>Buka di Google Maps</span>
              <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
            </a>
          </div>
          <div class="map-embed-frame-wrap">
            <iframe
              id="map-iframe"
              class="map-embed-iframe"
              title="Peta Lokasi Kolam Mina Cikal"
              src="https://maps.google.com/maps?q={{ $mapQuery }}&hl=id&z=15&output=embed"
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
          </div>
        </div>
      </div>
    </section>

    <section class="section section--flush-top" id="kontak">
      <div class="container">
        <div class="consultation-banner-card">
          <div class="consultation-banner-text">
            <span class="section-kicker" id="consultation-kicker">{{ $consultation['kicker'] ?? 'Konsultasi Budidaya' }}</span>
            <h2 class="consultation-banner-title" id="consultation-title">
              {{ $consultation['title'] ?? 'Bingung menentukan jenis bibit & ukuran kolam?' }}
            </h2>
            <p class="muted consultation-banner-sub" id="consultation-sub">
              {{ $consultation['subtitle'] ?? 'Tanyakan langsung pada tim budidaya Mina Cikal melalui WhatsApp.' }}
            </p>
            <p id="wa-note" class="muted small mt-2"></p>
          </div>
          <div class="consultation-banner-action">
            <a
              class="btn btn--primary btn--lg"
              data-wa
              id="consultation-btn"
              href="{{ $waHref }}"
              @if ($hasWa) target="_blank" rel="noopener" @else aria-disabled="true" @endif
            >
              <span id="consultation-btn-text">{{ $consultation['buttonText'] ?? 'Hubungi Kami via WhatsApp' }}</span>
              <span class="btn-arrow">{!! svg_icon('chat') !!}</span>
            </a>
          </div>
        </div>
      </div>
    </section>
  </main>
@endsection
