@extends('layouts.admin')

@section('title', 'Pelanggan | Admin Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title">Data Pelanggan</h1>
      <p class="muted admin-page-subtitle">
        Daftar pembeli terdaftar, kontak WhatsApp, buku alamat, dan riwayat transaksi
        pembibitan lele.
      </p>
    </div>
  </div>

  <div class="stack">
    <section class="admin-kpi-grid" aria-label="Statistik Pelanggan">
      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Total Pelanggan</span>
          <strong class="kpi-card-val" id="cust-stat-total">{{ $totalCustomers }}</strong>
          <span class="kpi-card-trend trend-neutral">Akun terdaftar</span>
        </div>
      </article>

      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Pelanggan Bertransaksi</span>
          <strong class="kpi-card-val" id="cust-stat-active">{{ $activeBuyersCount }}</strong>
          <span class="kpi-card-trend trend-up">Pernah belanja bibit</span>
        </div>
      </article>

      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Total Nilai Pembelian</span>
          <strong class="kpi-card-val" id="cust-stat-spent">{{ format_rupiah($totalSpentAll) }}</strong>
          <span class="kpi-card-trend trend-up">Akumulasi seluruh transaksi</span>
        </div>
      </article>
    </section>

    <section class="card toolbar-card" aria-label="Pencarian Pelanggan">
      <div>
        <strong class="stock-item-name">Daftar Akun Pelanggan</strong>
        <span class="muted small pay-label-block" id="cust-count-label">
          Menampilkan {{ $totalCustomers }} dari {{ $totalCustomers }} pelanggan
        </span>
      </div>
      <div>
        <input
          type="text"
          id="cust-search"
          class="toolbar-search-input"
          placeholder="Cari nama / email / HP..."
          aria-label="Cari pelanggan"
        />
      </div>
    </section>

    <section class="card table-wrap table-wrap--flush" id="cust-table-card" tabindex="0" role="region" aria-label="Tabel daftar pelanggan" @if(empty($customers)) hidden @endif>
      <table class="admin-table">
        <thead>
          <tr>
            <th>Nama Pelanggan</th>
            <th>Kontak &amp; Email</th>
            <th>Alamat Utama</th>
            <th>Pesanan</th>
            <th>Total Belanja</th>
            <th class="text-right">Riwayat Transaksi</th>
          </tr>
        </thead>
        <tbody id="cust-tbody">
          @foreach ($customers as $row)
            @php
              $cust = $row['user'];
              $orders = $row['orders'];
              $waMsg = 'Halo ' . (!empty($cust['name']) ? $cust['name'] : 'Bpk/Ibu') . ', kami dari Mina Cikal ingin mengonfirmasi terkait pembelian bibit lele Anda.';
            @endphp
            <tr
              data-cust-row
              data-name="{{ strtolower($cust['name'] ?? '') }}"
              data-email="{{ strtolower($cust['email'] ?? '') }}"
              data-phone="{{ $cust['phone'] ?? '' }}"
            >
              <td>
                <div class="flex-row">
                  <strong class="stock-item-name">{{ !empty($cust['name']) ? $cust['name'] : 'Pelanggan' }}</strong>
                  @if (($cust['demoAuthProvider'] ?? 'local') === 'google')
                    <span class="badge badge--pill-brand badge--tag">Google</span>
                  @else
                    <span class="badge badge--neutral badge--tag">Email</span>
                  @endif
                </div>
              </td>
              <td>
                <span class="small pay-label-block">{{ !empty($cust['email']) ? $cust['email'] : '-' }}</span>
                @if (!empty($cust['phone']))
                  <div class="phone-wa-row">
                    <span class="muted small">{{ $cust['phone'] }}</span>
                    <a class="btn btn--outline btn--wa-xs" href="{{ whatsapp_url($cust['phone'], $waMsg) }}" target="_blank" rel="noopener">WA</a>
                  </div>
                @else
                  <span class="muted small">Belum ada no. telp</span>
                @endif
              </td>
              <td class="cell-address">
                <span class="muted small">{{ $row['primaryAddress'] }}</span>
              </td>
              <td><strong>{{ count($orders) }}</strong> pesanan</td>
              <td><strong class="table-price">{{ format_rupiah($row['totalSpent']) }}</strong></td>
              <td class="text-right">
                @if (!empty($orders))
                  <details>
                    <summary class="cust-orders-summary">Lihat ({{ count($orders) }})</summary>
                    <ul class="cust-orders-list">
                      @foreach ($orders as $order)
                        @php $ordSt = $order['orderStatus'] ?? 'awaiting_confirmation'; @endphp
                        <li>
                          <a class="table-order-link" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">{{ $order['orderCode'] }}</a>:
                          {{ format_rupiah($order['total'] ?? 0) }} · <span class="muted">{{ $orderLabels[$ordSt] ?? $ordSt }}</span>
                        </li>
                      @endforeach
                    </ul>
                  </details>
                @else
                  <span class="muted small">-</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </section>

    <section class="card empty-box" id="cust-empty" @if(!empty($customers)) hidden @endif>
      <div class="empty-box__inner">
        <span class="empty-box__icon">{!! svg_icon('users') !!}</span>
        <h2 class="empty-box__title">Pelanggan Tidak Ditemukan</h2>
        <p class="muted empty-box__desc">
          Tidak ada pelanggan yang cocok dengan kata kunci pencarian Anda.
        </p>
      </div>
    </section>
  </div>
@endsection

@push('scripts')
  <script>
    window.__ADMIN_CUSTOMERS_TOTAL__ = {{ \Illuminate\Support\Js::from($totalCustomers) }};
  </script>
  <script src="{{ asset('js/pages/admin-pelanggan.js') }}"></script>
@endpush
