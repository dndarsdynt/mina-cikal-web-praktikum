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
      $qtyErr.text('').prop('hidden', true);
    }

    function showQtyError(msg) {
      $qtyErr.text(msg).prop('hidden', false);
    }

    function validateQtyInput() {
      const raw = String($qtyInput.val() || '').trim();
      if (!raw) {
        return {
          ok: false,
          reason:
            'Masukkan jumlah pesanan dalam angka bulat (minimal ' +
            format.num(product.minQty) +
            ' ekor, kelipatan 100).'
        };
      }
      const qtyVal = Number(raw);
      if (!Number.isInteger(qtyVal)) {
        return { ok: false, reason: 'Masukkan jumlah dengan angka bulat.' };
      }
      if (qtyVal < product.minQty) {
        return {
          ok: false,
          reason: 'Minimal pembelian ' + format.num(product.minQty) + ' ekor per item.'
        };
      }
      if (qtyVal % 100 !== 0) {
        return {
          ok: false,
          reason: 'Jumlah pesanan harus kelipatan 100 ekor (contoh: 500, 600, 700).'
        };
      }
      if (qtyVal > product.stockCount) {
        return {
          ok: false,
          reason: 'Jumlah melebihi stok. Stok tersedia ' + format.num(product.stockCount) + ' ekor.'
        };
      }
      return { ok: true, qty: qtyVal };
    }

    function updateSubtotal() {
      const qtyVal = Number($qtyInput.val());
      $subtotal.text(
        Number.isInteger(qtyVal) && qtyVal > 0 ? format.rupiah(product.pricePerFish * qtyVal) : '-'
      );
    }

    $qtyInput.on('input', function () {
      const check = validateQtyInput();
      if (!check.ok) {
        showQtyError(check.reason);
      } else {
        hideQtyError();
      }
      updateSubtotal();
    });

    $('#btn-qty-minus').on('click', function () {
      const currentVal = Number($qtyInput.val()) || product.minQty;
      const nextVal =
        Number.isInteger(currentVal) && currentVal % 100 === 0
          ? currentVal - 100
          : Math.floor(currentVal / 100) * 100;
      $qtyInput.val(Math.max(product.minQty, nextVal));
      hideQtyError();
      updateSubtotal();
    });

    $('#btn-qty-plus').on('click', function () {
      const currentVal = Number($qtyInput.val()) || product.minQty;
      const nextVal =
        Number.isInteger(currentVal) && currentVal % 100 === 0
          ? currentVal + 100
          : Math.ceil(currentVal / 100) * 100;
      const maxAligned = Math.floor(product.stockCount / 100) * 100;
      $qtyInput.val(Math.min(maxAligned >= product.minQty ? maxAligned : product.stockCount, nextVal));
      hideQtyError();
      updateSubtotal();
    });

    $addBtn.on('click', function () {
      const check = validateQtyInput();
      if (!check.ok) {
        showQtyError(check.reason);
        alert(check.reason);
        $qtyInput.trigger('focus');
        return;
      }

      const qtyVal = check.qty;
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
          showQtyError(msg);
          alert(msg);
        });
    });

    updateSubtotal();
  });
})(window, jQuery);
