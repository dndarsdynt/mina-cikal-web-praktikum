(function (globalWindow, $) {
  'use strict';

  $(function () {
    const totalCount = Number(globalWindow.__ADMIN_CUSTOMERS_TOTAL__ || 0);
    const $rows = $('[data-cust-row]');
    const $countLabel = $('#cust-count-label');
    const $tableCard = $('#cust-table-card');
    const $emptyState = $('#cust-empty');

    $('#cust-search').on('input', function () {
      const q = String($(this).val() || '').trim().toLowerCase();
      let visibleCount = 0;

      $rows.each(function () {
        const $row = $(this);
        const name = String($row.attr('data-name') || '');
        const email = String($row.attr('data-email') || '');
        const phone = String($row.attr('data-phone') || '');

        const show = !q || name.indexOf(q) !== -1 || email.indexOf(q) !== -1 || phone.indexOf(q) !== -1;
        $row.prop('hidden', !show);
        if (show) visibleCount++;
      });

      $countLabel.text('Menampilkan ' + visibleCount + ' dari ' + totalCount + ' pelanggan');
      $tableCard.prop('hidden', visibleCount === 0);
      $emptyState.prop('hidden', visibleCount > 0);
    });
  });
})(window, jQuery);
