<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\WishlistItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Turns Eloquent models into the plain arrays the React storefront needs.
 * Every number / label shown on the old Blade pages is calculated here so the
 * React pages stay "dumb" and look exactly the same as before.
 */
class StorePresenter
{
    /* ------------------------------------------------------------------ */
    /*  Site-wide data (header, footer, marquee, social links ...)         */
    /* ------------------------------------------------------------------ */

    public static function percentLabel($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    }

    public static function lines(?string $text): array
    {
        return collect(preg_split("/\r\n|\n|\r/", (string) $text))
            ->map(fn ($l) => trim($l))->filter()->values()->all();
    }

    public static function fixUrl($u): ?string
    {
        $u = trim((string) $u);
        if ($u === '') {
            return null;
        }

        return preg_match('#^https?://#i', $u) ? $u : 'https://' . ltrim($u, '/');
    }


    public static function site(): array
    {
        $s = Setting::current();

        $brand = $s->site_name ?: 'JSS Electronics';
        $shortName = $s->short_name ?: 'JSS';

        $wa = preg_replace('/\D/', '', (string) $s->whatsapp);
        $pct = (float) $s->online_discount_percent;

        $announce = self::lines($s->marquee_text);

        if (! $announce) {
            $announce = [
                'Free shipping on all orders',
                'Cash on Delivery available',
                'Dispatch within 24 hours',
            ];
        }

        $marquee = $announce;

        return [
            'name' => $brand,
            'short_name' => $shortName,
            'tagline' => $s->tagline ?? '',
            'logo' => $s->logo ? asset('storage/' . $s->logo) : null,
            'phone' => $s->phone ?? '',
            'email' => $s->email ?? '',
            'address' => $s->address ?? '',
            'location' => $s->location ?? '',
            'shop_hours' => $s->shop_hours ?? '',
            'whatsapp' => $wa,
            'wa_link' => $wa !== '' ? 'https://wa.me/' . $wa : null,
            'copyright' => $s->footer_copyright
                ?: '© ' . date('Y') . ' ' . $brand . '. All Rights Reserved.',
            'announce' => $announce,
            'marquee' => $marquee,
            'social' => [
                'facebook' => self::fixUrl($s->facebook),
                'instagram' => self::fixUrl($s->instagram),
                'youtube' => self::fixUrl($s->youtube),
                'x' => self::fixUrl($s->x_link),
                'whatsapp' => $wa !== '' ? 'https://wa.me/' . $wa : null,
            ],
            'online_percent' => $pct,
            'online_percent_label' => self::percentLabel($pct),
            'cod_fee' => (float) $s->cod_confirmation_fee,
            'free_shipping_min' => (float) $s->free_shipping_min,
            'shipping_fee' => (float) $s->shipping_fee,
            'order_prefix' => $s->order_prefix,
            'featured_categories' => $s->featured_categories ?? [],
            'meta_pixel_id' => $s->meta_pixel_id,
            'placeholder' => asset('storefront/img/placeholder.svg'),
        ];
    }


