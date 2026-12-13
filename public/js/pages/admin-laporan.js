(function (globalWindow, $) {
  'use strict';

  $(function () {
    const cfg = globalWindow.__ADMIN_REPORT__;
    if (!cfg) return;

    const esc = globalWindow.MinaCikal.format.esc;
    const $preset = $('#preset');
    const $cust = $('#cust');
    const $from = $('#from');
    const $to = $('#to');
    const $rep = $('#rep');
    let hasOrders = Boolean(cfg.hasOrders);

    function createKpiCard(label, value, trendText) {
      return (
        '<article class="admin-kpi-card">' +
        '<div class="kpi-card-info">' +
        '<span class="kpi-card-label">' +
        label +
        '</span>' +
        '<strong class="kpi-card-val">' +
        value +
        '</strong>' +
        '<span class="kpi-card-trend trend-neutral">' +
        trendText +
        '</span>' +
        '</div>' +
        '</article>'
      );
    }

    function createTable(headers, rows, emptyMsg) {
      if (!rows.length) {
        return '<div class="card card--padded text-center"><p class="muted">' + emptyMsg + '</p></div>';
      }
      const head = headers
        .map(function (h) {
          return '<th>' + h + '</th>';
        })
        .join('');
      const body = rows
        .map(function (r) {
          return (
            '<tr>' +
            r
              .map(function (c) {
                return '<td>' + c + '</td>';
              })
              .join('') +
            '</tr>'
          );
        })
        .join('');

      return (
        '<div class="card table-wrap table-wrap--flush"><table class="admin-table"><thead><tr>' +
        head +
        '</tr></thead><tbody>' +
        body +
        '</tbody></table></div>'
      );
    }

    function createSection(title, contentHtml) {
      return '<section class="stack"><h2 class="admin-card-title">' + title + '</h2>' + contentHtml + '</section>';
    }

    function fetchAndRender() {
      const preset = $preset.val();
      $cust.prop('hidden', preset !== 'custom');

      $.getJSON(cfg.dataUrl, {
        preset: preset,
        from: $from.val(),
        to: $to.val()
      }).done(function (data) {
        if (!data || !data.ok) return;
        hasOrders = data.orders && data.orders.length > 0;

        const kpiHtml =
          '<div class="admin-kpi-grid">' +
          createKpiCard('Total Transaksi', data.count, 'Pesanan masuk') +
          createKpiCard('Total Pendapatan', data.revenueFormatted, 'Pesanan terbayar') +
          createKpiCard('Pesanan Selesai', data.completed, 'Bibit berhasil diterima') +
          createKpiCard('Dibatalkan', data.cancelledCount, 'Pesanan tidak diproses') +
          '</div>';

        const txRows = (data.orders || []).map(function (o) {
          return [
            esc(o.dateFormatted),
            '<a class="table-order-link" href="' + esc(o.detailUrl) + '">' + esc(o.orderCode) + '</a>',
            esc(o.customerName),
            '<strong class="table-price">' + esc(o.totalFormatted) + '</strong>',
            '<span class="badge ' + esc(o.payBadgeClass) + '">' + esc(o.payLabel) + '</span>',
            '<span class="badge ' + esc(o.statusBadgeClass) + '">' + esc(o.statusLabel) + '</span>'
          ];
        });

        const topRows = (data.top || []).map(function (t) {
          return [
            '<strong>' + esc(t.jenisLabel) + '</strong>',
            'Bak ' + esc(t.bakNumber),
            '<strong>' + esc(t.quantityFormatted) + '</strong> ekor',
            '<strong class="table-price">' + esc(t.revenueFormatted) + '</strong>'
          ];
        });

        const stockRows = (data.stock || []).map(function (s) {
          return [
            'Bak ' + esc(s.bakNumber),
            esc(s.jenisLabel),
            esc(s.sizeLabel),
            '<strong>' + esc(s.stockFormatted) + '</strong> ekor',
            '<span class="badge ' + (s.active ? 'badge--ok' : 'badge--neutral') + '">' + (s.active ? 'Aktif' : 'Nonaktif') + '</span>'
          ];
        });

        const reasonRows = (data.reasons || []).map(function (r) {
          return [esc(r[0]), '<strong>' + esc(r[1]) + '</strong> pesanan'];
        });

        $rep.html(
          kpiHtml +
            createSection(
              'Rincian Transaksi',
              createTable(
                ['Tanggal', 'Pesanan', 'Pembeli', 'Total', 'Pembayaran', 'Status'],
                txRows,
                'Belum ada transaksi pada periode ini.'
              )
            ) +
            createSection(
              'Variasi Bibit Terlaris',
              createTable(
                ['Jenis Bibit', 'Nomor Bak', 'Volume Terjual', 'Nilai Penjualan'],
                topRows,
                'Belum ada penjualan pada periode ini.'
              )
            ) +
            createSection(
              'Sisa Stok per Bak (Saat Ini)',
              createTable(
                ['Nomor Bak', 'Jenis Bibit', 'Ukuran', 'Stok Tersedia', 'Status'],
                stockRows,
                'Belum ada produk di kolam.'
              )
            ) +
            createSection(
              'Rekap Alasan Pembatalan',
              createTable(
                ['Alasan Pembatalan', 'Frekuensi Kasus'],
                reasonRows,
                'Tidak ada pembatalan pesanan pada periode ini.'
              )
            )
        );
      });
    }

    $('#btn-print-report').on('click', function () {
      globalWindow.print();
    });

    $('#btn-export-csv').on('click', function () {
      if (!hasOrders) {
        alert('Tidak ada data transaksi untuk diekspor pada periode ini.');
        return;
      }
      const params = new URLSearchParams({
        preset: $preset.val() || 'all',
        from: $from.val() || '',
        to: $to.val() || ''
      });
      globalWindow.location.href = cfg.exportUrl + '?' + params.toString();
    });

    $preset.add($from).add($to).on('change', fetchAndRender);
  });
})(window, jQuery);
