(function (globalWindow, $) {
  'use strict';

  $(function () {
    // Orders list tab filtering
    const $tabs = $('#order-tabs');
    if ($tabs.length) {
      const $cards = $('#orders-container .order-card-row');
      const $empty = $('#orders-empty');

      $tabs.on('click', '[data-tab]', function () {
        const tabKey = $(this).attr('data-tab');
        $tabs.find('[data-tab]').each(function () {
          $(this).toggleClass('active', $(this).attr('data-tab') === tabKey);
        });

        let shown = 0;
        $cards.each(function () {
          const $card = $(this);
          let match = true;
          if (tabKey === 'unpaid') match = String($card.attr('data-unpaid')) === '1';
          else if (tabKey === 'processing') match = String($card.attr('data-processing')) === '1';
          else if (tabKey === 'done') match = String($card.attr('data-done')) === '1';
          else if (tabKey === 'cancelled') match = String($card.attr('data-cancelled')) === '1';

          $card.prop('hidden', !match);
          if (match) shown++;
        });

        $empty.prop('hidden', shown > 0);
      });
    }

    // Order detail actions
    const detail = globalWindow.__ORDER_DETAIL__;
    if (!detail) return;

    $('#btn-accept-reschedule').on('click', function () {
      $.post(detail.rescheduleUrl, { accepted: true })
        .done(function (res) {
          if (res && res.ok) globalWindow.location.reload();
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          alert(data.error || 'Gagal menyetujui jadwal.');
        });
    });

    $('#btn-reject-reschedule').on('click', function () {
      $.post(detail.rescheduleUrl, { accepted: false })
        .done(function (res) {
          if (res && res.ok) globalWindow.location.reload();
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          alert(data.error || 'Gagal menolak usulan jadwal.');
        });
    });

    const reviewDialogEl = document.getElementById('d-review');
    $('#btn-open-review').on('click', function () {
      $('#review-comment').val('');
      $('#review-err').prop('hidden', true).text('');
      if (reviewDialogEl && typeof reviewDialogEl.showModal === 'function') {
        reviewDialogEl.showModal();
      }
    });

    $('#btn-review-cancel').on('click', function () {
      if (reviewDialogEl) reviewDialogEl.close();
    });

    $('#btn-review-submit').on('click', function () {
      const rating = Number($('#review-rating').val() || 5);
      const comment = String($('#review-comment').val() || '').trim();

      $.post(detail.reviewUrl, { rating: rating, comment: comment })
        .done(function (res) {
          if (res && res.ok) {
            if (reviewDialogEl) reviewDialogEl.close();
            globalWindow.location.reload();
          }
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          $('#review-err')
            .text(data.reason || data.error || 'Gagal menyimpan ulasan.')
            .prop('hidden', false);
        });
    });
  });
})(window, jQuery);
