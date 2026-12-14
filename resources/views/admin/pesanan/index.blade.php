@extends('layouts.admin')

@section('title', 'Pesanan | Admin Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title" id="page-heading">Manajemen Pesanan</h1>
      <p class="muted admin-page-subtitle" id="page-subheading">
        Pantau pembayaran, konfirmasi pesanan, atur jadwal kirim, dan perbarui status
        operasional bibit lele.
      </p>
    </div>
  </div>

  <div id="order-list-view" class="stack">
    <section class="card toolbar-card" aria-label="Filter Pesanan">
      <div class="chips" id="order-group-chips" role="tablist">
        <button type="button" class="chip {{ $activeGroup === 'semua' ? 'active' : '' }}" data-g="semua">Semua ({{ $groupCounts['semua'] }})</button>
        <button type="button" class="chip {{ $activeGroup === 'tindakan' ? 'active' : '' }}" data-g="tindakan">Perlu tindakan ({{ $groupCounts['tindakan'] }})</button>
        <button type="button" class="chip {{ $activeGroup === 'berjalan' ? 'active' : '' }}" data-g="berjalan">Sedang Diproses ({{ $groupCounts['berjalan'] }})</button>
        <button type="button" class="chip {{ $activeGroup === 'belum' ? 'active' : '' }}" data-g="belum">Belum dibayar ({{ $groupCounts['belum'] }})</button>
        <button type="button" class="chip {{ $activeGroup === 'selesai' ? 'active' : '' }}" data-g="selesai">Selesai ({{ $groupCounts['selesai'] }})</button>
        <button type="button" class="chip {{ $activeGroup === 'batal' ? 'active' : '' }}" data-g="batal">Dibatalkan ({{ $groupCounts['batal'] }})</button>
      </div>

      <div class="flex-row">
        <input
          type="text"
          id="order-search-input"
          class="toolbar-search-input"
          placeholder="Cari ID / Nama / Telepon..."
          aria-label="Cari pesanan"
          value="{{ $searchQuery }}"
        />
        <button type="button" class="btn btn--outline btn--sm" id="btn-clear-search" @if($searchQuery === '') hidden @endif>
          Reset
        </button>
      </div>
    </section>

    <section class="card table-wrap table-wrap--flush" id="order-table-card" tabindex="0" role="region" aria-label="Tabel daftar pesanan">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Pesanan</th>
            <th>Pembeli</th>
            <th>Jadwal &amp; Metode</th>
            <th>Total</th>
            <th>Status</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="order-tbody">
          @foreach ($orders as $order)
            @php
              $customer = $order['customer'] ?? null;
              $ordStatus = $order['orderStatus'] ?? 'awaiting_confirmation';
              $payStatus = $order['paymentStatus'] ?? 'pending';
              $statusBadgeClass = $orderService->getStatusBadgeClass($ordStatus);
              $payBadgeClass = $orderService->getPaymentBadgeClass($payStatus);
              $totalFish = array_sum(array_map(fn ($it) => (int) ($it['quantity'] ?? 0), $order['items'] ?? []));
              $methodText = ($order['deliveryMethod'] ?? '') === 'delivery' ? 'Diantar Kurir' : 'Ambil di Kolam';
              $needsAct = $payStatus === 'awaiting_verification' || ($ordStatus === 'awaiting_confirmation' && $payStatus === 'paid' && !$orderService->proposalPending($order)) || !empty($order['needsFollowUp']);
              $isBerjalan = in_array($ordStatus, ['confirmed', 'preparing', 'on_the_way', 'arrived', 'ready_for_pickup'], true);
              $isBelum = $ordStatus === 'awaiting_confirmation' && in_array($payStatus, ['pending', 'awaiting_verification', 'rejected'], true);
              $isSelesai = $ordStatus === 'completed';
              $isBatal = $ordStatus === 'cancelled';
            @endphp
            <tr
              data-order-row
              data-id="{{ strtolower($order['orderCode']) }}"
              data-name="{{ strtolower($customer['name'] ?? '') }}"
              data-phone="{{ $customer['phone'] ?? '' }}"
              data-tindakan="{{ $needsAct ? '1' : '0' }}"
              data-berjalan="{{ $isBerjalan ? '1' : '0' }}"
              data-belum="{{ $isBelum ? '1' : '0' }}"
              data-selesai="{{ $isSelesai ? '1' : '0' }}"
              data-batal="{{ $isBatal ? '1' : '0' }}"
            >
              <td>
                <div class="table-id-cell">
                  <a class="table-order-link" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">{{ $order['orderCode'] }}</a>
                  <span class="muted small">{{ format_date_id($order['createdAt'] ?? null, 'datetime') }}</span>
                </div>
              </td>
              <td>
                <strong class="pay-label-block">{{ $customer['name'] ?? 'Pelanggan' }}</strong>
                <span class="muted small">{{ !empty($customer['phone']) ? $customer['phone'] : '-' }}</span>
              </td>
              <td>
                <strong>{{ $methodText }}</strong>
                <span class="muted small pay-label-block">{{ !empty($order['requestedDate']) ? $order['requestedDate'] : '-' }} · {{ !empty($order['requestedTime']) ? $order['requestedTime'] : '-' }}</span>
              </td>
              <td>
                <strong class="table-price">{{ format_rupiah($order['total'] ?? 0) }}</strong>
                <span class="muted small pay-label-block">{{ format_num($totalFish) }} ekor</span>
              </td>
              <td>
                <div class="table-status-stack">
                  <span class="badge {{ $statusBadgeClass }}">{{ $orderService::ORDER_LABEL[$ordStatus] ?? $ordStatus }}</span>
                  <span class="badge {{ $payBadgeClass }}">{{ $orderService::PAY_LABEL[$payStatus] ?? $payStatus }}</span>
                </div>
              </td>
              <td class="text-right">
                <a class="btn btn--outline btn--sm" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">
                  Kelola
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </section>

    <section class="card empty-box" id="order-empty" hidden>
      <div class="empty-box__inner">
        <span class="empty-box__icon">{!! svg_icon('box') !!}</span>
        <h2 class="empty-box__title">Tidak Ada Pesanan</h2>
        <p class="muted empty-box__desc">
          Tidak ada pesanan yang sesuai dengan filter atau pencarian Anda.
        </p>
        <button type="button" class="btn btn--secondary btn--sm" id="btn-empty-reset">
          Tampilkan Semua Pesanan
        </button>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  <script>
    window.__ADMIN_ORDERS_LIST__ = {
      activeGroup: {{ \Illuminate\Support\Js::from($activeGroup) }},
      searchQuery: {{ \Illuminate\Support\Js::from(strtolower($searchQuery)) }}
    };
  </script>
  <script src="{{ asset('js/pages/admin-pesanan.js') }}"></script>
@endpush
