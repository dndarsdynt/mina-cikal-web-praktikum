@extends('layouts.app')

@section('title', 'Pembayaran | Mina Cikal')

@section('content')
  @php
    $payStatus = $order['paymentStatus'] ?? 'pending';
    $isPaid = $payStatus === 'paid';
    $isAwaitingVerify = $payStatus === 'awaiting_verification';
    $isRejected = $payStatus === 'rejected';
    $isCancelled = ($order['orderStatus'] ?? '') === 'cancelled';
    $bankAccounts = !empty($settings['bankAccounts'])
      ? $settings['bankAccounts']
      : [[
          'id' => 'bank-1',
          'bankName' => !empty($settings['bankName']) ? $settings['bankName'] : 'BCA',
          'bankAccountNumber' => !empty($settings['bankAccountNumber']) ? $settings['bankAccountNumber'] : '1234 5678 9012',
          'bankAccountHolder' => !empty($settings['bankAccountHolder']) ? $settings['bankAccountHolder'] : 'Suhadi',
        ]];
    $selectedBank = !empty($order['selectedBank']['bankName']) ? $order['selectedBank'] : $bankAccounts[0];
    $bankName = $selectedBank['bankName'];
    $bankAcc = $selectedBank['bankAccountNumber'];
    $bankHolder = $selectedBank['bankAccountHolder'] ?? 'Suhadi';
    $existingProofUrl = $order['paymentProof']['url'] ?? '';
  @endphp

  <main class="page-shell">
    <div class="container stack">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="{{ route('keranjang') }}">Keranjang</a>
        <span class="breadcrumb-sep">/</span>
        <a href="{{ route('checkout') }}">Checkout</a>
        <span class="breadcrumb-sep">/</span>
        <span class="breadcrumb-current">Pembayaran</span>
      </nav>

      <div id="pay-pending-view" class="payment-container-wrap stack" @if($isPaid) hidden @endif>
        <div class="page-header-plain">
          <h1 class="page-title">Selesaikan Pembayaran Anda</h1>
          <p class="muted page-subtitle">
            Transfer sesuai nominal total pesanan bibit sebelum batas waktu berakhir.
          </p>
        </div>

        <div class="cart-split-layout">
          <div class="stack">
            <section class="card card--padded stack">
              <div class="flex-between-start">
                <div>
                  <span class="muted small">Nomor Pesanan</span>
                  <h2 id="pay-order-id" class="pay-order-id">{{ $order['orderCode'] }}</h2>
                </div>
                <span class="badge {{ $isCancelled || $isRejected ? 'badge--out' : ($isAwaitingVerify ? 'badge--warn' : 'badge--pill-brand') }}" id="pay-status-badge">
                  {{ $isCancelled ? 'Kedaluwarsa / Dibatalkan' : ($isAwaitingVerify ? 'Menunggu Verifikasi Admin' : ($isRejected ? 'Bukti Transfer Ditolak' : 'Menunggu Pembayaran')) }}
                </span>
              </div>

              <div class="pay-summary-box">
                <div>
                  <span class="muted small pay-label-block">Total yang Harus Ditransfer:</span>
                  <strong id="pay-total-amount" class="pay-amount-val">{{ format_rupiah($order['total']) }}</strong>
                </div>
                <div class="pay-timer-col">
                  <span class="muted small pay-label-block">Sisa Batas Waktu (24 Jam):</span>
                  <strong id="pay-timer-clock" class="pay-timer-val">23 : 59 : 59</strong>
                </div>
              </div>
            </section>

            <section class="card card--padded stack">
              <h3 class="pay-section-title">1. Pilih Bank Tujuan Transfer</h3>
              <div id="pay-bank-options" class="pay-bank-options">
                @foreach ($bankAccounts as $idx => $b)
                  @php
                    $isChecked = ($selectedBank['bankName'] ?? '') === $b['bankName'] && ($selectedBank['bankAccountNumber'] ?? '') === $b['bankAccountNumber'];
                  @endphp
                  <label class="pay-bank-option {{ $isChecked ? 'is-selected' : '' }}">
                    <input type="radio" name="selectedBank" value="{{ $idx }}" @checked($isChecked) />
                    <div>
                      <strong>{{ $b['bankName'] }}</strong>
                      <span class="muted small" style="display:block;">{{ $b['bankAccountNumber'] }} · a.n. {{ $b['bankAccountHolder'] ?? 'Suhadi' }}</span>
                    </div>
                  </label>
                @endforeach
              </div>

              <div class="pay-bank-box">
                <div class="pay-bank-head">
                  <strong id="pay-bank-name" class="pay-bank-name">{{ $bankName }}</strong>
                  <span class="badge badge--neutral">Transfer Manual</span>
                </div>
                <div class="flex-between">
                  <div>
                    <span class="muted small pay-label-block">Nomor Rekening:</span>
                    <strong id="pay-bank-acc" class="pay-bank-acc">{{ $bankAcc }}</strong>
                    <span class="muted small pay-label-block" id="pay-bank-holder">
                      a.n. {{ $bankHolder }}
                    </span>
                  </div>
                  <button type="button" class="btn btn--outline btn--sm" id="btn-copy-acc">
                    Salin Rekening
                  </button>
                </div>
              </div>

              <div id="pay-reject-alert" class="notice notice--warn" role="alert" @if(!$isAwaitingVerify && !$isRejected) hidden @endif>
                @if ($isRejected && !empty($order['paymentRejectionReason']))
                  Bukti transfer ditolak: {{ $order['paymentRejectionReason'] }}. Silakan unggah ulang bukti transfer yang valid.
                @elseif ($isAwaitingVerify)
                  Bukti transfer Anda sudah terkirim dan sedang menunggu verifikasi dari admin.
                @endif
              </div>

              <div class="pay-sim-divider stack">
                <h3 class="pay-section-title">2. Unggah Bukti Transfer</h3>
                <p class="muted small pay-sim-desc">
                  Unggah foto atau tangkapan layar bukti transfer agar admin dapat memverifikasi pembayaran Anda.
                </p>
                <div class="field">
                  <label for="pay-proof-file">Foto Bukti Transfer (JPG/PNG)</label>
                  <input id="pay-proof-file" type="file" accept="image/*" />
                  <span class="muted small" id="pay-proof-filename">
                    {{ !empty($order['paymentProof']['fileName']) ? 'Terunggah: ' . $order['paymentProof']['fileName'] : 'Belum ada file dipilih.' }}
                  </span>
                </div>
                <div id="pay-proof-preview-wrap" class="pay-proof-preview-wrap" @if(!$existingProofUrl) hidden @endif>
                  <img id="pay-proof-preview" src="{{ $existingProofUrl }}" alt="Pratinjau bukti transfer" class="pay-proof-preview" />
                </div>
                <span id="pay-proof-err" class="notice notice--warn" role="alert" hidden></span>
                <button
                  type="button"
                  class="btn btn--primary-full"
                  id="btn-submit-proof"
                  @disabled($isCancelled)
                >
                  {{ $isAwaitingVerify ? 'Perbarui Bukti Transfer' : 'Kirim Bukti Transfer' }}
                </button>
              </div>
            </section>
          </div>

          <aside class="stack">
            <section class="card card--padded stack">
              <h3 class="pay-section-title">Petunjuk Pembayaran</h3>
              <ol class="pay-guide-list">
                <li>Pilih bank tujuan transfer yang tersedia.</li>
                <li>Salin nomor rekening dan transfer sesuai nominal total pesanan.</li>
                <li>Unggah foto bukti transfer dan klik Kirim Bukti Transfer.</li>
                <li>
                  Admin akan memverifikasi bukti transfer Anda sebelum menyiapkan pesanan bibit.
                </li>
              </ol>
            </section>

            <section class="card pay-help-card">
              <span class="muted small pay-help-label">Butuh bantuan atau konfirmasi admin?</span>
              <a href="{{ route('home') }}#kontak" class="btn btn--outline btn--sm btn--full">
                Hubungi WhatsApp Pengelola
              </a>
            </section>
          </aside>
        </div>
      </div>

      <div id="pay-success-view" class="card pay-success-card" @if(!$isPaid) hidden @endif>
        <div class="pay-success-icon">
          {!! svg_icon('check') !!}
        </div>
        <span class="badge badge--ok pay-success-badge">
          Pembayaran Berhasil Diverifikasi
        </span>
        <h2 class="pay-success-title">Terima Kasih, Pembayaran Diterima!</h2>
        <p class="muted pay-success-desc">
          Pesanan bibit lele Anda sedang menunggu konfirmasi jadwal dan persiapan kolam oleh
          pengelola Mina Cikal.
        </p>

        <div class="row-actions row-actions--center">
          <a class="btn btn--primary" id="btn-success-view-order" href="{{ route('pesanan.show', $order['orderCode']) }}">
            <span>Pantau Progres Pesanan</span>
          </a>
          <a class="btn btn--outline" href="{{ route('katalog') }}">
            <span>Kembali ke Katalog</span>
          </a>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script>
    window.__PAYMENT_DATA__ = {
      orderCode: {{ \Illuminate\Support\Js::from($order['orderCode']) }},
      isPaid: {{ \Illuminate\Support\Js::from($isPaid) }},
      deadlineIso: {{ \Illuminate\Support\Js::from($order['paymentDeadline'] ?? null) }},
      bankAccounts: {{ \Illuminate\Support\Js::from($bankAccounts) }},
      selectedBank: {{ \Illuminate\Support\Js::from($selectedBank) }},
      bankAccountNumber: {{ \Illuminate\Support\Js::from($bankAcc) }},
      uploadProofUrl: {{ \Illuminate\Support\Js::from(route('pembayaran.upload', $order['orderCode'])) }},
      simulateUrl: {{ \Illuminate\Support\Js::from(route('pembayaran.simulate', $order['orderCode'])) }}
    };
  </script>
  <script src="{{ asset('js/pages/pembayaran.js') }}"></script>
@endpush
