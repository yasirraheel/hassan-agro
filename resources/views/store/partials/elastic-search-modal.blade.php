{{-- resources/views/store/partials/elastic-search-modal.blade.php --}}
<div class="modal fade" id="elasticSearchModal" tabindex="-1" aria-labelledby="elasticSearchModalLabel" aria-hidden="true" data-bs-backdrop="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable elastic-search-dialog">
    <div class="modal-content elastic-search-content shadow-2xl">
      
      {{-- Modal Search Header --}}
      <div class="elastic-search-header p-3 p-md-4 border-bottom position-relative">
        <div class="d-flex align-items-center gap-3">
          <div class="search-input-icon text-primary fs-4">
            <i class="bi bi-search"></i>
          </div>

          <div class="position-relative flex-grow-1">
            <input type="search"
                   id="elasticSearchInput"
                   class="form-control form-control-lg border-0 shadow-none elastic-input ps-0"
                   placeholder="Search agricultural chemicals, fertilizers, seeds, brands, SKU..."
                   autocomplete="off"
                   spellcheck="false"
                   aria-label="Search Store Products">

            <button type="button" id="elasticSearchClearBtn" class="btn btn-sm text-muted position-absolute end-0 top-50 translate-middle-y d-none" aria-label="Clear Search">
              <i class="bi bi-x-circle-fill fs-5"></i>
            </button>
          </div>

          {{-- Loader Spinner --}}
          <div id="elasticSearchSpinner" class="spinner-border spinner-border-sm text-primary d-none" role="status">
            <span class="visually-hidden">Searching...</span>
          </div>

          <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        {{-- Quick Category Filter Chips --}}
        <div class="elastic-category-chips mt-3 d-flex align-items-center gap-2 overflow-auto pb-1" id="elasticCategoryChips">
          <button type="button" class="btn btn-sm btn-category-chip active" data-category-id="">
            <i class="bi bi-grid-fill me-1"></i> All Products
          </button>
          @if(isset($categories) && count($categories))
            @foreach($categories->take(6) as $c)
              <button type="button" class="btn btn-sm btn-category-chip" data-category-id="{{ $c->id }}">
                {{ $c->name }}
              </button>
            @endforeach
          @endif
        </div>
      </div>

      {{-- Modal Results Body --}}
      <div class="modal-body p-3 p-md-4 elastic-search-body custom-scrollbar">
        
        {{-- Skeleton Loader State --}}
        <div id="elasticSearchSkeleton" class="d-none">
          <div class="d-flex flex-column gap-3">
            @for($i = 0; $i < 4; $i++)
              <div class="search-skeleton-item d-flex align-items-center gap-3 p-2 rounded-3">
                <div class="skeleton-thumb rounded-3"></div>
                <div class="flex-grow-1">
                  <div class="skeleton-line w-75 mb-2"></div>
                  <div class="skeleton-line w-25"></div>
                </div>
                <div class="skeleton-pill"></div>
              </div>
            @endfor
          </div>
        </div>

        {{-- Initial / Trending Suggestions State --}}
        <div id="elasticTrendingSection" class="elastic-section">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="section-title text-uppercase small fw-bold text-muted tracking-wider">
              <i class="bi bi-fire text-danger me-1"></i> Popular Searches &amp; Formulations
            </span>
            <span class="badge bg-primary bg-opacity-10 text-primary small rounded-pill px-2 py-1">Quick Select</span>
          </div>

          <div class="d-flex flex-wrap gap-2 mb-4" id="elasticPopularTags">
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Goldmix')"><i class="bi bi-search me-1"></i>Goldmix</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Safner')"><i class="bi bi-search me-1"></i>Safner</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Herbicides')"><i class="bi bi-search me-1"></i>Herbicides</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Insecticides')"><i class="bi bi-search me-1"></i>Insecticides</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Micronutrients')"><i class="bi bi-search me-1"></i>Micronutrients</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Seeds')"><i class="bi bi-search me-1"></i>Seeds Consignment</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Decker')"><i class="bi bi-search me-1"></i>Decker</span>
            <span class="badge search-tag" onclick="window.setElasticSearchQuery('Weedgrip')"><i class="bi bi-search me-1"></i>Weedgrip</span>
          </div>

          {{-- Recent Searches (From LocalStorage) --}}
          <div id="elasticRecentWrapper" class="mb-4 d-none">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="section-title text-uppercase small fw-bold text-muted tracking-wider">
                <i class="bi bi-clock-history text-primary me-1"></i> Recent Searches
              </span>
              <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-muted" onclick="window.clearElasticRecentSearches()">
                Clear All
              </button>
            </div>
            <div class="d-flex flex-wrap gap-2" id="elasticRecentTags"></div>
          </div>
        </div>

        {{-- Categories Match Section --}}
        <div id="elasticCategoriesSection" class="elastic-section mb-4 d-none">
          <div class="section-title text-uppercase small fw-bold text-muted tracking-wider mb-2">
            <i class="bi bi-tags-fill text-primary me-1"></i> Matching Categories
          </div>
          <div class="row g-2" id="elasticCategoriesList"></div>
        </div>

        {{-- Products Match Section --}}
        <div id="elasticProductsSection" class="elastic-section">
          <div class="d-flex align-items-center justify-content-between mb-3" id="elasticProductsHeader">
            <span class="section-title text-uppercase small fw-bold text-muted tracking-wider">
              <i class="bi bi-box-seam text-primary me-1"></i> Products &amp; Chemicals (<span id="elasticResultCount">0</span>)
            </span>
            <span class="small text-muted" id="elasticNavigationHint"><kbd>↑</kbd> <kbd>↓</kbd> navigate • <kbd>Enter</kbd> select</span>
          </div>

          <div class="elastic-products-list d-flex flex-column gap-2" id="elasticProductsList"></div>
        </div>

        {{-- Empty / No Results State --}}
        <div id="elasticEmptyState" class="text-center py-5 d-none">
          <div class="empty-icon-wrap mx-auto mb-3">
            <i class="bi bi-search display-6 text-muted"></i>
          </div>
          <h5 class="fw-bold text-dark mb-1">No products found for "<span id="elasticEmptyQueryText"></span>"</h5>
          <p class="text-muted small mb-3">Try searching with a generic formulation name (e.g. "Urea", "Zinc", "Pesticide", "Seed") or browse our complete catalog.</p>
          <a href="{{ route('store.shop') }}" class="btn btn-outline-primary rounded-pill px-4">
            <i class="bi bi-shop me-1"></i> Browse All Products
          </a>
        </div>

      </div>

      {{-- Modal Footer --}}
      <div class="modal-footer elastic-search-footer p-3 bg-light border-top d-flex align-items-center justify-content-between">
        <div class="small text-muted d-none d-md-block">
          Press <kbd>ESC</kbd> to close • Real-Time Elastic Search Engine
        </div>
        <a id="elasticViewAllBtn" href="{{ route('store.shop') }}" class="btn btn-primary rounded-pill px-4 ms-auto fw-bold d-inline-flex align-items-center gap-2 shadow-sm">
          <span>View All in Shop</span> <i class="bi bi-arrow-right"></i>
        </a>
      </div>

    </div>
  </div>
