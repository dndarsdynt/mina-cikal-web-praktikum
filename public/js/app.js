(function (globalWindow, $) {
  'use strict';

  const MinaCikal = (globalWindow.MinaCikal = globalWindow.MinaCikal || {});

  $.ajaxSetup({
    headers: {
      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '',
      'Accept': 'application/json'
    }
  });

  MinaCikal.format = {
    esc: function (text) {
      if (text == null) return '';
      const htmlMap = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      };
      return String(text).replace(/[&<>"']/g, function (ch) {
        return htmlMap[ch] || ch;
      });
    },
    num: function (num) {
      return Number(num || 0).toLocaleString('id-ID');
    },
    rupiah: function (amount) {
      return 'Rp' + MinaCikal.format.num(amount);
    },
    jenis: function (type) {
      return type === 'masamo' ? 'Lele Masamo' : 'Lele Mutiara';
    },
    size: function (product) {
      return product.sizeMinCm + '–' + product.sizeMaxCm + ' cm';
    }
  };

  MinaCikal.updateCartBadge = function (count) {
    const cartCount = Number(count || 0);
    const $link = $('.nav-cart');
    const $badge = $('.nav-cart-badge');
    if ($link.length) {
      $link.attr('aria-label', 'Keranjang, ' + cartCount + ' item');
    }
    if ($badge.length) {
      $badge.text(String(cartCount));
      $badge.toggleClass('show', cartCount > 0);
    }
  };

  $(function () {
    // Header user dropdown menu
    $(document).on('click', '#user-menu-btn', function (e) {
      e.stopPropagation();
      const $dropdown = $('#user-menu-dropdown');
      const isShown = $dropdown.toggleClass('show').hasClass('show');
      $(this).attr('aria-expanded', String(isShown));
    });

    $(document).on('click', function (e) {
      if (!$(e.target).closest('.user-dropdown-wrap').length) {
        const $dropdown = $('#user-menu-dropdown');
        if ($dropdown.hasClass('show')) {
          $dropdown.removeClass('show');
          $('#user-menu-btn').attr('aria-expanded', 'false');
        }
      }
    });

    // Disabled WhatsApp link fallback notice
    $(document).on('click', 'a[data-wa][aria-disabled="true"]', function (e) {
      e.preventDefault();
      const $note = $('#wa-note');
      if ($note.length) {
        $note.text('Nomor WhatsApp belum diatur oleh admin.');
      }
    });

    // Global favorite toggle for product cards
    $(document).on('click', '[data-fav-id]', function (e) {
      e.preventDefault();
      e.stopPropagation();

      const $btn = $(this);
      const productId = $btn.attr('data-fav-id');

      $.post('/favorit/toggle', { product_id: productId })
        .done(function (res) {
          if (res && res.ok) {
            $btn.toggleClass('is-active', Boolean(res.isFavorite));
            $btn.attr('title', res.isFavorite ? 'Hapus dari favorit' : 'Tambah ke favorit');
            $(document).trigger('minacikal:favorite-toggled', [res, productId]);
          }
        });
    });

    // Admin off-canvas navigation drawer (mobile / tablet <= 960px)
    const $adminSide = $('#admin-side');
    const $adminBackdrop = $('#admin-sidebar-backdrop');
    const $adminMenuBtn = $('#admin-mobile-menu-btn');

    function setAdminDrawer(open) {
      if (!$adminSide.length) return;
      $adminSide.toggleClass('is-open', open);
      $adminBackdrop.prop('hidden', !open);
      $adminMenuBtn.attr('aria-expanded', String(open));
      $('body').toggleClass('admin-drawer-open', open);
    }

    $(document).on('click', '#admin-mobile-menu-btn', function () {
      const isOpen = $adminSide.hasClass('is-open');
      setAdminDrawer(!isOpen);
    });

    $(document).on('click', '#admin-sidebar-close-btn, #admin-sidebar-backdrop', function () {
      setAdminDrawer(false);
    });

    $(document).on('click', '#admin-side .admin-nav-item', function () {
      if (globalWindow.innerWidth <= 960) {
        setAdminDrawer(false);
      }
    });

    $(document).on('keydown', function (e) {
      if (e.key === 'Escape' && $adminSide.hasClass('is-open')) {
        setAdminDrawer(false);
        $adminMenuBtn.trigger('focus');
      }
    });
  });
})(window, jQuery);
