@extends('layouts.store')

@section('content')

@php
  /** @var \App\Models\StoreSetting $s */
  $currency      = $currency ?? ($s->currency_code ?? '$');
  $nlBtn         = __('messages.Subscribe');
  /** @var \Illuminate\Support\Collection $banners */
  $byPos         = collect($banners ?? [])->groupBy('position');
  $whatsappNum   = preg_replace('/[^0-9]/', '', $s->contact_phone ?? '923367663074');

  $categoryIconMap = [
      'herbicides' => 'bi-flower2',
      'fungicides' => 'bi-shield-check',
      'insecticides' => 'bi-bug',
      'micronutrients' => 'bi-droplet-half',
      'seeds' => 'bi-tree',
      'granules' => 'bi-grid-3x3-gap',
  ];
@endphp

@include('store.partials.homepage-styles')

<div class="store-homepage">

  {{-- ===== HERO BANNER SECTION ===== --}}
  <section class="hero py-5 py-lg-6 position-relative overflow-hidden" style="background: radial-gradient(1200px 360px at 15% 40%, rgba(16, 185, 129, 0.12) 0%, transparent 60%), radial-gradient(900px 300px at 85% 60%, rgba(245, 158, 11, 0.10) 0%, transparent 55%), linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);">
    <div class="container position-relative" style="z-index: 2;">
      <div class="row align-items-center g-4 g-lg-5">
        <div class="col-lg-7">
          <div class="d-inline-flex align-items-center gap-2 px-3 py-1 mb-3 rounded-pill bg-success bg-opacity-10 border border-success border-opacity-25 text-success small fw-semibold">
            <i class="bi bi-patch-check-fill"></i> 100% Genuine Agricultural Chemicals & Formulations
          </div>
          <h1 class="display-5 fw-extrabold mb-3 text-dark" style="letter-spacing: -0.5px; line-height: 1.2;">
            {{ $s->hero_title ?? 'Premium Agricultural Chemicals & Crop Protection' }}
          </h1>
          <p class="lead text-muted mb-4 fs-6" style="line-height: 1.7;">
            {{ $s->hero_subtitle ?? 'High-Performance Fertilizers, Pesticides, Herbicides & Seed Care for Maximum Crop Yield in Ahmedpur East and Across Pakistan.' }}
          </p>

          {{-- Hero Real-Time Search Bar (App-Style) --}}
          <div class="hero-search-box p-2 mb-3 bg-white rounded-pill shadow-lg border border-primary border-opacity-25 position-relative">
            <div class="d-flex align-items-center">
              <div class="ps-3 pe-2 text-primary fs-5"><i class="bi bi-search"></i></div>
              <input type="text"
                     class="form-control border-0 shadow-none hero-search-input fs-6"
                     placeholder="Search 100+ Formulations, Urea, Fertilizers, Seeds, Brands..."
                     autocomplete="off"
                     onclick="window.openElasticSearch(this.value)"
                     onfocus="window.openElasticSearch(this.value)">
              <button class="btn btn-primary rounded-pill px-4 py-2 fw-bold d-flex align-items-center gap-2 shadow-sm"
                      onclick="window.openElasticSearch()">
                <span class="d-none d-sm-inline">Search</span> <i class="bi bi-arrow-right"></i>
              </button>
            </div>
          </div>

          {{-- Quick Popular Tags under Hero Search --}}
          <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
            <span class="text-muted small fw-semibold me-1"><i class="bi bi-lightning-charge-fill text-warning"></i> Popular:</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Goldmix'); window.openElasticSearch('Goldmix');">Goldmix</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Safner'); window.openElasticSearch('Safner');">Safner</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Herbicides'); window.openElasticSearch('Herbicides');">Herbicides</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Insecticides'); window.openElasticSearch('Insecticides');">Insecticides</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Micronutrients'); window.openElasticSearch('Micronutrients');">Micronutrients</span>
            <span class="badge search-tag d-none d-md-inline-block" onclick="window.setElasticSearchQuery('Decker'); window.openElasticSearch('Decker');">Decker</span>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-3">
            <a href="{{ route('store.shop') }}" class="btn btn-primary btn-lg px-4 py-3 rounded-pill shadow-sm fw-bold d-inline-flex align-items-center gap-2">
              <i class="bi bi-cart3"></i> Explore All Products
            </a>
            @if(!empty($whatsappNum))
              <a href="https://wa.me/{{ $whatsappNum }}?text={{ urlencode('Hello Hassan Agro Chemicals, I need consultation regarding crop products.') }}" target="_blank" class="btn btn-outline-success btn-lg px-4 py-3 rounded-pill fw-bold d-inline-flex align-items-center gap-2">
                <i class="bi bi-whatsapp fs-5"></i> WhatsApp Consultation
              </a>
            @endif
          </div>

          {{-- Trust Highlights --}}
          <div class="row g-3 mt-4 pt-3 border-top">
            <div class="col-6 col-sm-4 d-flex align-items-center gap-2">
              <span class="btn btn-light btn-sm rounded-circle text-success"><i class="bi bi-shield-lock-fill"></i></span>
              <span class="small fw-semibold text-secondary">Original Seal Guarantee</span>
            </div>
            <div class="col-6 col-sm-4 d-flex align-items-center gap-2">
              <span class="btn btn-light btn-sm rounded-circle text-primary"><i class="bi bi-truck"></i></span>
              <span class="small fw-semibold text-secondary">Fast Farm Delivery</span>
            </div>
            <div class="col-12 col-sm-4 d-flex align-items-center gap-2">
              <span class="btn btn-light btn-sm rounded-circle text-warning"><i class="bi bi-award-fill"></i></span>
              <span class="small fw-semibold text-secondary">Expert Dosage Advice</span>
            </div>
          </div>
        </div>

        <div class="col-lg-5 text-center">
          <div class="position-relative rounded-4 overflow-hidden shadow-lg border border-2 border-white bg-white">
            @php
              $heroImg = $s->hero_image_path;
              $heroUrl = asset('images/products/66926290_goldmix.png');
              if (!empty($heroImg) && is_string($heroImg) && file_exists(public_path($heroImg))) {
                  $heroUrl = asset($heroImg);
              }
            @endphp
            <img class="img-fluid w-100 p-4" src="{{ $heroUrl }}" alt="Hassan Agro Chemicals" style="object-fit: contain; max-height: 420px; background: radial-gradient(circle, #f0fdf4 0%, #ffffff 70%);">
            <div class="position-absolute bottom-0 start-0 end-0 bg-dark bg-opacity-75 text-white p-3 backdrop-blur">
              <div class="fw-bold small">Certified Field-Proven Performance</div>
              <div class="text-white-50" style="font-size: 0.8rem;">Ahmedpur East • Bahawalpur • Punjab</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- ===== BROWSE BY CATEGORY SECTION ===== --}}
  @if(($categories ?? collect())->count())
    <section class="py-5 bg-light bg-opacity-50 border-bottom">
      <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
          <div>
            <span class="text-primary small fw-bold text-uppercase tracking-wider">Product Categories</span>
            <h2 class="h3 fw-bold text-dark mb-0">Browse By Category</h2>
          </div>
          <a href="{{ route('store.shop') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold">
            View All Categories <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>

        <div class="row g-3">
          @foreach($categories as $cat)
            @php
              $catKey = strtolower(trim($cat->name));
              $catIcon = $categoryIconMap[$catKey] ?? 'bi-tag-fill';
            @endphp
            <div class="col-6 col-md-4 col-lg-2">
              <a href="{{ route('store.shop', ['category' => $cat->id]) }}" class="card border-0 rounded-4 shadow-sm text-decoration-none h-100 text-center p-3 category-hover-card bg-white transition-all">
                <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width: 54px; height: 54px;">
                  <i class="bi {{ $catIcon }} fs-4"></i>
                </div>
                <h6 class="fw-bold text-dark text-capitalize mb-1" style="font-size: 0.95rem;">{{ $cat->name }}</h6>
                <span class="badge bg-light text-muted border rounded-pill small">{{ $cat->products_count ?? 0 }} Items</span>
              </a>
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- ===== FEATURED BEST SELLERS SECTION ===== --}}
  @if(($featuredProducts ?? collect())->count())
    <section class="py-5 py-lg-6">
      <div class="container">
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-4">
          <div>
            <span class="text-success small fw-bold text-uppercase tracking-wider"><i class="bi bi-fire text-danger me-1"></i>Most Popular</span>
            <h2 class="h3 fw-bold text-dark mb-0">Featured Agro Products</h2>
          </div>
          <a class="btn btn-outline-primary rounded-pill px-3 fw-semibold" href="{{ route('store.shop') }}">
            {{ __('messages.ViewAll') }} <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>

        <div class="row g-3 g-md-4">
          @foreach($featuredProducts as $p)
            <div class="col-6 col-md-4 col-xl-3">
              @include('store.partials.product-card', ['p' => $p, 'currency' => $currency])
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- ===== CATEGORY SHOWCASE TABS (HERBICIDES, FUNGICIDES, INSECTICIDES, MICRONUTRIENTS) ===== --}}
  @if(!empty($categoryProducts))
    <section class="py-5 bg-light bg-opacity-50 border-top border-bottom">
      <div class="container">
        <div class="text-center max-w-700 mx-auto mb-4">
          <span class="text-primary small fw-bold text-uppercase tracking-wider">Specialized Crop Care</span>
          <h2 class="h3 fw-bold text-dark mb-2">Explore By Crop Category</h2>
          <p class="text-muted small mb-0">Select a category below to quickly view specialized solutions for weeds, pests, diseases, and crop nutrition.</p>
        </div>

        {{-- Nav Tabs --}}
        <ul class="nav nav-pills justify-content-center gap-2 mb-4 flex-wrap" id="categoryTab" role="tablist">
          @php $tabIndex = 0; @endphp
          @foreach($categories as $cat)
            @if(!empty($categoryProducts[$cat->id]) && $categoryProducts[$cat->id]->count())
              <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4 py-2 fw-semibold {{ $tabIndex === 0 ? 'active' : '' }}" 
                        id="tab-btn-{{ $cat->id }}" 
                        data-bs-toggle="pill" 
                        data-bs-target="#tab-pane-{{ $cat->id }}" 
                        type="button" 
                        role="tab" 
                        aria-controls="tab-pane-{{ $cat->id }}" 
                        aria-selected="{{ $tabIndex === 0 ? 'true' : 'false' }}">
                  {{ ucfirst($cat->name) }} ({{ $categoryProducts[$cat->id]->count() }})
                </button>
              </li>
              @php $tabIndex++; @endphp
            @endif
          @endforeach
        </ul>

        {{-- Tab Content Panes --}}
        <div class="tab-content" id="categoryTabContent">
          @php $paneIndex = 0; @endphp
          @foreach($categories as $cat)
            @if(!empty($categoryProducts[$cat->id]) && $categoryProducts[$cat->id]->count())
              <div class="tab-pane fade {{ $paneIndex === 0 ? 'show active' : '' }}" 
                   id="tab-pane-{{ $cat->id }}" 
                   role="tabpanel" 
                   aria-labelledby="tab-btn-{{ $cat->id }}" 
                   tabindex="0">
                <div class="row g-3 g-md-4">
                  @foreach($categoryProducts[$cat->id] as $p)
                    <div class="col-6 col-md-4 col-xl-3">
                      @include('store.partials.product-card', ['p' => $p, 'currency' => $currency])
                    </div>
                  @endforeach
                </div>
                <div class="text-center mt-4">
                  <a href="{{ route('store.shop', ['category' => $cat->id]) }}" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    View All {{ ucfirst($cat->name) }} Products <i class="bi bi-arrow-right ms-1"></i>
                  </a>
                </div>
              </div>
              @php $paneIndex++; @endphp
            @endif
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- ===== LATEST ARRIVALS SECTION ===== --}}
  @if(($latestProducts ?? collect())->count())
    <section class="py-5 py-lg-6">
      <div class="container">
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-4">
          <div>
            <span class="text-primary small fw-bold text-uppercase tracking-wider">New Additions</span>
            <h2 class="h3 fw-bold text-dark mb-0">Latest Product Arrivals</h2>
          </div>
          <a class="btn btn-outline-primary rounded-pill px-3 fw-semibold" href="{{ route('store.shop', ['sort' => 'latest']) }}">
            {{ __('messages.ViewAll') }} <i class="bi bi-arrow-right ms-1"></i>
          </a>
        </div>

        <div class="row g-3 g-md-4">
          @foreach($latestProducts as $p)
            <div class="col-6 col-md-4 col-xl-3">
              @include('store.partials.product-card', ['p' => $p, 'currency' => $currency])
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  {{-- ===== WHY CHOOSE HASSAN AGRO CHEMICALS ===== --}}
  <section class="py-5 bg-dark text-white rounded-4 mx-3 my-4 overflow-hidden position-relative" style="background: linear-gradient(135deg, #064e3b 0%, #0f172a 100%);">
    <div class="container py-3">
      <div class="text-center max-w-700 mx-auto mb-5">
        <span class="badge rounded-pill bg-success bg-opacity-25 text-success-emphasis border border-success border-opacity-50 px-3 py-2 mb-2">Our Promise to Farmers</span>
        <h2 class="h2 fw-bold text-white mb-2">Why Farmers Trust Hassan Agro Chemicals</h2>
        <p class="text-light text-opacity-75 mb-0">Serving the agricultural community in Ahmedpur East and Southern Punjab with verified efficacy and expert guidance.</p>
      </div>

      <div class="row g-4 text-center">
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3">
            <div class="rounded-circle bg-white bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
              <i class="bi bi-shield-check fs-2 text-warning"></i>
            </div>
            <h5 class="fw-bold text-white mb-2">100% Genuine Seals</h5>
            <p class="small text-light text-opacity-75 mb-0">Direct company-sourced authentic products with uncompromised quality standards.</p>
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3">
            <div class="rounded-circle bg-white bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
              <i class="bi bi-graph-up-arrow fs-2 text-success"></i>
            </div>
            <h5 class="fw-bold text-white mb-2">Max Yield Formulations</h5>
            <p class="small text-light text-opacity-75 mb-0">Scientifically targeted active ingredients engineered for maximum pest control and soil vigor.</p>
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3">
            <div class="rounded-circle bg-white bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
              <i class="bi bi-truck fs-2 text-info"></i>
            </div>
            <h5 class="fw-bold text-white mb-2">Fast Farm Delivery</h5>
            <p class="small text-light text-opacity-75 mb-0">Prompt local dispatch from Abbasia Chowk across Ahmedpur East and surrounding tehsils.</p>
          </div>
        </div>

        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3">
            <div class="rounded-circle bg-white bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
              <i class="bi bi-headset fs-2 text-primary"></i>
            </div>
            <h5 class="fw-bold text-white mb-2">Free Crop Consultation</h5>
            <p class="small text-light text-opacity-75 mb-0">Direct support from agricultural specialists on application timing, spray water volume, and pest diagnosis.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- ===== NEWSLETTER & SEASONAL ALERT SIGNUP ===== --}}
  <section class="py-5">
    <div class="container">
      <div class="card border-0 rounded-4 shadow-sm p-4 p-lg-5 bg-light">
        <div class="row align-items-center g-4">
          <div class="col-lg-6">
            <div class="d-flex align-items-center gap-2 mb-2 text-success fw-bold small text-uppercase">
              <i class="bi bi-bell-fill"></i> Seasonal Farm Alerts
            </div>
            <h3 class="h3 fw-bold text-dark mb-2">Get Timely Pest & Spray Updates</h3>
            <p class="text-muted mb-0">Subscribe to receive seasonal advice on wheat, cotton, rice, and vegetable pest outbreaks directly to your inbox.</p>
          </div>
          <div class="col-lg-6">
            <form id="newsletterForm" class="d-flex flex-column flex-sm-row gap-2">
              @csrf
              <input name="email" type="email" id="newsletterEmail" class="form-control form-control-lg rounded-pill" placeholder="Enter your email address..." required>
              <button id="newsletterBtn" class="btn btn-primary btn-lg rounded-pill flex-shrink-0 px-4 fw-bold" type="submit">
                <i class="bi bi-envelope-paper me-1"></i> Subscribe
              </button>
            </form>
            <div id="newsletterMsg" class="small mt-2"></div>
          </div>
        </div>
      </div>
    </div>
  </section>

</div>

@include('store.partials.home-modals-scripts', ['currency' => $currency, 'nlBtn' => $nlBtn])

@endsection
