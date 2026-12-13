(function (globalWindow, $) {
  'use strict';

  $(function () {
    const routes = globalWindow.__ADMIN_SETTINGS_ROUTES__;
    if (!routes) return;

    const $bizForm = $('#biz');
    const $bizMsg = $('#biz-msg');
    const $previewIframe = $('#admin-map-preview');
    const $previewStatus = $('#admin-map-status');

    function showStatusMessage($el, text, isSuccess) {
      $el.text(text).attr('class', 'status-msg ' + (isSuccess ? 'status-msg--ok' : 'status-msg--err'));
    }

    function updateMapPreview() {
      const latRaw = String($('#latitude').val() || '').trim().replace(',', '.');
      const lngRaw = String($('#longitude').val() || '').trim().replace(',', '.');
      const addressVal = String($('#address').val() || '').trim();
      const latNum = Number(latRaw);
      const lngNum = Number(lngRaw);
      const hasCoords =
        latRaw !== '' && lngRaw !== '' && Number.isFinite(latNum) && Number.isFinite(lngNum);

      let mapQuery = '-6.9812,108.6410';
      if (hasCoords) {
        mapQuery = latNum + ',' + lngNum;
        $previewStatus.text('Koordinat aktif: ' + latNum + ', ' + lngNum);
      } else if (addressVal) {
        mapQuery = encodeURIComponent(addressVal);
        $previewStatus.text('Peta menggunakan pencarian alamat: "' + addressVal + '"');
      } else {
        $previewStatus.text('Menampilkan titik default Nanggela, Cidahu, Kuningan');
      }

      $previewIframe.attr('src', 'https://maps.google.com/maps?q=' + mapQuery + '&hl=id&z=15&output=embed');
    }

    $bizForm.on('submit', function (e) {
      e.preventDefault();
      $bizForm.find('[data-err]').text('');

      $.post(routes.business, {
        name: String($('#name').val() || '').trim(),
        whatsappNumber: String($('#whatsappNumber').val() || '').trim(),
        latitude: String($('#latitude').val() || '').trim(),
        longitude: String($('#longitude').val() || '').trim(),
        lowStockThreshold: String($('#lowStockThreshold').val() || '').trim(),
        operatingHours: String($('#operatingHours').val() || '').trim(),
        address: String($('#address').val() || '').trim()
      })
        .done(function (res) {
          if (res && res.ok) {
            showStatusMessage($bizMsg, res.message, true);
            updateMapPreview();
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          if (resp.errors) {
            Object.keys(resp.errors).forEach(function (k) {
              $bizForm.find('[data-err="' + k + '"]').text(resp.errors[k]);
            });
          }
          showStatusMessage($bizMsg, resp.message || 'Periksa kolom yang bertanda salah.', false);
        });
    });

    $('#latitude, #longitude, #address').on('change', updateMapPreview);

    $('#btn-geocode').on('click', function () {
      const addressQuery = String($('#address').val() || '').trim();
      if (!addressQuery) {
        alert('Tuliskan alamat lengkap usaha terlebih dahulu.');
        $('#address').trigger('focus');
        return;
      }

      const $btn = $(this).prop('disabled', true).text('Mencari lokasi...');

      $.post(routes.geocode, { address: addressQuery })
        .done(function (res) {
          if (res && res.ok && res.result) {
            $('#latitude').val(res.result.lat);
            $('#longitude').val(res.result.lng);
            updateMapPreview();
            alert(
              'Koordinat ditemukan!\nLatitude: ' + res.result.lat + '\nLongitude: ' + res.result.lng
            );
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          alert(resp.message || 'Alamat tidak ditemukan di layanan peta.');
        })
        .always(function () {
          $btn.prop('disabled', false).html('&#128205; Deteksi Koordinat dari Alamat');
        });
    });

    // Regency delivery fees
    $('#regency-fees-form').on('submit', function (e) {
      e.preventDefault();
      const $msg = $('#regency-msg');
      $.post(routes.fees, {
        fee_kuningan: $('#fee-kuningan').val(),
        fee_cirebon: $('#fee-cirebon').val()
      })
        .done(function (res) {
          if (res && res.ok) showStatusMessage($msg, res.message, true);
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          showStatusMessage($msg, resp.message || 'Gagal menyimpan tarif.', false);
        });
    });

    // Bank form & bank list
    const $bankForm = $('#bank-form');
    const $bankList = $('#bank-list');
    const $bankMsg = $('#bank-msg');

    function renderBankList(accounts) {
      if (!$bankList.length || !Array.isArray(accounts)) return;
      const html = accounts
        .map(function (b) {
          const actionHtml =
            accounts.length > 1
              ? '<button type="button" class="btn btn--outline btn--sm" data-del-bank="' +
                globalWindow.MinaCikal.format.esc(b.id) +
                '">Hapus</button>'
              : '<span class="badge badge--neutral">Utama</span>';
          return (
            '<div class="bank-list-item">' +
            '<div>' +
            '<strong>' +
            globalWindow.MinaCikal.format.esc(b.bankName) +
            '</strong> · <code>' +
            globalWindow.MinaCikal.format.esc(b.bankAccountNumber) +
            '</code>' +
            '<span class="muted small" style="display:block;">a.n. ' +
            globalWindow.MinaCikal.format.esc(b.bankAccountHolder || 'Suhadi') +
            '</span>' +
            '</div>' +
            actionHtml +
            '</div>'
          );
        })
        .join('');
      $bankList.html(html);
    }

    $bankList.on('click', '[data-del-bank]', function () {
      const id = $(this).attr('data-del-bank');
      $.ajax({
        url: routes.bankDeleteBase + '/' + encodeURIComponent(id),
        type: 'DELETE'
      })
        .done(function (res) {
          if (res && res.ok) {
            renderBankList(res.bankAccounts);
            showStatusMessage($bankMsg, res.message, true);
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          showStatusMessage($bankMsg, resp.message || 'Gagal menghapus rekening.', false);
        });
    });

    $bankForm.on('submit', function (e) {
      e.preventDefault();
      $bankForm.find('[data-err]').text('');

      $.post(routes.bank, {
        bankName: String($('#bankName').val() || '').trim(),
        bankAccountNumber: String($('#bankAccountNumber').val() || '').trim(),
        bankAccountHolder: String($('#bankAccountHolder').val() || '').trim()
      })
        .done(function (res) {
          if (res && res.ok) {
            $('#bankName').val('');
            $('#bankAccountNumber').val('');
            if (res.bankAccounts) renderBankList(res.bankAccounts);
            showStatusMessage($bankMsg, res.message, true);
          }
        })
        .fail(function (xhr) {
          const resp = xhr.responseJSON || {};
          if (resp.errors) {
            Object.keys(resp.errors).forEach(function (k) {
              $bankForm.find('[data-err="' + k + '"]').text(resp.errors[k]);
            });
          }
          showStatusMessage($bankMsg, resp.message || 'Periksa kolom yang bertanda salah.', false);
        });
    });

    // Demo preset & reset dialogs
    const presetDlg = document.getElementById('preset-dlg');
    const resetDlg = document.getElementById('reset-dlg');

    $('#load-preset').on('click', function () {
      if (presetDlg) presetDlg.showModal();
    });
    $('#preset-no').on('click', function () {
      if (presetDlg) presetDlg.close();
    });
    $('#preset-yes').on('click', function () {
      $.post(routes.preset).done(function () {
        globalWindow.location.reload();
      });
    });

    $('#reset').on('click', function () {
      if (resetDlg) resetDlg.showModal();
    });
    $('#reset-no').on('click', function () {
      if (resetDlg) resetDlg.close();
    });
    $('#reset-yes').on('click', function () {
      $.post(routes.reset).done(function () {
        globalWindow.location.reload();
      });
    });

    updateMapPreview();
  });
})(window, jQuery);
