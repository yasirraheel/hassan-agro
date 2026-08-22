@php
  // Defaults expected from include: $q, $cat, $collection, $min, $max, $sort, $categories, $collections
  $isOffcanvas = $isOffcanvas ?? false;
@endphp

<form method="get" action="{{ route('store.shop') }}" class="filters-sticky js-shop-filter-form">
  {{-- When rendering from offcanvas, preserve current query --}}
  @foreach(request()->except(['page']) as $k => $v)
    @if(!in_array($k, ['q','category','collection','min','max','sort']))
      @if(is_array($v))
        @foreach($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
      @else
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
      @endif
    @endif
  @endforeach

  <div class="card border-0 shadow-sm mb-3 rounded-4">
    <div class="card-body p-4">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-sliders me-1 text-primary"></i> {{ __('messages.Filters') }}</h6>
        <a href="{{ route('store.shop') }}" class="small text-danger text-decoration-none js-filter-reset-link"><i class="bi bi-arrow-counterclockwise"></i> {{ __('messages.Reset') }}</a>
      </div>

      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">{{ __('messages.Search') }}</label>
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
          <input
            type="text"
            name="q"
            value="{{ $q }}"
            class="form-control border-start-0 ps-0 js-filter-input js-filter-q"
            placeholder="{{ __('messages.SearchProducts') }}"
            autocomplete="off"
          >
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">{{ __('messages.Category') }}</label>
        <select name="category" class="form-select js-filter-input js-filter-cat">
          <option value="">{{ __('messages.AllCategories') }}</option>
          @foreach($categories as $c)
            <option value="{{ $c->id }}" @selected((string)$cat === (string)$c->id)>{{ $c->name }}</option>
          @endforeach
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label small fw-semibold text-muted">{{ __('messages.Collection') }}</label>
        <select name="collection" class="form-select js-filter-input js-filter-coll">
          <option value="">{{ __('messages.AllCollections') }}</option>
          @foreach($collections as $co)
            @php $isSelected = (string)$collection === (string)$co->slug || (string)$collection === (string)$co->id; @endphp
            <option value="{{ $co->slug }}" @selected($isSelected)>{{ $co->title ?: $co->slug }}</option>
          @endforeach
        </select>
      </div>

      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label small fw-semibold text-muted">{{ __('messages.MinPrice') }}</label>
          <input type="number" step="1" min="0" name="min" value="{{ $min }}" class="form-control js-filter-input js-filter-min" placeholder="0">
        </div>
        <div class="col-6">
          <label class="form-label small fw-semibold text-muted">{{ __('messages.MaxPrice') }}</label>
          <input type="number" step="1" min="0" name="max" value="{{ $max }}" class="form-control js-filter-input js-filter-max" placeholder="Max">
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label small fw-semibold text-muted">{{ __('messages.Sort') }}</label>
        <select name="sort" class="form-select js-filter-input js-filter-sort">
          <option value="latest" @selected(($sort ?? 'latest') === 'latest')>{{ __('messages.Latest') }}</option>
          <option value="price_asc" @selected($sort === 'price_asc')>{{ __('messages.PriceUp') }}</option>
          <option value="price_desc" @selected($sort === 'price_desc')>{{ __('messages.PriceDown') }}</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary w-100 rounded-pill js-filter-submit-btn shadow-sm">
        <i class="bi bi-funnel-fill me-1"></i>
        <span>{{ $isOffcanvas ? __('messages.ApplyAndClose') : __('messages.ApplyFilters') }}</span>
      </button>
    </div>
  </div>
</form>
