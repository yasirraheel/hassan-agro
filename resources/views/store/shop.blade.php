@extends('layouts.store')

@section('content')
@php
  $currency   = $currency ?? ($s->currency_code ?? '$');
  $total      = $products->total();
  $hasFilters = filled($q ?? null) || filled($cat ?? null) || filled($collection ?? null) || filled($min ?? null) || filled($max ?? null);
@endphp

{{-- ===== Top bar ===== --}}
<section class="shop-hero border-bottom bg-gradient-subtle">
  <div class="container py-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div>
        <h1 class="h3 mb-1 fw-bold text-dark">{{ __('messages.Shop') }}</h1>
        <div class="text-muted small">
          <span id="shopProductCount">{{ trans_choice('messages.products', $total, ['count' => $total]) }}</span>
          <span id="shopFilterBadge" class="{{ $hasFilters ? '' : 'd-none' }}"> • {{ __('messages.FiltersApplied') }}</span>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="d-flex align-items-center gap-2">
          <label class="form-label small mb-0 fw-semibold text-muted text-nowrap"><i class="bi bi-sort-down me-1"></i>{{ __('messages.Sort') }}:</label>
          <select name="sort" class="form-select form-select-sm rounded-pill js-top-sort-select" style="min-width: 140px;">
            <option value="latest" @selected(($sort ?? 'latest') === 'latest')>{{ __('messages.Latest') }}</option>
            <option value="price_asc" @selected(($sort ?? '') === 'price_asc')>{{ __('messages.PriceUp') }}</option>
            <option value="price_desc" @selected(($sort ?? '') === 'price_desc')>{{ __('messages.PriceDown') }}</option>
          </select>
        </div>

        <button class="btn btn-outline-primary rounded-pill d-lg-none ms-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#filtersOffcanvas">
          <i class="bi bi-funnel"></i> {{ __('messages.Filters') }}
        </button>
      </div>
    </div>
  </div>
</section>

<div class="container py-4">
  <div class="row">
    {{-- ===== Sidebar filters (desktop) ===== --}}
    <aside class="col-lg-3 d-none d-lg-block">
      @include('store.partials.filters-card', [
        'q' => $q, 'cat' => $cat, 'collection' => $collection,
        'min' => $min, 'max' => $max, 'sort' => $sort,
        'categories' => $categories, 'collections' => $collections
      ])
    </aside>

    {{-- ===== Main content ===== --}}
    <main class="col-lg-9">
      <div id="shopProductGridWrapper" class="position-relative" style="min-height: 350px;">
        {{-- Real-time Loading Spinner Overlay --}}
        <div id="shopGridLoader" class="position-absolute top-0 start-0 w-100 h-100 bg-white bg-opacity-75 d-none align-items-center justify-content-center" style="z-index: 20; backdrop-filter: blur(2px); border-radius: 1rem;">
          <div class="spinner-border text-primary" role="status" style="width: 2.5rem; height: 2.5rem;">
            <span class="visually-hidden">Loading...</span>
          </div>
        </div>

        <div id="shopProductGridContent">
          @include('store.partials.shop-product-grid', [
            's' => $s,
            'products' => $products,
            'categories' => $categories,
            'collections' => $collections,
            'q' => $q,
            'cat' => $cat,
            'collection' => $collection,
            'min' => $min,
            'max' => $max,
            'sort' => $sort,
            'currency' => $currency,
          ])
        </div>
      </div>
    </main>
  </div>
</div>

{{-- ===== Offcanvas Filters (mobile) ===== --}}
<div class="offcanvas offcanvas-end" tabindex="-1" id="filtersOffcanvas" aria-labelledby="filtersOffcanvasLabel">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title fw-bold" id="filtersOffcanvasLabel"><i class="bi bi-funnel-fill text-primary me-2"></i>{{ __('messages.Filters') }}</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('messages.Close') }}"></button>
  </div>
  <div class="offcanvas-body p-0">
    @include('store.partials.filters-card', [
      'q' => $q, 'cat' => $cat, 'collection' => $collection,
      'min' => $min, 'max' => $max, 'sort' => $sort,
      'categories' => $categories, 'collections' => $collections,
      'isOffcanvas' => true
    ])
  </div>
</div>

@include('store.partials.shop-modals-scripts', ['currency' => $currency])

