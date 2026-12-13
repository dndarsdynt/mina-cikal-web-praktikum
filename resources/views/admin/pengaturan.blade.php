@extends('layouts.admin')

@section('title', 'Pengaturan | Admin Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title">Pengaturan Sistem &amp; Toko</h1>
      <p class="muted admin-page-subtitle">
        Atur informasi profil usaha, nomor kontak WhatsApp konsultasi, batas stok, wilayah
        layanan, dan simulasi data.
      </p>
    </div>
  </div>

  <form id="biz" class="card card--padded stack" novalidate>
    <h2 class="admin-subsection-title">Profil &amp; Lokasi Usaha</h2>
    <div class="form-grid">
      <div class="field">
        <label for="name">Nama Usaha</label>
        <input id="name" name="name" placeholder="Mina Cikal" value="{{ $settings['name'] ?? '' }}" />
        <span class="error" data-err="name" role="alert"></span>
      </div>
      <div class="field">
        <label for="whatsappNumber">Nomor WhatsApp Admin (Konsultasi &amp; Notifikasi)</label>
        <input
          id="whatsappNumber"
          name="whatsappNumber"
          inputmode="tel"
          placeholder="Contoh: 08123456789 atau 628123456789"
          value="{{ $settings['whatsappNumber'] ?? '' }}"
        />
        <span class="error" data-err="whatsappNumber" role="alert"></span>
      </div>
      <div class="field">
        <label for="latitude">Latitude Usaha</label>
        <input id="latitude" name="latitude" inputmode="decimal" placeholder="-6.9812" value="{{ $settings['latitude'] ?? '' }}" />
        <span class="error" data-err="latitude" role="alert"></span>
      </div>
      <div class="field">
        <label for="longitude">Longitude Usaha</label>
        <input id="longitude" name="longitude" inputmode="decimal" placeholder="108.6410" value="{{ $settings['longitude'] ?? '' }}" />
        <span class="error" data-err="longitude" role="alert"></span>
      </div>
      <div class="field">
        <label for="lowStockThreshold">Batas Peringatan Stok Menipis (Ekor)</label>
        <input
          id="lowStockThreshold"
          name="lowStockThreshold"
          type="number"
          min="0"
          placeholder="1000"
          value="{{ $settings['lowStockThreshold'] ?? '' }}"
        />
        <span class="error" data-err="lowStockThreshold" role="alert"></span>
      </div>
      <div class="field">
        <label for="operatingHours">Jam Operasional</label>
        <input id="operatingHours" name="operatingHours" placeholder="07.00 - 17.00 WIB" value="{{ $settings['operatingHours'] ?? '' }}" />
        <span class="error" data-err="operatingHours" role="alert"></span>
      </div>
    </div>
    <div class="field">
      <div class="flex-between">
        <label for="address">Alamat Lengkap Usaha / Kolam</label>
        <button type="button" class="btn btn--outline btn--xs" id="btn-geocode">
          &#128205; Deteksi Koordinat dari Alamat
        </button>
      </div>
      <textarea
        id="address"
        name="address"
        rows="2"
        placeholder="Desa Cikal, Kec. Cigugur, Kab. Kuningan..."
      >{{ $settings['address'] ?? '' }}</textarea>
      <span class="error" data-err="address" role="alert"></span>
    </div>
    <div class="field">
      <div class="flex-between">
        <label>Pratinjau Peta Google Maps</label>
        <span class="muted small" id="admin-map-status">
          Peta akan ditampilkan di halaman beranda
        </span>
      </div>
      <div class="map-preview-frame-box">
        <iframe
          id="admin-map-preview"
          title="Pratinjau Peta Lokasi Usaha"
          class="map-preview-iframe"
          src=""
          loading="lazy"
        ></iframe>
      </div>
    </div>
    <p class="muted small">
      Nomor WhatsApp di atas akan digunakan sebagai tujuan chat dari seluruh tombol
      <strong>"Konsultasi via WhatsApp"</strong> di halaman beranda dan katalog.
    </p>
    <div>
      <button class="btn btn--primary" type="submit">Simpan Pengaturan Usaha</button>
    </div>
    <p id="biz-msg" role="status" class="status-msg"></p>
  </form>

  <section class="card card--padded stack">
    <h2 class="admin-subsection-title">
      Tarif Pengantaran Wilayah (Kabupaten Kuningan &amp; Cirebon)
    </h2>
    <p class="muted small">
      Atur tarif ongkir tetap untuk wilayah layanan resmi Mina Cikal. Pilihan wilayah ini
      yang akan digunakan pada saat pembeli melakukan checkout.
    </p>

    <form id="regency-fees-form" class="stack">
      <div class="grid-2">
        <div class="field">
          <label for="fee-kuningan">Tarif Ongkir Kabupaten Kuningan (Rp)</label>
          <input
            id="fee-kuningan"
            name="fee-kuningan"
            type="number"
            step="1000"
            min="0"
            placeholder="50000"
            value="{{ $feeKuningan }}"
          />
          <span class="error" data-err="fee-kuningan" role="alert"></span>
        </div>
        <div class="field">
          <label for="fee-cirebon">Tarif Ongkir Kabupaten Cirebon (Rp)</label>
          <input
            id="fee-cirebon"
            name="fee-cirebon"
            type="number"
            step="1000"
            min="0"
            placeholder="75000"
            value="{{ $feeCirebon }}"
          />
          <span class="error" data-err="fee-cirebon" role="alert"></span>
        </div>
      </div>
      <div class="row-actions">
        <button class="btn btn--primary" id="btn-save-regency-fees" type="submit">
          Simpan Tarif Pengantaran
        </button>
      </div>
      <p id="regency-msg" role="status" class="status-msg"></p>
    </form>
  </section>

  <section class="card card--padded stack">
    <h2 class="admin-subsection-title">Rekening Pembayaran Bank</h2>
    <p class="muted small">
      Tambahkan dan kelola daftar rekening bank tujuan transfer. Pembeli dapat memilih salah satu
      bank di bawah ini dan mengunggah bukti transfer pada halaman pembayaran.
    </p>
    @php
      $bankAccounts = $settings['bankAccounts'] ?? \App\Repositories\JsonStateRepository::defaultBankAccounts();
    @endphp
    <div id="bank-list" class="stack stack--sm">
      @foreach ($bankAccounts as $b)
        <div class="bank-list-item">
          <div>
            <strong>{{ $b['bankName'] }}</strong> · <code>{{ $b['bankAccountNumber'] }}</code>
            <span class="muted small" style="display:block;">a.n. {{ $b['bankAccountHolder'] ?? 'Suhadi' }}</span>
          </div>
          @if (count($bankAccounts) > 1)
            <button type="button" class="btn btn--outline btn--sm" data-del-bank="{{ $b['id'] }}">Hapus</button>
          @else
            <span class="badge badge--neutral">Utama</span>
          @endif
        </div>
      @endforeach
    </div>

    <form id="bank-form" class="stack" novalidate style="border-top: 1px solid var(--border); padding-top: 16px;">
      <h3 class="admin-block-title">Tambah Rekening Bank Baru</h3>
      <div class="form-grid">
        <div class="field">
          <label for="bankName">Nama Bank</label>
          <input id="bankName" name="bankName" placeholder="Contoh: BCA, BRI, Mandiri, BNI" />
          <span class="error" data-err="bankName" role="alert"></span>
        </div>
        <div class="field">
          <label for="bankAccountNumber">Nomor Rekening</label>
          <input
            id="bankAccountNumber"
            name="bankAccountNumber"
            placeholder="Contoh: 1234 5678 9012"
          />
          <span class="error" data-err="bankAccountNumber" role="alert"></span>
        </div>
        <div class="field">
          <label for="bankAccountHolder">Atas Nama (Pemilik Rekening)</label>
          <input
            id="bankAccountHolder"
            name="bankAccountHolder"
            placeholder="Contoh: Suhadi"
            value="{{ !empty($settings['bankAccountHolder']) ? $settings['bankAccountHolder'] : 'Suhadi' }}"
          />
          <span class="error" data-err="bankAccountHolder" role="alert"></span>
        </div>
      </div>
      <div>
        <button class="btn btn--primary" id="btn-save-bank" type="submit">
          + Tambah Rekening Bank
        </button>
      </div>
      <p id="bank-msg" role="status" class="status-msg"></p>
    </form>
  </section>

  <section class="card card--padded stack">
    <h2 class="admin-subsection-title">Manajemen Data Prototype (Demo)</h2>
    <p class="muted small">
      Kelola data untuk pengujian dan demonstrasi alur kerja Mina Cikal pada aplikasi ini.
    </p>
    <div class="row-actions">
      <button class="btn btn--outline" id="load-preset" type="button">
        Muat Ulang Contoh Data Demo
      </button>
      <button class="btn btn--danger" id="reset" type="button">
        Reset &amp; Kosongkan Seluruh Data
      </button>
    </div>
  </section>

  <dialog id="preset-dlg" aria-labelledby="preset-dlg-title" closedby="closerequest">
    <div class="stack dialog-body dialog-body--sm">
      <h2 id="preset-dlg-title" class="dialog-title">Muat Contoh Data Demo?</h2>
      <p class="muted small">
        Data akan digantikan dengan data contoh siap uji (koordinat usaha, tarif
        pengiriman wilayah, produk bibit, pesanan contoh, dan ulasan).
      </p>
      <div class="row-actions">
        <button type="button" class="btn btn--primary" id="preset-yes">Ya, Muat Data Demo</button>
        <button type="button" class="btn btn--secondary" id="preset-no">Batal</button>
      </div>
    </div>
  </dialog>

  <dialog id="reset-dlg" aria-labelledby="reset-dlg-title" closedby="closerequest">
    <div class="stack dialog-body dialog-body--sm">
      <h2 id="reset-dlg-title" class="dialog-title">Kosongkan Seluruh Data?</h2>
      <p class="muted small">
        Semua produk, pesanan, dan ulasan di sistem akan dikosongkan.
      </p>
      <div class="row-actions">
        <button type="button" class="btn btn--danger" id="reset-yes">Ya, Kosongkan</button>
        <button type="button" class="btn btn--secondary" id="reset-no">Batal</button>
      </div>
    </div>
  </dialog>
@endsection

@push('scripts')
  <script>
    window.__ADMIN_SETTINGS_ROUTES__ = {
      business: {{ \Illuminate\Support\Js::from(route('admin.pengaturan.usaha')) }},
      geocode: {{ \Illuminate\Support\Js::from(route('admin.pengaturan.geocode')) }},
      fees: {{ \Illuminate\Support\Js::from(route('admin.pengaturan.tarif')) }},
      bank: {{ \Illuminate\Support\Js::from(route('admin.pengaturan.bank')) }},
      bankDeleteBase: {{ \Illuminate\Support\Js::from(url('/admin/pengaturan/bank')) }},
      preset: {{ \Illuminate\Support\Js::from(route('admin.pengaturan.preset')) }},
      reset: {{ \Illuminate\Support\Js::from(route('admin.pengaturan.reset')) }}
    };
  </script>
  <script src="{{ asset('js/pages/admin-pengaturan.js') }}"></script>
@endpush
