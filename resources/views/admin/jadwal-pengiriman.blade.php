@extends('layouts.admin')

@section('title', 'Jadwal & Pengiriman | Admin Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title">Jadwal Pengiriman &amp; Pengambilan</h1>
      <p class="muted admin-page-subtitle">
        Pantau agenda kurir antar, koordinasi waktu terima bibit, dan kelola rute pengiriman
        ke pembeli.
      </p>
    </div>
  </div>

  <div class="stack">
    <section class="admin-kpi-grid" aria-label="Statistik Jadwal">
      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Total Jadwal Aktif</span>
          <strong class="kpi-card-val" id="stat-total">{{ $kpis['total'] }}</strong>
          <span class="kpi-card-trend trend-neutral">Pesanan dalam proses</span>
        </div>
      </article>

      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Jadwal Hari Ini</span>
          <strong class="kpi-card-val" id="stat-today">{{ $kpis['today'] }}</strong>
          <span class="kpi-card-trend trend-up">Prioritas pengiriman</span>
        </div>
      </article>

      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Diantar Kurir</span>
          <strong class="kpi-card-val" id="stat-delivery">{{ $kpis['delivery'] }}</strong>
          <span class="kpi-card-trend trend-neutral">Rute Kuningan &amp; Cirebon</span>
        </div>
      </article>

      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Ambil di Kolam</span>
          <strong class="kpi-card-val" id="stat-pickup">{{ $kpis['pickup'] }}</strong>
          <span class="kpi-card-trend trend-neutral">Pengambilan mandiri</span>
        </div>
      </article>
    </section>

    <section class="card toolbar-card" aria-label="Filter Jadwal">
      <div class="chips" id="jadwal-chips" role="tablist">
        <button type="button" class="chip active" data-f="all" aria-pressed="true">Semua Jadwal Aktif</button>
        <button type="button" class="chip" data-f="today" aria-pressed="false">Hari Ini</button>
        <button type="button" class="chip" data-f="delivery" aria-pressed="false">Pengantaran (Kurir)</button>
        <button type="button" class="chip" data-f="pickup" aria-pressed="false">Ambil di Kolam</button>
      </div>

      <div>
        <input
          type="text"
          id="jadwal-search"
          class="toolbar-search-input"
          placeholder="Cari nama / alamat / ID..."
          aria-label="Cari jadwal"
        />
      </div>
    </section>

    <section class="card table-wrap table-wrap--flush" id="jadwal-table-card" tabindex="0" role="region" aria-label="Tabel jadwal pengiriman dan pengambilan" @if(empty($orders)) hidden @endif>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Waktu &amp; Tanggal</th>
            <th>Pesanan &amp; Pembeli</th>
            <th>Metode Penerimaan</th>
            <th>Tujuan Pengantaran</th>
            <th>Biaya Ongkir</th>
            <th>Status</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="jadwal-tbody">
          @foreach ($orders as $order)
            @php
              $customer = $order['customer'] ?? null;
              $isDelivery = ($order['deliveryMethod'] ?? '') === 'delivery';
              $addressText = format_address($order['deliveryAddress'] ?? null);
              $ordStatus = $order['orderStatus'] ?? 'awaiting_confirmation';
              $statusBadgeClass = $orderService->getStatusBadgeClass($ordStatus);
              $regencyName = !empty($order['regency']) ? $order['regency'] : ($order['deliveryAddress']['regency'] ?? '');
              $waMsg = 'Halo ' . ($customer['name'] ?? 'Bpk/Ibu') . ", kami dari Mina Cikal ingin mengonfirmasi jadwal pengiriman bibit pesanan Anda ({$order['orderCode']}) pada " . ($order['requestedDate'] ?? '') . ' pukul ' . ($order['requestedTime'] ?? '') . '.';
            @endphp
            <tr
              data-jadwal-row
              data-method="{{ $order['deliveryMethod'] ?? 'delivery' }}"
              data-today="{{ ($order['requestedDate'] ?? '') === $todayStr ? '1' : '0' }}"
              data-id="{{ strtolower($order['orderCode']) }}"
              data-name="{{ strtolower($customer['name'] ?? '') }}"
              data-addr="{{ strtolower($addressText) }}"
            >
              <td class="cell-top cell-nowrap">
                <strong class="stock-item-name pay-label-block">{{ !empty($order['requestedTime']) ? $order['requestedTime'] : '08.00' }}</strong>
                <span class="muted small">{{ !empty($order['requestedDate']) ? $order['requestedDate'] : '-' }}</span>
                @if ($orderService->proposalPending($order))
                  <span class="badge badge--warn badge--inline">Usulan Jadwal</span>
                @endif
                @if (!empty($order['needsFollowUp']))
                  <span class="badge badge--warn badge--inline">Perlu WhatsApp</span>
                @endif
              </td>
              <td class="cell-top cell-nowrap">
                <a class="table-order-link" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">{{ $order['orderCode'] }}</a>
                <span class="muted small pay-label-block">{{ $customer['name'] ?? 'Pelanggan' }}</span>
              </td>
              <td class="cell-top cell-nowrap">
                <strong class="font-medium">{{ $isDelivery ? 'Diantar Kurir' : 'Ambil di Kolam' }}</strong>
              </td>
              <td class="cell-top cell-address">
                @if ($isDelivery)
                  <span>{{ $addressText }}</span>
                  <span class="muted small pay-label-block">{{ $regencyName }}</span>
                @else
                  <span class="muted">Kolam Budidaya Mina Cikal</span>
                @endif
              </td>
              <td class="cell-top cell-nowrap">
                <strong>{{ $isDelivery ? format_rupiah($order['shippingFee'] ?? 0) : 'Gratis' }}</strong>
              </td>
              <td class="cell-top cell-nowrap">
                <span class="badge {{ $statusBadgeClass }}">{{ $orderService::ORDER_LABEL[$ordStatus] ?? $ordStatus }}</span>
              </td>
              <td class="text-right cell-top cell-nowrap">
                <div class="table-actions">
                  @if (!empty($customer['phone']))
                    <a class="btn btn--outline btn--sm" href="{{ whatsapp_url($customer['phone'], $waMsg) }}" target="_blank" rel="noopener" title="Koordinasi via WhatsApp">WA</a>
                  @endif
                  <a class="btn btn--outline btn--sm" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">Detail</a>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </section>

    <section class="card empty-box" id="jadwal-empty" @if(!empty($orders)) hidden @endif>
      <div class="empty-box__inner">
        <span class="empty-box__icon">{!! svg_icon('calendar') !!}</span>
        <h2 class="empty-box__title">Tidak Ada Jadwal</h2>
        <p class="muted empty-box__desc">
          Tidak ada agenda pengantaran atau pengambilan bibit lele aktif pada kategori ini.
        </p>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  <script src="{{ asset('js/pages/admin-jadwal.js') }}"></script>
@endpush
