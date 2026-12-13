(function (globalWindow, $) {
  'use strict';

  $(function () {
    const data = globalWindow.__CHECKOUT_DATA__;
    if (!data) return;

    const format = globalWindow.MinaCikal.format;
    const subtotal = Number(data.subtotal || 0);
    const regencyFees = data.regencyFees || {};
    const addresses = data.addresses || [];

    function getSelectedMethod() {
      return $('input[name="method"]:checked').val() || 'delivery';
    }

    function getRegencyFee(regencyName) {
      return regencyFees[regencyName] !== undefined ? Number(regencyFees[regencyName]) : 50000;
    }

    function updateSummary() {
      const method = getSelectedMethod();
      const regencyName = $('#regency').val() || 'Kabupaten Kuningan';
      const deliveryFee = method === 'delivery' ? getRegencyFee(regencyName) : 0;

      $('#regency-fee-text').html(
        'Ongkir wilayah ' + format.esc(regencyName) + ': <strong>' + format.rupiah(deliveryFee) + '</strong>'
      );
      $('#sub').text(format.rupiah(subtotal));
      $('#fee').text(method === 'delivery' ? format.rupiah(deliveryFee) : 'Gratis (Rp0)');
      $('#total').text(format.rupiah(subtotal + deliveryFee));
    }

    function updateMethodUI() {
      const isDelivery = getSelectedMethod() === 'delivery';
      $('#addr').prop('hidden', !isDelivery);
      $('[data-err="method"]').text('');
      updateSummary();
    }

    function fillAddressInputs(addr) {
      $('#street').val(addr ? addr.street || '' : '');
      $('#village').val(addr ? addr.village || '' : '');
      $('#district').val(addr ? addr.district || '' : '');
      if (addr && addr.regency) {
        $('#regency').val(addr.regency);
      }
      if (addr && addr.phone) {
        $('#phone').val(addr.phone);
      }
    }

    $('input[name="method"]').on('change', updateMethodUI);

    $('.method-card').on('click', function () {
      const $radio = $(this).find('input[type="radio"]');
      if ($radio.length && !$radio.prop('disabled') && !$radio.prop('checked')) {
        $radio.prop('checked', true).trigger('change');
      }
    });

    $('#regency').on('change', updateSummary);

    $('#saved-address-select').on('change', function () {
      const val = $(this).val();
      if (val === 'new') {
        fillAddressInputs(null);
      } else if (val) {
        const matched = addresses.find(function (a) {
          return String(a.id) === String(val);
        });
        if (matched) fillAddressInputs(matched);
      }
      updateSummary();
    });

    function clearErrors() {
      $('[data-err]').text('');
    }

    $('#submit').on('click', function () {
      clearErrors();

      const method = getSelectedMethod();
      const phone = String($('#phone').val() || '').replace(/[\s-]/g, '');
      const name = String($('#name').val() || '').trim();
      const street = String($('#street').val() || '').trim();
      const village = String($('#village').val() || '').trim();
      const district = String($('#district').val() || '').trim();
      const regency = String($('#regency').val() || '').trim();
      const dateVal = String($('#date').val() || '');
      const minDate = String($('#date').attr('min') || '');
      const timeVal = String($('#time').val() || '');

      const errors = {};
      if (!/^\+?\d{9,15}$/.test(phone)) {
        errors.phone = 'Isi nomor telepon dengan angka, 9 sampai 15 digit.';
      }
      if (!method) {
        errors.method = 'Pilih cara menerima bibit.';
      }
      if (method === 'delivery') {
        if (!street) errors.street = 'Alamat belum dilengkapi. Isi nama jalan / patokan penerima.';
        if (!village) errors.village = 'Isi desa/kelurahan penerima.';
        if (!district) errors.district = 'Isi kecamatan penerima.';
        if (!regency) errors.regency = 'Pilih kabupaten/kota.';
      }
      if (!dateVal || (minDate && dateVal < minDate)) {
        errors.date = 'Pilih tanggal mulai besok.';
      }
      if (!timeVal) {
        errors.time = 'Pilih jam.';
      }

      if (Object.keys(errors).length > 0) {
        Object.keys(errors).forEach(function (key) {
          $('[data-err="' + key + '"]').text(errors[key]);
        });
        if (errors.street || errors.village || errors.district) {
          alert(
            'Alamat pengiriman belum dilengkapi. Anda belum bisa checkout (CO) sebelum melengkapi alamat pengantaran.'
          );
          $('#street').trigger('focus');
        }
        return;
      }

      const $btn = $(this).prop('disabled', true);

      $.post('/checkout', {
        method: method,
        name: name,
        phone: phone,
        street: street,
        village: village,
        district: district,
        regency: regency,
        date: dateVal,
        time: timeVal
      })
        .done(function (res) {
          if (res && res.ok && res.redirect) {
            globalWindow.location.href = res.redirect;
          }
        })
        .fail(function (xhr) {
          $btn.prop('disabled', false);
          const resp = xhr.responseJSON || {};
          if (resp.errors) {
            Object.keys(resp.errors).forEach(function (key) {
              $('[data-err="' + key + '"]').text(resp.errors[key]);
            });
          } else {
            alert(resp.error || 'Gagal menyimpan pesanan.');
          }
        });
    });

    updateMethodUI();
  });
})(window, jQuery);
