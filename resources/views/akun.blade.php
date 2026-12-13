@extends('layouts.app')

@section('title', 'Akun Pelanggan | Mina Cikal')

@section('content')
  @php
    $firstName = !empty($user['name']) ? explode(' ', trim($user['name']))[0] : 'Pelanggan';
    $hasDefaultAddress = $defaultAddress && !empty($defaultAddress['street']);
    $primaryAddrText = $hasDefaultAddress ? format_address([
        'street' => $defaultAddress['street'] ?? '',
        'village' => $defaultAddress['village'] ?? '',
        'district' => $defaultAddress['district'] ?? '',
        'regency' => $defaultAddress['regency'] ?? '',
    ]) : null;
  @endphp

  <main class="page-shell">
    <div class="container stack">
      <div class="page-header-plain">
        <h1 class="page-title" id="page-user-greeting">Halo, {{ $firstName }}.</h1>
        <p class="muted page-subtitle">
          Kelola profil, riwayat pesanan, buku alamat pengiriman, dan keamanan akun Anda.
        </p>
      </div>

      <div class="account-split-layout">
        <aside class="account-sidebar-col">
          <div class="account-user-card">
            <div class="account-user-header">
              <span class="account-avatar-box">
                {!! svg_icon('user') !!}
              </span>
              <div>
                <strong class="account-user-name" id="sidebar-user-name">{{ !empty($user['name']) ? $user['name'] : 'Pelanggan' }}</strong>
                <p class="muted small account-user-email" id="sidebar-user-email">
                  {{ !empty($user['email']) ? $user['email'] : '-' }}
                </p>
              </div>
            </div>

            <nav class="account-nav-list" aria-label="Menu akun">
              <button type="button" class="account-nav-item active" data-tab-target="profil">
                {!! svg_icon('user') !!}
                <span>Profil</span>
              </button>
              <button type="button" class="account-nav-item" data-tab-target="alamat">
                {!! svg_icon('pin') !!}
                <span>Buku Alamat</span>
              </button>
              <button type="button" class="account-nav-item" data-tab-target="password">
                {!! svg_icon('lock') !!}
                <span>Ganti Password</span>
              </button>
              <a class="account-nav-item" href="{{ route('pesanan') }}">
                {!! svg_icon('cart') !!}
                <span>Pesanan saya</span>
              </a>
              <a class="account-nav-item" href="{{ route('katalog', ['tab' => 'favorit']) }}">
                {!! svg_icon('heart') !!}
                <span>Favorit</span>
              </a>
            </nav>

            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="btn btn--outline-full" id="logout-btn">
                Keluar dari akun
              </button>
            </form>
          </div>
        </aside>

        <div class="account-main-col">
          <div id="panel-profil" class="account-tab-panel">
            <section class="account-content-card">
              <div class="account-card-header-split">
                <div>
                  <span class="section-kicker">Profil pelanggan</span>
                  <h2 class="account-card-title">Data Diri &amp; Kontak</h2>
                </div>
                <button type="button" class="btn btn--outline btn--sm" id="btn-edit-profile">
                  Ubah Profil
                </button>
              </div>
              <div class="account-profile-grid">
                <div class="profile-field-box">
                  <span class="profile-field-label">Nama lengkap</span>
                  <strong class="profile-field-val" id="profile-name">{{ !empty($user['name']) ? $user['name'] : '-' }}</strong>
                </div>
                <div class="profile-field-box">
                  <span class="profile-field-label">Email</span>
                  <strong class="profile-field-val" id="profile-email">{{ !empty($user['email']) ? $user['email'] : '-' }}</strong>
                </div>
                <div class="profile-field-box">
                  <span class="profile-field-label">Nomor telepon</span>
                  <strong class="profile-field-val" id="profile-phone">{{ !empty($user['phone']) ? $user['phone'] : 'Belum diisi' }}</strong>
                </div>
                <div class="profile-field-box">
                  <span class="profile-field-label">Alamat utama</span>
                  <strong class="profile-field-val" id="profile-address">
                    @if ($hasDefaultAddress)
                      {{ $primaryAddrText }}
                    @else
                      <span class="badge badge--warn badge--inline-sm">Belum dilengkapi</span>
                      <a href="#alamat" id="link-fill-address" class="link-inline-action">+ Lengkapi Buku Alamat</a>
                    @endif
                  </strong>
                </div>
              </div>

              <div
                id="profile-address-notice"
                class="notice notice--warn notice--accent-warn stack"
                @if($hasDefaultAddress) hidden @endif
              >
                <div>
                  <strong class="notice-title">Alamat Pengiriman Belum Dilengkapi</strong>
                  <p class="muted small notice-desc">
                    Anda belum memiliki alamat pengiriman tersimpan. Pesanan dengan metode
                    pengantaran tidak dapat dilakukan (tidak bisa checkout) sebelum Anda melengkapi
                    alamat.
                  </p>
                </div>
                <div>
                  <button
                    type="button"
                    class="btn btn--primary btn--sm"
                    id="btn-goto-add-address"
                  >
                    + Tambah Alamat Sekarang
                  </button>
                </div>
              </div>
            </section>
          </div>

          <div id="panel-alamat" class="account-tab-panel" hidden>
            <section id="section-alamat" class="account-content-card">
              <div class="account-card-header-split">
                <div>
                  <span class="section-kicker">Buku Alamat</span>
                  <h2 class="account-card-title">Alamat Pengiriman Tersimpan</h2>
                </div>
                <button type="button" class="btn btn--primary btn--sm" id="btn-add-address">
                  + Tambah Alamat
                </button>
              </div>

              <div id="address-list-container"></div>
            </section>
          </div>

          <div id="panel-password" class="account-tab-panel" hidden>
            <section id="section-keamanan" class="account-content-card">
              <div class="account-card-header-split">
                <div>
                  <span class="section-kicker">Keamanan Akun</span>
                  <h2 class="account-card-title">Ganti Password</h2>
                </div>
              </div>

              <form id="change-password-form" class="stack account-pass-form" novalidate>
                <div class="field">
                  <label for="old-password">Password Saat Ini</label>
                  <input
                    id="old-password"
                    name="old-password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="Masukkan password lama"
                    required
                  />
                </div>
                <div class="field">
                  <label for="new-password">Password Baru (min. 6 karakter)</label>
                  <input
                    id="new-password"
                    name="new-password"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Minimal 6 karakter"
                    required
                  />
                </div>
                <div class="field">
                  <label for="confirm-password">Konfirmasi Password Baru</label>
                  <input
                    id="confirm-password"
                    name="confirm-password"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Ulangi password baru"
                    required
                  />
                </div>
                <div id="password-alert" role="status" hidden></div>
                <div>
                  <button type="submit" class="btn btn--primary">Simpan Password Baru</button>
                </div>
              </form>
            </section>
          </div>
        </div>
      </div>
    </div>
  </main>

  {{-- Bootstrap 5 Address Modal --}}
  <div class="modal fade mc-modal" id="address-modal" tabindex="-1" aria-labelledby="modal-address-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h3 class="modal-title" id="modal-address-title">Tambah Alamat Pengiriman</h3>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <form id="address-form" class="stack">
            <input type="hidden" id="form-address-id" />
            <div class="field">
              <label for="form-address-label">Label Alamat</label>
              <input
                id="form-address-label"
                type="text"
                placeholder="Contoh: Rumah, Kolam Budidaya, Toko"
                required
              />
            </div>
            <div class="field">
              <label for="form-address-recipient">Nama Penerima</label>
              <input
                id="form-address-recipient"
                type="text"
                placeholder="Nama penerima paket bibit"
                required
              />
            </div>
            <div class="field">
              <label for="form-address-phone">Nomor Telepon / WhatsApp</label>
              <input id="form-address-phone" type="tel" placeholder="08xxxxxxxxxx" required />
            </div>
            <div class="field">
              <label for="form-address-street">Alamat Lengkap / Nama Jalan</label>
              <textarea
                id="form-address-street"
                rows="2"
                placeholder="Nama jalan, nomor rumah, RT/RW, atau patokan lokasi"
                required
              ></textarea>
            </div>
            <div class="form-grid">
              <div class="field">
                <label for="form-address-village">Desa / Kelurahan</label>
                <input id="form-address-village" type="text" placeholder="Contoh: Cigugur" required />
              </div>
              <div class="field">
                <label for="form-address-district">Kecamatan</label>
                <input
                  id="form-address-district"
                  type="text"
                  placeholder="Contoh: Cigugur"
                  required
                />
              </div>
            </div>
            <div class="field">
              <label for="form-address-regency">Kabupaten / Kota</label>
              <select id="form-address-regency" class="custom-select" required>
                @foreach ($supportedRegencies as $reg)
                  <option value="{{ $reg }}">{{ $reg }}</option>
                @endforeach
              </select>
            </div>
            <label class="field-checkbox" for="form-address-default">
              <input id="form-address-default" type="checkbox" />
              <span>Jadikan alamat utama</span>
            </label>
            <div class="row-actions row-actions--end">
              <button type="button" class="btn btn--outline" data-bs-dismiss="modal" id="btn-cancel-address">Batal</button>
              <button type="submit" class="btn btn--primary">Simpan Alamat</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  {{-- Bootstrap 5 Profile Modal --}}
  <div class="modal fade mc-modal" id="profile-modal" tabindex="-1" aria-labelledby="modal-profile-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h3 class="modal-title" id="modal-profile-title">Ubah Data Profil</h3>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <form id="profile-form" class="stack">
            <div class="field">
              <label for="form-profile-name">Nama Lengkap</label>
              <input id="form-profile-name" type="text" placeholder="Nama lengkap" required />
            </div>
            <div class="field">
              <label for="form-profile-email">Alamat Email</label>
              <input id="form-profile-email" type="email" placeholder="email@contoh.com" required />
            </div>
            <div class="field">
              <label for="form-profile-phone">Nomor Telepon / WhatsApp</label>
              <input id="form-profile-phone" type="tel" placeholder="08xxxxxxxxxx" />
            </div>
            <div id="profile-form-error" class="error" role="alert" hidden></div>
            <div class="row-actions row-actions--end">
              <button type="button" class="btn btn--outline" data-bs-dismiss="modal" id="btn-cancel-profile">Batal</button>
              <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  @php
    $accountAddressesPayload = array_values(array_map(fn (array $a) => [
      'id' => $a['id'] ?? '',
      'label' => $a['label'] ?? 'Alamat',
      'recipientName' => $a['recipientName'] ?? '',
      'phone' => $a['phone'] ?? '',
      'street' => $a['street'] ?? '',
      'village' => $a['village'] ?? '',
      'district' => $a['district'] ?? '',
      'regency' => $a['regency'] ?? '',
      'isDefault' => !empty($a['isDefault']),
    ], $addresses));
  @endphp
  <script>
    window.__ACCOUNT_DATA__ = {
      user: {
        name: {{ \Illuminate\Support\Js::from($user['name'] ?? '') }},
        email: {{ \Illuminate\Support\Js::from($user['email'] ?? '') }},
        phone: {{ \Illuminate\Support\Js::from($user['phone'] ?? '') }}
      },
      addresses: {{ \Illuminate\Support\Js::from($accountAddressesPayload) }},
      supportedRegencies: {{ \Illuminate\Support\Js::from($supportedRegencies) }},
      routes: {
        updateProfile: {{ \Illuminate\Support\Js::from(route('akun.profil')) }},
        saveAddress: {{ \Illuminate\Support\Js::from(route('akun.alamat.save')) }},
        deleteAddressBase: {{ \Illuminate\Support\Js::from(url('/akun/alamat')) }},
        changePassword: {{ \Illuminate\Support\Js::from(route('akun.password')) }}
      }
    };
  </script>
  <script src="{{ asset('js/pages/akun.js') }}"></script>
@endpush