</div>

<style>
  /* ======================================================= */
  /* HASSAN AGRO ELASTIC SEARCH — APP DESIGN SYSTEM STYLING  */
  /* ======================================================= */
  
  /* Modal Overlay & Backdrop */
  .modal-backdrop.show {
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    background-color: rgba(15, 23, 42, 0.65);
  }

  .elastic-search-dialog {
    max-width: 820px;
    margin: 1.5rem auto;
  }

  @media (max-width: 576px) {
    .elastic-search-dialog {
      margin: 0;
      height: 100%;
      max-width: 100%;
    }
    .elastic-search-content {
      height: 100vh !important;
      border-radius: 0 !important;
    }
  }

  .elastic-search-content {
    background: #ffffff;
    border-radius: 1.25rem;
    border: 1px solid rgba(108, 92, 231, 0.15);
    overflow: hidden;
    box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.35);
  }

  .elastic-search-header {
    background: #ffffff;
  }

  .elastic-input {
    font-size: 1.15rem;
    font-weight: 500;
    color: #111827;
    background: transparent;
  }
  .elastic-input::placeholder {
    color: #9ca3af;
    font-size: 1.05rem;
  }

  /* Category Filter Chips */
  .btn-category-chip {
    background: #f3f4f6;
    color: #4b5563;
    border: 1px solid #e5e7eb;
    border-radius: 2rem;
    font-size: 0.8rem;
    font-weight: 600;
    padding: 0.3rem 0.85rem;
    white-space: nowrap;
    transition: all 0.15s ease;
  }
  .btn-category-chip:hover {
    background: #ede9fe;
    color: var(--brand, #6c5ce7);
    border-color: rgba(108, 92, 231, 0.3);
  }
  .btn-category-chip.active {
    background: var(--brand, #6c5ce7) !important;
    color: #ffffff !important;
    border-color: var(--brand, #6c5ce7) !important;
    box-shadow: 0 4px 10px rgba(108, 92, 231, 0.3);
  }

  /* Popular & Recent Tags */
  .search-tag {
    background: #f8fafc;
    color: #374151;
    border: 1px solid #e2e8f0;
    font-size: 0.825rem;
    font-weight: 500;
    padding: 0.45rem 0.85rem;
    border-radius: 2rem;
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
  }
  .search-tag:hover {
    background: #ede9fe;
    color: var(--brand, #6c5ce7);
    border-color: rgba(108, 92, 231, 0.4);
    transform: translateY(-1px);
  }

  /* Results List Items */
  .elastic-product-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 0.75rem 1rem;
    border-radius: 0.875rem;
    background: #ffffff;
    border: 1px solid #f1f5f9;
    text-decoration: none;
    color: inherit;
    transition: all 0.15s ease;
    cursor: pointer;
    position: relative;
  }
  .elastic-product-card:hover,
  .elastic-product-card.focused {
    background: #f8f9ff;
    border-color: rgba(108, 92, 231, 0.35);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(108, 92, 231, 0.08);
  }
  .elastic-product-card.focused {
    outline: 2px solid var(--brand, #6c5ce7);
    outline-offset: 1px;
  }

  .elastic-product-thumb {
    width: 60px;
    height: 60px;
    border-radius: 0.625rem;
    background: #f8fafc;
    border: 1px solid #eef2f6;
    object-fit: contain;
    padding: 4px;
    flex-shrink: 0;
  }

  .elastic-product-title {
    font-size: 0.95rem;
    font-weight: 600;
    color: #111827;
    line-height: 1.35;
    margin-bottom: 0.2rem;
  }

  .elastic-highlight {
    background-color: #fef08a;
    color: #854d0e;
    padding: 0 2px;
    border-radius: 2px;
    font-weight: 700;
  }

  .elastic-product-price {
    font-size: 1rem;
    font-weight: 700;
    color: var(--brand, #6c5ce7);
  }

  .elastic-stock-badge {
    font-size: 0.7rem;
    font-weight: 600;
    padding: 0.15rem 0.5rem;
    border-radius: 1rem;
  }
  .elastic-stock-in {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.2);
  }
  .elastic-stock-out {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid rgba(239, 68, 68, 0.2);
  }

  .elastic-add-cart-btn {
    border-radius: 2rem;
    padding: 0.35rem 0.85rem;
    font-size: 0.8rem;
    font-weight: 600;
    transition: all 0.2s ease;
    flex-shrink: 0;
  }

  /* Skeleton Loading */
  .skeleton-thumb {
    width: 56px;
    height: 56px;
    background: #e2e8f0;
    animation: skeleton-pulse 1.5s infinite;
  }
  .skeleton-line {
    height: 12px;
    background: #e2e8f0;
    border-radius: 4px;
    animation: skeleton-pulse 1.5s infinite;
  }
  .skeleton-pill {
    width: 70px;
    height: 28px;
    background: #e2e8f0;
    border-radius: 1rem;
    animation: skeleton-pulse 1.5s infinite;
  }
  @keyframes skeleton-pulse {
    0% { opacity: 0.6; }
    50% { opacity: 0.3; }
    100% { opacity: 0.6; }
  }

  /* Custom Scrollbar */
  .custom-scrollbar::-webkit-scrollbar {
    width: 6px;
  }
  .custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
  }
  .custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
  }

  /* Navbar Search Trigger Styling */
  .store-search-trigger {
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 2rem;
    padding: 0.45rem 1rem;
    cursor: pointer;
    min-width: 280px;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  }
  .store-search-trigger:hover {
    background: #ffffff;
    border-color: var(--brand, #6c5ce7);
    box-shadow: 0 4px 14px rgba(108, 92, 231, 0.12);
  }
  .search-kbd-badge {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #64748b;
    font-size: 0.7rem;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 4px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
  }

  .store-search-icon-btn {
    width: 38px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e5e7eb;
    transition: all 0.15s ease;
  }
  .store-search-icon-btn:hover {
    background: #ede9fe;
    border-color: var(--brand, #6c5ce7);
  }

  /* Hero Search Box Styling */
  .hero-search-box {
    background: #ffffff;
    border-radius: 999px;
    border: 2px solid rgba(108, 92, 231, 0.3);
    box-shadow: 0 12px 36px -8px rgba(108, 92, 231, 0.22);
    transition: all 0.25s ease;
  }
  .hero-search-box:hover,
  .hero-search-box:focus-within {
    border-color: var(--brand, #6c5ce7);
    box-shadow: 0 16px 42px -6px rgba(108, 92, 231, 0.32);
    transform: translateY(-2px);
  }
</style>

{{-- ======================================================= --}}
{{-- ELASTIC SEARCH ENGINE JAVASCRIPT LOGIC                 --}}
{{-- ======================================================= --}}
<script>
(function(){
  const API_ENDPOINT = "{{ route('store.liveSearch') }}";
  const SHOP_BASE_URL = "{{ route('store.shop') }}";
  const RECENT_SEARCH_KEY = 'hassan_store_recent_searches';

  let searchModalInstance = null;
  let debounceTimer = null;
  let currentSelectedCategory = '';
  let focusedIndex = -1;
  let currentResults = [];

  // DOM elements
  let modalEl, inputEl, clearBtn, spinnerEl, productsListEl, categoriesListEl, categoriesSectionEl, 
      trendingSectionEl, emptyStateEl, emptyQueryTextEl, resultCountEl, viewAllBtn, skeletonEl;

  function initElements() {
    modalEl = document.getElementById('elasticSearchModal');
    inputEl = document.getElementById('elasticSearchInput');
    clearBtn = document.getElementById('elasticSearchClearBtn');
    spinnerEl = document.getElementById('elasticSearchSpinner');
    productsListEl = document.getElementById('elasticProductsList');
    categoriesListEl = document.getElementById('elasticCategoriesList');
    categoriesSectionEl = document.getElementById('elasticCategoriesSection');
    trendingSectionEl = document.getElementById('elasticTrendingSection');
    emptyStateEl = document.getElementById('elasticEmptyState');
    emptyQueryTextEl = document.getElementById('elasticEmptyQueryText');
    resultCountEl = document.getElementById('elasticResultCount');
    viewAllBtn = document.getElementById('elasticViewAllBtn');
    skeletonEl = document.getElementById('elasticSearchSkeleton');
  }

  // Global Open Helper
  window.openElasticSearch = function(initialQuery = '') {
    initElements();
    if (!modalEl) return;

    if (!searchModalInstance && typeof bootstrap !== 'undefined') {
      searchModalInstance = new bootstrap.Modal(modalEl);
    }

    if (searchModalInstance) {
      searchModalInstance.show();
    }

    setTimeout(() => {
      if (inputEl) {
        if (initialQuery && typeof initialQuery === 'string') {
          inputEl.value = initialQuery;
          handleSearchInput();
        } else {
          loadTrendingOrRecent();
        }
        inputEl.focus();
        inputEl.select();
      }
    }, 200);
  };

  window.setElasticSearchQuery = function(queryText) {
    if (!inputEl) initElements();
    if (inputEl) {
      inputEl.value = queryText;
      handleSearchInput();
      inputEl.focus();
    }
  };

  // Perform Ajax Search
  function performLiveSearch(query, categoryId) {
    showLoading(true);

    const params = new URLSearchParams();
    if (query) params.append('q', query);
    if (categoryId) params.append('category_id', categoryId);
    params.append('limit', '10');

    fetch(API_ENDPOINT + '?' + params.toString(), {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(res => res.json())
    .then(data => {
      showLoading(false);
      if (data && data.success) {
        renderResults(data, query);
        if (query.trim().length >= 2) {
          saveRecentSearch(query.trim());
        }
      }
    })
    .catch(err => {
      showLoading(false);
      console.error('Live search error:', err);
    });
  }

  function handleSearchInput() {
    const val = inputEl.value.trim();
    clearBtn.classList.toggle('d-none', val.length === 0);

    // Update View All Button Link
    if (viewAllBtn) {
      const shopUrl = new URL(SHOP_BASE_URL, window.location.origin);
      if (val) shopUrl.searchParams.set('q', val);
      if (currentSelectedCategory) shopUrl.searchParams.set('category', currentSelectedCategory);
      viewAllBtn.href = shopUrl.toString();
    }

    clearTimeout(debounceTimer);
    if (val.length === 0) {
      loadTrendingOrRecent();
      return;
    }

    debounceTimer = setTimeout(() => {
      performLiveSearch(val, currentSelectedCategory);
    }, 180);
  }

  function showLoading(isLoading) {
    if (spinnerEl) spinnerEl.classList.toggle('d-none', !isLoading);
    if (skeletonEl) skeletonEl.classList.toggle('d-none', !isLoading);
    if (isLoading) {
      if (productsListEl) productsListEl.classList.add('d-none');
      if (categoriesSectionEl) categoriesSectionEl.classList.add('d-none');
      if (trendingSectionEl) trendingSectionEl.classList.add('d-none');
      if (emptyStateEl) emptyStateEl.classList.add('d-none');
    }
  }

  function highlightMatches(text, query) {
    if (!query || !text) return text || '';
    const tokens = query.trim().split(/\s+/).filter(t => t.length > 0);
    if (!tokens.length) return text;

    const pattern = new RegExp('(' + tokens.map(t => escapeRegex(t)).join('|') + ')', 'gi');
    return (text + '').replace(pattern, '<mark class="elastic-highlight">$1</mark>');
  }

  function escapeRegex(str) {
    return str.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&');
  }

  function renderResults(data, query) {
    currentResults = data.products || [];
    focusedIndex = -1;

    // Toggle Trending vs Results
    if (trendingSectionEl) trendingSectionEl.classList.add('d-none');
    if (productsListEl) productsListEl.classList.remove('d-none');

    // Matched Categories
    if (categoriesListEl && categoriesSectionEl) {
      categoriesListEl.innerHTML = '';
      if (data.categories && data.categories.length > 0) {
        categoriesSectionEl.classList.remove('d-none');
        data.categories.forEach(cat => {
          const col = document.createElement('div');
          col.className = 'col-sm-6 col-md-4';
          col.innerHTML = `
            <a href="${cat.url}" class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light text-decoration-none text-dark border hover-border-primary">
              <span class="small fw-semibold text-truncate me-2">${highlightMatches(cat.name, query)}</span>
              <span class="badge bg-white text-secondary rounded-pill border">${cat.count || 0}</span>
            </a>
          `;
          categoriesListEl.appendChild(col);
        });
      } else {
        categoriesSectionEl.classList.add('d-none');
      }
    }

    // Result Count
    if (resultCountEl) {
      resultCountEl.textContent = data.total || 0;
    }

    // Empty state
    if (!data.products || data.products.length === 0) {
      if (emptyStateEl) {
        emptyStateEl.classList.remove('d-none');
        if (emptyQueryTextEl) emptyQueryTextEl.textContent = query;
      }
      if (productsListEl) productsListEl.innerHTML = '';
      return;
    }

    if (emptyStateEl) emptyStateEl.classList.add('d-none');

    // Render Products
    productsListEl.innerHTML = '';
    data.products.forEach((p, idx) => {
      const card = document.createElement('div');
      card.className = 'elastic-product-card';
      card.dataset.index = idx;
      card.dataset.detailUrl = p.detail_url;

      const inStock = p.in_stock !== false;
      const stockBadge = inStock
        ? `<span class="elastic-stock-badge elastic-stock-in"><i class="bi bi-check-circle-fill me-1"></i>In Stock</span>`
        : `<span class="elastic-stock-badge elastic-stock-out"><i class="bi bi-x-circle-fill me-1"></i>Out of Stock</span>`;

      card.innerHTML = `
        <img src="${p.image_url}" alt="${p.name}" class="elastic-product-thumb" loading="lazy" onerror="this.src='{{ asset('images/products/no-image.png') }}'">
        
        <div class="flex-grow-1 min-w-0" onclick="window.location.href='${p.detail_url}'">
          <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
            <span class="badge bg-light text-secondary border small">${p.category_name}</span>
            ${p.brand_name ? `<span class="badge bg-secondary bg-opacity-10 text-secondary small">${p.brand_name}</span>` : ''}
            ${p.code ? `<span class="text-muted small">#${highlightMatches(p.code, query)}</span>` : ''}
          </div>
          
          <h6 class="elastic-product-title mb-1 text-truncate">${highlightMatches(p.name, query)}</h6>
          
          <div class="d-flex align-items-center gap-2">
            <span class="elastic-product-price">${p.formatted_price}</span>
            ${stockBadge}
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          ${inStock && !p.has_variants ? `
            <button type="button" class="btn btn-outline-primary btn-sm elastic-add-cart-btn"
                    data-product-id="${p.id}"
                    data-product-name="${p.name.replace(/"/g, '&quot;')}"
                    data-product-price="${p.price}"
                    data-product-image="${p.image_url}"
                    data-product-slug="${p.slug}"
                    data-product-stock="${p.stock}">
              <i class="bi bi-cart-plus me-1"></i> Add
            </button>
          ` : `
            <a href="${p.detail_url}" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold border">
              View <i class="bi bi-chevron-right ms-1"></i>
            </a>
          `}
        </div>
      `;

      productsListEl.appendChild(card);
    });

    // Attach Add To Cart events inside search results
    attachCartListeners();
  }

  function attachCartListeners() {
    if (!productsListEl) return;
    const addBtns = productsListEl.querySelectorAll('.elastic-add-cart-btn');
    addBtns.forEach(btn => {
      btn.addEventListener('click', function(e) {
        e.stopPropagation();
        e.preventDefault();
        
        const id = this.dataset.productId;
        const name = this.dataset.productName;
        const price = parseFloat(this.dataset.productPrice) || 0;
        const image = this.dataset.productImage;
        const slug = this.dataset.productSlug;
        const stock = parseFloat(this.dataset.productStock) || null;

        if (window.CartLS) {
          window.CartLS.add({ id, name, price, image, slug, stock }, 1);
          
          // Animate button feedback
          const origHtml = this.innerHTML;
          this.innerHTML = '<i class="bi bi-check2 text-success fs-6"></i> Added';
          this.classList.replace('btn-outline-primary', 'btn-success');
          setTimeout(() => {
            this.innerHTML = origHtml;
            this.classList.replace('btn-success', 'btn-outline-primary');
          }, 1500);
        }
      });
    });
  }

  function loadTrendingOrRecent() {
    if (productsListEl) productsListEl.classList.add('d-none');
    if (categoriesSectionEl) categoriesSectionEl.classList.add('d-none');
    if (emptyStateEl) emptyStateEl.classList.add('d-none');
    if (trendingSectionEl) trendingSectionEl.classList.remove('d-none');

    renderRecentSearches();

    // Fetch initial trending products
    performLiveSearch('', currentSelectedCategory);
  }

  // Recent Search Memory (LocalStorage)
  function getRecentSearches() {
    try {
      return JSON.parse(localStorage.getItem(RECENT_SEARCH_KEY) || '[]');
    } catch(e) { return []; }
  }

  function saveRecentSearch(query) {
    if (!query) return;
    let recents = getRecentSearches();
    recents = recents.filter(r => r.toLowerCase() !== query.toLowerCase());
    recents.unshift(query);
    if (recents.length > 8) recents.pop();
    localStorage.setItem(RECENT_SEARCH_KEY, JSON.stringify(recents));
  }

  window.clearElasticRecentSearches = function() {
    localStorage.removeItem(RECENT_SEARCH_KEY);
    renderRecentSearches();
  };

  function renderRecentSearches() {
    const recentWrapper = document.getElementById('elasticRecentWrapper');
    const recentTags = document.getElementById('elasticRecentTags');
    if (!recentWrapper || !recentTags) return;

    const recents = getRecentSearches();
    if (recents.length === 0) {
      recentWrapper.classList.add('d-none');
      return;
    }

    recentWrapper.classList.remove('d-none');
    recentTags.innerHTML = '';
    recents.forEach(r => {
      const tag = document.createElement('span');
      tag.className = 'badge search-tag';
      tag.innerHTML = `<i class="bi bi-clock me-1"></i> ${r}`;
      tag.onclick = () => window.setElasticSearchQuery(r);
      recentTags.appendChild(tag);
    });
  }

  // Keyboard navigation
  function handleKeyboardNav(e) {
    if (!modalEl || !modalEl.classList.contains('show')) return;
    const cards = productsListEl.querySelectorAll('.elastic-product-card');
    if (!cards.length) return;

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      focusedIndex = (focusedIndex + 1) % cards.length;
      updateFocusState(cards);
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      focusedIndex = (focusedIndex - 1 + cards.length) % cards.length;
      updateFocusState(cards);
    } else if (e.key === 'Enter') {
      if (focusedIndex >= 0 && cards[focusedIndex]) {
        e.preventDefault();
        const url = cards[focusedIndex].dataset.detailUrl;
        if (url) window.location.href = url;
      }
    }
  }

  function updateFocusState(cards) {
    cards.forEach((c, idx) => {
      const isFocused = idx === focusedIndex;
      c.classList.toggle('focused', isFocused);
      if (isFocused) {
        c.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      }
    });
  }

  // Bind Events on DOM Loaded
  document.addEventListener('DOMContentLoaded', function(){
    initElements();

    if (inputEl) {
      inputEl.addEventListener('input', handleSearchInput);
      inputEl.addEventListener('keydown', handleKeyboardNav);
    }

    if (clearBtn) {
      clearBtn.addEventListener('click', function(){
        inputEl.value = '';
        inputEl.focus();
        handleSearchInput();
      });
    }

    // Category chips in search modal
    const categoryChips = document.querySelectorAll('.btn-category-chip');
    categoryChips.forEach(chip => {
      chip.addEventListener('click', function(){
        categoryChips.forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        currentSelectedCategory = this.dataset.categoryId || '';
        handleSearchInput();
      });
    });

    // Global Shortcut: Ctrl + K or / to open search modal
    document.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
        e.preventDefault();
        window.openElasticSearch();
      } else if (e.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
        e.preventDefault();
        window.openElasticSearch();
      }
    });
  });

})();
</script>
