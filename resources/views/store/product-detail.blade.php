{{-- resources/views/store/product-detail.blade.php --}}
@extends('layouts.store')

@section('content')
@php
  use Illuminate\Support\Str;

  /** @var \App\Models\Product $product */
  $primaryImg = $product->image ? asset('images/products/' . $product->image) : asset('images/products/no-image.png');
  $productSlug = $product->code ?: (string) $product->id;
  $variants = $product->relationLoaded('variants') ? $product->variants : collect($product->variants ?? []);
  $variants = collect($variants);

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

  $productStock = $variants->isEmpty() ? (int) max(0, $product->stock ?? 0) : null;
  $allowOverselling = isset($s) ? (bool) ($s->allow_overselling ?? true) : true;
  
  if ($allowOverselling) {
    $isAvailable = true;
    $availabilityLabel = __('messages.InStock');
  } else {
    if ($variants->isEmpty()) {
      $isAvailable = $productStock !== null && $productStock > 0;
      $availabilityLabel = $productStock !== null ? ($productStock > 0 ? __('messages.X_in_stock', ['count' => $productStock]) : __('messages.OutOfStock')) : null;
    } else {
      $isAvailable = $variantPayload->contains(fn($v) => ($v['stock'] ?? 0) > 0);
      $availabilityLabel = $isAvailable ? __('messages.InStock') : __('messages.OutOfStock');
    }
  }

  $baseDisplayPrice = (float) ($product->display_price ?? ($product->price ?? 0));

  // Extract technical subtitle if present
  $rawNote = $product->note ?? '';
  $technicalFormula = '';
  if (preg_match('/Technical Content:?\s*([^\n\r<]+)/i', $rawNote, $tm)) {
      $technicalFormula = trim($tm[1]);
  } elseif (preg_match('/تکنیکی مواد:?\s*([^\n\r<]+)/u', $rawNote, $tm)) {
      $technicalFormula = trim($tm[1]);
  }
@endphp

