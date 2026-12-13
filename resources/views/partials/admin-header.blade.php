<header id="admin-top-header" class="admin-top-header-bar">
  <div class="admin-top-left">
    <button
      type="button"
      class="admin-mobile-menu-btn"
      id="admin-mobile-menu-btn"
      aria-label="Buka menu navigasi"
      aria-expanded="false"
      aria-controls="admin-side"
    >
      {!! svg_icon('list') !!}
    </button>
    <div class="admin-top-greeting">
      <span class="admin-date-text">{{ format_date_id(now(), 'full') }}</span>
      <h2 class="admin-greeting-title">Selamat datang, Admin Mina Cikal</h2>
    </div>
  </div>

  <div class="admin-top-actions">
    <form class="admin-search-wrap" id="admin-global-search-form" action="{{ route('admin.pesanan') }}" method="get">
      <span class="admin-search-icon">{!! svg_icon('search') !!}</span>
      <input
        type="text"
        name="q"
        class="admin-search-input"
        placeholder="Cari pesanan atau pelanggan..."
        value="{{ request()->query('q', '') }}"
      />
    </form>

    <a class="admin-view-site-btn" href="{{ route('home') }}" target="_blank" rel="noopener">
      <span>Lihat situs</span>
      <span class="btn-arrow">{!! svg_icon('arrow') !!}</span>
    </a>
  </div>
</header>
