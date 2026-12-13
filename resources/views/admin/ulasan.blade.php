@extends('layouts.admin')

@section('title', 'Ulasan Pelanggan | Admin Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title">Ulasan &amp; Kepuasan Pelanggan</h1>
      <p class="muted admin-page-subtitle">
        Pantau testimoni pembeli, penilaian bintang, dan berikan respon balasan resmi dari
        pengelola Mina Cikal.
      </p>
    </div>
  </div>

  <div class="stack">
    <section class="card card--padded review-summary-card" aria-label="Rangkuman Penilaian">
      <div class="review-summary-grid">
        <div class="review-score-col">
          <span class="muted small review-kicker">Rata-rata Penilaian</span>
          <div class="review-avg-score">
            <span id="rating-avg-num">{{ str_replace('.', ',', number_format($avgRating, 1)) }}</span>
            <span class="review-avg-max">/ 5</span>
          </div>
          <div id="rating-stars-visual" class="rating-text-color">{!! $reviewService->renderStarsHtml((int) round($avgRating)) !!}</div>
          <span class="muted small" id="rating-total-label">
            Dari total {{ $totalCount }} ulasan pembeli
          </span>
        </div>

        <div id="rating-bars-container" class="review-bars-col">
          @foreach ([5, 4, 3, 2, 1] as $star)
            @php
              $cnt = $counts[$star] ?? 0;
              $pct = $totalCount ? (int) round(($cnt / $totalCount) * 100) : 0;
            @endphp
            <div class="review-bar-row">
              <span class="review-bar-label">{{ $star }} Bintang</span>
              <div class="review-bar-track">
                <div class="review-bar-fill" style="width: {{ $pct }}%"></div>
              </div>
              <span class="muted review-bar-count">{{ $cnt }}</span>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <section
      class="card card--compact chips"
      id="review-tabs"
      role="tablist"
      aria-label="Filter Ulasan"
    >
      <button type="button" class="chip active" data-filter="all">Semua ({{ $totalCount }})</button>
      <button type="button" class="chip" data-filter="5">5 Bintang ({{ $counts[5] }})</button>
      <button type="button" class="chip" data-filter="4">4 Bintang ({{ $counts[4] }})</button>
      <button type="button" class="chip" data-filter="3">3 Bintang ({{ $counts[3] }})</button>
      <button type="button" class="chip" data-filter="low">1-2 Bintang ({{ $counts[2] + $counts[1] }})</button>
    </section>

    <section id="review-cards-list" class="stack" aria-label="Daftar Ulasan">
      @foreach ($reviews as $review)
        @php
          $orderCode = $review['order']['orderCode'] ?? $review['orderId'] ?? '-';
        @endphp
        <article class="card card--padded stack" data-review-card data-rating="{{ $review['rating'] }}">
          <div class="admin-card-header-split">
            <div>
              <div class="rating-text-color">{!! $reviewService->renderStarsHtml((int) $review['rating']) !!}</div>
              <strong class="stock-item-name">{{ $review['customer']['name'] ?? 'Pelanggan' }}</strong>
              <span class="muted small">
                Pesanan <a class="table-order-link" href="{{ route('admin.pesanan.show', $orderCode) }}">{{ $orderCode }}</a>
              </span>
            </div>
            <span class="muted small">{{ format_date_id($review['createdAt'] ?? null, 'long') }}</span>
          </div>

          <p class="review-card-comment">
            @if (!empty($review['comment']))
              {{ $review['comment'] }}
            @else
              <span class="muted">Pelanggan tidak menyertakan komentar teks.</span>
            @endif
          </p>

          @if (!empty($review['adminReply']))
            <div class="admin-reply-box" data-reply-display="{{ $review['id'] }}">
              <div class="flex-between">
                <strong class="admin-reply-author">Respon Resmi Mina Cikal</strong>
                <button type="button" class="btn btn--outline btn--xs" data-edit-reply="{{ $review['id'] }}">Edit</button>
              </div>
              <p class="admin-reply-text">{{ $review['adminReply'] }}</p>
            </div>
          @else
            <div data-reply-trigger="{{ $review['id'] }}">
              <button type="button" class="btn btn--outline btn--sm" data-reply="{{ $review['id'] }}">
                + Berikan Respon Balasan
              </button>
            </div>
          @endif

          <div id="reply-form-{{ $review['id'] }}" class="reply-form-box stack" hidden>
            <div class="field">
              <label for="reply-text-{{ $review['id'] }}">Balasan dari Penjual</label>
              <textarea id="reply-text-{{ $review['id'] }}" rows="2" placeholder="Tuliskan apresiasi atau tanggapan untuk pembeli...">{{ $review['adminReply'] ?? '' }}</textarea>
            </div>
            <div class="row-actions">
              <button type="button" class="btn btn--primary btn--sm" data-save-reply="{{ $review['id'] }}">Simpan Balasan</button>
              <button type="button" class="btn btn--secondary btn--sm" data-cancel-reply="{{ $review['id'] }}">Batal</button>
            </div>
          </div>
        </article>
      @endforeach
    </section>

    <section class="card empty-box" id="review-empty" @if(!empty($reviews)) hidden @endif>
      <div class="empty-box__inner">
        <span class="empty-box__icon">{!! svg_icon('star') !!}</span>
        <h2 class="empty-box__title">Belum Ada Ulasan</h2>
        <p class="muted empty-box__desc">
          Belum ada ulasan pembeli pada filter penilaian ini.
        </p>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('js/pages/admin-ulasan.js') }}"></script>
@endpush
