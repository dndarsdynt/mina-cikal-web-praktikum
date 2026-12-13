@extends('layouts.admin')

@section('title', 'Pesanan ' . $order['orderCode'] . ' | Admin Mina Cikal')

@section('content')
  @php
    $customer = $order['customer'] ?? null;
    $ordStatus = $order['orderStatus'] ?? 'awaiting_confirmation';
    $payStatus = $order['paymentStatus'] ?? 'pending';
    $statusBadgeClass = $orderService->getStatusBadgeClass($ordStatus);
    $payBadgeClass = $orderService->getPaymentBadgeClass($payStatus);
    $isDelivery = ($order['deliveryMethod'] ?? '') === 'delivery';
    $isPaid = $payStatus === 'paid';
    $hasPendingProposal = $orderService->proposalPending($order);
    $proposal = $order['rescheduleProposal'] ?? null;
    $regencyName = !empty($order['regency']) ? $order['regency'] : ($order['deliveryAddress']['regency'] ?? 'Kabupaten Kuningan');
    $waGreeting = 'Halo ' . ($customer['name'] ?? 'Bpk/Ibu') . ", kami dari Mina Cikal ingin mengonfirmasi terkait pesanan bibit lele Anda ({$order['orderCode']}).";
  @endphp

  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title" id="page-heading">Pesanan {{ $order['orderCode'] }}</h1>
      <p class="muted admin-page-subtitle" id="page-subheading">
        Kelola status operasional dan rincian transaksi pesanan {{ $order['orderCode'] }}.
      </p>
    </div>
  </div>

  <div id="order-detail-view" class="stack">
    <div class="order-back-bar">
      <a class="btn btn--outline btn--sm" href="{{ route('admin.pesanan') }}">
        &larr; Kembali ke Daftar Pesanan
      </a>
    </div>

    <div class="cart-split-layout">
      <div class="stack">
        <section class="card card--padded stack" id="detail-main-card">
          <div class="admin-card-header-split">
            <div>
              <span class="muted small">ID Pesanan</span>
              <h2 id="detail-id" class="admin-detail-id">{{ $order['orderCode'] }}</h2>
              <span class="muted small" id="detail-created-at">Dibuat pada {{ format_date_id($order['createdAt'] ?? null, 'datetime') }}</span>
            </div>
            <div id="detail-badges" class="flex-row">
              <span class="badge {{ $statusBadgeClass }}">{{ $orderService::ORDER_LABEL[$ordStatus] ?? $ordStatus }}</span>
              <span class="badge {{ $payBadgeClass }}">{{ $orderService::PAY_LABEL[$payStatus] ?? $payStatus }}</span>
            </div>
          </div>

          <div id="detail-tags">
            @if (!empty($order['needsFollowUp']))
              <span class="badge badge--warn badge--inline">Perlu WhatsApp</span>
            @endif
            @if ($hasPendingProposal)
              <span class="badge badge--warn badge--inline">Menunggu Respon Jadwal</span>
            @endif
          </div>

          @if ($ordStatus === 'cancelled')
            <div id="detail-cancel-alert">
              <div class="notice notice--warn error-msg-pill">
                <strong>Pesanan Dibatalkan:</strong> {{ !empty($order['cancellationReason']) ? $order['cancellationReason'] : 'Tidak ada alasan yang dicantumkan.' }}
              </div>
            </div>
          @endif

          <div class="admin-block-divider">
            <h3 class="admin-block-title">Kontak &amp; Informasi Pembeli</h3>
            <p><strong id="detail-cust-name">{{ $customer['name'] ?? 'Pelanggan' }}</strong></p>
            <p class="muted small" id="detail-cust-email">{{ $customer['email'] ?? '-' }}</p>
            <div id="detail-cust-phone-box" class="flex-row phone-wa-row">
              <span>Telp: <strong id="detail-cust-phone">{{ !empty($customer['phone']) ? $customer['phone'] : '-' }}</strong></span>
              @if (!empty($customer['phone']))
                <a
                  class="btn btn--outline btn--sm"
                  id="detail-wa-btn"
                  href="{{ whatsapp_url($customer['phone'], $waGreeting) }}"
                  target="_blank"
                  rel="noopener"
                >
                  Chat WhatsApp
                </a>
              @endif
            </div>
          </div>

          <div class="admin-block-divider">
            <h3 class="admin-block-title">Penerimaan Bibit</h3>
            <p>Metode: <strong id="detail-delivery-method">{{ $isDelivery ? 'Pengantaran ke Alamat' : 'Ambil di Kolam' }}</strong></p>
            <p>Jadwal: <strong id="detail-delivery-schedule">{{ !empty($order['requestedDate']) ? $order['requestedDate'] : '-' }} pukul {{ !empty($order['requestedTime']) ? $order['requestedTime'] : '-' }}</strong></p>
            @if ($proposal)
              @php
                $propStatusText = match ($proposal['status'] ?? '') {
                    'pending' => 'menunggu jawaban pembeli',
                    'accepted' => 'disetujui pembeli',
                    default => 'ditolak pembeli',
                };
              @endphp
              <div id="detail-reschedule-box">
                <div class="notice notice--warn error-msg-pill">
                  Usulan jadwal baru: <strong>{{ $proposal['date'] ?? '' }} {{ $proposal['time'] ?? '' }}</strong>
                  ({{ $propStatusText }})
                  @if (!empty($proposal['note']))
                    <br>Catatan: {{ $proposal['note'] }}
                  @endif
                </div>
              </div>
            @endif
          </div>

          @if ($isDelivery)
            <div id="detail-address-section" class="admin-block-divider">
              <h3 class="admin-block-title">Alamat Pengantaran</h3>
              <p id="detail-address-text">{{ format_address($order['deliveryAddress'] ?? null) }}</p>
              @if (!empty($order['deliveryAddress']['landmark']))
                <p id="detail-address-landmark" class="muted small">Patokan: {{ $order['deliveryAddress']['landmark'] }}</p>
              @endif
              <p id="detail-address-regency" class="muted small">Wilayah: {{ $regencyName }} · Ongkir: {{ format_rupiah($order['shippingFee'] ?? 0) }}</p>
            </div>
          @endif

          @php
            $selectedBank = $order['selectedBank'] ?? null;
            $paymentProof = $order['paymentProof'] ?? null;
            $proofSrc = $paymentProof['url'] ?? ($paymentProof['imageDataUrl'] ?? '');
          @endphp
          @if (!empty($selectedBank['bankName']) || !empty($proofSrc) || !empty($order['paymentRejectionReason']))
            <div id="detail-payment-proof-section" class="admin-block-divider">
              <h3 class="admin-block-title">Bukti Transfer &amp; Verifikasi Pembayaran</h3>
              <p id="detail-bank-selected" class="muted small">
                @if (!empty($selectedBank['bankName']))
                  Bank tujuan: {{ $selectedBank['bankName'] }} ({{ $selectedBank['bankAccountNumber'] ?? '' }}) a.n. {{ $selectedBank['bankAccountHolder'] ?? 'Suhadi' }}
                @else
                  Bank tujuan belum dipilih.
                @endif
              </p>
              @if ($proofSrc)
                <div id="detail-proof-img-wrap" class="pay-proof-preview-wrap">
                  <a href="{{ $proofSrc }}" target="_blank" rel="noopener">
                    <img src="{{ $proofSrc }}" alt="Bukti transfer pembeli" class="pay-proof-preview" />
                  </a>
                </div>
              @endif
              @if (!empty($order['paymentRejectionReason']))
                <p class="notice notice--warn error-msg-pill">Ditolak: {{ $order['paymentRejectionReason'] }}</p>
              @elseif ($payStatus === 'paid')
                <p class="muted small">Pembayaran telah diverifikasi.</p>
              @elseif ($payStatus === 'awaiting_verification')
                <p class="muted small">Menunggu verifikasi admin.</p>
              @endif
            </div>
          @endif
        </section>

        <section class="card card--padded stack">
          <h3 class="order-section-heading">Riwayat Status Pesanan</h3>
          <div class="vertical-timeline" id="detail-timeline-list">
            @include('partials.timeline', ['stages' => $stages])
          </div>
        </section>
      </div>

      <aside class="card card--padded stack">
        <h3 class="order-section-heading">Rincian Bibit</h3>
        <div id="detail-items-list" class="stack stack--sm">
          @foreach ($order['items'] ?? [] as $item)
            <div class="sum">
              <div>
                <strong>{{ format_jenis($item['type']) }} · Bak {{ $item['bakNumber'] }}</strong>
                <span class="muted small pay-label-block">{{ format_num($item['quantity']) }} ekor</span>
              </div>
              <strong>{{ format_rupiah($item['subtotal']) }}</strong>
            </div>
          @endforeach
        </div>

        <div class="summary-rows-box">
          <div class="sum">
            <span class="muted">Subtotal Bibit</span>
            <span id="detail-subtotal">{{ format_rupiah($order['subtotal'] ?? 0) }}</span>
          </div>
          <div class="sum">
            <span class="muted">Biaya Pengantaran</span>
            <span id="detail-shipping">{{ format_rupiah($order['shippingFee'] ?? 0) }}</span>
          </div>
          <div class="sum sum--total">
            <span>Total Pesanan</span>
            <span id="detail-total" class="text-primary-strong">{{ format_rupiah($order['total'] ?? 0) }}</span>
          </div>
        </div>

        <div class="admin-block-divider">
          <h3 class="admin-block-title">Aksi Operasional</h3>
          <div id="detail-actions-container" class="stack">
            @php $hasAnyAction = false; @endphp
            @if ($ordStatus === 'awaiting_confirmation')
              @php $hasAnyAction = true; @endphp
              @if ($payStatus === 'awaiting_verification')
                <p class="notice notice--warn">Pembeli telah mengunggah bukti transfer. Periksa bukti lalu verifikasi atau tolak.</p>
                <button type="button" class="btn btn--primary btn--full" id="btn-verify-pay">Verifikasi Pembayaran (Terima)</button>
                <button type="button" class="btn btn--danger btn--full" id="btn-reject-pay">Tolak Bukti Transfer</button>
              @elseif (!$isPaid)
                <p class="notice notice--warn">Pesanan belum dibayar. Pesanan baru dapat dikonfirmasi setelah pembeli mengunggah bukti transfer dan diverifikasi.</p>
              @elseif ($hasPendingProposal)
                <p class="notice notice--warn">Menunggu jawaban pembeli terkait tawaran perubahan jadwal.</p>
              @else
                @if (!empty($order['needsFollowUp']))
                  <div class="field">
                    <label for="fu">Catatan Hasil Pembicaraan WhatsApp</label>
                    <textarea id="fu" rows="2" placeholder="Tuliskan catatan hasil koordinasi...">{{ $order['followUpNote'] ?? '' }}</textarea>
                    <span class="error" id="fu-err" role="alert"></span>
                  </div>
                  <div>
                    <button type="button" class="btn btn--secondary btn--sm" id="fu-save">Simpan Catatan</button>
                  </div>
                  <div class="form-grid">
                    <div class="field"><label for="cd">Jadwal Disepakati</label><input id="cd" type="date" value="{{ $order['requestedDate'] ?? '' }}"></div>
                    <div class="field"><label for="ct">Jam</label><input id="ct" type="time" value="{{ substr((string) ($order['requestedTime'] ?? ''), 0, 5) }}"></div>
                  </div>
                @endif
                <button type="button" class="btn btn--primary btn--full" id="confirm">Konfirmasi Pesanan</button>
                @if (empty($order['needsFollowUp']))
                  <button type="button" class="btn btn--secondary btn--full" id="propose">Tawarkan Jadwal Baru</button>
                @endif
              @endif
            @elseif ($nextStatus && $isPaid && $ordStatus !== 'cancelled')
              @php $hasAnyAction = true; @endphp
              <button type="button" class="btn btn--primary btn--full" id="advance">
                Perbarui Status: {{ $orderService::ORDER_LABEL[$nextStatus] ?? $nextStatus }}
              </button>
            @endif

            @if (in_array($ordStatus, ['awaiting_confirmation', 'confirmed', 'preparing'], true))
              @php $hasAnyAction = true; @endphp
              <button type="button" class="btn btn--danger btn--full" id="cancel">Batalkan Pesanan</button>
            @endif

            @if (!$hasAnyAction)
              <p class="muted small">Tidak ada aksi lebih lanjut untuk status pesanan ini.</p>
            @endif
          </div>
          <p id="detail-msg" class="notice notice--warn error-msg-pill" hidden></p>
        </div>
      </aside>
    </div>
  </div>

  <dialog id="d-cancel" aria-labelledby="cancel-dialog-title" closedby="closerequest">
    <div class="stack dialog-body dialog-body--sm">
      <h2 id="cancel-dialog-title" class="dialog-title">Batalkan Pesanan Ini?</h2>
      <p class="muted small">
        Stok bibit akan secara otomatis dikembalikan ke bak kolam.
      </p>
      <div class="field">
        <label for="reason">Alasan Pembatalan (Wajib)</label>
        <textarea
          id="reason"
          rows="3"
          placeholder="Contoh: Stok bibit mengalami kendala, gagal koordinasi..."
        ></textarea>
        <span class="error" id="reason-err" role="alert"></span>
      </div>
      <div class="row-actions">
        <button type="button" class="btn btn--danger" id="cancel-yes">Ya, Batalkan Pesanan</button>
        <button type="button" class="btn btn--secondary" id="cancel-no">Kembali</button>
      </div>
    </div>
  </dialog>

  <dialog id="d-prop" aria-labelledby="prop-dialog-title" closedby="closerequest">
    <div class="stack dialog-body dialog-body--sm">
      <h2 id="prop-dialog-title" class="dialog-title">Tawarkan Perubahan Jadwal</h2>
      <p class="muted small">Tentukan usulan jadwal baru dan kirim ke pelanggan.</p>
      <div class="form-grid">
        <div class="field">
          <label for="pd">Tanggal Baru</label>
          <input id="pd" type="date" value="{{ $order['requestedDate'] ?? '' }}" />
        </div>
        <div class="field">
          <label for="pt">Jam Baru</label>
          <input id="pt" type="time" value="{{ preg_match('/^\d{2}:\d{2}/', (string) ($order['requestedTime'] ?? '')) ? substr($order['requestedTime'], 0, 5) : '08:00' }}" />
        </div>
      </div>
      <div class="field">
        <label for="pn">Catatan Tambahan (Opsional)</label>
        <textarea id="pn" rows="2" placeholder="Alasan penyesuaian jadwal..."></textarea>
      </div>
      <span class="error" id="prop-err" role="alert"></span>
      <div class="row-actions">
        <button type="button" class="btn btn--primary" id="prop-yes">Kirim Tawaran Jadwal</button>
        <button type="button" class="btn btn--secondary" id="prop-no">Batal</button>
      </div>
    </div>
  </dialog>
@endsection

@push('scripts')
  <script>
    window.__ADMIN_ORDER_DETAIL__ = {
      orderCode: {{ \Illuminate\Support\Js::from($order['orderCode']) }},
      routes: {
        confirm: {{ \Illuminate\Support\Js::from(route('admin.pesanan.confirm', $order['orderCode'])) }},
        verifyPayment: {{ \Illuminate\Support\Js::from(route('admin.pesanan.verify_payment', $order['orderCode'])) }},
        rejectPayment: {{ \Illuminate\Support\Js::from(route('admin.pesanan.reject_payment', $order['orderCode'])) }},
        advance: {{ \Illuminate\Support\Js::from(route('admin.pesanan.advance', $order['orderCode'])) }},
        propose: {{ \Illuminate\Support\Js::from(route('admin.pesanan.propose', $order['orderCode'])) }},
        followup: {{ \Illuminate\Support\Js::from(route('admin.pesanan.followup', $order['orderCode'])) }},
        cancel: {{ \Illuminate\Support\Js::from(route('admin.pesanan.cancel', $order['orderCode'])) }}
      }
    };
  </script>
  <script src="{{ asset('js/pages/admin-pesanan.js') }}"></script>
@endpush
