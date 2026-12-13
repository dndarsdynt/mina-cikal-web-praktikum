(function ($) {
  'use strict';

  $(function () {
    let activeFilter = 'all';
    let searchQuery = '';

    const $chips = $('#jadwal-chips');
    const $rows = $('[data-jadwal-row]');
    const $tableCard = $('#jadwal-table-card');
    const $emptyState = $('#jadwal-empty');

    function applyFilter() {
      let visibleCount = 0;

      $rows.each(function () {
        const $row = $(this);
        const method = String($row.attr('data-method') || '');
        const isToday = String($row.attr('data-today')) === '1';

        let matchFilter = true;
        if (activeFilter === 'delivery') matchFilter = method === 'delivery';
        else if (activeFilter === 'pickup') matchFilter = method === 'pickup';
        else if (activeFilter === 'today') matchFilter = isToday;

        let matchSearch = true;
        if (searchQuery) {
          const id = String($row.attr('data-id') || '');
          const name = String($row.attr('data-name') || '');
          const addr = String($row.attr('data-addr') || '');
          matchSearch =
            id.indexOf(searchQuery) !== -1 ||
            name.indexOf(searchQuery) !== -1 ||
            addr.indexOf(searchQuery) !== -1;
        }

        const show = matchFilter && matchSearch;
        $row.prop('hidden', !show);
        if (show) visibleCount++;
      });

      $tableCard.prop('hidden', visibleCount === 0);
      $emptyState.prop('hidden', visibleCount > 0);
    }

    $chips.on('click', '[data-f]', function () {
      const $btn = $(this);
      activeFilter = $btn.attr('data-f');
      $chips.find('[data-f]').each(function () {
        const isCurrent = this === $btn[0];
        $(this).toggleClass('active', isCurrent).attr('aria-pressed', String(isCurrent));
      });
      applyFilter();
    });

    $('#jadwal-search').on('input', function () {
      searchQuery = String($(this).val() || '').trim().toLowerCase();
      applyFilter();
    });
  });
})(jQuery);