<div class="container py-4">
  {{-- Breadcrumbs --}}
  <nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb mb-0 small">
      <li class="breadcrumb-item"><a href="{{ route('store.index') }}" class="text-decoration-none text-muted"><i class="bi bi-house-door me-1"></i>{{ __('messages.Home') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('store.shop') }}" class="text-decoration-none text-muted">{{ __('messages.Shop') }}</a></li>
      @if($product->category)
        <li class="breadcrumb-item"><a href="{{ route('store.shop', ['category' => $product->category->id]) }}" class="text-decoration-none text-muted">{{ $product->category->name }}</a></li>
      @endif
      <li class="breadcrumb-item active text-truncate fw-semibold" aria-current="page" style="max-width: 250px;">{{ $product->name }}</li>
    </ol>
  </nav>

  {{-- Main Product Card Section --}}
  <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-5">
    <div class="card-body p-4 p-lg-5">
      <div class="row g-4 g-lg-5 align-items-start">
        
        {{-- Left Column: Product Gallery --}}
        <div class="col-lg-6">
          <div class="product-gallery position-relative">
            {{-- Main Image Showcase --}}
            <div class="main-image-container ratio ratio-1x1 rounded-4 overflow-hidden shadow-sm border bg-light d-flex align-items-center justify-content-center mb-3">
              <img id="mainProductImage" src="{{ $primaryImg }}" class="img-fluid object-fit-contain p-3" alt="{{ $product->name }}" style="max-height: 480px; transition: transform 0.3s ease;">
              
              {{-- Corner Badges --}}
              <div class="position-absolute top-0 start-0 m-3 d-flex flex-column align-items-start gap-2 pointer-events-none" style="z-index: 5; width: auto !important; height: auto !important;">
                @if($isAvailable)
                  <span class="badge bg-success bg-opacity-90 px-3 py-2 rounded-pill shadow-sm text-nowrap"><i class="bi bi-check-circle me-1"></i>{{ $availabilityLabel }}</span>
                @else
                  <span class="badge bg-danger bg-opacity-90 px-3 py-2 rounded-pill shadow-sm text-nowrap"><i class="bi bi-x-circle me-1"></i>{{ __('messages.OutOfStock') }}</span>
                @endif

                @if(!empty($product->discount) && (float)$product->discount > 0)
                  <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm fw-bold text-nowrap">
                    <i class="bi bi-tag-fill me-1"></i>
                    @if((string)$product->discount_method === '1')
                      -{{ (float)$product->discount }}% OFF
                    @else
                      -{{ $currency }}{{ number_format((float)$product->discount, 2) }} OFF
                    @endif
                  </span>
                @endif
              </div>
            </div>

            {{-- Thumbnails Gallery (if variants or extra images exist) --}}
            @if($variants->isNotEmpty())
              <div class="d-flex gap-2 overflow-x-auto pb-2 custom-scrollbar">
                <button type="button" class="btn p-1 border rounded-3 active js-gallery-thumb" data-img-src="{{ $primaryImg }}" style="width: 70px; height: 70px; flex-shrink: 0;">
                  <img src="{{ $primaryImg }}" class="w-100 h-100 object-fit-cover rounded-2" alt="{{ $product->name }}">
                </button>
                @foreach($variants as $v)
                  @if(!empty($v->image))
                    @php $vImg = asset('images/products/' . $v->image); @endphp
                    <button type="button" class="btn p-1 border rounded-3 js-gallery-thumb" data-img-src="{{ $vImg }}" style="width: 70px; height: 70px; flex-shrink: 0;">
                      <img src="{{ $vImg }}" class="w-100 h-100 object-fit-cover rounded-2" alt="{{ $v->name }}">
                    </button>
                  @endif
                @endforeach
              </div>
            @endif
          </div>
        </div>

        {{-- Right Column: Product Info & Purchase Options --}}
        <div class="col-lg-6">
          <div class="product-details ps-lg-3">
            
            {{-- Category & Brand Tags --}}
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              @if($product->category)
                <a href="{{ route('store.shop', ['category' => $product->category->id]) }}" class="badge text-decoration-none bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-semibold">
                  <i class="bi bi-grid-fill me-1"></i>{{ $product->category->name }}
                </a>
              @endif
              @if($product->brand)
                <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 rounded-pill fw-semibold">
                  <i class="bi bi-patch-check-fill me-1"></i>{{ $product->brand->name }}
                </span>
              @endif
              <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                SKU: <strong class="ms-1">{{ $product->code ?: 'N/A' }}</strong>
              </span>
            </div>

            {{-- Product Title --}}
            <h1 class="h2 fw-bold text-dark mb-2">{{ $product->name }}</h1>

            {{-- Technical Formula / Active Ingredients Subtitle --}}
            @if(!empty($technicalFormula))
              <div class="p-2 px-3 mb-3 bg-light rounded-3 border-start border-4 border-success text-success fw-medium small">
                <i class="bi bi-shield-check me-1"></i> <strong>Active Formula:</strong> {{ $technicalFormula }}
              </div>
            @endif

            {{-- Price Display --}}
            <div class="price-section d-flex align-items-baseline gap-3 my-3">
              <span class="h1 fw-bolder text-primary mb-0" id="selectedProductPrice">
                {{ $currency }}{{ number_format($baseDisplayPrice, 2, '.', ',') }}
              </span>
              @if(!empty($product->discount) && (float)$product->discount > 0)
                <span class="text-muted text-decoration-line-through fs-5">
                  {{ $currency }}{{ number_format((float)$product->price, 2, '.', ',') }}
                </span>
              @endif
              <span class="badge bg-light text-muted border small">Inclusive of all taxes</span>
            </div>

            <hr class="my-3 text-muted opacity-25">

            {{-- Variant Selector (if product has size variants) --}}
            @if($variants->isNotEmpty())
              <div class="mb-4">
                <label class="form-label fw-bold text-dark d-flex justify-content-between">
                  <span>Select Packaging / Packing:</span>
                  <span class="text-muted small" id="selectedVariantNameLabel">{{ $variants->first()->name }}</span>
                </label>
                <div class="d-flex flex-wrap gap-2" id="variantSelectorGroup">
                  @foreach($variantPayload as $idx => $v)
                    <button type="button" 
                            class="btn btn-outline-primary rounded-pill px-3 py-2 variant-pill-btn {{ $idx === 0 ? 'active fw-bold' : '' }}"
                            data-variant-id="{{ $v['id'] }}"
                            data-variant-name="{{ $v['name'] }}"
                            data-variant-price="{{ $v['display_price'] }}"
                            data-variant-price-formatted="{{ $v['display_price_formatted'] }}"
                            data-variant-image="{{ $v['image'] }}"
                            data-variant-stock="{{ $v['stock'] }}">
                      {{ $v['name'] }}
                      <span class="badge bg-white text-primary border ms-1">{{ $v['display_price_formatted'] }}</span>
                    </button>
                  @endforeach
                </div>
              </div>
            @endif

            {{-- Quantity Stepper & Packaging Weight Row --}}
            <div class="row g-3 align-items-center mb-4">
              <div class="col-auto">
                <label class="form-label fw-bold text-dark mb-1 d-block">Quantity:</label>
                <div class="input-group flex-nowrap shadow-sm rounded-pill overflow-hidden border" style="width: 135px;">
                  <button class="btn btn-light px-3 border-0" type="button" id="btnQtyMinus"><i class="bi bi-dash-lg"></i></button>
                  <input type="number" id="inputProductQty" class="form-control text-center fw-bold fs-6 qty-no-spinners border-0 bg-white p-0" value="1" min="1" max="999" style="width: 45px;">
                  <button class="btn btn-light px-3 border-0" type="button" id="btnQtyPlus"><i class="bi bi-plus-lg"></i></button>
                </div>
              </div>
              @if($product->weight > 0)
                <div class="col-auto align-self-end pb-1">
                  <div class="p-2 px-3 bg-light rounded-pill border text-muted small d-inline-flex align-items-center gap-1">
                    <i class="bi bi-box-seam text-primary"></i> Packaging Wt: <strong class="text-dark">{{ (float)$product->weight }}g</strong>
                  </div>
                </div>
              @endif
            </div>

            {{-- Action Buttons (Add to Cart, Buy Now, WhatsApp Inquiry) --}}
            <div class="d-flex flex-column gap-2 mb-4">
              <div class="d-grid d-md-flex gap-2">
                <button type="button" 
                        class="btn btn-primary btn-lg flex-grow-1 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2 js-detail-add-to-cart {{ !$isAvailable ? 'disabled' : '' }}"
                        @if(!$isAvailable) disabled @endif
                        id="btnDetailAddToCart">
                  <i class="bi bi-cart-plus-fill fs-5"></i> 
                  <span class="fw-semibold">{{ __('messages.AddToCart') }}</span>
                </button>
                
                <button type="button" 
                        class="btn btn-dark btn-lg flex-grow-1 rounded-pill shadow-sm d-flex align-items-center justify-content-center gap-2 {{ !$isAvailable ? 'disabled' : '' }}"
                        @if(!$isAvailable) disabled @endif
                        id="btnDetailBuyNow">
                  <i class="bi bi-lightning-charge-fill text-warning fs-5"></i> 
                  <span class="fw-semibold">Buy Now</span>
                </button>
              </div>

              {{-- WhatsApp Quick Order / Consultation Button --}}
              @php
                $waText = urlencode("Hello Hassan Agro Chemicals, I would like to order: " . $product->name . " (Price: " . $currency . number_format($baseDisplayPrice, 2) . ") Link: " . url()->current());
                $waPhone = !empty($s->contact_phone) ? preg_replace('/[^0-9]/', '', $s->contact_phone) : '923000000000';
              @endphp
              <a href="https://api.whatsapp.com/send?phone={{ $waPhone }}&text={{ $waText }}" 
                 target="_blank" 
                 class="btn btn-outline-success rounded-pill d-flex align-items-center justify-content-center gap-2 py-2 mt-1 shadow-sm">
                <i class="bi bi-whatsapp fs-5 text-success"></i> 
                <span>Order or Consult via WhatsApp</span>
              </a>
            </div>

            {{-- Trust & Quality Badges --}}
            <div class="row g-3 p-3 bg-light rounded-4 border">
              <div class="col-6 d-flex align-items-center gap-2">
                <div class="rounded-circle bg-success bg-opacity-10 p-2 text-success d-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                  <i class="bi bi-shield-check fs-5"></i>
                </div>
                <div class="small lh-sm">
                  <strong class="d-block text-dark">100% Genuine</strong>
                  <span class="text-muted">Direct manufacturer seal</span>
                </div>
              </div>
              <div class="col-6 d-flex align-items-center gap-2">
                <div class="rounded-circle bg-primary bg-opacity-10 p-2 text-primary d-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                  <i class="bi bi-truck fs-5"></i>
                </div>
                <div class="small lh-sm">
                  <strong class="d-block text-dark">Fast Delivery</strong>
                  <span class="text-muted">Safe nationwide shipping</span>
                </div>
              </div>
            </div>

          </div>
        </div>

      </div>
    </div>
  </div>

  {{-- Comprehensive Technical Description, Mode of Action & Application Tables --}}
  <div class="card border-0 rounded-4 shadow-sm overflow-hidden mb-5">
    <div class="card-header bg-white border-bottom p-0">
      <ul class="nav nav-tabs nav-fill border-0" id="productDetailTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active py-3 fw-bold border-0 border-bottom border-3 border-primary" id="description-tab" data-bs-toggle="tab" data-bs-target="#description-tab-pane" type="button" role="tab" aria-selected="true">
            <i class="bi bi-file-text-fill me-2 text-primary"></i>Overview & Mode of Action (تفصیلات اور طریقۂ عمل)
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link py-3 fw-bold border-0 text-muted" id="usage-tab" data-bs-toggle="tab" data-bs-target="#usage-tab-pane" type="button" role="tab" aria-selected="false">
            <i class="bi bi-droplet-half me-2 text-success"></i>Application & Safety (استعمال اور حفاظتی تدابیر)
          </button>
        </li>
      </ul>
    </div>
    
    <div class="card-body p-4 p-lg-5">
      <div class="tab-content" id="productDetailTabsContent">
        
        {{-- Description Tab --}}
        <div class="tab-pane fade show active" id="description-tab-pane" role="tabpanel" tabindex="0">
          <div class="product-description-content fs-6 text-dark" style="line-height: 1.8;">
            @if(!empty($product->note))
              {!! $product->note !!}
            @else
              <p class="text-muted">Detailed technical description and mode of action for <strong>{{ $product->name }}</strong> are being updated.</p>
            @endif
          </div>
        </div>

        {{-- Usage & Safety Tab --}}
        <div class="tab-pane fade" id="usage-tab-pane" role="tabpanel" tabindex="0">
          <div class="row g-4">
            <div class="col-lg-6">
              <div class="p-4 rounded-4 bg-light border h-100">
                <h5 class="fw-bold text-success mb-3"><i class="bi bi-droplet-fill me-2"></i>General Spray & Dilution Guidelines</h5>
                <ul class="list-unstyled d-flex flex-column gap-3 mb-0 text-secondary">
                  <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-check2-circle text-success fs-5"></i>
                    <span>Always ensure clean water is used for solution preparation (100–120 Liters per acre recommended for standard field crops).</span>
                  </li>
                  <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-check2-circle text-success fs-5"></i>
                    <span>Apply during morning or late afternoon hours to avoid high temperatures and ensure maximum absorption.</span>
                  </li>
                  <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-check2-circle text-success fs-5"></i>
                    <span>Observe the Pre-Harvest Interval (PHI) specified for the crop before harvesting.</span>
                  </li>
                </ul>
              </div>
            </div>

            <div class="col-lg-6">
              <div class="p-4 rounded-4 bg-light border h-100">
                <h5 class="fw-bold text-warning text-dark mb-3"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Safety & Handling Precautions</h5>
                <ul class="list-unstyled d-flex flex-column gap-3 mb-0 text-secondary">
                  <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-shield-exclamation text-warning fs-5"></i>
                    <span>Wear protective equipment including gloves, mask, and safety goggles while mixing and spraying.</span>
                  </li>
                  <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-shield-exclamation text-warning fs-5"></i>
                    <span>Keep packaging tightly sealed and stored in a cool, dry place out of reach of children and animals.</span>
                  </li>
                  <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-shield-exclamation text-warning fs-5"></i>
                    <span>Empty containers must be triple-rinsed and disposed of in accordance with local environmental regulations.</span>
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  {{-- Related Products Section --}}
  @if($relatedProducts->isNotEmpty())
    <div class="related-products-section mt-5 mb-4">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
          <h3 class="fw-bold text-dark mb-1">Related Agricultural Solutions</h3>
          <p class="text-muted small mb-0">Recommended products from the same category</p>
        </div>
        <a href="{{ route('store.shop', ['category' => $product->category_id]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
          View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>

      <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
        @foreach($relatedProducts as $rp)
          <div class="col">
            @include('store.partials.product-card', ['p' => $rp, 'currency' => $currency])
          </div>
        @endforeach
      </div>
    </div>
  @endif

