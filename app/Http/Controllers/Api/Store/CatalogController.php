<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Setting;
use App\Support\StorageImage;
use App\Support\StorePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    /* ------------------------------ HOME ------------------------------ */
    public function home()
    {
        $categories = Category::where('is_active', true)
            ->whereHas('products', fn ($q) => $q->active())
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->take(5)
            ->get();

        foreach ($categories as $category) {
            $category->setRelation('products', $category->products()->active()->with(['variants', 'brand', 'category'])->latest()->take(5)->get());
            $category->setAttribute(
                'cover',
                $category->image ?: Product::active()->where('category_id', $category->id)->whereNotNull('image')->value('image')
            );
        }

        $banners = Banner::live()->orderBy('sort_order')->orderBy('id')->get()->groupBy('position');

        $hero = Product::active()->with('category')->whereNotNull('image')->latest()->take(6)->get();
        if ($hero->isNotEmpty() && $hero->count() < 6) {
            $hero = collect(range(0, 5))->map(fn ($i) => $hero[$i % $hero->count()]);
        }
        $h = $hero->values();

        $topDeal = Product::active()->whereNotNull('image')
            ->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price')
            ->orderByRaw('(price - sale_price) / price desc')
            ->first();
        $newest = Product::active()->whereNotNull('image')->latest()->first();

        $picks = Product::active()->with(['variants', 'brand', 'category'])->where('stock', '>', 0)->inRandomOrder()->take(4)->get();

        // ----- default (fallback) content: same texts as the approved design -----
        $slides = [
            ['title' => 'Bold style, made for everyday.', 'text' => 'Fresh drops in shoes, watches and more — at offer prices.', 'cta' => 'Shop Now', 'link' => '/shop', 'image' => $h->get(0)?->image_url],
            ['title' => 'Time that defines your style.', 'text' => 'Statement pieces picked to complete your look.', 'cta' => 'View Offers', 'link' => '/shop?on_sale=1', 'image' => $h->get(1)?->image_url],
            ['title' => 'New arrivals, every single week.', 'text' => 'Be the first to grab the latest drops.', 'cta' => 'New Arrivals', 'link' => '/shop?sort=newest', 'image' => $h->get(2)?->image_url],
        ];
        $banner = ['title' => 'Beyond the basics.', 'text' => 'Highlight your best work in one place so your visitors can find exactly what they need.', 'cta' => 'Explore', 'link' => '/shop', 'image' => $topDeal?->image_url];
        $brandName = config('store.name');
        $halves = [
            ['class' => 'o-half--brand', 'title' => $brandName . ' Collection', 'text' => 'Explore our carefully selected collection of watches, shoes, accessories and trending fashion — designed for those who want to stand out with confidence.', 'image' => $h->get(3)?->image_url],
            ['class' => '', 'title' => 'Time that defines your style', 'text' => 'Discover stylish watches and modern statement pieces. Find the perfect watch to complete your everyday look.', 'image' => $h->get(4)?->image_url],
        ];
        $feature = [
            'eyebrow' => 'Just arrived',
            'title' => $newest?->name ?? 'The Collective',
            'text' => 'Fresh in store and ready to ship. Be the first to get it — limited stock available.',
            'cta' => 'Shop Now',
            'link' => $newest ? '/product/' . $newest->slug : '/shop',
            'image' => $newest?->image_url,
        ];

        // ----- banners added in Admin → Banners replace the defaults -----
        $mk = fn ($b) => [
            'title' => $b->title ?? '',
            'text' => $b->subtitle ?? '',
            'cta' => (str_starts_with((string) ($b->cta_label ?? ''), '/') || str_starts_with((string) ($b->cta_label ?? ''), 'http'))
                ? 'Shop Now'
                : ($b->cta_label ?: 'Shop Now'),
            'link' => self::internalLink($b->cta_url ?: '/shop'),
            'image' => $b->image_url,
        ];
        $bn = fn ($pos) => ($banners[$pos] ?? collect());

        if ($bn('hero')->isNotEmpty()) {
            $slides = $bn('hero')->map($mk)->values()->all();
        }
        if ($bn('banner')->isNotEmpty()) {
            $banner = $mk($bn('banner')->first());
        }
        if ($bn('split')->isNotEmpty()) {
            $fromAdmin = $bn('split')->take(2)->map(fn ($b) => $mk($b) + ['class' => ''])->values()->all();
            $halves = array_slice(array_merge($fromAdmin, array_slice($halves, count($fromAdmin))), 0, 2);
        }
        if ($bn('feature')->isNotEmpty()) {
            $feature = $mk($bn('feature')->first()) + ['eyebrow' => ''];
        }

        $featured = $categories->flatMap(fn ($c) => $c->products)->merge($picks)->merge($hero)->unique('id')->take(8);

        $collections = $categories->take(3)->map(function ($c) {
            $img = StorageImage::url($c->cover, (int) $c->id, $c->slug);

            return [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'count' => (int) $c->products_count,
                'image' => $img,
            ];
        })->values()->all();

        // ----- NEW: New Arrivals + Shop by Brand -----
        $newArrivals = Product::active()->with(['variants', 'brand', 'category'])->latest()->take(8)->get();

        $brandTabs = Brand::where('is_active', true)
            ->whereHas('products', fn ($q) => $q->active())
            ->withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('name')
            ->take(8)
            ->get();

        $brands = $brandTabs->map(fn ($b) => [
            'id' => $b->id,
            'name' => $b->name,
            'slug' => $b->slug,
            'count' => (int) $b->products_count,
            'products' => StorePresenter::productCards(
                Product::active()->with(['variants', 'brand', 'category'])
                    ->where('brand_id', $b->id)->latest()->take(4)->get()
            ),
        ])->values()->all();

        return response()->json([
            'slides' => $slides,
            'banner' => $banner,
            'halves' => $halves,
            'collections' => $collections,
            'feature' => $feature,
            'featured' => StorePresenter::productCards($featured),
            'new_arrivals' => StorePresenter::productCards($newArrivals),
            'brands' => $brands,
        ]);
    }

    /** Keeps old admin-entered links working (e.g. "/shop" or a full URL). */
    private static function internalLink(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '/shop';
        }
        $appUrl = rtrim(url('/'), '/');
        if (str_starts_with($url, $appUrl)) {
            $url = substr($url, strlen($appUrl)) ?: '/';
        }

        return $url;
    }

    /* ------------------------------ SHOP ------------------------------ */
    public function shop(Request $request)
    {
        $selectedCategories = array_values(array_filter((array) $request->input('category', [])));
        $selectedBrands = array_values(array_filter((array) $request->input('brand', [])));

        $query = Product::active()
            ->with(['variants', 'brand', 'category'])
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")
            ))
            ->when($selectedCategories, fn ($q) => $q->whereHas('category', fn ($c) => $c->whereIn('slug', $selectedCategories)))
            ->when($selectedBrands, fn ($q) => $q->whereHas('brand', fn ($b) => $b->whereIn('slug', $selectedBrands)))
            ->when($request->filled('min'), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $request->min]))
            ->when($request->filled('max'), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $request->max]))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
            ->when($request->boolean('on_sale'), fn ($q) => $q->whereNotNull('sale_price'));

        match ($request->input('sort')) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) asc'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) desc'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        $page = $query->paginate(12);

        return response()->json([
            'products' => StorePresenter::productCards($page->items()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'from' => $page->firstItem() ?? 0,
                'to' => $page->lastItem() ?? 0,
                'total' => $page->total(),
            ],
            'categories' => Category::where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->active()])
                ->orderBy('name')->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'count' => (int) $c->products_count])->all(),
            'brands' => Brand::where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->active()])
                ->orderBy('name')->get()
                ->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'slug' => $b->slug, 'count' => (int) $b->products_count])->all(),
        ]);
    }

    /* ----------------------------- PRODUCT ---------------------------- */
    public function product(Request $request, string $slug)
    {
        $product = Product::active()
            ->with(['category', 'subCategory', 'brand', 'variants'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::active()
            ->with(['variants', 'brand', 'category'])
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->inRandomOrder()
            ->take(4)
            ->get();

        $reviews = ProductReview::where('product_id', $product->id)->with('user')->latest()->get();
        $rvCount = $reviews->count();
        $rvAvg = $rvCount ? round($reviews->avg('rating'), 1) : 0;

        $canReview = false;
        $isWishlisted = false;
        if ($request->user()) {
            $uid = $request->user()->id;
            $myReview = ProductReview::where('product_id', $product->id)->where('user_id', $uid)->first();
            if (! $myReview) {
                $canReview = Order::where('user_id', $uid)
                    ->whereIn('status', ['delivered', 'completed'])
                    ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                    ->exists();
            }
            $isWishlisted = \App\Models\WishlistItem::where('user_id', $uid)->where('product_id', $product->id)->exists();
        }

        return response()->json([
            'product' => StorePresenter::productDetail($product) + [
                'category' => $product->category?->name,
                'sub_category' => $product->subCategory?->name,
            ],
            'related' => StorePresenter::productCards($related),
            'reviews' => [
                'count' => $rvCount,
                'average' => $rvAvg,
                'distribution' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($s) => [$s => $reviews->where('rating', $s)->count()])->all(),
                'items' => $reviews->map(fn ($r) => [
                    'id' => $r->id,
                    'rating' => (int) $r->rating,
                    'title' => $r->title,
                    'comment' => $r->comment,
                    'user' => $r->user?->name ?? 'Customer',
                    'date' => $r->created_at?->format('d M Y'),
                ])->values()->all(),
            ],
            'can_review' => $canReview,
            'is_wishlisted' => $isWishlisted,
            'url' => url('/product/' . $product->slug),
        ]);
    }

    /* ------------------------------ PAGES ----------------------------- */
    public function contact()
    {
        $s = Setting::orderByDesc('id')->first();
        $igUrl = $s?->instagram ?? '';
        $igHandle = $igUrl ? '@' . basename(rtrim(parse_url($igUrl, PHP_URL_PATH) ?? '', '/')) : '';

        return response()->json([
            'site_name' => $s?->site_name ?? config('store.name'),
            'phone' => $s?->phone ?? '',
            'whatsapp' => $s?->whatsapp ?? '',
            'email' => $s?->email ?? '',
            'instagram' => $igUrl,
            'instagram_handle' => $igHandle,
            'location' => $s?->location ?? $s?->address ?? '',
            'shop_hours' => $s?->shop_hours ?? '',
            'online_percent_label' => StorePresenter::percentLabel(config('store.online_discount_percent')),
            'cod_confirmation_fee' => (float) $s->cod_confirmation_fee,
            'shipping_fee' => (float) $s->shipping_fee,
            'free_shipping_min' => (float) $s->free_shipping_min,
        ]);
    }

    public function page(string $slug)
    {
        $s = Setting::orderByDesc('id')->first();
        $map = [
            'about' => ['About Us', $s?->about_page],
            'privacy' => ['Privacy Policy', $s?->privacy_page],
            'terms' => ['Terms & Conditions', $s?->terms_page],
            'shipping' => ['Shipping Policy', $s?->shipping_page],
            'returns' => ['Returns & Refund Policy', $s?->returns_page],
        ];
        abort_if(! isset($map[$slug]), 404);

        $title = $map[$slug][0];
        $content = $map[$slug][1] ?: 'Content coming soon.';

        // remove empty lines and a duplicated title on the first line
        $paras = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $content) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (empty($paras) && mb_strtolower($line) === mb_strtolower($title)) {
                continue;
            }
            $paras[] = $line;
        }

        return response()->json([
            'title' => $title,
            'site_name' => $s?->site_name ?? config('store.name'),
            'paragraphs' => $paras,
        ]);
    }
}