{{-- Real-Time Dynamic Search & Filter Script --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
  const gridWrapper = document.getElementById('shopProductGridWrapper');
  const gridContent = document.getElementById('shopProductGridContent');
  const gridLoader = document.getElementById('shopGridLoader');
  const countDisplay = document.getElementById('shopProductCount');
  const filterBadge = document.getElementById('shopFilterBadge');
  const topSortSelect = document.querySelector('.js-top-sort-select');

  let activeFetchController = null;
  let searchDebounceTimer = null;

  // Debounce helper
  function debounce(func, delay = 300) {
    return function(...args) {
      clearTimeout(searchDebounceTimer);
      searchDebounceTimer = setTimeout(() => func.apply(this, args), delay);
    };
  }

  // Gather current filter values from any active form or top bar
  function getFilterParams() {
    const params = new URLSearchParams();

    // Look for active inputs in desktop or offcanvas form
    const qInput = document.querySelector('.js-filter-q');
    const catSelect = document.querySelector('.js-filter-cat');
    const collSelect = document.querySelector('.js-filter-coll');
    const minInput = document.querySelector('.js-filter-min');
    const maxInput = document.querySelector('.js-filter-max');
    const sortSelect = topSortSelect || document.querySelector('.js-filter-sort');

    const q = qInput ? qInput.value.trim() : '';
    const cat = catSelect ? catSelect.value.trim() : '';
    const coll = collSelect ? collSelect.value.trim() : '';
    const min = minInput ? minInput.value.trim() : '';
    const max = maxInput ? maxInput.value.trim() : '';
    const sort = sortSelect ? sortSelect.value.trim() : 'latest';

    if (q) params.set('q', q);
    if (cat) params.set('category', cat);
    if (coll) params.set('collection', coll);
    if (min) params.set('min', min);
    if (max) params.set('max', max);
    if (sort && sort !== 'latest') params.set('sort', sort);

    return params;
  }

  // Fetch and update product grid via AJAX
  async function applyFiltersRealtime(customUrl = null) {
    if (activeFetchController) {
      activeFetchController.abort();
    }
    activeFetchController = new AbortController();

    let targetUrl;
    if (customUrl) {
      targetUrl = new URL(customUrl, window.location.origin);
    } else {
      const params = getFilterParams();
      targetUrl = new URL("{{ route('store.shop') }}", window.location.origin);
      params.forEach((v, k) => targetUrl.searchParams.set(k, v));
    }

    // Show subtle loader overlay
    if (gridLoader) {
      gridLoader.classList.remove('d-none');
      gridLoader.classList.add('d-flex');
    }
    if (gridContent) {
      gridContent.style.opacity = '0.5';
      gridContent.style.transition = 'opacity 0.2s ease';
    }

    try {
      const response = await fetch(targetUrl.toString(), {
        signal: activeFetchController.signal,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        }
      });

      if (!response.ok) throw new Error('Network response was not ok');
      const data = await response.json();

      if (gridContent && data.html) {
        gridContent.innerHTML = data.html;
      }

      if (countDisplay && data.total_text) {
        countDisplay.textContent = data.total_text;
      }

      if (filterBadge) {
        if (data.has_filters) {
          filterBadge.classList.remove('d-none');
        } else {
          filterBadge.classList.add('d-none');
        }
      }

      // Update browser URL without reloading
      window.history.pushState({ path: targetUrl.toString() }, '', targetUrl.toString());

      // Sync form fields across desktop and mobile
      syncAllFormControls(targetUrl);

    } catch (err) {
      if (err.name !== 'AbortError') {
        console.error('Filter request failed:', err);
      }
    } finally {
      if (gridLoader) {
        gridLoader.classList.add('d-none');
        gridLoader.classList.remove('d-flex');
      }
      if (gridContent) {
        gridContent.style.opacity = '1';
      }
    }
  }

  // Synchronize controls between desktop sidebar, offcanvas, and top sort
  function syncAllFormControls(urlObj) {
    const qVal = urlObj.searchParams.get('q') || '';
    const catVal = urlObj.searchParams.get('category') || '';
    const collVal = urlObj.searchParams.get('collection') || '';
    const minVal = urlObj.searchParams.get('min') || '';
    const maxVal = urlObj.searchParams.get('max') || '';
    const sortVal = urlObj.searchParams.get('sort') || 'latest';

    document.querySelectorAll('.js-filter-q').forEach(el => { if (el.value !== qVal) el.value = qVal; });
    document.querySelectorAll('.js-filter-cat').forEach(el => { el.value = catVal; });
    document.querySelectorAll('.js-filter-coll').forEach(el => { el.value = collVal; });
    document.querySelectorAll('.js-filter-min').forEach(el => { el.value = minVal; });
    document.querySelectorAll('.js-filter-max').forEach(el => { el.value = maxVal; });
    document.querySelectorAll('.js-filter-sort, .js-top-sort-select').forEach(el => { el.value = sortVal; });
  }

  // Listeners for real-time changes
  const liveFilterHandler = debounce(() => applyFiltersRealtime(), 280);

  // Search input live typing
  document.addEventListener('input', function(e) {
    if (e.target.classList.contains('js-filter-q') || e.target.classList.contains('js-filter-min') || e.target.classList.contains('js-filter-max')) {
      liveFilterHandler();
    }
  });

  // Select dropdown changes (Category, Collection, Sort)
  document.addEventListener('change', function(e) {
    if (e.target.classList.contains('js-filter-cat') || e.target.classList.contains('js-filter-coll') || e.target.classList.contains('js-filter-sort')) {
      applyFiltersRealtime();
    }
  });

  // Top sort dropdown change
  if (topSortSelect) {
    topSortSelect.addEventListener('change', function() {
      const val = this.value;
      document.querySelectorAll('.js-filter-sort').forEach(el => { el.value = val; });
      applyFiltersRealtime();
    });
  }

  // Intercept form submits to prevent page reload
  document.addEventListener('submit', function(e) {
    if (e.target.classList.contains('js-shop-filter-form')) {
      e.preventDefault();
      applyFiltersRealtime();

      // Close mobile offcanvas if open
      const offcanvasEl = document.getElementById('filtersOffcanvas');
      if (offcanvasEl && typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
        const inst = bootstrap.Offcanvas.getInstance(offcanvasEl);
        if (inst) inst.hide();
      }
    }
  });

  // Intercept click on filter chips, reset links, and pagination links
  document.addEventListener('click', function(e) {
    // Pagination links
    const pageLink = e.target.closest('#shopProductGridContent .pagination a.page-link');
    if (pageLink && pageLink.href) {
      e.preventDefault();
      applyFiltersRealtime(pageLink.href);
      gridWrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }

    // Active filter badge removal chips or Reset button
    const filterChip = e.target.closest('#shopProductGridContent a.badge, #shopProductGridContent a.btn-outline-danger, .js-filter-reset-link');
    if (filterChip && filterChip.href) {
      e.preventDefault();
      applyFiltersRealtime(filterChip.href);
      return;
    }
  });

  // Handle browser back/forward buttons
  window.addEventListener('popstate', function() {
    applyFiltersRealtime(window.location.href);
  });

});
</script>
@endsection