</div>

{{-- Dynamic JavaScript for Variant Switching, Gallery Thumbnail Swap, and Cart Integration --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
  const mainImage = document.getElementById('mainProductImage');
  const priceDisplay = document.getElementById('selectedProductPrice');
  const qtyInput = document.getElementById('inputProductQty');
  const btnQtyMinus = document.getElementById('btnQtyMinus');
  const btnQtyPlus = document.getElementById('btnQtyPlus');
  const btnAddToCart = document.getElementById('btnDetailAddToCart');
  const btnBuyNow = document.getElementById('btnDetailBuyNow');
  const variantPills = document.querySelectorAll('.variant-pill-btn');
  const variantNameLabel = document.getElementById('selectedVariantNameLabel');
  const thumbs = document.querySelectorAll('.js-gallery-thumb');

  const baseProduct = {
    id: {{ $product->id }},
    code: "{{ $product->code }}",
    name: "{{ addslashes($product->name) }}",
    image: "{{ $primaryImg }}",
    price: {{ $baseDisplayPrice }},
    currency: "{{ $currency }}",
    stock: {{ $productStock !== null ? $productStock : 999 }},
    selectedVariant: null
  };

  const variantsData = @json($variantPayload);

  // Initialize selected variant if exists
  if (variantsData && variantsData.length > 0) {
    baseProduct.selectedVariant = variantsData[0];
  }

  // Quantity Stepper Handlers
  if (btnQtyMinus && qtyInput) {
    btnQtyMinus.addEventListener('click', function() {
      let val = parseInt(qtyInput.value, 10) || 1;
      if (val > 1) {
        qtyInput.value = val - 1;
      }
    });
  }

  if (btnQtyPlus && qtyInput) {
    btnQtyPlus.addEventListener('click', function() {
      let val = parseInt(qtyInput.value, 10) || 1;
      if (val < 999) {
        qtyInput.value = val + 1;
      }
    });
  }

  // Gallery Thumbnail Click
  thumbs.forEach(function(thumb) {
    thumb.addEventListener('click', function() {
      thumbs.forEach(t => t.classList.remove('active', 'border-primary'));
      this.classList.add('active', 'border-primary');
      const src = this.getAttribute('data-img-src');
      if (src && mainImage) {
        mainImage.src = src;
      }
    });
  });

  // Variant Pill Click
  variantPills.forEach(function(pill) {
    pill.addEventListener('click', function() {
      variantPills.forEach(p => p.classList.remove('active', 'fw-bold'));
      this.classList.add('active', 'fw-bold');

      const vId = parseInt(this.getAttribute('data-variant-id'), 10);
      const vName = this.getAttribute('data-variant-name');
      const vPrice = parseFloat(this.getAttribute('data-variant-price'));
      const vPriceFormatted = this.getAttribute('data-variant-price-formatted');
      const vImage = this.getAttribute('data-variant-image');
      const vStock = parseInt(this.getAttribute('data-variant-stock'), 10);

      baseProduct.selectedVariant = {
        id: vId,
        name: vName,
        price: vPrice,
        display_price: vPrice,
        display_price_formatted: vPriceFormatted,
        image: vImage,
        stock: vStock
      };

      if (priceDisplay && vPriceFormatted) {
        priceDisplay.textContent = vPriceFormatted;
      }

      if (variantNameLabel) {
        variantNameLabel.textContent = vName;
      }

      if (vImage && mainImage) {
        mainImage.src = vImage;
      }
    });
  });

  // Function to Add Item to Existing Store Cart (CartLS)
  function addToCart(redirectToCheckout = false) {
    const qty = parseInt(qtyInput.value, 10) || 1;
    const isVar = baseProduct.selectedVariant !== null;

    const cartItem = {
      id: isVar ? (baseProduct.id + '-' + baseProduct.selectedVariant.id) : String(baseProduct.id),
      name: isVar ? (baseProduct.name + ' (' + baseProduct.selectedVariant.name + ')') : baseProduct.name,
      price: Number(isVar ? baseProduct.selectedVariant.price : baseProduct.price) || 0,
      image: (isVar && baseProduct.selectedVariant.image) ? baseProduct.selectedVariant.image : baseProduct.image,
      slug: baseProduct.code || '',
      currency: baseProduct.currency || '$',
    };

    const itemStock = isVar ? baseProduct.selectedVariant.stock : baseProduct.stock;
    if (itemStock !== undefined && itemStock !== null) {
      cartItem.stock = itemStock;
    }

    try {
      if (typeof CartLS !== 'undefined' && CartLS.add) {
        CartLS.add(cartItem, qty);
      }

      // Open mini-cart offcanvas if present
      const miniCartEl = document.getElementById('miniCart');
      if (miniCartEl && typeof bootstrap !== 'undefined' && bootstrap.Offcanvas && !redirectToCheckout) {
        const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(miniCartEl);
        if (offcanvas) {
          offcanvas.show();
        }
      }

      if (redirectToCheckout) {
        const CHECKOUT_URL = "{{ route('checkout') }}";
        if (window.__LOGGED_IN__) {
          window.location.href = CHECKOUT_URL;
        } else {
          const authModal = document.getElementById('authModal');
          if (authModal && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(authModal).show();
          } else {
            window.location.href = "{{ route('store.login.show') }}";
          }
        }
      } else {
        // Visual button feedback
        if (btnAddToCart) {
          const origHtml = btnAddToCart.innerHTML;
          btnAddToCart.innerHTML = '<i class="bi bi-check2-circle fs-5"></i> Added to Cart!';
          btnAddToCart.classList.remove('btn-primary');
          btnAddToCart.classList.add('btn-success');
          setTimeout(() => {
            btnAddToCart.innerHTML = origHtml;
            btnAddToCart.classList.remove('btn-success');
            btnAddToCart.classList.add('btn-primary');
          }, 1200);
        }
      }
    } catch(err) {
      console.error("Failed to add to CartLS:", err);
    }
  }

  if (btnAddToCart) {
    btnAddToCart.addEventListener('click', function() {
      addToCart(false);
    });
  }

  if (btnBuyNow) {
    btnBuyNow.addEventListener('click', function() {
      addToCart(true);
    });
  }

});
</script>

