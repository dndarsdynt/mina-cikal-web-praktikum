@extends('layouts.admin')

@section('title', 'Produk & Stok | Admin Mina Cikal')

@section('content')
  <div class="admin-banner-card">
    <div class="admin-banner-text">
      <h1 class="admin-page-title">Produk &amp; Stok Bibit</h1>
      <p class="muted admin-page-subtitle">
        Atur variasi bibit lele per bak (1–10), update ketersediaan stok, harga per ekor,
        dan sertifikat mutu.
      </p>
    </div>
    <div class="admin-banner-actions">
      <button type="button" class="btn btn--primary" id="add">
        + Tambah Variasi Bibit
      </button>
      <button
        type="button"
        class="btn btn--danger-outline"
        id="btn-clear-catalog"
        title="Hapus seluruh produk bawaan untuk mulai membuat katalog secara manual"
      >
        Kosongkan Semua Produk
      </button>
    </div>
  </div>

  <p id="msg" role="status" class="status-msg"></p>

  <div class="card toolbar-card">
    <div class="chips" id="product-tabs">
      <button type="button" class="chip active" data-type="all">Semua Produk</button>
      <button type="button" class="chip" data-type="mutiara">Lele Mutiara</button>
      <button type="button" class="chip" data-type="masamo">Lele Masamo</button>
      <button type="button" class="chip" data-type="low">Stok Menipis</button>
    </div>
    <div>
      <input
        type="text"
        id="product-search"
        class="toolbar-search-input"
        placeholder="Cari bak / jenis / ukuran..."
        aria-label="Cari produk"
      />
    </div>
  </div>

  <div class="card table-wrap table-wrap--flush" tabindex="0" role="region" aria-label="Tabel produk dan stok bibit">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Jenis &amp; Bak</th>
          <th>Ukuran Bibit</th>
          <th>Harga / Ekor</th>
          <th>Stok Tersedia</th>
          <th>Status Katalog</th>
          <th class="text-right">Aksi</th>
        </tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
  </div>

  <dialog id="dlg" aria-labelledby="dlg-title" closedby="closerequest">
    <form id="form" class="stack dialog-body" novalidate enctype="multipart/form-data">
      <h2 id="dlg-title" class="dialog-title"></h2>
      <div class="form-grid">
        <div class="field">
          <label for="type">Jenis Bibit</label>
          <select id="type" name="type" class="custom-select">
            <option value="mutiara">Lele Mutiara</option>
            <option value="masamo">Lele Masamo</option>
          </select>
          <span class="error" data-err="type" role="alert"></span>
        </div>
        <div class="field">
          <label for="bakNumber">Nomor Bak (1–10)</label>
          <input
            id="bakNumber"
            name="bakNumber"
            type="number"
            min="1"
            max="10"
            placeholder="1"
          />
          <span class="error" data-err="bakNumber" role="alert"></span>
        </div>
        <div class="field">
          <label for="sizeMinCm">Ukuran Minimum (cm)</label>
          <input
            id="sizeMinCm"
            name="sizeMinCm"
            type="number"
            step="0.5"
            min="0"
            placeholder="Contoh: 3"
          />
          <span class="error" data-err="sizeMinCm" role="alert"></span>
        </div>
        <div class="field">
          <label for="sizeMaxCm">Ukuran Maksimum (cm)</label>
          <input
            id="sizeMaxCm"
            name="sizeMaxCm"
            type="number"
            step="0.5"
            min="0"
            placeholder="Contoh: 5"
          />
          <span class="error" data-err="sizeMaxCm" role="alert"></span>
        </div>
        <div class="field">
          <label for="pricePerFish">Harga per Ekor (Rp)</label>
          <input
            id="pricePerFish"
            name="pricePerFish"
            type="number"
            min="1"
            placeholder="Contoh: 250"
          />
          <span class="error" data-err="pricePerFish" role="alert"></span>
        </div>
        <div class="field">
          <label for="stockCount">Jumlah Stok (Ekor)</label>
          <input
            id="stockCount"
            name="stockCount"
            type="number"
            min="0"
            placeholder="Contoh: 5000"
          />
          <span class="error" data-err="stockCount" role="alert"></span>
        </div>
      </div>
      <div class="field">
        <label for="description">Deskripsi Singkat</label>
        <textarea
          id="description"
          name="description"
          rows="2"
          placeholder="Deskripsi kondisi bibit..."
        ></textarea>
        <span class="error" data-err="description" role="alert"></span>
      </div>
      <div class="field">
        <label for="advantages">Keunggulan Bibit (Satu baris per poin)</label>
        <textarea
          id="advantages"
          name="advantages"
          rows="2"
          placeholder="Tahan penyakit&#10;Pertumbuhan cepat"
        ></textarea>
        <span class="error" data-err="advantages" role="alert"></span>
      </div>
      <div class="field field--full">
        <label>Foto Bibit Lele</label>
        <div class="photo-upload-row">
          <div class="photo-preview-box">
            <img
              id="dlg-photo-preview"
              src=""
              alt="Pratinjau Foto"
              class="photo-preview-img"
              hidden
            />
            <span id="dlg-photo-empty" class="muted small photo-preview-empty">
              Belum ada foto
            </span>
          </div>
          <div class="photo-fields-col">
            <div>
              <label for="photoUrl" class="small muted photo-fields-label">
                URL Foto (Internet / Link Gambar):
              </label>
              <input
                id="photoUrl"
                name="photoUrl"
                type="url"
                placeholder="https://images.unsplash.com/... atau link foto"
              />
            </div>
            <div>
              <label for="photo" class="small muted photo-fields-label">
                Atau Unggah Berkas Foto Baru:
              </label>
              <input
                id="photo"
                name="photo"
                type="file"
                accept="image/*"
                class="photo-file-input"
              />
            </div>
            <span class="error" data-err="photo" role="alert"></span>
          </div>
        </div>
      </div>
      <div id="cert" class="stack" hidden>
        <div class="field">
          <label for="certificateNumber">Nomor Sertifikat Mutu (Masamo)</label>
          <input
            id="certificateNumber"
            name="certificateNumber"
            placeholder="Contoh: CERT-2025-01"
          />
          <span class="error" data-err="certificateNumber" role="alert"></span>
        </div>
        <div class="field">
          <label for="certificatePhoto">Foto / Dokumen Sertifikat</label>
          <input
            id="certificatePhoto"
            name="certificatePhoto"
            type="file"
            accept="image/*"
          />
          <span class="error" data-err="certificatePhoto" role="alert"></span>
        </div>
      </div>
      <label class="field-checkbox">
        <input type="checkbox" name="active" checked />
        <span>Tampilkan bibit ini di katalog publik</span>
      </label>
      <div class="row-actions">
        <button class="btn btn--primary" type="submit">Simpan Produk</button>
        <button class="btn btn--secondary" type="button" id="cancel">Batal</button>
      </div>
    </form>
  </dialog>

  <dialog id="dlg-quick-stock" aria-labelledby="quick-stock-dialog-title" closedby="closerequest">
    <div class="stack dialog-body dialog-body--sm">
      <h2 id="quick-stock-dialog-title" class="dialog-title">Sesuaikan Stok Kolam</h2>
      <p class="muted small" id="quick-stock-title">
        Ubah jumlah stok bibit secara cepat.
      </p>
      <div class="field">
        <label for="quick-stock-val">Jumlah Stok Baru (Ekor)</label>
        <input id="quick-stock-val" type="number" min="0" step="100" />
      </div>
      <div class="row-actions">
        <button type="button" class="btn btn--outline btn--sm" data-quick-add="500">+500</button>
        <button type="button" class="btn btn--outline btn--sm" data-quick-add="1000">+1.000</button>
        <button type="button" class="btn btn--outline btn--sm" data-quick-add="2000">+2.000</button>
      </div>
      <div class="row-actions">
        <button type="button" class="btn btn--primary" id="btn-save-quick-stock">Perbarui Stok</button>
        <button type="button" class="btn btn--secondary" id="btn-cancel-quick-stock">Batal</button>
      </div>
    </div>
  </dialog>
