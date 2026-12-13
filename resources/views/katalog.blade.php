@extends('layouts.app')

@section('title', 'Katalog Bibit | Mina Cikal')

@section('content')
  @php
    $waHref = !empty($siteSettings['whatsappNumber']) ? whatsapp_url($siteSettings['whatsappNumber']) : '#';
    $hasWa = !empty($siteSettings['whatsappNumber']);
  @endphp

  <main class="page-shell">
    <div class="container stack">
      <div class="page-header-plain">
        <h1 class="page-title">Pilih bibit sesuai kebutuhan kolam.</h1>
        <p class="muted page-subtitle">
          Bandingkan jenis, bak, ukuran, harga, dan ketersediaan dalam tampilan yang ringkas.
        </p>
      </div>

      <div class="order-filter-tabs catalog-tabs" role="tablist">
        <button
          type="button"
          class="tab-pill {{ $initialTab === 'all' ? 'active' : '' }}"
          id="tab-all-btn"
          data-catalog-tab="all"
        >
          Semua Produk
        </button>
        <button
          type="button"
          class="tab-pill {{ $initialTab === 'favorit' ? 'active' : '' }}"
          id="tab-fav-btn"
          data-catalog-tab="favorit"
        >
          {!! svg_icon('heart') !!}
          <span>Favorit</span>
          <span id="fav-badge-count" class="fav-count-badge">({{ count($favoriteIds ?? []) }})</span>
        </button>
      </div>

      <search>
        <div class="catalog-filter-bar">
          <div class="filter-field filter-search">
            <label class="filter-label" for="catalog-search">Cari bibit</label>
            <div class="search-input-wrap">
              <span class="search-icon">{!! svg_icon('search') !!}</span>
              <input
                type="text"
                id="catalog-search"
                class="search-input"
                placeholder="Cari jenis atau ukuran"
                autocomplete="off"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
              />
            </div>
          </div>

          <div class="filter-field filter-select">
            <label class="filter-label" for="jenis">Jenis</label>
            <div class="select-wrap">
              <select id="jenis" class="custom-select">
                <option value="all" @selected($initialJenis === 'all')>Semua jenis</option>
                <option value="mutiara" @selected($initialJenis === 'mutiara')>Lele Mutiara</option>
                <option value="masamo" @selected($initialJenis === 'masamo')>Lele Masamo</option>
              </select>
              <span class="select-chevron">{!! svg_icon('chevron') !!}</span>
            </div>
          </div>

          <div class="filter-field filter-select">
            <label class="filter-label" for="bak">Ukuran</label>
            <div class="select-wrap">
              <select id="bak" class="custom-select">
                <option value="all" @selected($initialBak === 'all')>Semua bak</option>
                @foreach ($availableBaks as $bakNum)
                  <option value="{{ $bakNum }}" @selected($initialBak === (string) $bakNum)>Bak {{ $bakNum }}</option>
                @endforeach
              </select>
              <span class="select-chevron">{!! svg_icon('chevron') !!}</span>
            </div>
          </div>
        </div>
      </search>

      <div id="grid" class="catalog-grid">
        @if (empty($products))
          <div class="catalog-empty-card" id="catalog-empty-initial">
            <div class="catalog-empty-icon">{!! svg_icon('fish') !!}</div>
            <h3 class="catalog-empty-title">Belum ada bibit yang ditampilkan</h3>
            <p class="catalog-empty-sub">Katalog bibit sedang disiapkan oleh pengelola Mina Cikal.</p>
          </div>
        @else
          @foreach ($products as $product)
            @include('partials.product-card', ['product' => $product, 'lowStockThreshold' => $lowStockThreshold])
          @endforeach
        @endif

        <div class="catalog-empty-card" id="catalog-empty-fav" hidden>
          <div class="catalog-empty-icon catalog-empty-icon--fav">{!! svg_icon('heart') !!}</div>
          <h3 class="catalog-empty-title">Belum Ada Bibit Favorit</h3>
          <p class="catalog-empty-sub">
            Klik ikon hati pada kartu bibit lele untuk menyimpannya ke daftar favorit Anda.
          </p>
          <button type="button" class="btn btn--primary" id="btn-browse-all">Lihat Semua Bibit</button>
        </div>

        <div class="catalog-empty-card" id="catalog-empty-filter" hidden>
          <div class="catalog-empty-icon">{!! svg_icon('search') !!}</div>
          <h3 class="catalog-empty-title">Tidak ada bibit yang cocok</h3>
          <p class="catalog-empty-sub">Coba ubah filter jenis lele, ukuran bak, atau kata pencarian Anda.</p>
        </div>
      </div>

      <div id="panduan" class="bottom-cta-banner">
        <div class="bottom-cta-text">
          <span class="section-kicker">Masih bingung memilih?</span>
          <h2 class="bottom-cta-title">Cocokkan ukuran bibit dengan kesiapan kolammu.</h2>
        </div>
        <div class="row-actions">
          <a class="btn btn--secondary" href="{{ route('home') }}#cara-pesan">
            <span>Lihat panduan</span>
            <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
          </a>
          <a
            class="btn btn--primary"
            data-wa
            href="{{ $waHref }}"
            @if ($hasWa) target="_blank" rel="noopener" @else aria-disabled="true" @endif
          >
            <span>Konsultasi via WhatsApp</span>
            <span class="btn-arrow">{!! svg_icon('chat') !!}</span>
          </a>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script>
    window.__KATALOG_INIT__ = {
      activeTab: {{ \Illuminate\Support\Js::from($initialTab) }},
      favoriteIds: {{ \Illuminate\Support\Js::from($favoriteIds ?? []) }},
      hasProducts: {{ \Illuminate\Support\Js::from(!empty($products)) }}
    };
  </script>
  <script src="{{ asset('js/pages/katalog.js') }}"></script>
@endpush
