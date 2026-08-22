{{-- ==== Quick View Modal (image + description + VARIANTS) ==== --}}
<div class="modal fade" id="quickViewModal" tabindex="-1" aria-labelledby="quickViewLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content rounded-4">
      <div class="modal-body p-0">
        <div class="row g-0">
          <div class="col-lg-6">
            <div class="qv-media">
              <img id="qvImg" src="" alt="Product" class="qv-img">
            </div>
          </div>
          <div class="col-lg-6">
            <div class="p-4">
              <button type="button" class="btn-close float-end" data-bs-dismiss="modal" aria-label="{{ __('messages.Close') }}"></button>
              <h3 id="qvTitle" class="h5 mb-1">—</h3>
              <div id="qvPrice" class="h4 text-primary mb-3">—</div>
              <div id="qvDesc" class="text-muted mb-3" style="max-height: 240px; overflow:auto;">—</div>

              {{-- Variant list (shown only if variants exist) --}}
              <div id="qvVariantWrap" class="mb-3 d-none">
                <div class="fw-semibold mb-1">{{ __('messages.ChooseVariant') }}</div>
                <ul id="qvVariantList" class="list-group mb-2"></ul>
                <div class="text-muted small" id="qvSelectedInfo">—</div>
              </div>

              <div class="d-flex gap-2">
                <button type="button" id="qvAddBtn" class="btn btn-primary rounded-pill px-4">
                  <i class="bi bi-cart-plus"></i> {{ __('messages.AddToCart') }}
                </button>
              </div>

              <div id="qvStatus" class="small text-muted mt-3" style="min-height:1.25rem;"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ==== Variant Picker Modal ==== --}}
<div class="modal fade" id="variantPickerModal" tabindex="-1" aria-labelledby="variantPickerLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4">
      <div class="modal-header">
        <h5 class="modal-title" id="variantPickerLabel">{{ __('messages.ChooseVariant') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.Close') }}"></button>
      </div>
      <div class="modal-body">
        <div id="vpProductTitle" class="fw-semibold mb-2">—</div>
        <ul id="vpVariantList" class="list-group mb-3"></ul>
        <div class="d-flex align-items-center justify-content-between">
          <div class="text-muted small" id="vpSelectedInfo">—</div>
          <button type="button" class="btn btn-primary rounded-pill px-4" id="vpConfirmBtn" disabled>
            <i class="bi bi-cart-plus"></i> {{ __('messages.AddToCart') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- ==== Page styles ==== --}}
<style>
  .category-hover-card {
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
  }
  .category-hover-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 24px rgba(16, 185, 129, 0.12) !important;
    border: 1px solid rgba(16, 185, 129, 0.3) !important;
  }
  .product-card {
    border-radius: 1rem;
    transition: transform .15s ease, box-shadow .15s ease;
    box-shadow: 0 2px 10px rgba(15,23,42,.06);
    background: #ffffff;
  }
  .product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(15,23,42,.12);
  }
  .product-media { position:relative; }
  .img-cover { width:100%; height:100%; object-fit:cover; display:block; }
  .media-gradient {
    position:absolute; inset:0;
    background: linear-gradient(to top, rgba(0,0,0,.35), rgba(0,0,0,0) 50%);
    opacity:0; transition: opacity .2s ease;
    pointer-events: none;
  }
  .product-media:hover .media-gradient { opacity:.9; }
  .icon-stack {
    position:absolute; top:.6rem; right:.6rem; display:flex; flex-direction:column; gap:.4rem; z-index:2;
  }
  .qv-media {
    position:relative; height:100%; min-height: 420px;
    background:#0b1220;
    display:flex; align-items:center; justify-content:center;
    overflow:hidden; border-top-left-radius:1rem; border-bottom-left-radius:1rem;
  }
  .qv-img {
    max-width:100%; max-height:80vh; transition: transform .1s ease;
    cursor: zoom-in; user-select:none;
  }
  @media (max-width: 991.98px) {
    .qv-media { border-bottom-left-radius:0; border-top-right-radius:1rem; }
  }
</style>