@endsection

@push('scripts')
  @php
    $adminProductsPayload = array_values(array_map(function (array $p) use ($lowThreshold) {
      $st = product_stock_status($p, $lowThreshold);
      $active = !empty($p['active']);
      return [
        'id' => $p['id'],
        'code' => $p['code'] ?? $p['id'],
        'type' => $p['type'],
        'jenisLabel' => format_jenis($p['type'] ?? 'mutiara'),
        'bakNumber' => (int) ($p['bakNumber'] ?? 0),
        'sizeMinCm' => (float) ($p['sizeMinCm'] ?? 0),
        'sizeMaxCm' => (float) ($p['sizeMaxCm'] ?? 0),
        'sizeLabel' => format_size($p['sizeMinCm'] ?? 0, $p['sizeMaxCm'] ?? 0),
        'pricePerFish' => (int) ($p['pricePerFish'] ?? 0),
        'stockCount' => (int) ($p['stockCount'] ?? 0),
        'photo' => $p['photo'] ?: '',
        'imageUrl' => !empty($p['photo']) ? $p['photo'] : asset('assets/images/hero-budidaya.jpg'),
        'description' => $p['description'] ?: '',
        'advantages' => product_advantages_list($p),
        'certificateNumber' => $p['certificateNumber'] ?: '',
        'certificatePhoto' => $p['certificatePhoto'] ?: '',
        'active' => $active,
        'statusBadgeClass' => !$active ? 'badge--neutral' : $st['badgeClass'],
        'statusBadgeLabel' => !$active ? 'Nonaktif' : $st['label'],
      ];
    }, $products));
  @endphp
  <script>
    window.__ADMIN_PRODUCTS__ = {
      lowThreshold: {{ \Illuminate\Support\Js::from($lowThreshold) }},
      defaultThumb: {{ \Illuminate\Support\Js::from(asset('assets/images/hero-budidaya.jpg')) }},
      products: {{ \Illuminate\Support\Js::from($adminProductsPayload) }},
      routes: {
        store: {{ \Illuminate\Support\Js::from(route('admin.produk.store')) }},
        base: {{ \Illuminate\Support\Js::from(url('/admin/produk-stok')) }},
        clear: {{ \Illuminate\Support\Js::from(route('admin.produk.clear')) }}
      }
    };
  </script>
  <script src="{{ asset('js/pages/admin-produk.js') }}"></script>
@endpush
