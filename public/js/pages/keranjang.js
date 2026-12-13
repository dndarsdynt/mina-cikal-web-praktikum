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

    function validateCartQty(rawVal, stockCount) {
      const raw = String(rawVal || '').trim();
      if (!raw) {
        return {
          ok: false,
          reason: 'Masukkan jumlah pesanan (minimal 500 ekor, kelipatan 100).'
        };
      }
      const qty = Number(raw);
      if (!Number.isInteger(qty)) {
        return { ok: false, reason: 'Masukkan jumlah dengan angka bulat.' };
      }
      if (qty < 500) {
        return { ok: false, reason: 'Minimal pembelian 500 ekor per item.' };
      }
      if (qty % 100 !== 0) {
        return {
          ok: false,
          reason: 'Jumlah pesanan harus kelipatan 100 ekor (contoh: 500, 600, 700).'
        };
      }
      if (stockCount > 0 && qty > stockCount) {
        return {
          ok: false,
          reason: 'Jumlah melebihi stok. Stok tersedia ' + format.num(stockCount) + ' ekor.'
        };
      }
      return { ok: true, qty: qty };
    }

    function sendQtyUpdate(productId, nextQuantity) {
      const $qtyEl = $('[data-qty-val="' + productId + '"]');
      const $errEl = $('[data-item-err="' + productId + '"]');
      const $subEl = $('[data-item-subtotal="' + productId + '"]');

      $.ajax({
        url: '/keranjang/' + encodeURIComponent(productId),
        type: 'PATCH',
        data: { quantity: nextQuantity }
      })
        .done(function (res) {
          if (res && res.ok) {
            $errEl.text('').prop('hidden', true);
            $qtyEl.attr('data-raw-qty', res.quantity).val(res.quantity);
            $subEl.text(format.rupiah(res.itemSubtotal));
            updateSummaryUI(res.summary, res.cartCount);
          }
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          const msg = data.reason || data.error || 'Jumlah tidak valid.';
          $errEl.text(msg).prop('hidden', false);
          alert(msg);
        });
    }

    $itemsContainer.on('click', '[data-adj]', function () {
      const $btn = $(this);
      const productId = $btn.attr('data-id');
      const delta = Number($btn.attr('data-adj'));
      const $qtyEl = $('[data-qty-val="' + productId + '"]');
      const currentQty = Number($qtyEl.attr('data-raw-qty') || 500);
      const nextQuantity = currentQty + delta;

      sendQtyUpdate(productId, nextQuantity);
    });

    $itemsContainer.on('input', '[data-qty-val]', function () {
      const $qtyEl = $(this);
      const productId = $qtyEl.attr('data-qty-val');
      const stockCount = Number($qtyEl.attr('data-stock-count') || 0);
      const $errEl = $('[data-item-err="' + productId + '"]');
      const check = validateCartQty($qtyEl.val(), stockCount);

      if (!check.ok) {
        $errEl.text(check.reason).prop('hidden', false);
        return;
      }

      $errEl.text('').prop('hidden', true);
      sendQtyUpdate(productId, check.qty);
    });

    $itemsContainer.on('change', '[data-qty-val]', function () {
      const $qtyEl = $(this);
      const productId = $qtyEl.attr('data-qty-val');
      const stockCount = Number($qtyEl.attr('data-stock-count') || 0);
      const $errEl = $('[data-item-err="' + productId + '"]');
      const check = validateCartQty($qtyEl.val(), stockCount);

      if (!check.ok) {
        $errEl.text(check.reason).prop('hidden', false);
        alert(check.reason);
      }
    });
  });
})(window, jQuery);
