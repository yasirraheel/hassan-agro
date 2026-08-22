@php
  /** @var \App\Models\Product $p */
  $productSlug = $p->slug ?? (string) $p->id;
  $imgUrl    = $p->image ? asset('images/products/' . $p->image) : asset('images/products/no-image.png');
  $descShort = \Illuminate\Support\Str::limit(strip_tags($p->note ?? ''), 600);
  $minPrice  = (float) ($p->display_price ?? ($p->price ?? 0));
  $variants  = $p->relationLoaded('variants') ? $p->variants : collect($p->variants ?? []);
  $variants  = collect($variants);
  $variantPayload = $variants->map(function($v) use ($currency) {
    $final = (float) ($v->display_price ?? ($v->price ?? 0));
    return [
      'id' => (int) ($v->id ?? 0),
      'name' => (string) ($v->name ?? ''),
      'price' => (float) ($v->price ?? 0),
      'display_price' => $final,
      'display_price_formatted' => $currency . number_format($final, 2, '.', ','),
      'image' => !empty($v->image) ? asset('images/products/' . $v->image) : null,
      'stock' => (int) max(0, $v->stock ?? $v->qty ?? 0),
    ];
  })->values();
  $productStock = $variants->isEmpty() ? (int) max(0, $p->stock ?? 0) : null;

  $allowOverselling = isset($s) ? (bool) ($s->allow_overselling ?? true) : true;
  if ($allowOverselling) {
    $isAvailable = true;
    $availabilityLabel = null;
  } else {
    if ($variants->isEmpty()) {
      $isAvailable = $productStock !== null && $productStock > 0;
      $availabilityLabel = $productStock !== null ? ($productStock > 0 ? __('messages.X_in_stock', ['count' => $productStock]) : __('messages.OutOfStock')) : null;
    } else {
      $isAvailable = $variantPayload->contains(fn($v) => ($v['stock'] ?? 0) > 0);
      $availabilityLabel = $isAvailable ? __('messages.InStock') : __('messages.OutOfStock');
    }
  }
  $detailUrl = route('store.product.show', $p->code ?: $p->id);
@endphp
<div class="card product-card border-0 rounded-4 shadow-sm h-100 position-relative">
  {{-- The Main Clickable Anchor covering Media & Card Body --}}
  <a href="{{ $detailUrl }}" class="product-card-link text-decoration-none text-reset d-flex flex-column h-100" style="cursor: pointer;">
    <div class="product-media ratio ratio-1x1 position-relative rounded-top-4 overflow-hidden bg-light">
      <div class="d-flex align-items-center justify-content-center w-100 h-100 p-2">
        <img src="{{ $imgUrl }}" class="img-fluid object-fit-contain w-100 h-100" alt="{{ $p->name }}" style="max-height: 100%;">
      </div>
    </div>

    <div class="card-body p-3">
      <h6 class="product-title text-truncate mb-1 fw-semibold text-dark" title="{{ $p->name }}">
        {{ $p->name }}
      </h6>
      <div class="product-price fw-bold text-dark">
        {{ $currency }}{{ number_format($minPrice, 2, '.', ',') }}
      </div>
      @if($availabilityLabel !== null)
        <div class="small mt-1 {{ $isAvailable ? 'text-success' : 'text-danger' }}">
          {{ $availabilityLabel }}
        </div>
      @endif
    </div>
  </a>

  {{-- Top Right Eye Action Button --}}
  <div class="icon-stack position-absolute top-0 end-0 m-2" style="z-index: 10;">
    <a href="{{ $detailUrl }}"
       class="btn btn-light btn-sm rounded-circle shadow"
       title="View Details">
      <i class="bi bi-eye"></i>
    </a>
  </div>

  {{-- Bottom Footer with Add to Cart --}}
  <div class="card-footer bg-white border-0 pt-0 pb-3 px-3 position-relative" style="z-index: 10;">
    <div class="d-grid">
      <button type="button"
              class="btn btn-sm btn-primary w-100 js-add-to-cart {{ !$isAvailable ? 'disabled' : '' }}"
              @if(!$isAvailable) disabled @endif
              data-out-of-stock="{{ $isAvailable ? '0' : '1' }}"
              data-id="{{ $p->id }}"
              data-slug="{{ $productSlug }}"
              data-name="{{ e($p->name) }}"
              data-price="{{ number_format($minPrice, 2, '.', '') }}"
              data-image="{{ $imgUrl }}"
              data-currency="{{ $currency }}"
              data-qty="1"
              data-product-id="{{ $p->id }}"
              data-product-image="{{ $imgUrl }}"
              data-variants='@json($variantPayload)'
              data-stock="{{ $productStock !== null ? $productStock : '' }}">
        <i class="bi bi-cart-plus"></i> {{ __('messages.AddToCart') }}
      </button>
      <div class="small mt-2 js-add-status text-muted" style="min-height:1.25rem;"></div>
    </div>
  </div>
</div>
