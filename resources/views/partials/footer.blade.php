@php
  $brandName = $siteSettings['name'] ?? 'Mina Cikal';
  $waNumber = !empty($siteSettings['whatsappNumber']) ? $siteSettings['whatsappNumber'] : 'Nomor segera tersedia';
@endphp

<footer id="site-footer" class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-col-brand">
        <a class="nav-brand nav-brand--footer" href="{{ route('home') }}">
          <strong class="nav-brand-title">{{ $brandName }}</strong>
        </a>
        <p class="muted small footer-desc">
          Katalog bibit lele Mutiara dan Masamo untuk kebutuhan kolam di wilayah Kuningan hingga Cirebon.
        </p>
      </div>

      <div>
        <strong class="footer-title">Kontak</strong>
        <ul class="flist">
          <li>
            {!! svg_icon('chat') !!}
            <div>
              <strong>WhatsApp</strong>
              <div class="muted small">{{ $waNumber }}</div>
            </div>
          </li>
          <li>
            {!! svg_icon('cart') !!}
            <div>
              <strong>Pesan online</strong>
              <div class="muted small">Melalui katalog Mina Cikal</div>
            </div>
          </li>
        </ul>
      </div>

      <div>
        <strong class="footer-title">Lokasi &amp; Layanan</strong>
        <ul class="flist">
          <li>
            {!! svg_icon('pin') !!}
            <div>
              <strong>Kabupaten Kuningan—Cirebon</strong>
              <div class="muted small">Titik pengambilan dikonfirmasi saat pemesanan</div>
            </div>
          </li>
          <li>
            {!! svg_icon('truck') !!}
            <div>
              <strong>Diantar atau ambil di lokasi</strong>
              <div class="muted small">Sesuai jadwal yang disepakati</div>
            </div>
          </li>
        </ul>
      </div>

      <div>
        <strong class="footer-title">Jelajahi</strong>
        <ul class="flist flist--links">
          <li><a href="{{ route('home') }}">Beranda</a></li>
          <li><a href="{{ route('katalog') }}">Katalog</a></li>
          <li><a href="{{ route('home') }}#cara-pesan">Cara pesan</a></li>
          <li><a href="{{ route('home') }}#area-layanan">Area layanan</a></li>
        </ul>
      </div>
    </div>

    <div class="footnote">
      <span>&copy; 2026 {{ $brandName }}. Seluruh hak dilindungi.</span>
      <span>Akun dan transaksi pada situs ini masih berupa demonstrasi.</span>
    </div>
  </div>
</footer>
