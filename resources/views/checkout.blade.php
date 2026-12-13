@extends('layouts.app')

@section('title', 'Checkout | Mina Cikal')

@section('content')
  <main class="page-shell">
    <div class="container stack">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="{{ route('keranjang') }}">Keranjang</a>
        <span class="breadcrumb-sep">/</span>
        <span class="breadcrumb-current">Checkout</span>
      </nav>

      <div id="flow">
        <ol class="flow" aria-label="Tahapan pembelian">
          <li class="done">
            <span>{!! svg_icon('check') !!}</span>
            <strong>Keranjang</strong>
          </li>
          <li class="active" aria-current="step">
            <span>2</span>
            <strong>Penerimaan</strong>
          </li>
          <li>
            <span>3</span>
            <strong>Konfirmasi</strong>
          </li>
        </ol>
      </div>

      <div class="page-header-plain">
        <h1 class="page-title">Atur penerimaan pesanan.</h1>
        <p class="muted page-subtitle">
          Pilih cara menerima bibit dan tentukan jadwal yang diinginkan.
        </p>
      </div>

      @if ($blockedReason === 'admin')
        <div id="empty" class="empty-state-card">
          <h2>Akun admin tidak dapat memesan</h2>
          <p class="muted">Masuk dengan akun pembeli untuk mencoba checkout.</p>
        </div>
      @elseif ($blockedReason === 'invalid')
        <div id="empty" class="empty-state-card">
          <h2>Keranjang perlu diperiksa</h2>
          <p class="muted">Keranjang kosong atau ada jumlah yang belum sesuai stok dan minimum.</p>
          <a class="btn btn--primary" href="{{ route('keranjang') }}">Ke keranjang</a>
        </div>
      @else
        @php
          $defaultAddr = null;
          foreach ($addresses as $addr) {
              if (!empty($addr['isDefault'])) {
                  $defaultAddr = $addr;
                  break;
              }
          }
          if (!$defaultAddr && !empty($addresses)) {
              $defaultAddr = $addresses[0];
          }
          $initRegency = $defaultAddr['regency'] ?? $supportedRegencies[0] ?? 'Kabupaten Kuningan';
          $initFee = $regencyFees[$initRegency] ?? 50000;
        @endphp

        <div id="co" class="checkout-split-layout">
          <div class="checkout-forms-col">
            <section class="checkout-section-card">
              <span class="section-kicker">01 · Cara menerima</span>
              <h2 class="checkout-section-title">Antar atau ambil di lokasi?</h2>

              <div class="method-selector-grid">
                <label class="method-card" id="opt-delivery">
                  <input type="radio" name="method" value="delivery" checked />
                  <div class="method-card-content">
                    <div class="method-card-top">
                      <span class="method-icon">{!! svg_icon('truck') !!}</span>
                      <span class="method-radio-indicator"></span>
                    </div>
                    <strong class="method-name">Diantar</strong>
                    <p class="muted small method-desc" id="why-delivery">
                      Ongkir dihitung dari simulasi jarak.
                    </p>
                  </div>
                </label>

                <label class="method-card" id="opt-pickup">
                  <input type="radio" name="method" value="pickup" />
                  <div class="method-card-content">
                    <div class="method-card-top">
                      <span class="method-icon">{!! svg_icon('store') !!}</span>
                      <span class="method-radio-indicator"></span>
                    </div>
                    <strong class="method-name">Ambil di lokasi</strong>
                    <p class="muted small method-desc">
                      Titik pengambilan dikirim setelah konfirmasi.
                    </p>
                  </div>
                </label>
              </div>
              <span class="error" data-err="method" role="alert"></span>

              <div class="form-grid-2">
                <div class="field">
                  <label for="name">Nama penerima</label>
                  <input
                    id="name"
                    name="name"
                    type="text"
                    placeholder="Budi Santoso"
                    autocomplete="name"
                    value="{{ !empty($user['name']) ? $user['name'] : 'Budi Santoso' }}"
                  />
                  <span class="error" data-err="name" role="alert"></span>
                </div>
                <div class="field">
                  <label for="phone">Nomor telepon</label>
                  <input
                    id="phone"
                    name="phone"
                    type="tel"
                    placeholder="08xx xxxx 1122"
                    autocomplete="tel"
                    value="{{ $defaultAddr['phone'] ?? (!empty($user['phone']) ? $user['phone'] : '081234567890') }}"
                  />
                  <span class="error" data-err="phone" role="alert"></span>
                </div>
              </div>

              <div id="addr" class="delivery-address-block">
                <div
                  id="address-empty-warning"
                  class="notice notice--warn notice--accent-warn stack"
                  @if(!empty($addresses)) hidden @endif
                >
                  <strong class="notice-title">Alamat Pengiriman Belum Dilengkapi</strong>
                  <p class="notice-desc">
                    Akun Anda belum memiliki alamat pengiriman tersimpan. Lengkapi formulir alamat
                    pengantaran di bawah ini agar pesanan dapat diproses ke lokasi Anda.
                  </p>
                  <a href="{{ route('akun') }}#alamat" class="btn btn--outline btn--sm">
                    Kelola Buku Alamat di Profil &rarr;
                  </a>
                </div>

                <div class="field" id="saved-address-wrap" @if(empty($addresses)) hidden @endif>
                  <label for="saved-address-select">Pilih dari Alamat Tersimpan</label>
                  <select id="saved-address-select" class="address-select">
                    <option value="">-- Pilih dari Alamat Tersimpan --</option>
                    @foreach ($addresses as $addr)
                      <option value="{{ $addr['id'] }}" @selected($defaultAddr && $addr['id'] === $defaultAddr['id'])>
                        {{ !empty($addr['label']) ? $addr['label'] : 'Alamat' }} - {{ $addr['street'] ?? '' }}, Desa {{ $addr['village'] ?? '' }}
                      </option>
                    @endforeach
                    <option value="new">+ Tulis Alamat Baru</option>
                  </select>
                </div>

                <div class="field">
                  <label for="street">Alamat lengkap</label>
                  <input
                    id="street"
                    name="street"
                    type="text"
                    placeholder="Contoh alamat penerima, Kabupaten Kuningan"
                    autocomplete="street-address"
                    value="{{ $defaultAddr['street'] ?? '' }}"
                  />
                  <span class="error" data-err="street" role="alert"></span>
                </div>

                <div class="form-grid-3">
                  <div class="field">
                    <label for="village">Desa/Kelurahan</label>
                    <input id="village" name="village" type="text" placeholder="Cigugur" value="{{ $defaultAddr['village'] ?? '' }}" />
                    <span class="error" data-err="village" role="alert"></span>
                  </div>
                  <div class="field">
                    <label for="district">Kecamatan</label>
                    <input id="district" name="district" type="text" placeholder="Cigugur" value="{{ $defaultAddr['district'] ?? '' }}" />
                    <span class="error" data-err="district" role="alert"></span>
                  </div>
                  <div class="field">
                    <label for="regency">Kabupaten / Kota</label>
                    <div class="select-wrap">
                      <select id="regency" name="regency" class="custom-select">
                        @foreach ($supportedRegencies as $reg)
                          <option value="{{ $reg }}" @selected($initRegency === $reg)>{{ $reg }}</option>
                        @endforeach
                      </select>
                      <span class="select-chevron">{!! svg_icon('chevron') !!}</span>
                    </div>
                    <span class="error" data-err="regency" role="alert"></span>
                  </div>
                </div>

                <div class="delivery-regency-info" id="regency-fee-info">
                  {!! svg_icon('truck') !!}
                  <span id="regency-fee-text">
                    Ongkir wilayah {{ $initRegency }}: <strong>{{ format_rupiah($initFee) }}</strong>
                  </span>
                </div>
              </div>
            </section>

            <section class="checkout-section-card">
              <span class="section-kicker">02 · Jadwal</span>
              <h2 class="checkout-section-title">Kapan bibit diterima?</h2>
              <div class="schedule-notice-bar">
                <span class="schedule-notice-icon">{!! svg_icon('clock') !!}</span>
                <span>Jadwal pilihan menunggu konfirmasi dari pengelola Mina Cikal.</span>
              </div>

              <div class="form-grid-2">
                <div class="field">
                  <label for="date">Tanggal pilihan</label>
                  <input id="date" name="date" type="date" min="{{ $tomorrowDate }}" value="{{ $tomorrowDate }}" />
                  <span class="error" data-err="date" role="alert"></span>
                </div>
                <div class="field">
                  <label for="time">Waktu pilihan</label>
                  <select id="time" name="time" class="custom-select">
                    <option value="">Pilih jam penerimaan</option>
                    @foreach ($timeOptions as $idx => $slot)
                      <option value="{{ $slot }}" @selected($idx === 0)>{{ $slot }}</option>
                    @endforeach
                  </select>
                  <span class="error" data-err="time" role="alert"></span>
                </div>
              </div>
            </section>
          </div>

          <aside class="checkout-summary-col">
            <div class="checkout-summary-card">
              <span class="summary-kicker">Ringkasan pesanan</span>
              <div id="lines" class="checkout-items-list">
                @foreach ($cartItems as $entry)
                  @php
                    $prod = $entry['product'];
                    $qty = (int) $entry['quantity'];
                  @endphp
                  <div class="checkout-item-line">
                    <div>
                      <strong>{{ format_jenis($prod['type'] ?? 'mutiara') }} · Bak {{ $prod['bakNumber'] }}</strong>
                      <div class="muted small">{{ format_num($qty) }} ekor × {{ format_rupiah($prod['pricePerFish']) }}</div>
                    </div>
                    <strong>{{ format_rupiah($prod['pricePerFish'] * $qty) }}</strong>
                  </div>
                @endforeach
              </div>

              <p class="muted small simulation-hint">
                Tombol hanya membuka halaman desain pembayaran demo.
              </p>

              <div class="summary-divider"></div>

              <div class="summary-rows">
                <div class="summary-row">
                  <span>Subtotal</span>
                  <span id="sub" class="font-medium">{{ format_rupiah($subtotal) }}</span>
                </div>
                <div class="summary-row">
                  <span>Ongkir</span>
                  <span id="fee" class="font-medium">{{ format_rupiah($initFee) }}</span>
                </div>
                <div class="summary-divider"></div>
                <div class="summary-row summary-row--total">
                  <span>Total</span>
                  <strong id="total" class="summary-total-val">{{ format_rupiah($subtotal + $initFee) }}</strong>
                </div>
              </div>

              <button class="btn btn--primary-full" id="submit" type="button">
                <span>Buat Pesanan</span>
                <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
              </button>
            </div>
          </aside>
        </div>
      @endif
    </div>
  </main>
@endsection

@if (!$blockedReason)
  @php
    $checkoutAddressesPayload = array_map(fn (array $a) => [
      'id' => (string) ($a['id'] ?? ''),
      'street' => $a['street'] ?? '',
      'village' => $a['village'] ?? '',
      'district' => $a['district'] ?? '',
      'regency' => $a['regency'] ?? '',
      'phone' => $a['phone'] ?? '',
    ], $addresses);
  @endphp
  @push('scripts')
    <script>
      window.__CHECKOUT_DATA__ = {
        subtotal: {{ \Illuminate\Support\Js::from($subtotal) }},
        regencyFees: {{ \Illuminate\Support\Js::from($regencyFees) }},
        addresses: {{ \Illuminate\Support\Js::from($checkoutAddressesPayload) }}
      };
    </script>
    <script src="{{ asset('js/pages/checkout.js') }}"></script>
  @endpush
@endif