{{-- ==== Quick View + Variant Picker + Newsletter scripts ==== --}}
<script>
(function(){
  const NOIMG    = @json(asset('images/products/no-image.png'));
  const CURRENCY = @json($currency);
  const ALLOW_OVERSELLING = window.__ALLOW_OVERSELLING__ !== false;
  const OUT_OF_STOCK_MSG = @json(__('messages.OutOfStock'));

  function safeParse(str){ try { return JSON.parse(str || '[]'); } catch(e){ return []; } }
  function formatPrice(amount, currency) {
    const sym = currency || CURRENCY;
    const num = Number(amount || 0);
    const formatted = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return sym + formatted;
  }
  const money = (v, currency) => formatPrice(v, currency);
  const html  = (s) => String(s||'').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

  /* ---------- QUICK VIEW ---------- */
  const qvModalEl = document.getElementById('quickViewModal');
  const imgEl     = document.getElementById('qvImg');
  const titleEl   = document.getElementById('qvTitle');
  const priceEl   = document.getElementById('qvPrice');
  const descEl    = document.getElementById('qvDesc');
  const wrapEl    = document.getElementById('qvVariantWrap');
  const listEl    = document.getElementById('qvVariantList');
  const infoEl    = document.getElementById('qvSelectedInfo');
  const addBtn    = document.getElementById('qvAddBtn');
  const statusEl  = document.getElementById('qvStatus');

  let qvProduct = null;
  let qvSelected = null;

  document.addEventListener('click', function(e){
    const trigger = e.target.closest('.js-quick-view');
    if(!trigger) return;
    e.preventDefault();

    const variants = safeParse(trigger.dataset.variants);
    const simpleStock = (trigger.dataset.stock !== undefined && trigger.dataset.stock !== '') ? parseInt(trigger.dataset.stock, 10) : null;
    qvProduct = {
      id         : Number(trigger.dataset.id),
      slug       : trigger.dataset.slug,
      name       : trigger.dataset.name || '',
      price      : parseFloat(trigger.dataset.price || '0'),
      image      : trigger.dataset.image || NOIMG,
      currency   : trigger.dataset.currency || CURRENCY,
      description: trigger.dataset.description || '',
      variants   : Array.isArray(variants) ? variants : [],
      stock      : simpleStock
    };

    imgEl.src = qvProduct.image || NOIMG;
    titleEl.textContent = qvProduct.name || '—';
    descEl.innerHTML = (qvProduct.description || '').split('\n').map(html).join('<br>');

    listEl.innerHTML = '';
    qvSelected = null;

    if ((qvProduct.variants || []).length){
      wrapEl.classList.remove('d-none');
      (qvProduct.variants || []).forEach(v => {
        const priceShow = (typeof v.display_price !== 'undefined') ? v.display_price : v.price;
        const vStock = (typeof v.stock !== 'undefined' && v.stock !== null) ? Number(v.stock) : null;
        const outOfStock = !ALLOW_OVERSELLING && vStock !== null && vStock <= 0;
        const stockLabel = (!ALLOW_OVERSELLING && outOfStock) ? ' <span class="text-danger small">— ' + html(OUT_OF_STOCK_MSG) + '</span>' : '';
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex align-items-center justify-content-between' + (outOfStock ? ' opacity-75' : '');
        li.innerHTML = `
          <div>
            <div class="fw-semibold">${html(v.name || '')}${stockLabel}</div>
            <div class="text-muted small">${money(priceShow, qvProduct.currency)}</div>
          </div>
          <div><input class="form-check-input" type="radio" name="qvChoice" value="${v.id}"></div>
        `;
        listEl.appendChild(li);
      });
      infoEl.textContent = @json(__('messages.SelectVariant'));
      addBtn.disabled = true;
      listEl.addEventListener('change', onQVChange, { once:true });
      priceEl.textContent = money(qvProduct.price, qvProduct.currency);
    } else {
      wrapEl.classList.add('d-none');
      infoEl.textContent = '—';
      const simpleOut = !ALLOW_OVERSELLING && qvProduct.stock != null && Number(qvProduct.stock) <= 0;
      addBtn.disabled = simpleOut;
      if (simpleOut) statusEl.textContent = OUT_OF_STOCK_MSG; else statusEl.textContent = '';
      priceEl.textContent = money(qvProduct.price, qvProduct.currency);
    }

    statusEl.textContent = '';
    if (window.bootstrap && qvModalEl) bootstrap.Modal.getOrCreateInstance(qvModalEl).show();
  });

  function onQVChange(){
    const chosen = listEl.querySelector('input[name="qvChoice"]:checked');
    if(!chosen || !qvProduct) return;
    const v = (qvProduct.variants || []).find(x => String(x.id) === String(chosen.value));
    if(!v) return;
    qvSelected = v;
    const pShow = (typeof v.display_price !== 'undefined') ? v.display_price : v.price;
    priceEl.textContent = money(pShow, qvProduct.currency);
    if(v.image) imgEl.src = v.image;

    const vStock = (typeof v.stock !== 'undefined' && v.stock !== null) ? Number(v.stock) : null;
    const isOut = !ALLOW_OVERSELLING && vStock !== null && vStock <= 0;
    addBtn.disabled = isOut;
    statusEl.textContent = isOut ? OUT_OF_STOCK_MSG : '';
    infoEl.textContent = `${v.name || ''} ${isOut ? '— ' + OUT_OF_STOCK_MSG : ''}`;
    listEl.addEventListener('change', onQVChange, { once:true });
  }

  // Quick View Add-to-cart
  addBtn && addBtn.addEventListener('click', function(){
    if(!qvProduct) return;
    const hasVariants = (qvProduct.variants || []).length > 0;
    if(hasVariants && !qvSelected){
      statusEl.textContent = @json(__('messages.PleaseSelectVariantFirst'));
      return;
    }
    const payload = {
      product_id : qvProduct.id,
      variant_id : qvSelected ? qvSelected.id : null,
      quantity   : 1
    };
    if (window.CartStore && typeof window.CartStore.addItem === 'function') {
      window.CartStore.addItem(payload).then(() => {
        statusEl.textContent = @json(__('messages.AddedToCartExclamation'));
        setTimeout(() => {
          if (window.bootstrap && qvModalEl) bootstrap.Modal.getInstance(qvModalEl)?.hide();
        }, 600);
      }).catch(err => {
        statusEl.textContent = err?.message || @json(__('messages.CouldNotAddToCart'));
      });
    }
  });

  /* ---------- VARIANT PICKER ---------- */
  const vpEl    = document.getElementById('variantPickerModal');
  const vpTitle = document.getElementById('vpProductTitle');
  const vpList  = document.getElementById('vpVariantList');
  const vpInfo  = document.getElementById('vpSelectedInfo');
  const vpBtn   = document.getElementById('vpConfirmBtn');

  let vpProduct = null;
  let vpSelected = null;

  document.addEventListener('click', function(e){
    const btn = e.target.closest('.js-add-to-cart');
    if (!btn) return;

    const variants = safeParse(btn.dataset.variants);
    if (Array.isArray(variants) && variants.length > 0) {
      e.preventDefault();
      e.stopPropagation();

      vpProduct = {
        id: Number(btn.dataset.id),
        name: btn.dataset.name || '',
        currency: btn.dataset.currency || CURRENCY,
        variants: variants
      };

      vpTitle.textContent = vpProduct.name || '—';
      vpList.innerHTML = '';
      vpSelected = null;
      vpBtn.disabled = true;
      vpInfo.textContent = @json(__('messages.SelectVariant'));

      vpProduct.variants.forEach(v => {
        const priceShow = (typeof v.display_price !== 'undefined') ? v.display_price : v.price;
        const vStock = (typeof v.stock !== 'undefined' && v.stock !== null) ? Number(v.stock) : null;
        const outOfStock = !ALLOW_OVERSELLING && vStock !== null && vStock <= 0;
        const stockLabel = (!ALLOW_OVERSELLING && outOfStock) ? ' <span class="text-danger small">— ' + html(OUT_OF_STOCK_MSG) + '</span>' : '';
        const li = document.createElement('li');
        li.className = 'list-group-item d-flex align-items-center justify-content-between' + (outOfStock ? ' opacity-75' : '');
        li.innerHTML = `
          <div>
            <div class="fw-semibold">${html(v.name || '')}${stockLabel}</div>
            <div class="text-muted small">${money(priceShow, vpProduct.currency)}</div>
          </div>
          <div><input class="form-check-input" type="radio" name="vpChoice" value="${v.id}"></div>
        `;
        vpList.appendChild(li);
      });

      if (window.bootstrap && vpEl) bootstrap.Modal.getOrCreateInstance(vpEl).show();
    }
  }, true);

  vpList && vpList.addEventListener('change', function(){
    const chosen = vpList.querySelector('input[name="vpChoice"]:checked');
    if (!chosen || !vpProduct) return;
    const v = (vpProduct.variants || []).find(x => String(x.id) === String(chosen.value));
    if (!v) return;
    vpSelected = v;

    const vStock = (typeof v.stock !== 'undefined' && v.stock !== null) ? Number(v.stock) : null;
    const isOut = !ALLOW_OVERSELLING && vStock !== null && vStock <= 0;
    vpBtn.disabled = isOut;
    vpInfo.textContent = `${v.name || ''} ${isOut ? '— ' + OUT_OF_STOCK_MSG : ''}`;
  });

  vpBtn && vpBtn.addEventListener('click', function(){
    if (!vpProduct || !vpSelected) return;
    if (window.CartStore && typeof window.CartStore.addItem === 'function') {
      window.CartStore.addItem({
        product_id: vpProduct.id,
        variant_id: vpSelected.id,
        quantity: 1
      }).then(() => {
        if (window.bootstrap && vpEl) bootstrap.Modal.getInstance(vpEl)?.hide();
      });
    }
  });

  /* ---------- NEWSLETTER ---------- */
  const form = document.getElementById("newsletterForm");
  const emailInput = document.getElementById("newsletterEmail");
  const btn = document.getElementById("newsletterBtn");
  const msg = document.getElementById("newsletterMsg");

  if (form) {
    form.addEventListener("submit", async function (e) {
      e.preventDefault();
      msg.textContent = "";
      btn.disabled = true;
      try {
        const token = document.querySelector('input[name="_token"]')?.value || "";
        const res = await fetch("{{ route('newsletter.subscribe') }}", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": token,
            "Accept": "application/json"
          },
          body: JSON.stringify({ email: emailInput.value })
        });
        const data = await res.json();
        if (res.ok) {
          msg.className = "small text-success mt-2";
          msg.textContent = data.message || "Thank you for subscribing!";
          form.reset();
        } else {
          msg.className = "small text-danger mt-2";
          msg.textContent = data.message || "Something went wrong.";
        }
      } catch (err) {
        msg.className = "small text-danger mt-2";
        msg.textContent = "Network error. Please try again.";
      } finally {
        btn.disabled = false;
      }
    });
  }
})();
</script>
