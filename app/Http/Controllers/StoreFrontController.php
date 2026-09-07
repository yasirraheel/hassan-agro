<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\StoreBanner;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Schema;
use DB;
use Illuminate\Http\Request;

class StoreFrontController extends Controller
{
    /**
     * Homepage — blocks driven by StoreSetting->homepage_lineup.
     */
    public function index(Request $request)
    {
        $s = StoreSetting::firstOrFail();

        // 1) Load lineup (already cast to array by StoreSetting::$casts)
        $lineup = is_array($s->homepage_lineup) ? $s->homepage_lineup : [];

        // 2) Legacy fallback (home_collections -> lineup)
        if (empty($lineup)) {
            $legacy = $s->home_collections ?? [];
            if (is_string($legacy)) {
                $legacy = json_decode($legacy, true) ?: [];
            }
            if ($legacy) {
                $rows = collect($legacy)
                    ->filter(fn ($r) => is_array($r) && ! empty($r['collection_id']) && (
                        ! array_key_exists('visible', $r)
                        || filter_var($r['visible'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false
                    ))
                    ->sortBy(fn ($r) => (int) ($r['sort_order'] ?? 9999))
                    ->values();

                $ids = $rows->pluck('collection_id')->map(fn ($v) => (int) $v)->unique()->all();
                $idToSlug = $ids ? Collection::whereIn('id', $ids)->pluck('slug', 'id')->toArray() : [];

                $lineup = [];
                foreach ($rows as $r) {
                    $slug = (string) ($idToSlug[(int) $r['collection_id']] ?? '');
                    if ($slug === '') {
                        continue;
                    }
                    $limit = max(1, (int) ($r['limit'] ?? 8));
                    $lineup[] = [
                        'type' => 'collection',
                        'slug' => $slug,
                        'limit' => $limit,
                        'layout' => 'grid',
                        'title_override' => '',
                    ];
                }
            }
        }

        // ===== Shared price SQL (mirrors shop()) =====
        $minVariantSub = DB::table('product_variants')
            ->select('product_id', DB::raw('MIN(price) AS min_variant_price'))
            ->groupBy('product_id');

        // Base: if a product has variants, use MIN(variant.price); else use products.price
        $baseExpr = 'COALESCE(pvmin.min_variant_price, products.price)';

        // discount_method: '1' => percent, '2' => fixed
        $discValExpr = 'IFNULL(products.discount, 0)';
        $afterDiscountExpr = "GREATEST(0,
            CASE
                WHEN products.discount_method = '1' THEN $baseExpr - ($baseExpr * ($discValExpr/100))
                WHEN products.discount_method = '2' THEN $baseExpr - LEAST($discValExpr, $baseExpr)
                ELSE $baseExpr
            END
        )";

        // tax_method: '2' => Inclusive (leave as-is), otherwise treat as Exclusive and add tax
        $taxRateExpr = 'COALESCE(products.TaxNet, 0)';
        $finalExpr = "ROUND(
            CASE
                WHEN products.tax_method = '2' THEN $afterDiscountExpr
                ELSE $afterDiscountExpr * (1 + ($taxRateExpr/100))
            END, 2
        )";

        // 3) Build blocks
        $blocks = [];
        $defaultTaxRate = (float) ($s->default_tax_rate ?? 0);

        foreach ($lineup as $i => $item) {
            if (! is_array($item) || empty($item['type'])) {
                continue;
            }
            $type = strtolower((string) $item['type']);

            if ($type === 'hero') {
                $blocks[] = [
                    'type' => 'hero',
                    'title' => $s->hero_title ?? null,
                    'subtitle' => $s->hero_subtitle ?? null,
                    'image' => $s->hero_image_path ?? null,
                    'cfg' => ['index' => $i],
                ];

                continue;
            }

            if ($type === 'newsletter') {
                $blocks[] = [
                    'type' => 'newsletter',
                    'title' => __('Newsletter'),
                    'cfg' => ['index' => $i],
                ];

                continue;
            }

            if ($type === 'collection') {
                $slug = trim((string) ($item['slug'] ?? ($item['handle'] ?? '')));
                if ($slug === '') {
                    continue;
                }

                $limit = max(1, (int) ($item['limit'] ?? 8));
                $layout = in_array(($item['layout'] ?? 'grid'), ['grid', 'carousel'], true) ? $item['layout'] : 'grid';
                $titleOverride = trim((string) ($item['title_override'] ?? ''));

                $collection = Collection::where('slug', $slug)->first()
                    ?: (is_numeric($slug) ? Collection::find((int) $slug) : null);
                if (! $collection) {
                    continue;
                }

                $colTitle = $titleOverride !== '' ? $titleOverride : ($collection->title ?? $collection->name ?? $slug);

                // === Use the same SQL pipeline as shop(), scoped to this collection ===
                $products = Product::query()
                    ->where('products.is_active', 1)
                    ->where('products.hide_from_online_store', 0)
                    ->with(['variants:id,product_id,name,price,image']) // for QuickView/variant picker
                    ->join('collection_product', 'collection_product.product_id', '=', 'products.id')
                    ->where('collection_product.collection_id', $collection->id)
                    ->leftJoinSub($minVariantSub, 'pvmin', function ($join) {
                        $join->on('pvmin.product_id', '=', 'products.id');
                    })
                    ->addSelect(
                        'products.*',
                        DB::raw("$baseExpr AS base_price"),
                        DB::raw("$afterDiscountExpr AS after_discount"),
                        DB::raw("$finalExpr AS final_display_price")
                    )
                    ->orderBy('collection_product.sort_order')
                    ->orderBy('products.created_at', 'desc')
                    ->take($limit)
                    ->get();

                // Attach display_price to product (from SQL) AND compute each variant's display price (PHP)
                foreach ($products as $p) {
                    // Product display price from SQL
                    $p->display_price = (float) ($p->final_display_price ?? 0);

                    // Variant display prices computed with same rules as SQL
                    $taxRate = is_numeric($p->TaxNet) ? (float) $p->TaxNet : $defaultTaxRate;
                    $discVal = is_numeric($p->discount) ? (float) $p->discount : 0.0;
                    $isPercent = (string) $p->discount_method === '1';
                    $isInclusive = (string) $p->tax_method === '2';

                    if ($p->relationLoaded('variants') && $p->variants) {
                        foreach ($p->variants as $v) {
                            $price = (float) ($v->price ?? 0);
                            // discount
                            if ($discVal > 0) {
                                $price = $isPercent ? ($price - ($price * $discVal / 100)) : ($price - min($discVal, $price));
                                if ($price < 0) {
                                    $price = 0;
                                }
                            }
                            // tax
                            if (! $isInclusive && $taxRate > 0) {
                                $price = $price * (1 + $taxRate / 100);
                            }
                            $v->display_price = round($price, 2);
                        }
                    }
                }

                $this->attachStockToProducts($products, $s->default_warehouse_id);

                if ($s->hide_out_of_stock ?? false) {
                    $products = $products->filter(fn ($p) => $this->productHasStock($p));
                }

                $blocks[] = [
                    'type' => 'collection',
                    'title' => $colTitle,
                    'collection' => $collection,
                    'products' => $products, // each $p has display_price, stock; each variant has display_price, stock
                    'cfg' => [
                        'limit' => $limit,
                        'layout' => $layout,
                        'index' => $i,
                    ],
                ];
            }
        }

        // 4) Active banners
        $banners = StoreBanner::query()
            ->where('active', 1)
            ->whereIn('position', ['top_left', 'top_right', 'center_left', 'center_right', 'footer_left', 'footer_right'])
            ->orderBy('position')
            ->orderBy('updated_at', 'desc')
            ->get();

        foreach ($banners as $b) {
            $b->image_url = asset($b->image ?: 'images/brands/no-image.png');
        }

        // 5) Featured Best-Sellers & Latest Arrivals for Homepage
        $baseFeaturedQuery = Product::query()
            ->whereNull('products.deleted_at')
            ->where('products.is_active', 1)
            ->where('products.hide_from_online_store', 0)
            ->with(['variants:id,product_id,name,price,image'])
            ->leftJoinSub($minVariantSub, 'pvmin', function ($join) {
                $join->on('pvmin.product_id', '=', 'products.id');
            })
            ->addSelect(
                'products.*',
                DB::raw("$baseExpr AS base_price"),
                DB::raw("$afterDiscountExpr AS after_discount"),
                DB::raw("$finalExpr AS final_display_price")
            );

        $featuredProducts = (clone $baseFeaturedQuery)
            ->orderBy('products.created_at', 'desc')
            ->take(8)
            ->get();

        $latestProducts = (clone $baseFeaturedQuery)
            ->orderBy('products.id', 'desc')
            ->take(8)
            ->get();

        foreach ($featuredProducts as $p) {
            $p->display_price = (float) ($p->final_display_price ?? $p->price ?? 0);
        }
        foreach ($latestProducts as $p) {
            $p->display_price = (float) ($p->final_display_price ?? $p->price ?? 0);
        }
        $this->attachStockToProducts($featuredProducts, $s->default_warehouse_id);
        $this->attachStockToProducts($latestProducts, $s->default_warehouse_id);

        // 6) Categories with counts and top products for showcases
        $categories = Category::withCount(['products' => function ($q) {
            $q->where('is_active', 1)->where('hide_from_online_store', 0);
        }])->orderBy('name')->get();

        $categoryProducts = [];
        foreach ($categories as $cat) {
            if ($cat->products_count > 0) {
                $catProds = (clone $baseFeaturedQuery)
                    ->where('products.category_id', $cat->id)
                    ->orderBy('products.created_at', 'desc')
                    ->take(8)
                    ->get();
                foreach ($catProds as $p) {
                    $p->display_price = (float) ($p->final_display_price ?? $p->price ?? 0);
                }
                $this->attachStockToProducts($catProds, $s->default_warehouse_id);
                $categoryProducts[$cat->id] = $catProds;
            }
        }

        $viewData = [
            's' => $s,
            'blocks' => $blocks,
            'categories' => $categories,
            'banners' => $banners,
            'featuredProducts' => $featuredProducts,
            'latestProducts' => $latestProducts,
            'categoryProducts' => $categoryProducts,
        ];

        return view('store.index', $viewData);
    }

