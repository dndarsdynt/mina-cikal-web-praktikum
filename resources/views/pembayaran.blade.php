@extends('layouts.app')

@section('title', 'Pembayaran Demo | Mina Cikal')

@section('content')
  @php
    $isPaid = ($order['paymentStatus'] ?? '') === 'paid';
    $isCancelled = ($order['orderStatus'] ?? '') === 'cancelled';
    $bankName = !empty($settings['bankName']) ? $settings['bankName'] : 'Bank Central Asia (BCA)';
    $bankAcc = !empty($settings['bankAccountNumber']) ? $settings['bankAccountNumber'] : '1234 5678 9012';
    $bankHolder = !empty($settings['bankAccountHolder']) ? $settings['bankAccountHolder'] : 'Mina Cikal';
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
                <span class="badge {{ $isCancelled ? 'badge--out' : 'badge--pill-brand' }}" id="pay-status-badge">
                  {{ $isCancelled ? 'Kedaluwarsa / Dibatalkan' : 'Menunggu Pembayaran' }}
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
              <h3 class="pay-section-title">Rekening Bank Tujuan (Transfer Manual)</h3>
              <div class="pay-bank-box">
                <div class="pay-bank-head">
                  <strong id="pay-bank-name" class="pay-bank-name">{{ $bankName }}</strong>
                  <span class="badge badge--neutral">Dicek Otomatis (Demo)</span>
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

              <div class="pay-sim-divider">
                <strong class="pay-sim-title">Simulasi Pembayaran Langsung (Demo Mode):</strong>
                <p class="muted small pay-sim-desc">
                  Klik tombol simulasi di bawah untuk menguji verifikasi instan sistem e-commerce
                  tanpa transfer sungguhan.
                </p>
                <button
                  type="button"
                  class="btn btn--primary-full"
                  id="btn-simulate-pay"
                >
                  &#10003; Simulasi: Saya Sudah Transfer (Verifikasi Berhasil)
                </button>
              </div>
            </section>
          </div>

          <aside class="stack">
            <section class="card card--padded stack">
              <h3 class="pay-section-title">Petunjuk Pembayaran</h3>
              <ol class="pay-guide-list">
                <li>Salin nomor rekening dan nominal transfer yang tertera.</li>
                <li>Buka aplikasi m-Banking atau ATM bank pilihan Anda.</li>
                <li>Lakukan transfer ke rekening resmi Mina Cikal.</li>
                <li>
                  Setelah transfer berhasil, simpan bukti transaksi dan tekan tombol simulasi
                  untuk memajukan pesanan.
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
      bankAccountNumber: {{ \Illuminate\Support\Js::from($bankAcc) }},
      simulateUrl: {{ \Illuminate\Support\Js::from(route('pembayaran.simulate', $order['orderCode'])) }}
    };
  </script>
  <script src="{{ asset('js/pages/pembayaran.js') }}"></script>
@endpush
