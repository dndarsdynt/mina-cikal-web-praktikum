@extends('layouts.app')

@section('title', 'Pesanan Saya | Mina Cikal')

@section('content')
  <main class="page-shell">
    <div class="container stack">
      <div class="page-header-plain">
        <h1 class="page-title" id="orders-page-title">Pesanan Saya</h1>
        <p class="muted page-subtitle" id="orders-page-subtitle">
          Pantau status pembayaran, jadwal terima bibit, dan progres pemenuhan kolam lele Anda.
        </p>
      </div>

      <div id="orders-list-view" class="stack">
        <div class="order-filter-tabs" id="order-tabs" role="tablist">
          <button type="button" class="tab-pill active" data-tab="all">Semua ({{ $counts['all'] }})</button>
          <button type="button" class="tab-pill" data-tab="unpaid">Belum Dibayar ({{ $counts['unpaid'] }})</button>
          <button type="button" class="tab-pill" data-tab="processing">Diproses ({{ $counts['processing'] }})</button>
          <button type="button" class="tab-pill" data-tab="done">Selesai ({{ $counts['done'] }})</button>
          <button type="button" class="tab-pill" data-tab="cancelled">Dibatalkan ({{ $counts['cancelled'] }})</button>
        </div>

        <div class="order-cards-list stack" id="orders-container">
          @foreach ($orders as $order)
            @php
              $items = $order['items'] ?? [];
              $variationCount = count($items) ?: 1;
              $totalFish = array_sum(array_map(fn ($it) => (int) ($it['quantity'] ?? 0), $items));
              $orderStatus = $order['orderStatus'] ?? 'awaiting_confirmation';
              $paymentStatus = $order['paymentStatus'] ?? 'pending';

              $statusBadgeClass = $orderService->getStatusBadgeClass($orderStatus);
              $statusLabel = $orderStatus === 'completed'
                  ? 'Selesai'
                  : ($orderStatus === 'cancelled' ? 'Dibatalkan' : ($orderService::ORDER_LABEL[$orderStatus] ?? 'Dikonfirmasi'));
              $payBadgeClass = $orderService->getPaymentBadgeClass($paymentStatus);
              $payLabel = match ($paymentStatus) {
                  'paid' => 'Berhasil',
                  'awaiting_verification' => 'Menunggu Verifikasi',
                  'rejected' => 'Bukti Ditolak',
                  'expired' => 'Kedaluwarsa',
                  default => 'Menunggu',
              };

              $isUnpaid = in_array($paymentStatus, ['pending', 'awaiting_verification', 'rejected'], true) && $orderStatus !== 'cancelled';
              $isProcessing = $paymentStatus === 'paid' && !in_array($orderStatus, ['completed', 'cancelled'], true);
              $isDone = $orderStatus === 'completed';
              $isCancelled = $orderStatus === 'cancelled' || $paymentStatus === 'expired';
            @endphp
            <article
              class="order-card-row card"
              data-unpaid="{{ $isUnpaid ? '1' : '0' }}"
              data-processing="{{ $isProcessing ? '1' : '0' }}"
              data-done="{{ $isDone ? '1' : '0' }}"
              data-cancelled="{{ $isCancelled ? '1' : '0' }}"
            >
              <div class="order-card-icon-col">
                <div class="order-icon-box">{!! svg_icon('fish') !!}</div>
              </div>
              <div class="order-card-info-col">
                <div class="order-card-title-row">
                  <h2 class="order-card-id">{{ $order['orderCode'] }}</h2>
                  <span class="badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                </div>
                <p class="order-card-meta">
                  {{ format_date_id($order['createdAt'] ?? null, 'long') }} · {{ $variationCount }} variasi · {{ format_num($totalFish) }} ekor
                </p>
              </div>
              <div class="order-card-pay-col">
                <span class="ctrl-label">Pembayaran</span>
                <span class="badge {{ $payBadgeClass }}">{{ $payLabel }}</span>
              </div>
              <div class="order-card-total-col">
                <span class="ctrl-label">Total</span>
                <strong class="order-card-total">{{ format_rupiah($order['total']) }}</strong>
              </div>
              <div class="order-card-action-col">
                <a class="btn btn--outline btn--sm" href="{{ route('pesanan.show', $order['orderCode']) }}">
                  <span>Lihat Detail</span>
                  <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
                </a>
              </div>
            </article>
          @endforeach
        </div>

        <div class="card empty-box" id="orders-empty" @if(!empty($orders)) hidden @endif>
          <div class="empty-box__inner">
            <span class="empty-box__icon">{!! svg_icon('box') !!}</span>
            <h2 class="empty-box__title">Belum Ada Pesanan</h2>
            <p class="muted empty-box__desc">
              Anda belum memiliki pesanan aktif pada kategori ini.
            </p>
            <a href="{{ route('katalog') }}" class="btn btn--primary">Jelajahi Katalog Bibit</a>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script src="{{ asset('js/pages/pesanan.js') }}"></script>
@endpush
