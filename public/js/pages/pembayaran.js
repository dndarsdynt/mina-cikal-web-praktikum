(function (globalWindow, $) {
  'use strict';

  $(function () {
    const payData = globalWindow.__PAYMENT_DATA__;
    if (!payData) return;

    const $pendingView = $('#pay-pending-view');
    const $successView = $('#pay-success-view');
    const $timerClock = $('#pay-timer-clock');
    const $copyBtn = $('#btn-copy-acc');
    const $simBtn = $('#btn-simulate-pay');

    let countdownInterval = null;

    function formatCountdown(remainingMs) {
      const totalSeconds = Math.max(0, Math.floor(remainingMs / 1000));
      const hours = Math.floor(totalSeconds / 3600);
      const minutes = Math.floor(totalSeconds / 60) % 60;
      const seconds = totalSeconds % 60;
      return [hours, minutes, seconds]
        .map(function (num) {
          return String(num).padStart(2, '0');
        })
        .join(' : ');
    }

    function startCountdown() {
      if (!payData.deadlineIso || payData.isPaid) return;
      const deadlineMs = Date.parse(payData.deadlineIso);
      function tick() {
        const msLeft = deadlineMs - Date.now();
        $timerClock.text(msLeft > 0 ? formatCountdown(msLeft) : '00 : 00 : 00');
      }
      tick();
      countdownInterval = setInterval(tick, 1000);
    }

    $copyBtn.on('click', function () {
      const acc = String(payData.bankAccountNumber || '1234 5678 9012').replace(/\s+/g, '');
      if (navigator.clipboard) {
        navigator.clipboard.writeText(acc);
      }
      $copyBtn.text('Tersalin!');
      setTimeout(function () {
        $copyBtn.text('Salin Rekening');
      }, 2000);
    });

    $simBtn.on('click', function () {
      $simBtn.prop('disabled', true);
      $.post(payData.simulateUrl)
        .done(function (res) {
          if (res && res.ok) {
            clearInterval(countdownInterval);
            $pendingView.prop('hidden', true);
            $successView.prop('hidden', false);
            if (res.redirect) {
              $('#btn-success-view-order').attr('href', res.redirect);
            }
          }
        })
        .fail(function (xhr) {
          $simBtn.prop('disabled', false);
          const data = xhr.responseJSON || {};
          alert(data.reason || 'Pembayaran gagal.');
        });
    });

    startCountdown();
  });
})(window, jQuery);
