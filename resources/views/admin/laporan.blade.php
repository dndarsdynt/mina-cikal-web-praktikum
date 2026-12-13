@extends('layouts.admin')

@section('title', 'Laporan Keuangan & Penjualan | Admin Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title">Laporan Penjualan &amp; Pembukuan</h1>
      <p class="muted admin-page-subtitle">
        Rekapitulasi transaksi, pendapatan, variasi bibit terlaris, dan data pembatalan
        pesanan.
      </p>
    </div>
    <div class="admin-banner-actions">
      <button type="button" class="btn btn--outline btn--sm" id="btn-export-csv">
        Ekspor CSV (Excel)
      </button>
      <button type="button" class="btn btn--primary btn--sm" id="btn-print-report">
        Cetak / Simpan PDF
      </button>
    </div>
  </div>

  <div class="card card--compact stack" id="filter-card">
    <div class="form-grid form-grid--align-end">
      <div class="field">
        <label for="preset">Pilih Rentang Periode</label>
        <select id="preset" class="custom-select">
          <option value="today" @selected($preset === 'today')>Hari ini</option>
          <option value="7d" @selected($preset === '7d')>7 hari terakhir</option>
          <option value="30d" @selected($preset === '30d')>30 hari terakhir</option>
          <option value="month" @selected($preset === 'month')>Bulan ini</option>
          <option value="all" @selected($preset === 'all')>Semua Waktu</option>
          <option value="custom" @selected($preset === 'custom')>Kustom Rentang Tanggal</option>
        </select>
      </div>
      <div id="cust" class="form-grid form-grid--flush" @if($preset !== 'custom') hidden @endif>
        <div class="field">
          <label for="from">Dari Tanggal</label>
          <input id="from" type="date" value="{{ $fromStr }}" />
        </div>
        <div class="field">
          <label for="to">Sampai Tanggal</label>
          <input id="to" type="date" value="{{ $toStr }}" />
        </div>
      </div>
    </div>
  </div>

  <div id="rep" class="stack">
    <div class="admin-kpi-grid">
      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Total Transaksi</span>
          <strong class="kpi-card-val">{{ $report['count'] }}</strong>
          <span class="kpi-card-trend trend-neutral">Pesanan masuk</span>
        </div>
      </article>
      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Total Pendapatan</span>
          <strong class="kpi-card-val">{{ format_rupiah($report['revenue']) }}</strong>
          <span class="kpi-card-trend trend-neutral">Pesanan terbayar</span>
        </div>
      </article>
      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Pesanan Selesai</span>
          <strong class="kpi-card-val">{{ $report['completed'] }}</strong>
          <span class="kpi-card-trend trend-neutral">Bibit berhasil diterima</span>
        </div>
      </article>
      <article class="admin-kpi-card">
        <div class="kpi-card-info">
          <span class="kpi-card-label">Dibatalkan</span>
          <strong class="kpi-card-val">{{ $report['cancelledCount'] }}</strong>
          <span class="kpi-card-trend trend-neutral">Pesanan tidak diproses</span>
        </div>
      </article>
    </div>

    <section class="stack">
      <h2 class="admin-card-title">Rincian Transaksi</h2>
      @if (empty($report['orders']))
        <div class="card card--padded text-center">
          <p class="muted">Belum ada transaksi pada periode ini.</p>
        </div>
      @else
        <div class="card table-wrap table-wrap--flush">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Pesanan</th>
                <th>Pembeli</th>
                <th>Total</th>
                <th>Pembayaran</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($report['orders'] as $order)
                @php
                  $payStatus = $order['paymentStatus'] ?? 'pending';
                  $ordStatus = $order['orderStatus'] ?? 'awaiting_confirmation';
                @endphp
                <tr>
                  <td>{{ format_date_id($order['createdAt'] ?? null) }}</td>
                  <td><a class="table-order-link" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">{{ $order['orderCode'] }}</a></td>
                  <td>{{ $order['customer']['name'] ?? '-' }}</td>
                  <td><strong class="table-price">{{ format_rupiah($order['total'] ?? 0) }}</strong></td>
                  <td><span class="badge {{ $orderService->getPaymentBadgeClass($payStatus) }}">{{ $orderService::PAY_LABEL[$payStatus] ?? $payStatus }}</span></td>
                  <td><span class="badge {{ $orderService->getStatusBadgeClass($ordStatus) }}">{{ $orderService::ORDER_LABEL[$ordStatus] ?? $ordStatus }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <section class="stack">
      <h2 class="admin-card-title">Variasi Bibit Terlaris</h2>
      @if (empty($report['top']))
        <div class="card card--padded text-center">
          <p class="muted">Belum ada penjualan pada periode ini.</p>
        </div>
      @else
        <div class="card table-wrap table-wrap--flush">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Jenis Bibit</th>
                <th>Nomor Bak</th>
                <th>Volume Terjual</th>
                <th>Nilai Penjualan</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($report['top'] as $item)
                <tr>
                  <td><strong>{{ format_jenis($item['type']) }}</strong></td>
                  <td>Bak {{ $item['bakNumber'] }}</td>
                  <td><strong>{{ format_num($item['quantity']) }}</strong> ekor</td>
                  <td><strong class="table-price">{{ format_rupiah($item['revenue']) }}</strong></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <section class="stack">
      <h2 class="admin-card-title">Sisa Stok per Bak (Saat Ini)</h2>
      @if (empty($report['stock']))
        <div class="card card--padded text-center">
          <p class="muted">Belum ada produk di kolam.</p>
        </div>
      @else
        <div class="card table-wrap table-wrap--flush">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Nomor Bak</th>
                <th>Jenis Bibit</th>
                <th>Ukuran</th>
                <th>Stok Tersedia</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($report['stock'] as $product)
                @php
                  $active = !empty($product['active']);
                @endphp
                <tr>
                  <td>Bak {{ $product['bakNumber'] }}</td>
                  <td>{{ format_jenis($product['type'] ?? 'mutiara') }}</td>
                  <td>{{ format_size($product['sizeMinCm'] ?? 0, $product['sizeMaxCm'] ?? 0) }}</td>
                  <td><strong>{{ format_num($product['stockCount'] ?? 0) }}</strong> ekor</td>
                  <td><span class="badge {{ $active ? 'badge--ok' : 'badge--neutral' }}">{{ $active ? 'Aktif' : 'Nonaktif' }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <section class="stack">
      <h2 class="admin-card-title">Rekap Alasan Pembatalan</h2>
      @if (empty($report['reasons']))
        <div class="card card--padded text-center">
          <p class="muted">Tidak ada pembatalan pesanan pada periode ini.</p>
        </div>
      @else
        <div class="card table-wrap table-wrap--flush">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Alasan Pembatalan</th>
                <th>Frekuensi Kasus</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($report['reasons'] as [$reason, $count])
                <tr>
                  <td>{{ $reason }}</td>
                  <td><strong>{{ $count }}</strong> pesanan</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  </div>
@endsection

@push('scripts')
  <script>
    window.__ADMIN_REPORT__ = {
      dataUrl: {{ \Illuminate\Support\Js::from(route('admin.laporan.data')) }},
      exportUrl: {{ \Illuminate\Support\Js::from(route('admin.laporan.export')) }},
      hasOrders: {{ \Illuminate\Support\Js::from(!empty($report['orders'])) }}
    };
  </script>
  <script src="{{ asset('js/pages/admin-laporan.js') }}"></script>
@endpush