    public static function user(?User $u): ?array
    {
        if (! $u) {
            return null;
        }

        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'is_admin' => (bool) $u->is_admin,
            'member_since' => $u->created_at?->format('M Y'),
        ];
    }

    /** Everything the header / footer / tab-bar needs on every page. */
    public static function bootstrap(Request $request): array
    {
        $user = $request->user();

        return [
            'site' => self::site(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug])->all(),
            'user' => self::user($user),
            'cart_count' => (int) collect(session('cart', []))->sum(),
            'wishlist_ids' => $user && ! $user->is_admin
                ? WishlistItem::where('user_id', $user->id)->pluck('product_id')->all()
                : [],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Products                                                           */
    /* ------------------------------------------------------------------ */


public static function productCard(Product $p): array
{
    $variants = $p->relationLoaded('variants') ? $p->variants : collect();

    $vCount = $variants->count();

    $available = $vCount
        ? (int) $variants->sum('stock')
        : (int) $p->stock;

    return [
        'id' => $p->id,
        'slug' => $p->slug,
        'name' => $p->name,
        'image' => $p->image_url ?? asset('storefront/img/placeholder.svg'),
        'brand' => $p->brand?->name ?? $p->category?->name,
        'price' => (float) $p->final_price,
        'original_price' => (float) $p->price,
        'on_sale' => (bool) $p->on_sale,
        'discount_percent' => (int) $p->discount_percent,
        'badge' => $p->badge,
        'is_new' => (bool) $p->created_at?->gt(now()->subDays(30)),
        'available' => $available,

        'variants' => $variants->map(function ($v) use ($p) {
            $basePrice = $v->price !== null
                ? (float) $v->price
                : (float) $p->price;

            $salePrice = $v->sale_price !== null
                ? (float) $v->sale_price
                : null;

            $finalPrice = $salePrice !== null
                && $salePrice > 0
                && $salePrice < $basePrice
                    ? $salePrice
                    : $basePrice;

            return [
                'id' => (int) $v->id,
                'name' => (string) $v->name,
                'image' => $v->image_url ?: $p->image_url,
                'stock' => (int) $v->stock,
                'price' => $finalPrice,
                'original_price' => $basePrice,
            ];
        })->values()->all(),
    ];
}


    public static function productCards($products): array
    {
        return collect($products)->map(fn ($p) => self::productCard($p))->values()->all();
    }

    /** label/value rows from the many shapes specs can be saved in. */
    public static function specRows($input): array
    {
        if (is_string($input)) {
            $input = json_decode($input, true) ?: [];
        }
        if (! is_array($input)) {
            return [];
        }

        $rows = [];
        foreach ($input as $key => $spec) {
            if (is_array($spec)) {
                $label = (string) ($spec['label'] ?? '');
                $value = (string) ($spec['value'] ?? '');
            } else {
                $label = (string) $key;
                $value = (string) ($spec ?? '');
            }
            if ($label !== '' && $value !== '') {
                $rows[$label] = $value; // same de-duplication as the old page
            }
        }

        return collect($rows)->map(fn ($v, $k) => ['label' => (string) $k, 'value' => $v])->values()->all();
    }

    public static function productDetail(Product $product): array
    {
        $variants = $product->variants ?? collect();

        $variantOptions = $variants->map(function ($variant) use ($product) {
            $attributes = $variant->attributes ?? [];
            if (is_string($attributes)) {
                $attributes = json_decode($attributes, true) ?: [];
            }
            if (! is_array($attributes) || empty($attributes)) {
                $attributes = $variant->name ? ['Colour' => $variant->name] : [];
            }

            $basePrice = $variant->price !== null ? (float) $variant->price : (float) $product->price;
            $salePrice = $variant->sale_price !== null ? (float) $variant->sale_price : null;
            $onSale = $salePrice !== null && $salePrice > 0 && $salePrice < $basePrice;
            $finalPrice = $onSale ? $salePrice : $basePrice;

            return [
                'id' => (int) $variant->id,
                'isDefault' => false,
                'name' => $variant->name ?: collect($attributes)->map(fn ($value, $key) => $key . ': ' . $value)->implode(' / '),
                'sku' => $variant->sku,
                'stock' => max(0, (int) $variant->stock),
                'image' => $variant->image_url ?: $product->image_url,
                'description' => $variant->description,
                'specifications' => self::specRows($variant->specifications ?? []),
                'price' => $finalPrice,
                'originalPrice' => $basePrice,
                'onSale' => $onSale,
                'discount' => $onSale ? (int) round((1 - ($finalPrice / $basePrice)) * 100) : 0,
            ];
        })->values();

        $defaultOption = [
            'id' => null,
            'isDefault' => true,
            'name' => $product->name,
            'sku' => $product->sku,
            'stock' => max(0, (int) $product->stock),
            'image' => $product->image_url,
            'description' => $product->description,
            'specifications' => self::specRows($product->specifications ?? []),
            'price' => (float) $product->final_price,
            'originalPrice' => (float) $product->price,
            'onSale' => (bool) $product->on_sale,
            'discount' => (int) $product->discount_percent,
        ];

        $options = collect([$defaultOption])->concat($variantOptions)->values()->all();

        // Thumbnails = main + variant photos + gallery, no duplicates
        $photos = [];
        $seen = [];
        $add = function ($url, $variantId = null) use (&$photos, &$seen) {
            if (! $url || in_array($url, $seen, true)) {
                return;
            }
            $seen[] = $url;
            $photos[] = ['url' => $url, 'variant_id' => $variantId];
        };
        $add($product->image_url, null);
        foreach ($variants as $v) {
            if ($v->image_url) {
                $add($v->image_url, $v->id);
            }
        }
        foreach ($product->gallery_urls as $g) {
            $add($g, null);
        }
        if (! $photos) {
            $photos = [['url' => asset('storefront/img/placeholder.svg'), 'variant_id' => null]];
        }

        $wa = preg_replace('/\D/', '', (string) Setting::current()->whatsapp);

        $waBase = 'https://wa.me/' . $wa . '?text=' . rawurlencode(
            'Hi, I want to order: ' . $product->name . ' (SKU ' . $product->sku . ') - ₹' . number_format($product->final_price, 2) . '.'
        );

        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'sku' => $product->sku,
            'brand' => $product->brand?->name,
            'description' => (string) $product->description,
            'specifications' => self::specRows($product->specifications ?? []),
            'price' => (float) $product->final_price,
            'original_price' => (float) $product->price,
            'on_sale' => (bool) $product->on_sale,
            'discount_percent' => (int) $product->discount_percent,
            'has_variants' => $variants->isNotEmpty(),
            'options' => $options,
            'photos' => $photos,
            'total_stock' => (int) $product->stock + (int) $variants->sum('stock'),
            'wa_base' => $waBase,
            'share_text' => $product->name . ' — ₹' . number_format($product->final_price, 0)
                . ($product->on_sale ? ' (' . $product->discount_percent . '% OFF)' : ''),
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Cart                                                               */
    /* ------------------------------------------------------------------ */

    public static function cartItem(object $item): array
    {
        $p = $item->product;

        return [
            'key' => $item->key,
            'product_id' => $p->id,
            'slug' => $p->slug,
            'name' => $p->name,
            'unit_label' => $p->unit_label,
            'image' => $item->image ?? asset('storefront/img/placeholder.svg'),
            'color' => $item->color,
            'qty' => (int) $item->qty,
            'max' => (int) $item->max,
            'adjusted' => (bool) $item->adjusted,
            'unit_price' => (float) $item->unit_price,
            'line_total' => (float) $item->line_total,
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Account / orders                                                   */
    /* ------------------------------------------------------------------ */

    public static function address(UserAddress $a): array
    {
        return [
            'id' => $a->id,
            'label' => $a->label,
            'name' => $a->name,
            'phone' => $a->phone,
            'address' => $a->address,
            'post_name' => $a->post_name,
            'city' => $a->city,
            'state' => $a->state,
            'pincode' => $a->pincode,
            'is_default' => (bool) $a->is_default,
        ];
    }

    public static function paymentLabel(Order $order): string
    {
        $isCod = $order->payment_method === 'cod';
        $codFee = (float) ($order->cod_confirmation_fee ?? 0);
        $codFeePaid = $isCod && in_array($order->payment_status, ['partially_paid', 'paid'], true);
        $fullyPaid = $order->payment_status === 'paid';
        $codFeePending = $isCod && $codFee > 0 && ! $codFeePaid;

        return match (true) {
            $isCod && $fullyPaid => 'Fully paid',
            $isCod && $codFeePaid => 'Confirmation fee paid',
            $isCod && $codFeePending => 'Confirmation fee pending',
            $isCod => 'Cash on delivery',
            $fullyPaid => 'Paid',
            $order->payment_status === 'pending' => 'Payment pending',
            $order->payment_status === 'failed' => 'Payment failed',
            default => ucfirst(str_replace('_', ' ', (string) $order->payment_status)),
        };
    }

    public static function order(Order $order): array
    {
        $isCod = $order->payment_method === 'cod';
        $codFee = (float) ($order->cod_confirmation_fee ?? 0);
        $codFeePaid = $isCod && in_array($order->payment_status, ['partially_paid', 'paid'], true);

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'created_at' => $order->created_at?->format('d M Y, h:i A'),
            'status' => (string) $order->status,
            'status_label' => ucfirst(str_replace('_', ' ', (string) $order->status)),
            'payment_method' => $order->payment_method,
            'payment_status' => (string) $order->payment_status,
            'payment_label' => self::paymentLabel($order),
            'is_cod' => $isCod,
            'cod_fee' => $codFee,
            'cod_fee_paid' => $codFeePaid,
            'cod_fee_pending' => $isCod && $codFee > 0 && ! $codFeePaid,
            'cod_balance' => (float) $order->cod_balance,
            'fully_paid' => $order->payment_status === 'paid',
            'subtotal' => (float) $order->subtotal,
            'shipping' => (float) $order->shipping,
            'discount' => (float) $order->discount,
            'total' => (float) $order->total,
            'name' => $order->name,
            'phone' => $order->phone,
            'email' => $order->email,
            'address' => $order->address,
            'post_name' => $order->post_name,
            'city' => $order->city,
            'state' => $order->state,
            'pincode' => $order->pincode,
            'notes' => $order->notes,
            'items' => $order->items->map(fn ($i) => [
                'product_id' => $i->product?->id,
                'product_slug' => $i->product?->slug,
                'name' => $i->display_name,
                'variant_label' => $i->variant_label,
                'image' => $i->display_image,
                'sku' => $i->sku,
                'qty' => (int) $i->qty,
                'price' => (float) $i->price,
                'line_total' => (float) $i->line_total,
            ])->values()->all(),
        ];
    }

    public static function rupees($amount): string
    {
        return Product::rupees($amount);
    }

    public static function snippet(?string $text, int $limit = 150): string
    {
        return Str::limit(strip_tags((string) $text), $limit);
    }
}
