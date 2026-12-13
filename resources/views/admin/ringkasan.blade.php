@extends('layouts.admin')

@section('title', 'Dashboard Admin | Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title">Pantau kegiatan operasional Mina Cikal.</h1>
      <p class="muted admin-page-subtitle">
        Statistik transaksi, status pesanan, stok kolam, dan aktivitas terkini.
      </p>
    </div>
    <div class="admin-banner-actions">
      <span class="admin-period-pill">7 hari terakhir</span>
      <a href="{{ route('admin.laporan') }}" class="btn btn--outline btn--sm" id="btn-download-report">
        Lihat Laporan Lengkap
      </a>
    </div>
  </div>

  @if (!empty($warnings))
    <div id="warn" class="stack">
      @foreach ($warnings as $w)
        <p class="notice notice--warn">{{ $w['message'] }} <a href="{{ $w['href'] }}">Atur sekarang</a></p>
      @endforeach
    </div>
  @endif

  <div id="kpi-cards" class="admin-kpi-grid">
    <article class="admin-kpi-card">
      <div class="kpi-card-info">
        <span class="kpi-card-label">Pesanan hari ini</span>
        <strong class="kpi-card-val">{{ $todayReport['count'] }}</strong>
        <span class="kpi-card-trend trend-up">{{ $totalOrdersCount }} total pesanan</span>
      </div>
      <span class="kpi-card-icon">{!! svg_icon('cart') !!}</span>
    </article>

    <article class="admin-kpi-card">
      <div class="kpi-card-info">
        <span class="kpi-card-label">Menunggu konfirmasi</span>
        <strong class="kpi-card-val">{{ $waitingOrdersCount }}</strong>
        <span class="kpi-card-trend {{ $waitingOrdersCount > 0 ? 'trend-warn' : 'trend-neutral' }}">
          {{ $waitingOrdersCount > 0 ? 'Perlu tindakan segera' : 'Semua telah diproses' }}
        </span>
      </div>
      <span class="kpi-card-icon">{!! svg_icon('alert') !!}</span>
    </article>

    <article class="admin-kpi-card">
      <div class="kpi-card-info">
        <span class="kpi-card-label">Pendapatan hari ini</span>
        <strong class="kpi-card-val">{{ format_rupiah($todayReport['revenue']) }}</strong>
        <span class="kpi-card-trend trend-up">{{ $todayReport['completed'] }} pesanan selesai</span>
      </div>
      <span class="kpi-card-icon">{!! svg_icon('wallet') !!}</span>
    </article>

    <article class="admin-kpi-card">
      <div class="kpi-card-info">
        <span class="kpi-card-label">Stok menipis</span>
        <strong class="kpi-card-val">{{ $lowStockCount }}</strong>
        <span class="kpi-card-trend {{ $lowStockCount > 0 ? 'trend-warn' : 'trend-neutral' }}">
          {{ $lowStockCount > 0 ? 'Perlu pengisian bibit' : 'Semua stok cukup' }}
        </span>
      </div>
      <span class="kpi-card-icon">{!! svg_icon('fish') !!}</span>
    </article>
  </div>

  <div class="admin-middle-grid">
    <section class="admin-section-card admin-chart-card">
      <div class="admin-card-header-split">
        <div>
          <h2 class="admin-card-title">Aktivitas pesanan</h2>
          <p class="muted small">Jumlah pesanan masuk selama 7 hari terakhir</p>
        </div>
        <span class="badge badge--pill-brand" id="activity-chart-badge">{{ $totalChartOrders }} pesanan</span>
      </div>

      <div class="admin-bar-chart-wrap" id="activity-chart">
        @foreach ($last7Days as $day)
          @php
            $barHeightPct = max((int) round(($day['count'] / $maxChartCount) * 100), 8);
          @endphp
          <div class="chart-col">
            <span class="bar-val">{{ $day['count'] }}</span>
            <div class="bar-track"><div class="bar-fill" style="height: {{ $barHeightPct }}%"></div></div>
            <span class="bar-label">{{ $day['label'] }}</span>
          </div>
        @endforeach
      </div>
    </section>

    <section class="admin-section-card admin-alerts-card">
      <div class="admin-card-header-split">
        <div>
          <h2 class="admin-card-title">Perlu tindakan</h2>
          <p class="muted small">Prioritas hari ini</p>
        </div>
        <span class="admin-card-icon">{!! svg_icon('alert') !!}</span>
      </div>

      <div class="admin-action-items-list" id="action-items-list">
        @if (empty($actionItems))
          <div class="admin-action-empty">
            <span class="admin-action-empty-icon">{!! svg_icon('check') !!}</span>
            <strong class="stock-item-name pay-label-block">Semua Operasional Lancar</strong>
            <p class="muted small">Tidak ada pesanan tertunda atau stok menipis saat ini.</p>
          </div>
        @else
          @foreach ($actionItems as $idx => $item)
            <a class="action-item-row" href="{{ $item['link'] }}">
              <span class="action-item-badge">{{ $idx + 1 }}</span>
              <div class="action-item-text">
                <strong class="action-item-title">{{ $item['title'] }}</strong>
                <span class="muted small">{{ $item['desc'] }}</span>
              </div>
              <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
            </a>
          @endforeach
        @endif
      </div>
    </section>
  </div>

  <section class="admin-section-card admin-orders-card">
    <div class="admin-card-header-split">
      <div>
        <h2 class="admin-card-title">Pesanan terbaru</h2>
        <p class="muted small">Periksa pembayaran dan status penerimaan</p>
      </div>
      <div class="admin-orders-controls">
        <a class="btn-link" href="{{ route('admin.pesanan') }}">Lihat semua pesanan &rarr;</a>
      </div>
    </div>

    <div id="recent-table-wrap" class="admin-table-wrap" tabindex="0" role="region" aria-label="Tabel pesanan terbaru">
      @if (empty($recentOrders))
        <div class="table-empty-cell">
          <p class="muted">Belum ada transaksi pesanan yang masuk.</p>
        </div>
      @else
        <table class="admin-table">
          <thead>
            <tr>
              <th>Pesanan</th>
              <th>Pelanggan</th>
              <th>Penerimaan</th>
              <th>Pembayaran</th>
              <th>Status</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($recentOrders as $order)
              @php
                $payStatus = $order['paymentStatus'] ?? 'pending';
                $ordStatus = $order['orderStatus'] ?? 'awaiting_confirmation';
                $payBadgeClass = $orderService->getPaymentBadgeClass($payStatus);
                $statusBadgeClass = $orderService->getStatusBadgeClass($ordStatus);
              @endphp
              <tr>
                <td>
                  <div class="table-id-cell">
                    <a class="table-order-link" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">{{ $order['orderCode'] }}</a>
                    <span class="muted small">{{ format_date_id($order['createdAt'] ?? null, 'time') }}</span>
                  </div>
                </td>
                <td><span class="font-medium">{{ $order['customer']['name'] ?? 'Pembeli' }}</span></td>
                <td><span class="muted small">{{ ($order['deliveryMethod'] ?? '') === 'delivery' ? 'Diantar' : 'Ambil di lokasi' }}</span></td>
                <td><span class="badge {{ $payBadgeClass }}">{{ $orderService::PAY_LABEL[$payStatus] ?? $payStatus }}</span></td>
                <td><span class="badge {{ $statusBadgeClass }}">{{ $orderService::ORDER_LABEL[$ordStatus] ?? $ordStatus }}</span></td>
                <td><strong class="table-price">{{ format_rupiah($order['total'] ?? 0) }}</strong></td>
                <td class="text-right">
                  <a class="table-action-link" href="{{ route('admin.pesanan.show', $order['orderCode']) }}" aria-label="Detail pesanan {{ $order['orderCode'] }}">
                    {!! svg_icon('arrow') !!}
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </section>

  <div class="admin-bottom-grid">
    <section class="admin-section-card">
      <div class="admin-card-header-split">
        <div>
          <h2 class="admin-card-title">Pantauan stok</h2>
          <p class="muted small">Variasi yang perlu diperiksa</p>
        </div>
        <a class="btn-link" href="{{ route('admin.produk') }}">Kelola stok</a>
      </div>

      <div class="stock-monitor-list" id="stock-monitor-list">
        @if (empty($lowestProducts))
          <p class="muted small">Belum ada produk aktif.</p>
        @else
          @foreach ($lowestProducts as $product)
            @php
              $stockCount = (int) ($product['stockCount'] ?? 0);
              $barWidthPct = min((int) round(($stockCount / 5000) * 100), 100);
              $barClass = $stockCount === 0 ? 'bar-danger' : ($stockCount <= $lowThreshold ? 'bar-warn' : 'bar-ok');
            @endphp
            <div class="stock-monitor-item">
              <div class="stock-item-head">
                <strong class="stock-item-name">{{ format_jenis($product['type'] ?? 'mutiara') }} · Bak {{ $product['bakNumber'] }}</strong>
                <span class="muted small">{{ format_num($stockCount) }} ekor</span>
              </div>
              <div class="stock-progress-track">
                <div class="stock-progress-bar {{ $barClass }}" style="width: {{ $barWidthPct }}%"></div>
              </div>
            </div>
          @endforeach
        @endif
      </div>
    </section>

    <section class="admin-section-card">
      <div class="admin-card-header-split">
        <div>
          <h2 class="admin-card-title">Jadwal pengiriman &amp; pengambilan</h2>
          <p class="muted small">Antar dan ambil di lokasi</p>
        </div>
        <a class="btn-link" href="{{ route('admin.jadwal') }}">Lihat jadwal</a>
      </div>

      <div class="schedule-today-list" id="schedule-today-list">
        @if (empty($upcomingOrders))
          <p class="muted small">Tidak ada jadwal pengiriman atau pengambilan aktif.</p>
        @else
          @foreach ($upcomingOrders as $order)
            @php
              $ordStatus = $order['orderStatus'] ?? 'confirmed';
              $badgeClass = $orderService->getStatusBadgeClass($ordStatus);
              $locationText = 'Ambil di lokasi';
              if (($order['deliveryMethod'] ?? '') === 'delivery') {
                  $areaLabel = 'Kuningan';
                  $addr = $order['deliveryAddress'] ?? null;
                  if (is_string($addr)) {
                      $areaLabel = $addr;
                  } elseif (is_array($addr)) {
                      $areaLabel = $addr['village'] ?? $addr['regency'] ?? 'Kuningan';
                  }
                  $locationText = "Antar · {$areaLabel}";
              }
              $dateStr = !empty($order['requestedDate']) ? format_date_id($order['requestedDate'], 'short_day') : '';
            @endphp
            <div class="schedule-today-row">
              <div class="schedule-time-box">
                <span class="schedule-time-val">{{ !empty($order['requestedTime']) ? $order['requestedTime'] : '08.00 WIB' }}</span>
                @if ($dateStr)
                  <span class="schedule-date-val">{{ $dateStr }}</span>
                @endif
              </div>
              <div class="schedule-info">
                <a class="schedule-order-id" href="{{ route('admin.pesanan.show', $order['orderCode']) }}">{{ $order['orderCode'] }}</a>
                <span class="schedule-loc-desc">{{ $locationText }}</span>
              </div>
              <div class="schedule-badge-wrap">
                <span class="badge {{ $badgeClass }}">{{ $orderService::ORDER_LABEL[$ordStatus] ?? 'Dikonfirmasi' }}</span>
              </div>
            </div>
          @endforeach
        @endif
      </div>
    </section>
  </div>
@endsection
