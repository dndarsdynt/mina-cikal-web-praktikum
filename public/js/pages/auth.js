(function (globalWindow, $) {
  'use strict';

  $(function () {
    const $form = $('#login, #register');
    if (!$form.length) return;

    function showErrors(errors) {
      $form.find('[data-err]').each(function () {
        const key = $(this).attr('data-err');
        $(this).text((errors && errors[key]) || '');
      });
    }

    $form.on('submit', function (e) {
      e.preventDefault();
      showErrors({});

      const $submitBtn = $form.find('button[type="submit"]').prop('disabled', true);

      $.post($form.attr('action'), $form.serialize())
        .done(function (res) {
          if (res && res.ok && res.redirect) {
            globalWindow.location.href = res.redirect;
          }
        })
        .fail(function (xhr) {
          $submitBtn.prop('disabled', false);
          const data = xhr.responseJSON || {};
          showErrors(data.errors || { form: 'Gagal memproses permintaan. Periksa isian form.' });
        });
    });
  });
})(window, jQuery);
