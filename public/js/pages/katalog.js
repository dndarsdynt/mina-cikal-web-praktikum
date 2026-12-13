(function ($) {
  'use strict';

  $(function () {
    const init = window.__KATALOG_INIT__ || {};
    let activeTab = init.activeTab || 'all';
    let favoriteIds = Array.isArray(init.favoriteIds) ? init.favoriteIds.map(String) : [];
    const hasProducts = Boolean(init.hasProducts);

    const $cards = $('#grid .pcard');
    const $emptyInitial = $('#catalog-empty-initial');
    const $emptyFav = $('#catalog-empty-fav');
    const $emptyFilter = $('#catalog-empty-filter');
    const $jenis = $('#jenis');
    const $bak = $('#bak');
    const $search = $('#catalog-search');
    const $tabAll = $('#tab-all-btn');
    const $tabFav = $('#tab-fav-btn');
    const $favBadge = $('#fav-badge-count');

    function updateTabs() {
      $tabAll.toggleClass('active', activeTab === 'all');
      $tabFav.toggleClass('active', activeTab === 'favorit');
      $favBadge.text('(' + favoriteIds.length + ')');
    }

    function applyFilter() {
      updateTabs();

      if (!hasProducts) {
        $emptyInitial.prop('hidden', false);
        $emptyFav.prop('hidden', true);
        $emptyFilter.prop('hidden', true);
        return;
      }

      if (activeTab === 'favorit' && favoriteIds.length === 0) {
        $cards.prop('hidden', true);
        $emptyFav.prop('hidden', false);
        $emptyFilter.prop('hidden', true);
        return;
      }

      $emptyFav.prop('hidden', true);

      const jenisVal = $jenis.val() || 'all';
      const bakVal = $bak.val() || 'all';
      const keyword = String($search.val() || '').trim().toLowerCase();

      let visibleCount = 0;

      $cards.each(function () {
        const $card = $(this);
        const id = String($card.attr('data-product-id') || '');
        const type = String($card.data('product-type') || '');
        const bak = String($card.data('product-bak') || '');
        const sizeText = String($card.data('product-size') || '').toLowerCase();

        const matchTab = activeTab !== 'favorit' || favoriteIds.indexOf(id) !== -1;
        const matchJenis = jenisVal === 'all' || type === jenisVal;
        const matchBak = bakVal === 'all' || bak === bakVal;
        const matchSearch =
          !keyword ||
          type.toLowerCase().indexOf(keyword) !== -1 ||
          ('bak ' + bak).indexOf(keyword) !== -1 ||
          sizeText.indexOf(keyword) !== -1;

        const show = matchTab && matchJenis && matchBak && matchSearch;
        $card.prop('hidden', !show);
        if (show) visibleCount++;
      });

      $emptyFilter.prop('hidden', visibleCount > 0);
    }

    $jenis.on('change', applyFilter);
    $bak.on('change', applyFilter);
    $search.on('input', applyFilter);

    $tabAll.on('click', function () {
      activeTab = 'all';
      applyFilter();
    });

    $tabFav.on('click', function () {
      activeTab = 'favorit';
      applyFilter();
    });

    $('#btn-browse-all').on('click', function () {
      activeTab = 'all';
      applyFilter();
    });

    $(document).on('minacikal:favorite-toggled', function (_e, res) {
      if (res && Array.isArray(res.favoriteIds)) {
        favoriteIds = res.favoriteIds.map(String);
      }
      applyFilter();
    });

    applyFilter();
  });
})(jQuery);
