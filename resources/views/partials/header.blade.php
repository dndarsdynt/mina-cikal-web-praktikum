@php
  $user = $currentUser ?? null;
  $brandName = $siteSettings['name'] ?? 'Mina Cikal';
  $isHome = request()->routeIs('home');
  $isKatalog = request()->routeIs('katalog', 'produk.show');
  $isPesanan = request()->routeIs('pesanan*');
  $isAkun = request()->routeIs('akun', 'login', 'register');
  $pesananUrl = $user ? route('pesanan') : route('login', ['next' => 'pesanan']);
  $keranjangUrl = $user ? route('keranjang') : route('login', ['next' => 'keranjang']);
  $count = $cartCount ?? 0;
@endphp

<header id="site-header" class="site-header">
  <div class="container">
    <div class="nav-shell">
      <a class="nav-brand" href="{{ route('home') }}">
        <span class="nav-brand-text">
          <strong class="nav-brand-title">{{ $brandName }}</strong>
          <span class="nav-brand-sub">Bibit lele lokal</span>
        </span>
      </a>

      <nav class="nav-links" aria-label="Navigasi utama">
        <a class="nav-pill {{ $isHome ? 'active' : '' }}" href="{{ route('home') }}">Beranda</a>
        <a class="nav-pill {{ $isKatalog ? 'active' : '' }}" href="{{ route('katalog') }}">Katalog</a>
        <a class="nav-pill {{ $isPesanan ? 'active' : '' }}" href="{{ $pesananUrl }}">Pesanan</a>
      </nav>

      <div class="nav-actions">
        <a class="nav-cart" href="{{ $keranjangUrl }}" aria-label="Keranjang, {{ $count }} item">
          {!! svg_icon('cart') !!}
          <span class="nav-cart-badge {{ $count > 0 ? 'show' : '' }}">{{ $count }}</span>
        </a>

        @if (!$user)
          <a class="nav-pill nav-pill--account {{ $isAkun ? 'active' : '' }}" href="{{ route('login') }}">
            {!! svg_icon('user') !!}
            <span>Masuk</span>
          </a>
        @elseif (($user['role'] ?? '') === 'admin')
          <div class="user-dropdown-wrap">
            <button type="button" class="nav-pill nav-pill--account nav-pill--admin" id="user-menu-btn" aria-expanded="false" aria-haspopup="true">
              {!! svg_icon('user') !!}
              <span>Admin</span>
              {!! svg_icon('chevron') !!}
            </button>
            <div class="user-dropdown-menu" id="user-menu-dropdown">
              <div class="user-dropdown-header">
                <strong class="user-dropdown-name">{{ !empty($user['name']) ? $user['name'] : 'Administrator' }}</strong>
                <span class="user-dropdown-email">{{ !empty($user['email']) ? $user['email'] : 'admin@minacikal.local' }}</span>
              </div>
              <a class="user-dropdown-item" href="{{ route('admin.ringkasan') }}">
                {!! svg_icon('list') !!}
                <span>Dashboard Admin</span>
              </a>
              <div class="user-dropdown-divider"></div>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="user-dropdown-item user-dropdown-item--logout">
                  {!! svg_icon('logout') !!}
                  <span>Keluar</span>
                </button>
              </form>
            </div>
          </div>
        @else
          @php
            $firstName = !empty($user['name']) ? explode(' ', trim($user['name']))[0] : 'Akun';
          @endphp
          <div class="user-dropdown-wrap">
            <button type="button" class="nav-pill nav-pill--account {{ $isAkun ? 'active' : '' }}" id="user-menu-btn" aria-expanded="false" aria-haspopup="true">
              {!! svg_icon('user') !!}
              <span>{{ $firstName }}</span>
              {!! svg_icon('chevron') !!}
            </button>
            <div class="user-dropdown-menu" id="user-menu-dropdown">
              <div class="user-dropdown-header">
                <strong class="user-dropdown-name">{{ !empty($user['name']) ? $user['name'] : 'Pelanggan' }}</strong>
                <span class="user-dropdown-email">{{ $user['email'] ?? '' }}</span>
              </div>
              <a class="user-dropdown-item {{ $isAkun ? 'active' : '' }}" href="{{ route('akun') }}">
                {!! svg_icon('user') !!}
                <span>Profil</span>
              </a>
              <a class="user-dropdown-item" href="{{ route('pesanan') }}">
                {!! svg_icon('cart') !!}
                <span>Pesanan Saya</span>
              </a>
              <a class="user-dropdown-item" href="{{ route('katalog', ['tab' => 'favorit']) }}">
                {!! svg_icon('heart') !!}
                <span>Favorit</span>
              </a>
              <div class="user-dropdown-divider"></div>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="user-dropdown-item user-dropdown-item--logout">
                  {!! svg_icon('logout') !!}
                  <span>Keluar</span>
                </button>
              </form>
            </div>
          </div>
        @endif
      </div>
    </div>
  </div>
</header>
