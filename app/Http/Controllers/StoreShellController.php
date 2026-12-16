<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\StorePresenter;
use Illuminate\Http\Request;

/**
 * Serves the HTML page that boots the React storefront.
 *
 * Every storefront URL (/, /shop, /product/x, /cart ...) returns this same page;
 * React Router then draws the right screen. The server only fills in the
 * <title>, description and share-image tags so Google, WhatsApp and Facebook
 * still see correct previews, and embeds the header/footer data so the first
 * paint needs no extra request.
 */
class StoreShellController extends Controller
{
    /** Page titles used before React takes over (React sets the same ones while navigating). */
    private const TITLES = [
        'store.shop' => 'Shop',
        'store.contact' => 'Contact',
        'store.cart' => 'Your cart',
        'store.checkout' => 'Checkout',
        'store.checkout.payment' => 'Complete Payment',
        'store.order.success' => 'Order placed',
        'store.wishlist' => 'My Wishlist',
        'store.account.index' => 'My Account',
        'store.account.orders' => 'My Orders',
        'store.account.orders.show' => 'My Orders',
        'store.account.addresses' => 'My Addresses',
        'signin' => 'Sign in',
        'signup' => 'Create account',
        'password.request' => 'Forgot password',
        'password.reset' => 'Reset password',
        'store.page' => 'Information',
    ];

    public function __invoke(Request $request)
    {
        $site = StorePresenter::site();
        $name = $site['name'];
        $route = $request->route()?->getName();

        $title = $route === 'store.home'
            ? $name . ' — ' . $site['tagline']
            : (self::TITLES[$route] ?? $name) . ' — ' . $name;

        return $this->render($request, [
            'title' => $title,
            'description' => $site['tagline'],
            'image' => $site['logo'] ?: asset('storefront/img/brand/logo-full.jpg'),
        ]);
    }

    public function product(Request $request, string $slug)
    {
        $product = Product::active()->with(['brand', 'category'])->where('slug', $slug)->firstOrFail();
        $site = StorePresenter::site();

        $image = $product->image_url ?: ($site['logo'] ?: asset('storefront/img/brand/logo-full.jpg'));
        if (! str_starts_with($image, 'http://') && ! str_starts_with($image, 'https://')) {
            $image = url($image);
        }

        $desc = StorePresenter::snippet($product->description ?: $product->name, 150);

        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => [$image],
            'description' => $desc,
            'sku' => (string) $product->sku,
            'offers' => [
                '@type' => 'Offer',
                'url' => url()->current(),
                'priceCurrency' => 'INR',
                'price' => number_format($product->final_price, 2, '.', ''),
                'availability' => $product->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];
        if ($product->brand) {
            $ld['brand'] = ['@type' => 'Brand', 'name' => $product->brand->name];
        }

        return $this->render($request, [
            'title' => $product->name . ' — ' . $site['name'],
            'description' => $desc,
            'image' => $image,
            'og_title' => $product->name . ' — ₹' . number_format($product->final_price, 2)
                . ($product->on_sale ? ' (' . $product->discount_percent . '% OFF)' : '') . ' | ' . $site['name'],
            'type' => 'product',
            'product' => $product,
            'ld' => $ld,
        ]);
    }

    private function render(Request $request, array $meta)
    {
        return view('storefront', [
            'bootstrap' => StorePresenter::bootstrap($request),
            'meta' => $meta + ['og_title' => $meta['title'], 'type' => 'website', 'product' => null, 'ld' => null],
        ]);
    }
}
