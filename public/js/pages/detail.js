(function (globalWindow, $) {
  'use strict';

  $(function () {
    const product = globalWindow.__DETAIL_PRODUCT__;
    if (!product) return;

    const format = globalWindow.MinaCikal.format;
    const $qtyInput = $('#qty');
    const $qtyErr = $('#qty-err');
    const $subtotal = $('#sub');
    const $addBtn = $('#add');
    const $feedback = $('#ok');

    function hideQtyError() {
      $qtyErr.prop('hidden', true);
    }

    function updateSubtotal() {
      const qtyVal = Number($qtyInput.val());
      $subtotal.text(
        Number.isInteger(qtyVal) && qtyVal > 0 ? format.rupiah(product.pricePerFish * qtyVal) : '-'
      );
    }

    $qtyInput.on('input', function () {
      hideQtyError();
      updateSubtotal();
    });

    $('#btn-qty-minus').on('click', function () {
      const currentVal = Number($qtyInput.val()) || product.minQty;
      $qtyInput.val(Math.max(product.minQty, currentVal - 100));
      hideQtyError();
      updateSubtotal();
    });

    $('#btn-qty-plus').on('click', function () {
      const currentVal = Number($qtyInput.val()) || product.minQty;
      $qtyInput.val(Math.min(product.stockCount, currentVal + 100));
      hideQtyError();
      updateSubtotal();
    });

    $addBtn.on('click', function () {
      const qtyVal = Number($qtyInput.val());
      hideQtyError();

      $.post('/keranjang/tambah', {
        product_id: product.id,
        quantity: qtyVal
      })
        .done(function (res) {
          if (res && res.ok) {
            globalWindow.MinaCikal.updateCartBadge(res.cartCount);
            $feedback.html(
              '<div class="notice notice--ok">' +
                '<span><strong>' +
                format.num(qtyVal) +
                ' ekor</strong> bibit berhasil ditambahkan ke keranjang!</span>' +
                '<a href="' +
                format.esc(product.cartUrl) +
                '" class="btn btn--primary btn--sm">Lihat Keranjang</a>' +
                '</div>'
            );
          }
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          const msg = data.reason || data.error || 'Gagal menambahkan ke keranjang.';
          $qtyErr.text(msg).prop('hidden', false);
        });
    });

    updateSubtotal();
  });
})(window, jQuery);
