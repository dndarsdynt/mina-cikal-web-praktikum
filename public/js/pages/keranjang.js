(function (globalWindow, $) {
  'use strict';

  $(function () {
    const format = globalWindow.MinaCikal.format;
    const $emptyCard = $('#cart-empty');
    const $cartLayout = $('#cart-layout');
    const $itemsContainer = $('#cart-items-container');
    const $linesFish = $('#cart-lines-fish');
    const $subtotalText = $('#cart-subtotal-text');
    const $totalVal = $('#cart-total-val');

    function updateSummaryUI(summary, cartCount) {
      globalWindow.MinaCikal.updateCartBadge(cartCount);
      if (summary.lines === 0) {
        $emptyCard.prop('hidden', false);
        $cartLayout.prop('hidden', true);
      } else {
        $emptyCard.prop('hidden', true);
        $cartLayout.prop('hidden', false);
        $linesFish.text(summary.lines + ' variasi · ' + format.num(summary.fish) + ' ekor');
        $subtotalText.text(format.rupiah(summary.subtotal));
        $totalVal.text(format.rupiah(summary.subtotal));
      }
    }

    $itemsContainer.on('click', '[data-del]', function () {
      const productId = $(this).attr('data-del');
      const $card = $('[data-cart-product-id="' + productId + '"]');

      $.ajax({
        url: '/keranjang/' + encodeURIComponent(productId),
        type: 'DELETE'
      }).done(function (res) {
        if (res && res.ok) {
          $card.remove();
          updateSummaryUI(res.summary, res.cartCount);
        }
      });
    });

    $itemsContainer.on('click', '[data-adj]', function () {
      const $btn = $(this);
      const productId = $btn.attr('data-id');
      const delta = Number($btn.attr('data-adj'));
      const $qtyEl = $('[data-qty-val="' + productId + '"]');
      const $errEl = $('[data-item-err="' + productId + '"]');
      const $subEl = $('[data-item-subtotal="' + productId + '"]');

      const currentQty = Number($qtyEl.attr('data-raw-qty') || 500);
      const nextQuantity = currentQty + delta;

      $.ajax({
        url: '/keranjang/' + encodeURIComponent(productId),
        type: 'PATCH',
        data: { quantity: nextQuantity }
      })
        .done(function (res) {
          if (res && res.ok) {
            $errEl.text('').prop('hidden', true);
            $qtyEl.attr('data-raw-qty', res.quantity).text(format.num(res.quantity));
            $subEl.text(format.rupiah(res.itemSubtotal));
            updateSummaryUI(res.summary, res.cartCount);
          }
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          const msg = data.reason || data.error || 'Jumlah tidak valid.';
          $errEl.text(msg).prop('hidden', false);
        });
    });
  });
})(window, jQuery);
