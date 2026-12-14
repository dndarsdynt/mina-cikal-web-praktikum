@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order['orderCode'] . ' | Mina Cikal')

@section('content')
  @php
    $isDelivery = ($order['deliveryMethod'] ?? '') === 'delivery';
    $orderStatus = $order['orderStatus'] ?? 'awaiting_confirmation';
    $paymentStatus = $order['paymentStatus'] ?? 'pending';
    $isDone = $orderStatus === 'completed';
    $isCancelled = $orderStatus === 'cancelled';
    $statusBadgeClass = $orderService->getStatusBadgeClass($orderStatus);
    $statusLabel = $isDone
        ? 'Selesai'
        : ($isCancelled ? 'Dibatalkan' : ($orderService::ORDER_LABEL[$orderStatus] ?? 'Dikonfirmasi'));
    $payBadgeClass = $orderService->getPaymentBadgeClass($paymentStatus);
    $payLabel = match ($paymentStatus) {
        'paid' => 'Sudah Dibayar',
        'awaiting_verification' => 'Menunggu Verifikasi Admin',
        'rejected' => 'Bukti Ditolak',
        default => 'Belum Dibayar',
    };

    $addressText = $isDelivery
        ? (format_address($order['deliveryAddress'] ?? null) ?: 'Alamat tujuan pengantaran')
        : 'Kolam Mina Cikal, Cigugur, Kabupaten Kuningan';

    $requestedDateStr = !empty($order['requestedDate'])
        ? format_date_id($order['requestedDate'], 'full')
        : 'Jadwal belum ditentukan';

    $requestedTimeStr = 'Jam operasional';
    if (!empty($order['requestedTime'])) {
        $requestedTimeStr = str_contains($order['requestedTime'], 'WIB')
            ? $order['requestedTime']
            : $order['requestedTime'] . ' WIB';
    }

    $overallBadgeClass = 'badge--pill-brand';
    $overallBadgeText = 'Dalam Proses';
    if ($isDone) {
        $overallBadgeClass = 'badge--ok';
        $overallBadgeText = 'Pesanan Selesai';
    } elseif ($isCancelled) {
        $overallBadgeClass = 'badge--out';
        $overallBadgeText = 'Pesanan Dibatalkan';
    }
  @endphp

  <main class="page-shell">
    <div class="container stack">
      <div class="page-header-plain">
        <h1 class="page-title" id="orders-page-title">Detail Pesanan {{ $order['orderCode'] }}</h1>
        <p class="muted page-subtitle" id="orders-page-subtitle">
          Pantau tahapan operasional sortir, pengantaran, hingga penyelesaian pesanan.
        </p>
      </div>

      <div id="orders-detail-view" class="stack">
        <div class="order-back-bar">
          <a href="{{ route('pesanan') }}" class="btn btn--outline btn--sm">
            &larr; Kembali ke Daftar Semua Pesanan
          </a>
        </div>

        <div id="order-detail-content" class="stack">
          @if ($orderService->proposalPending($order))
            @php
              $proposal = $order['rescheduleProposal'];
              $timeSuffix = !empty($proposal['time']) && str_contains($proposal['time'], 'WIB') ? '' : ' WIB';
            @endphp
            <div class="card notice notice--warn notice--accent-warn stack">
              <div>
                <strong class="notice-title">Pengelola Mengusulkan Perubahan Jadwal</strong>
                <p class="notice-desc">
                  Karena kapasitas panen/sortir kolam, pengelola mengusulkan waktu pengantaran/pengambilan baru:
                  <strong class="text-primary-strong">{{ $proposal['date'] }} pukul {{ $proposal['time'] }}{{ $timeSuffix }}</strong>.
                </p>
                @if (!empty($proposal['note']))
                  <p class="muted small text-italic">Catatan pengelola: "{{ $proposal['note'] }}"</p>
                @endif
              </div>
              <div class="row-actions">
                <button type="button" class="btn btn--primary btn--sm" id="btn-accept-reschedule">
                  {!! svg_icon('check') !!} Setujui Jadwal Baru
                </button>
                <button type="button" class="btn btn--outline btn--sm" id="btn-reject-reschedule">
                  Tolak Usulan Ini
                </button>
              </div>
            </div>
          @endif

          <div class="cart-split-layout">
            <div class="stack">
              <section class="card card--padded stack">
                <div class="flex-between-start">
                  <div>
                    <span class="muted small">Nomor Pesanan</span>
                    <h2 class="pay-order-id">{{ $order['orderCode'] }}</h2>
                  </div>
                  <div class="flex-row">
                    <span class="badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                    <span class="badge {{ $payBadgeClass }}">{{ $payLabel }}</span>
                  </div>
                </div>

                <div class="order-timeline-section">
                  <div class="order-timeline-head">
                    <div>
                      <h3 class="order-section-heading">Tahapan Pemenuhan Bibit</h3>
                      <p class="muted small order-section-sub">
                        Pantau perjalanan dan penanganan pesanan bibit Anda secara langsung.
                      </p>
                    </div>
                    <span class="badge {{ $overallBadgeClass }}">{{ $overallBadgeText }}</span>
                  </div>
                  <div class="vertical-timeline">
                    @include('partials.timeline', ['stages' => $stages])
                  </div>
                </div>
              </section>

              <section class="card card--padded stack">
                <h3 class="order-section-heading">Bibit yang Dipesan</h3>
                <div class="stack">
                  @foreach ($order['items'] ?? [] as $item)
                    <div class="order-item-line">
                      <div>
                        <strong>{{ format_jenis($item['type']) }} · Bak {{ $item['bakNumber'] }}</strong>
                        <span class="muted small pay-label-block">
                          {{ format_num($item['quantity']) }} ekor ({{ format_rupiah($item['pricePerFish']) }}/ekor)
                        </span>
                      </div>
                      <strong class="text-primary-strong">{{ format_rupiah($item['subtotal']) }}</strong>
                    </div>
                  @endforeach
                </div>
              </section>

              @if ($isDone)
                @if ($review)
                  <section class="card card--padded stack">
                    <strong class="order-section-heading">Ulasan Anda</strong>
                    <div>
                      <div class="rating-text-color">{!! $reviewService->renderStarsHtml((int) $review['rating']) !!}</div>
                      <p class="review-quote">"{{ !empty($review['comment']) ? $review['comment'] : 'Puas dengan bibit lele Mina Cikal.' }}"</p>
                      @if (!empty($review['adminReply']))
                        <div class="review-reply-box">
                          <strong class="review-reply-title">Respon Toko:</strong>
                          <p class="review-reply-body">{{ $review['adminReply'] }}</p>
                        </div>
                      @endif
                    </div>
                  </section>
                @else
                  <section class="card card--padded stack text-center">
                    <strong class="order-section-heading">Pesanan Selesai</strong>
                    <p class="muted small">
                      Bagikan ulasan dan rating kepuasan Anda terhadap kualitas bibit Mina Cikal.
                    </p>
                    <div>
                      <button type="button" class="btn btn--primary" id="btn-open-review">
                        &#9733; Beri Penilaian &amp; Ulasan
                      </button>
                    </div>
                  </section>
                @endif
              @endif
            </div>

            <aside class="stack">
              <section class="card card--padded stack">
                <h3 class="order-section-heading">Jadwal &amp; Pengambilan</h3>
                <div class="order-info-list">
                  <p>Metode: <strong>{{ $isDelivery ? 'Diantar Kurir' : 'Ambil di Kolam' }}</strong></p>
                  <p>Waktu: <strong>{{ $requestedDateStr }}, {{ $requestedTimeStr }}</strong></p>
                  <p>Lokasi: <strong>{{ $addressText }}</strong></p>
                </div>
              </section>

              <section class="card card--padded stack">
                <h3 class="order-section-heading">Ringkasan Biaya</h3>
                <div class="order-fee-rows">
                  <div class="flex-between">
                    <span class="muted">Subtotal Bibit</span>
                    <span>{{ format_rupiah($order['subtotal']) }}</span>
                  </div>
                  <div class="flex-between">
                    <span class="muted">Biaya Ongkir</span>
                    <span>{{ format_rupiah($order['shippingFee']) }}</span>
                  </div>
                  <div class="flex-between order-total-divider">
                    <span>Total Tagihan</span>
                    <span class="text-primary-strong">{{ format_rupiah($order['total']) }}</span>
                  </div>
                </div>
                @if (in_array($paymentStatus, ['pending', 'rejected', 'awaiting_verification'], true) && !$isCancelled)
                  <div class="order-pay-action">
                    <a class="btn btn--primary btn--full" href="{{ route('pembayaran.show', $order['orderCode']) }}">
                      {{ $paymentStatus === 'rejected' ? 'Unggah Ulang Bukti Transfer' : ($paymentStatus === 'awaiting_verification' ? 'Lihat / Perbarui Bukti Transfer' : 'Bayar Sekarang') }}
                    </a>
                  </div>
                @endif
              </section>
            </aside>
          </div>
        </div>
      </div>

      <dialog id="d-review" aria-labelledby="review-dialog-title" closedby="closerequest">
        <div class="stack dialog-body dialog-body--sm">
          <h2 id="review-dialog-title" class="dialog-title">Beri Ulasan Bibit Lele</h2>
          <p class="muted small">
            Bagikan pengalaman Anda tentang kualitas bibit dan layanan Mina Cikal.
          </p>
          <div class="field">
            <label for="review-rating">Rating Kepuasan</label>
            <select id="review-rating" class="custom-select">
              <option value="5">5 Bintang (Sangat Puas)</option>
              <option value="4">4 Bintang (Puas)</option>
              <option value="3">3 Bintang (Cukup)</option>
              <option value="2">2 Bintang (Kurang)</option>
              <option value="1">1 Bintang (Kecewa)</option>
            </select>
          </div>
          <div class="field">
            <label for="review-comment">Komentar / Pengalaman (Opsional)</label>
            <textarea
              id="review-comment"
              rows="3"
              placeholder="Contoh: Bibit sehat, lincah, ukuran rata, sampai kolam aman..."
            ></textarea>
          </div>
          <span id="review-err" class="error-msg-pill notice notice--warn" role="alert" hidden></span>
          <div class="row-actions row-actions--end">
            <button type="button" class="btn btn--secondary" id="btn-review-cancel">Batal</button>
            <button type="button" class="btn btn--primary" id="btn-review-submit">
              Kirim Ulasan
            </button>
          </div>
        </div>
      </dialog>
    </div>
  </main>
@endsection

@push('scripts')
  <script>
    window.__ORDER_DETAIL__ = {
      orderCode: {{ \Illuminate\Support\Js::from($order['orderCode']) }},
      rescheduleUrl: {{ \Illuminate\Support\Js::from(route('pesanan.reschedule.respond', $order['orderCode'])) }},
      reviewUrl: {{ \Illuminate\Support\Js::from(route('pesanan.review.store', $order['orderCode'])) }}
    };
  </script>
  <script src="{{ asset('js/pages/pesanan.js') }}"></script>
@endpush