    /**
     * Shop — products with filters.
     * Sorting/filters use base "effective_price" (min variant or product price).
     * UI shows final display price (discount + tax) computed per item after fetch.
     */

     public function shop(Request $request)
    {
        $s = StoreSetting::firstOrFail();

        $q = trim((string) $request->get('q', ''));
        $cat = $request->get('category');
        $minPrice = $request->get('min');
        $maxPrice = $request->get('max');
        $sort = $request->get('sort', 'latest');   // latest|price_asc|price_desc
        $coll = $request->get('collection');       // id or slug

        // 1) Subquery: MIN(variant.price) per product
        $minVariantSub = DB::table('product_variants')
            ->select('product_id', DB::raw('MIN(price) AS min_variant_price'))
            ->groupBy('product_id');

        // 2) SQL price pipeline (MySQL-compatible)
        $baseExpr = 'COALESCE(pvmin.min_variant_price, products.price)';

        // discount_method: '1'=percent, '2'=fixed (varchar)
        $discValExpr = 'IFNULL(products.discount, 0)';
        $afterDiscountExpr = "GREATEST(0,
            CASE
                WHEN products.discount_method = '1' THEN $baseExpr - ($baseExpr * ($discValExpr/100))
                WHEN products.discount_method = '2' THEN $baseExpr - LEAST($discValExpr, $baseExpr)
                ELSE $baseExpr
            END
        )";