<style>
/* Description Styling enhancements for Urdu & Tables */
.product-description-content table {
  width: 100% !important;
  border-collapse: collapse !important;
  margin: 1.5rem 0 !important;
  border-radius: 0.75rem !important;
  overflow: hidden !important;
  border: 1px solid #dee2e6 !important;
}

.product-description-content th,
.product-description-content td {
  padding: 0.75rem 1rem !important;
  border: 1px solid #e9ecef !important;
  vertical-align: middle !important;
}

.product-description-content th {
  background-color: #f8f9fa !important;
  font-weight: 600 !important;
}

.product-description-content img {
  max-width: 100% !important;
  height: auto !important;
  border-radius: 1rem !important;
  margin: 1.5rem auto !important;
  display: block !important;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08) !important;
}

.variant-pill-btn.active {
  background-color: var(--brand, #6c5ce7) !important;
  color: #fff !important;
  border-color: var(--brand, #6c5ce7) !important;
}

.variant-pill-btn.active .badge {
  background-color: #fff !important;
  color: var(--brand, #6c5ce7) !important;
}

/* Hide native up/down number spin buttons */
input[type=number].qty-no-spinners::-webkit-inner-spin-button,
input[type=number].qty-no-spinners::-webkit-outer-spin-button {
  -webkit-appearance: none !important;
  margin: 0 !important;
}
input[type=number].qty-no-spinners {
  -moz-appearance: textfield !important;
  appearance: textfield !important;
}
</style>
@endsection
