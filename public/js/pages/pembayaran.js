(function (globalWindow, $) {
  'use strict';

  $(function () {
    const payData = globalWindow.__PAYMENT_DATA__;
    if (!payData) return;

    const $pendingView = $('#pay-pending-view');
    const $successView = $('#pay-success-view');
    const $timerClock = $('#pay-timer-clock');
    const $copyBtn = $('#btn-copy-acc');
    const $submitBtn = $('#btn-submit-proof');
    const $proofInput = $('#pay-proof-file');
    const $proofName = $('#pay-proof-filename');
    const $proofWrap = $('#pay-proof-preview-wrap');
    const $proofPreview = $('#pay-proof-preview');
    const $proofErr = $('#pay-proof-err');
    const $rejectAlert = $('#pay-reject-alert');
    const $statusBadge = $('#pay-status-badge');

    const bankAccounts = payData.bankAccounts || [];
    let selectedBank = payData.selectedBank || bankAccounts[0] || {
      id: 'bank-1',
      bankName: 'BCA',
      bankAccountNumber: payData.bankAccountNumber || '1234 5678 9012',
      bankAccountHolder: 'Suhadi'
    };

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

    $('#pay-bank-options').on('change', 'input[name="selectedBank"]', function () {
      const idx = Number($(this).val());
      const picked = bankAccounts[idx];
      if (!picked) return;
      selectedBank = picked;
      $('#pay-bank-name').text(picked.bankName);
      $('#pay-bank-acc').text(picked.bankAccountNumber);
      $('#pay-bank-holder').text('a.n. ' + (picked.bankAccountHolder || 'Suhadi'));
      $('.pay-bank-option').removeClass('is-selected');
      $(this).closest('.pay-bank-option').addClass('is-selected');
    });

    $copyBtn.on('click', function () {
      const acc = String(selectedBank.bankAccountNumber || '1234 5678 9012').replace(/\s+/g, '');
      if (navigator.clipboard) {
        navigator.clipboard.writeText(acc);
      }
      $copyBtn.text('Tersalin!');
      setTimeout(function () {
        $copyBtn.text('Salin Rekening');
      }, 2000);
    });

    $proofInput.on('change', function () {
      const file = this.files && this.files[0];
      if (!file) return;
      $proofErr.prop('hidden', true);
      $proofName.text(file.name);
      const reader = new FileReader();
      reader.onload = function (ev) {
        $proofPreview.attr('src', ev.target.result);
        $proofWrap.prop('hidden', false);
      };
      reader.readAsDataURL(file);
    });

    $submitBtn.on('click', function () {
      const file = $proofInput[0] && $proofInput[0].files && $proofInput[0].files[0];
      if (!file) {
        const msg = 'Pilih foto bukti transfer terlebih dahulu.';
        $proofErr.text(msg).prop('hidden', false);
        alert(msg);
        return;
      }

      $proofErr.prop('hidden', true);
      $submitBtn.prop('disabled', true).text('Mengunggah...');

      const formData = new FormData();
      formData.append('proof', file);
      formData.append('bankId', selectedBank.id || '');
      formData.append('bankName', selectedBank.bankName || 'BCA');
      formData.append('bankAccountNumber', selectedBank.bankAccountNumber || '');
      formData.append('bankAccountHolder', selectedBank.bankAccountHolder || 'Suhadi');

      $.ajax({
        url: payData.uploadProofUrl,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false
      })
        .done(function (res) {
          $submitBtn.prop('disabled', false).text('Perbarui Bukti Transfer');
          if (res && res.ok) {
            $statusBadge
              .attr('class', 'badge badge--warn')
              .text('Menunggu Verifikasi Admin');
            $rejectAlert
              .text('Bukti transfer Anda sudah terkirim dan sedang menunggu verifikasi dari admin.')
              .prop('hidden', false);
            if (res.proofUrl) {
              $proofPreview.attr('src', res.proofUrl);
              $proofWrap.prop('hidden', false);
            }
          }
        })
        .fail(function (xhr) {
          $submitBtn.prop('disabled', false).text('Kirim Bukti Transfer');
          const data = xhr.responseJSON || {};
          const msg = data.reason || 'Gagal mengunggah bukti transfer.';
          $proofErr.text(msg).prop('hidden', false);
          alert(msg);
        });
    });

    startCountdown();
  });
})(window, jQuery);
