(function (globalWindow, $) {
  'use strict';

  $(function () {
    // List page filtering
    const listInit = globalWindow.__ADMIN_ORDERS_LIST__;
    if (listInit) {
      let activeGroup = listInit.activeGroup || 'semua';
      let searchQuery = listInit.searchQuery || '';

      const $chips = $('#order-group-chips');
      const $searchInput = $('#order-search-input');
      const $clearBtn = $('#btn-clear-search');
      const $tableCard = $('#order-table-card');
      const $emptyState = $('#order-empty');
      const $rows = $('[data-order-row]');

      function renderList() {
        $chips.find('[data-g]').each(function () {
          const g = $(this).attr('data-g');
          const isActive = g === activeGroup;
          $(this).toggleClass('active', isActive).attr('aria-pressed', String(isActive));
        });

        $clearBtn.prop('hidden', !searchQuery);

        let visibleCount = 0;
        $rows.each(function () {
          const $row = $(this);
          let matchGroup = true;
          if (activeGroup !== 'semua') {
            matchGroup = String($row.attr('data-' + activeGroup)) === '1';
          }

          let matchSearch = true;
          if (searchQuery) {
            const id = String($row.attr('data-id') || '');
            const name = String($row.attr('data-name') || '');
            const phone = String($row.attr('data-phone') || '');
            matchSearch =
              id.indexOf(searchQuery) !== -1 ||
              name.indexOf(searchQuery) !== -1 ||
              phone.indexOf(searchQuery) !== -1;
          }

          const show = matchGroup && matchSearch;
          $row.prop('hidden', !show);
          if (show) visibleCount++;
        });

        $tableCard.prop('hidden', visibleCount === 0);
        $emptyState.prop('hidden', visibleCount > 0);
      }

      $chips.on('click', '[data-g]', function () {
        activeGroup = $(this).attr('data-g');
        renderList();
      });

      $searchInput.on('input', function () {
        searchQuery = String($(this).val() || '').trim().toLowerCase();
        renderList();
      });

      $clearBtn.on('click', function () {
        searchQuery = '';
        $searchInput.val('');
        renderList();
      });

      $('#btn-empty-reset').on('click', function () {
        searchQuery = '';
        activeGroup = 'semua';
        $searchInput.val('');
        renderList();
      });

      renderList();
    }

    // Detail page operational actions
    const detail = globalWindow.__ADMIN_ORDER_DETAIL__;
    if (!detail) return;

    const $detailMsg = $('#detail-msg');
    const cancelDialog = document.getElementById('d-cancel');
    const proposeDialog = document.getElementById('d-prop');

    function showDetailError(msg) {
      $detailMsg.text(msg || 'Terjadi kesalahan.').prop('hidden', false);
    }

    $('#btn-verify-pay').on('click', function () {
      $.post(detail.routes.verifyPayment)
        .done(function (res) {
          if (res && res.ok) globalWindow.location.reload();
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          showDetailError(data.reason || data.error);
        });
    });

    $('#btn-reject-pay').on('click', function () {
      const reasonText = globalWindow.prompt(
        'Masukkan alasan penolakan bukti transfer:',
        'Bukti transfer tidak jelas atau nominal tidak sesuai.'
      );
      if (reasonText === null) return;
      $.post(detail.routes.rejectPayment, { reason: reasonText })
        .done(function (res) {
          if (res && res.ok) globalWindow.location.reload();
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          showDetailError(data.reason || data.error);
        });
    });

    $('#confirm').on('click', function () {
      const payload = {};
      if ($('#cd').length && $('#ct').length) {
        payload.date = $('#cd').val();
        payload.time = $('#ct').val();
        payload.note = $('#fu').val() || '';
      }

      $.post(detail.routes.confirm, payload)
        .done(function (res) {
          if (res && res.ok) globalWindow.location.reload();
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          showDetailError(data.reason || data.error);
        });
    });

    $('#advance').on('click', function () {
      $.post(detail.routes.advance)
        .done(function (res) {
          if (res && res.ok) globalWindow.location.reload();
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          showDetailError(data.reason || data.error);
        });
    });

    $('#fu-save').on('click', function () {
      const note = String($('#fu').val() || '').trim();
      $('#fu-err').text('');
      $.post(detail.routes.followup, { note: note })
        .done(function (res) {
          if (res && res.ok) globalWindow.location.reload();
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          $('#fu-err').text(data.reason || data.error || 'Gagal menyimpan catatan.');
        });
    });

    $('#propose').on('click', function () {
      $('#prop-err').text('');
      if (proposeDialog && typeof proposeDialog.showModal === 'function') {
        proposeDialog.showModal();
      }
    });

    $('#prop-no').on('click', function () {
      if (proposeDialog) proposeDialog.close();
    });

    $('#prop-yes').on('click', function () {
      $('#prop-err').text('');
      $.post(detail.routes.propose, {
        date: $('#pd').val(),
        time: $('#pt').val(),
        note: String($('#pn').val() || '').trim()
      })
        .done(function (res) {
          if (res && res.ok) {
            if (proposeDialog) proposeDialog.close();
            globalWindow.location.reload();
          }
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          $('#prop-err').text(data.reason || data.error || 'Gagal mengirim tawaran.');
        });
    });

    $('#cancel').on('click', function () {
      $('#reason').val('');
      $('#reason-err').text('');
      if (cancelDialog && typeof cancelDialog.showModal === 'function') {
        cancelDialog.showModal();
      }
    });

    $('#cancel-no').on('click', function () {
      if (cancelDialog) cancelDialog.close();
    });

    $('#cancel-yes').on('click', function () {
      const reasonVal = String($('#reason').val() || '').trim();
      if (!reasonVal) {
        $('#reason-err').text('Alasan pembatalan harus diisi.');
        return;
      }

      $.post(detail.routes.cancel, { reason: reasonVal })
        .done(function (res) {
          if (res && res.ok) {
            if (cancelDialog) cancelDialog.close();
            globalWindow.location.reload();
          }
        })
        .fail(function (xhr) {
          const data = xhr.responseJSON || {};
          $('#reason-err').text(data.reason || data.error || 'Gagal membatalkan pesanan.');
        });
    });
  });
})(window, jQuery);