        // tax_method: '1'=Exclusive, '2'=Inclusive (varchar);  TaxNet
        $taxRateExpr = 'COALESCE(products.TaxNet, 0)';
        $finalExpr = "ROUND(
            CASE
                WHEN products.tax_method = '2' THEN $afterDiscountExpr
                ELSE $afterDiscountExpr * (1 + ($taxRateExpr/100))
            END, 2
        )";

        $productsQuery = Product::query()
            ->where('deleted_at', '=', null)
            ->where('is_active', 1)
            ->where('hide_from_online_store', 0)
            // Note: product_variants table doesn't have a `qty` column; stock comes from product_warehouse.qte
            ->with(['variants:id,product_id,name,price,image']) // eager for Quick View / picker
            ->leftJoinSub($minVariantSub, 'pvmin', function ($join) {
                $join->on('pvmin.product_id', '=', 'products.id');
            })
            ->addSelect(
                'products.*',
                DB::raw("$baseExpr AS base_price"),
                DB::raw("$afterDiscountExpr AS after_discount"),
                DB::raw("$finalExpr AS final_display_price")   // <= final price for filter/sort/UI
            );

        if ($s->hide_out_of_stock && $s->default_warehouse_id) {
            $inStockIds = $this->getInStockProductIds((int) $s->default_warehouse_id);
            $productsQuery->whereIn('products.id', $inStockIds);
        }

        $products = $productsQuery
            // Search
            ->when($q !== '', function ($qb) use ($q) {
                $qb->where('products.name', 'like', "%{$q}%");
            })
            // Category
            ->when($cat, function ($qb) use ($cat) {
                $qb->where('products.category_id', $cat);
            })
            // Price range (by final price)
            ->when(is_numeric($minPrice), function ($qb) use ($finalExpr, $minPrice) {
                $qb->whereRaw("$finalExpr >= ?", [(float) $minPrice]);
            })
            ->when(is_numeric($maxPrice), function ($qb) use ($finalExpr, $maxPrice) {
                $qb->whereRaw("$finalExpr <= ?", [(float) $maxPrice]);
            })
            // Collection: id or slug
            ->when($coll, function ($qb) use ($coll) {
                $qb->whereHas('collections', function ($rel) use ($coll) {
                    if (is_numeric($coll)) {
                        $rel->where('collections.id', (int) $coll);
                    } else {
                        $rel->where('collections.slug', (string) $coll);
                    }
                });
            });

        // Sort
        if ($sort === 'price_asc') {
            $products->orderByRaw("$finalExpr ASC");
        } elseif ($sort === 'price_desc') {
            $products->orderByRaw("$finalExpr DESC");
        } else {
            $products->orderBy('products.created_at', 'desc');
        }

        $products = $products->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get(['id', 'name']);
        $collections = Collection::orderBy('title')
            ->get(['id', 'title', 'slug'])
            ->map(function ($c) {
                $c->title = $c->title ?: ($c->name ?? '');

                return $c;
            });

        // Attach display_price for the Blade (use SQL-computed final_display_price)
        foreach ($products as $p) {
            $p->display_price = (float) ($p->final_display_price ?? 0);
        }
        $this->attachStockToProducts($products, $s->default_warehouse_id);

        $currency = $s->currency_code ?? '$';

        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest' || $request->has('ajax')) {
            $gridHtml = view('store.partials.shop-product-grid', [
                's' => $s,
                'products' => $products,
                'categories' => $categories,
                'collections' => $collections,
                'q' => $q,
                'cat' => $cat,
                'collection' => $coll,
                'min' => $minPrice,
                'max' => $maxPrice,
                'sort' => $sort,
                'currency' => $currency,
            ])->render();

            return response()->json([
                'html' => $gridHtml,
                'total' => $products->total(),
                'total_text' => trans_choice('messages.products', $products->total(), ['count' => $products->total()]),
                'has_filters' => filled($q) || filled($cat) || filled($coll) || filled($minPrice) || filled($maxPrice),
            ]);
        }

        return view('store.shop', [
            's' => $s,
            'products' => $products,
            'categories' => $categories,
            'collections' => $collections,
            'q' => $q,
            'cat' => $cat,
            'min' => $minPrice,
            'max' => $maxPrice,
            'sort' => $sort,
            'collection' => $coll,
            'currency' => $currency,
        ]);
    }

    /**
     * Dedicated Product Detail Page
     */
    public function productDetail(Request $request, $identifier)
    {
        $s = StoreSetting::firstOrFail();

        // 1) Find product by code, id, or name
        $product = Product::query()
            ->where('deleted_at', '=', null)
            ->where('is_active', 1)
            ->where('hide_from_online_store', 0)
            ->where(function ($q) use ($identifier) {
                $q->where('code', $identifier)
                  ->orWhere('id', is_numeric($identifier) ? (int) $identifier : 0)
                  ->orWhere('name', 'like', str_replace(['-', '_'], ' ', $identifier));
            })
            ->with(['variants', 'category', 'brand', 'unit'])
            ->first();

        if (! $product) {
            $all = Product::where('deleted_at', null)->where('is_active', 1)->get();
            $cleanIdent = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$identifier));
            $product = $all->first(function ($p) use ($cleanIdent) {
                return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $p->name)) === $cleanIdent
                    || strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$p->code)) === $cleanIdent;
            });
        }

        if (! $product) {
            abort(404, __('Product not found'));
        }

        // 2) Compute display price for product & variants
        $defaultTaxRate = (float) ($s->default_tax_rate ?? 0);
        $taxRate = is_numeric($product->TaxNet) ? (float) $product->TaxNet : $defaultTaxRate;
        $discVal = is_numeric($product->discount) ? (float) $product->discount : 0.0;
        $isPercent = (string) $product->discount_method === '1';
        $isInclusive = (string) $product->tax_method === '2';

        $basePrice = (float) $product->price;
        if ($product->variants && $product->variants->isNotEmpty()) {
            $minV = $product->variants->min('price');
            if ($minV !== null) {
                $basePrice = (float) $minV;
            }
        }

        $afterDisc = $discVal > 0 
            ? ($isPercent ? ($basePrice - ($basePrice * $discVal / 100)) : ($basePrice - min($discVal, $basePrice)))
            : $basePrice;
        $afterDisc = max(0, $afterDisc);

        $finalPrice = (! $isInclusive && $taxRate > 0)
            ? ($afterDisc * (1 + $taxRate / 100))
            : $afterDisc;

        $product->display_price = round($finalPrice, 2);

        // Variant display prices
        if ($product->relationLoaded('variants') && $product->variants) {
            foreach ($product->variants as $v) {
                $vp = (float) ($v->price ?? 0);
                if ($discVal > 0) {
                    $vp = $isPercent ? ($vp - ($vp * $discVal / 100)) : ($vp - min($discVal, $vp));
                    $vp = max(0, $vp);
                }
                if (! $isInclusive && $taxRate > 0) {
                    $vp = $vp * (1 + $taxRate / 100);
                }
                $v->display_price = round($vp, 2);
            }
        }

        // Attach stock
        $this->attachStockToProducts(collect([$product]), $s->default_warehouse_id);

        // 3) Load Related Products (same category, up to 4)
        $relatedProducts = Product::query()
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->where('hide_from_online_store', 0)
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn($q) => $q->where('category_id', $product->category_id))
            ->with(['variants:id,product_id,name,price,image'])
            ->take(4)
            ->get();

        foreach ($relatedProducts as $rp) {
            $rpTax = is_numeric($rp->TaxNet) ? (float) $rp->TaxNet : $defaultTaxRate;
            $rpDisc = is_numeric($rp->discount) ? (float) $rp->discount : 0.0;
            $rpIsPct = (string) $rp->discount_method === '1';
            $rpIsInc = (string) $rp->tax_method === '2';
            $rpBase = (float) $rp->price;
            if ($rp->variants && $rp->variants->isNotEmpty()) {
                $rpMinV = $rp->variants->min('price');
                if ($rpMinV !== null) $rpBase = (float) $rpMinV;
            }
            $rpAfter = $rpDisc > 0 ? ($rpIsPct ? ($rpBase - ($rpBase * $rpDisc / 100)) : ($rpBase - min($rpDisc, $rpBase))) : $rpBase;
            $rpFinal = (! $rpIsInc && $rpTax > 0) ? ($rpAfter * (1 + $rpTax / 100)) : $rpAfter;
            $rp->display_price = round(max(0, $rpFinal), 2);
        }
        $this->attachStockToProducts($relatedProducts, $s->default_warehouse_id);

        return view('store.product-detail', [
            's' => $s,
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'currency' => $s->currency_code ?? 'Rs ',
        ]);
    }

    public function contact()
    {
        $s = StoreSetting::first();

        return view('store.contact', compact('s'));
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:190',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:190',
            'subject' => 'nullable|string|max:190',
            'message' => 'required|string|max:5000',
            'company' => 'nullable|string|max:190', // honeypot
        ]);

        // Honeypot → quietly succeed
        if (! empty($data['company'])) {
            return back()->with('success', __('Thanks!'))->withInput();
        }

        $s = StoreSetting::first();

        // Example mail:
        // \Mail::to($s->contact_email ?? config('mail.from.address'))
        //     ->send(new \App\Mail\ContactFormMail($data));

        return back()->with('success', __('Your message has been sent. Thank you!'));
    }

    /**
     * Attach stock (qty) to each product and its variants from product_warehouse for the given warehouse.
     * Product without variants: $p->stock. Variants: $v->stock (fallback to $v->qty if no warehouse row).
     */
    private function attachStockToProducts($products, ?int $warehouseId): void
    {
        if (! $warehouseId || ! $products) {
            foreach ($products as $p) {
                $p->stock = 0;
                if ($p->relationLoaded('variants') && $p->variants) {
                    foreach ($p->variants as $v) {
                        $v->stock = (float) ($v->qty ?? 0);
                    }
                }
            }

            return;
        }

        $items = $products instanceof \Illuminate\Pagination\AbstractPaginator ? $products->items() : $products;
        $productIds = collect($items)->pluck('id')->unique()->filter()->values()->all();
        if (empty($productIds)) {
            return;
        }

        $variantIds = [];
        foreach ($items as $p) {
            if ($p->relationLoaded('variants') && $p->variants) {
                foreach ($p->variants as $v) {
                    $variantIds[] = $v->id;
                }
            }
        }
        $variantIds = array_values(array_unique(array_filter($variantIds)));

        $q = DB::table('product_warehouse')
            ->where('warehouse_id', $warehouseId)
            ->whereIn('product_id', $productIds);
        if (count($variantIds) > 0) {
            $q->where(function ($qb) use ($variantIds) {
                $qb->whereNull('product_variant_id')
                    ->orWhereIn('product_variant_id', $variantIds);
            });
        } else {
            $q->whereNull('product_variant_id');
        }
        $rows = $q->when(Schema::hasColumn('product_warehouse', 'deleted_at'), fn ($qb) => $qb->whereNull('deleted_at'))
            ->select('product_id', 'product_variant_id', 'qte')
            ->get();

        $stockMap = [];
        foreach ($rows as $r) {
            $pid = (int) $r->product_id;
            $vid = $r->product_variant_id !== null ? (int) $r->product_variant_id : null;
            $key = $vid !== null ? "{$pid}:{$vid}" : "{$pid}:p";
            $stockMap[$key] = (float) $r->qte;
        }

        foreach ($items as $p) {
            $pid = (int) $p->id;
            if ($p->relationLoaded('variants') && $p->variants && $p->variants->isNotEmpty()) {
                // For products with variants, prefer variant-level stock rows.
                // If your DB only tracks product-level stock (product_variant_id NULL), use that as a fallback for each variant.
                $p->stock = null;
                $productFallback = $stockMap["{$pid}:p"] ?? null;
                foreach ($p->variants as $v) {
                    $key = "{$pid}:" . (int) $v->id;
                    if (array_key_exists($key, $stockMap)) {
                        $v->stock = (float) $stockMap[$key];
                    } elseif ($productFallback !== null) {
                        $v->stock = (float) $productFallback;
                    } else {
                        // Legacy fallback if a `qty` column exists on variants
                        $v->stock = (float) ($v->qty ?? 0);
                    }
                }
            } else {
                $p->stock = $stockMap["{$pid}:p"] ?? 0;
            }
        }
    }

    /**
     * Whether the product has at least one unit in stock (after attachStockToProducts).
     */
    private function productHasStock($p): bool
    {
        if ($p->relationLoaded('variants') && $p->variants && $p->variants->isNotEmpty()) {
            return $p->variants->contains(fn ($v) => (float) ($v->stock ?? 0) > 0);
        }

        return (float) ($p->stock ?? 0) > 0;
    }

    /**
     * Product IDs that have at least one unit in stock in the given warehouse.
     * Used when hide_out_of_stock is enabled.
     */
    private function getInStockProductIds(int $warehouseId): array
    {
        $q = DB::table('product_warehouse')
            ->where('warehouse_id', $warehouseId)
            ->where('qte', '>', 0);
        if (Schema::hasColumn('product_warehouse', 'deleted_at')) {
            $q->whereNull('deleted_at');
        }

        return $q->distinct()->pluck('product_id')->all();
    }

    /**
     * Real-time Elastic / Fuzzy Live Search for Storefront.
     * Searches products, categories, brands, formulations with pricing and stock calculations.
     */
    public function liveSearch(Request $request)
    {
        $s = StoreSetting::first() ?? new StoreSetting();
        $q = trim((string) $request->get('q', ''));
        $categoryId = $request->get('category_id');
        $limit = max(1, min(20, (int) $request->get('limit', 8)));
        $currency = $s->currency_code ?? 'Rs ';

        // 1) Shared Price Expressions (mirrors shop / index)
        $minVariantSub = DB::table('product_variants')
            ->select('product_id', DB::raw('MIN(price) AS min_variant_price'))
            ->groupBy('product_id');

        $baseExpr = 'COALESCE(pvmin.min_variant_price, products.price)';
        $discValExpr = 'IFNULL(products.discount, 0)';
        $afterDiscountExpr = "GREATEST(0,
            CASE
                WHEN products.discount_method = '1' THEN $baseExpr - ($baseExpr * ($discValExpr/100))
                WHEN products.discount_method = '2' THEN $baseExpr - LEAST($discValExpr, $baseExpr)
                ELSE $baseExpr
            END
        )";

        $taxRateExpr = 'COALESCE(products.TaxNet, 0)';
        $finalExpr = "ROUND(
            CASE
                WHEN products.tax_method = '2' THEN $afterDiscountExpr
                ELSE $afterDiscountExpr * (1 + ($taxRateExpr/100))
            END, 2
        )";

        // 2) If query is empty or very short, return trending categories & featured items
        if (mb_strlen($q) < 1) {
            $categories = Category::withCount(['products' => function ($query) {
                $query->where('is_active', 1)->where('hide_from_online_store', 0)->whereNull('deleted_at');
            }])
            ->having('products_count', '>', 0)
            ->orderBy('products_count', 'desc')
            ->take(6)
            ->get(['id', 'name', 'code']);

            $featured = Product::query()
                ->whereNull('products.deleted_at')
                ->where('products.is_active', 1)
                ->where('products.hide_from_online_store', 0)
                ->with(['variants:id,product_id,name,price,image', 'category:id,name', 'brand:id,name'])
                ->leftJoinSub($minVariantSub, 'pvmin', function ($join) {
                    $join->on('pvmin.product_id', '=', 'products.id');
                })
                ->addSelect(
                    'products.*',
                    DB::raw("$baseExpr AS base_price"),
                    DB::raw("$afterDiscountExpr AS after_discount"),
                    DB::raw("$finalExpr AS final_display_price")
                )
                ->orderBy('products.id', 'desc')
                ->take(6)
                ->get();

            $this->attachStockToProducts($featured, $s->default_warehouse_id);

            $formattedProducts = $featured->map(function ($p) use ($currency, $s) {
                return $this->formatSearchProduct($p, $currency, $s);
            });

            return response()->json([
                'success' => true,
                'query' => '',
                'total' => $featured->count(),
                'currency' => $currency,
                'products' => $formattedProducts,
                'categories' => $categories->map(fn($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'url' => route('store.shop', ['category' => $c->id]),
                    'count' => $c->products_count,
                ]),
                'brands' => [],
                'is_trending' => true,
            ]);
        }

        // 3) Search Products with Multi-token and Elastic Scoring
        $tokens = array_filter(preg_split('/\s+/', $q), fn($t) => mb_strlen($t) > 0);

        $query = Product::query()
            ->whereNull('products.deleted_at')
            ->where('products.is_active', 1)
            ->where('products.hide_from_online_store', 0)
            ->with(['variants:id,product_id,name,price,image', 'category:id,name', 'brand:id,name'])
            ->leftJoinSub($minVariantSub, 'pvmin', function ($join) {
                $join->on('pvmin.product_id', '=', 'products.id');
            })
            ->addSelect(
                'products.*',
                DB::raw("$baseExpr AS base_price"),
                DB::raw("$afterDiscountExpr AS after_discount"),
                DB::raw("$finalExpr AS final_display_price")
            );

        if ($categoryId && is_numeric($categoryId)) {
            $query->where('products.category_id', (int) $categoryId);
        }

        // Elastic Match: Exact, Prefix, Full phrase, or individual tokens
        $query->where(function ($sub) use ($q, $tokens) {
            $sub->where('products.name', 'like', "%{$q}%")
                ->orWhere('products.code', 'like', "%{$q}%")
                ->orWhere('products.note', 'like', "%{$q}%")
                ->orWhereHas('category', function ($cq) use ($q) {
                    $cq->where('name', 'like', "%{$q}%");
                })
                ->orWhereHas('brand', function ($bq) use ($q) {
                    $bq->where('name', 'like', "%{$q}%");
                })
                ->orWhereHas('variants', function ($vq) use ($q) {
                    $vq->where('name', 'like', "%{$q}%");
                });

            if (count($tokens) > 1) {
                $sub->orWhere(function ($allTokensQuery) use ($tokens) {
                    foreach ($tokens as $token) {
                        $allTokensQuery->where(function ($tq) use ($token) {
                            $tq->where('products.name', 'like', "%{$token}%")
                               ->orWhere('products.code', 'like', "%{$token}%")
                               ->orWhere('products.note', 'like', "%{$token}%");
                        });
                    }
                });
            }
        });

        // Smart ordering: exact matches on code/name first, then prefix, then general
        $escapedQ = addslashes($q);
        $query->orderByRaw("
            CASE
                WHEN products.code = '{$escapedQ}' THEN 1
                WHEN products.name = '{$escapedQ}' THEN 2
                WHEN products.name LIKE '{$escapedQ}%' THEN 3
                WHEN products.code LIKE '{$escapedQ}%' THEN 4
                WHEN products.name LIKE '%{$escapedQ}%' THEN 5
                ELSE 6
            END ASC, products.id DESC
        ");

        $totalCount = (clone $query)->count();
        $products = $query->take($limit)->get();

        $this->attachStockToProducts($products, $s->default_warehouse_id);

        $formattedProducts = $products->map(function ($p) use ($currency, $s) {
            return $this->formatSearchProduct($p, $currency, $s);
        });

        // 4) Search Categories
        $matchedCategories = Category::query()
            ->whereNull('deleted_at')
            ->where('name', 'like', "%{$q}%")
            ->withCount(['products' => function ($query) {
                $query->where('is_active', 1)->where('hide_from_online_store', 0)->whereNull('deleted_at');
            }])
            ->take(4)
            ->get(['id', 'name']);

        // 5) Search Brands
        $matchedBrands = Brand::query()
            ->whereNull('deleted_at')
            ->where('name', 'like', "%{$q}%")
            ->take(3)
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'query' => $q,
            'total' => $totalCount,
            'currency' => $currency,
            'products' => $formattedProducts,
            'categories' => $matchedCategories->map(fn($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'url' => route('store.shop', ['category' => $c->id]),
                'count' => $c->products_count,
            ]),
            'brands' => $matchedBrands->map(fn($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'url' => route('store.shop', ['q' => $b->name]),
            ]),
            'is_trending' => false,
        ]);
    }

    private function formatSearchProduct($p, $currency, $s)
    {
        $img = $p->image ? asset('images/products/' . $p->image) : asset('images/products/no-image.png');
        $displayPrice = (float) ($p->final_display_price ?? $p->price ?? 0);
        $hasVariants = $p->relationLoaded('variants') && $p->variants && $p->variants->isNotEmpty();
        $stock = (float) ($p->stock ?? 0);
        $allowOverselling = (bool) ($s->allow_overselling ?? true);
        $inStock = $allowOverselling || ($hasVariants ? $p->variants->contains(fn($v) => (float)($v->stock ?? 0) > 0) : $stock > 0);

        return [
            'id' => (int) $p->id,
            'name' => (string) $p->name,
            'code' => (string) ($p->code ?? ''),
            'slug' => (string) ($p->slug ?? $p->id),
            'category_name' => (string) ($p->category->name ?? 'General'),
            'category_id' => $p->category_id ? (int) $p->category_id : null,
            'brand_name' => (string) ($p->brand->name ?? ''),
            'image_url' => $img,
            'detail_url' => route('store.product.show', $p->code ?: $p->id),
            'price' => $displayPrice,
            'formatted_price' => $currency . number_format($displayPrice, 2, '.', ','),
            'in_stock' => $inStock,
            'stock' => $stock,
            'has_variants' => $hasVariants,
            'variants' => $hasVariants ? $p->variants->map(fn($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'price' => (float) ($v->price ?? 0),
                'image' => $v->image ? asset('images/products/' . $v->image) : null,
                'stock' => (float) ($v->stock ?? 0),
            ]) : [],
        ];
    }
}
