@php
  $menuItems = [
    ['title' => 'Ringkasan', 'route' => 'admin.ringkasan', 'icon' => 'dashboard', 'badge' => null],
    [
      'title' => 'Produk & Stok',
      'route' => 'admin.produk',
      'icon' => 'fish',
      'badge' => ($adminMenuCounts['lowStock'] ?? 0) > 0 ? (string) $adminMenuCounts['lowStock'] : null,
      'badgeId' => 'sidebar-badge-low-stock',
    ],
    [
      'title' => 'Pesanan',
      'route' => 'admin.pesanan',
      'icon' => 'cart',
      'badge' => ($adminMenuCounts['pendingOrders'] ?? 0) > 0 ? (string) $adminMenuCounts['pendingOrders'] : null,
    ],
    ['title' => 'Jadwal & Pengiriman', 'route' => 'admin.jadwal', 'icon' => 'calendar', 'badge' => null],
    ['title' => 'Pelanggan', 'route' => 'admin.pelanggan', 'icon' => 'user', 'badge' => null],
    [
      'title' => 'Ulasan',
      'route' => 'admin.ulasan',
      'icon' => 'star',
      'badge' => ($adminMenuCounts['reviews'] ?? 0) > 0 ? (string) $adminMenuCounts['reviews'] : null,
    ],
    ['title' => 'Laporan', 'route' => 'admin.laporan', 'icon' => 'chart', 'badge' => null],
    ['title' => 'Pengaturan', 'route' => 'admin.pengaturan', 'icon' => 'gear', 'badge' => null],
  ];
@endphp

<aside id="admin-side" class="admin-sidebar-shell">
  <div class="admin-side-brand">
    <div class="admin-brand-text">
      <strong class="admin-brand-name">Mina Cikal</strong>
      <span class="admin-brand-role">Admin dashboard</span>
    </div>
    <button
      type="button"
      class="admin-sidebar-close-btn"
      id="admin-sidebar-close-btn"
      aria-label="Tutup menu navigasi"
    >
      &times;
    </button>
  </div>

  <nav aria-label="Menu dashboard" class="admin-side-nav">
    @foreach ($menuItems as $item)
      @php
        $isCurrent = request()->routeIs($item['route'] . '*');
      @endphp
      <a class="admin-nav-item {{ $isCurrent ? 'active' : '' }}" href="{{ route($item['route']) }}" @if($isCurrent) aria-current="page" @endif>
        <span class="admin-nav-icon">{!! svg_icon($item['icon']) !!}</span>
        <span class="admin-nav-label">{{ $item['title'] }}</span>
        @if (!empty($item['badge']))
          <span class="admin-nav-badge" @if(!empty($item['badgeId'])) id="{{ $item['badgeId'] }}" @endif>{{ $item['badge'] }}</span>
        @elseif (!empty($item['badgeId']))
          <span class="admin-nav-badge" id="{{ $item['badgeId'] }}" hidden>0</span>
        @endif
      </a>
    @endforeach
  </nav>

  <div class="admin-side-footer">
    <div class="admin-side-user">
      <span class="admin-user-avatar">{!! svg_icon('user') !!}</span>
      <div class="admin-user-info">
        <strong class="admin-user-title">Pemilik Mina Cikal</strong>
        <span class="admin-user-sub">Administrator</span>
      </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="admin-logout-btn" title="Keluar dari admin" aria-label="Keluar dari admin">
        {!! svg_icon('arrow') !!}
      </button>
    </form>
  </div>
</aside>
