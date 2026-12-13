@php
  $stockInfo = product_stock_status($product, $lowStockThreshold ?? 1000);
  $detailHref = route('produk.show', $product['code'] ?? $product['id']);
  $isFav = in_array($product['id'], $favoriteIds ?? [], true);
  $favTitle = $isFav ? 'Hapus dari favorit' : 'Tambah ke favorit';
  $typeLabel = format_jenis($product['type'] ?? 'mutiara');
  $sizeLabel = format_size($product['sizeMinCm'] ?? 0, $product['sizeMaxCm'] ?? 0);
@endphp

<article
  class="pcard"
  data-product-id="{{ $product['id'] }}"
  data-product-type="{{ $product['type'] }}"
  data-product-bak="{{ $product['bakNumber'] }}"
  data-product-size="{{ $product['sizeMinCm'] }}-{{ $product['sizeMaxCm'] }} cm"
>
  <a class="pcard__media" href="{{ $detailHref }}" aria-label="{{ $typeLabel }} Bak {{ $product['bakNumber'] }}">
    <img class="photo" src="{{ product_image_url($product) }}" alt="{{ $typeLabel }} Bak {{ $product['bakNumber'] }}" loading="lazy" />
    <span class="pcard__badges">
      <span class="badge {{ $stockInfo['badgeClass'] }}">{{ $stockInfo['label'] }}</span>
    </span>
    <button
      type="button"
      class="pcard__fav-btn {{ $isFav ? 'is-active' : '' }}"
      data-fav-id="{{ $product['id'] }}"
      title="{{ $favTitle }}"
      aria-label="Favorit"
    >
      {!! svg_icon('heart') !!}
    </button>
  </a>

  <div class="pcard__body">
    <div class="pcard__info">
      <h3 class="pcard__title">{{ $typeLabel }}</h3>
      <p class="pcard__size">Bak {{ $product['bakNumber'] }} · {{ $sizeLabel }}</p>
    </div>

    <div class="pcard__footer">
      <div class="pcard__price-stock">
        <p class="pcard__price">
          <strong>{{ format_rupiah($product['pricePerFish']) }}</strong>
          <span class="muted">/ ekor</span>
        </p>
        <p class="pcard__stock">Stok {{ format_num($product['stockCount']) }} ekor</p>
      </div>

      <a
        class="pcard__action-btn"
        href="{{ $detailHref }}"
        title="Lihat Detail {{ $typeLabel }} Bak {{ $product['bakNumber'] }}"
        aria-label="Lihat Detail {{ $typeLabel }} Bak {{ $product['bakNumber'] }}"
      >
        {!! svg_icon('arrow') !!}
      </a>
    </div>
  </div>
</article>
