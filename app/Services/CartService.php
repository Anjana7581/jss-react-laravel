<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Support\Collection;

class CartService
{
    public function items(): Collection
    {
        $cart = session('cart', []);

        if (! $cart) {
            return collect();
        }

        $ids = collect(array_keys($cart))
            ->map(fn ($k) => (int) explode('|', (string) $k, 2)[0])
            ->unique()
            ->all();

        $products = Product::active()
            ->with('variants')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $remaining = [];
        $items = collect();

        foreach ($cart as $key => $qty) {
            [$id, $option] = array_pad(explode('|', (string) $key, 2), 2, '');
            $product = $products->get((int) $id);

            if (! $product) {
                continue;
            }

            $variant = null;
            $color = null;

            if (
                str_starts_with((string) $option, 'v')
                || $this->resolveVariant($product, (string) $option)
            ) {
                $variant = $this->resolveVariant($product, (string) $option);

                if (! $variant) {
                    continue;
                }

                $pool = 'v' . $variant->id;
                $available = max((int) $variant->stock, 0);
                $color = $variant->name;
            } else {
                $pool = 'p' . $product->id;
                $available = max((int) $product->stock, 0);
                $color = null;
            }

            $remaining[$pool] ??= $available;
            $q = min((int) $qty, $remaining[$pool]);

            if ($q < 1) {
                continue;
            }

            $remaining[$pool] -= $q;

            $regularPrice = $variant && $variant->price !== null
                ? (float) $variant->price
                : (float) $product->price;

            $variantSale = $variant && $variant->sale_price !== null
                ? (float) $variant->sale_price
                : null;

            $unitPrice = $variantSale !== null && $variantSale > 0 && $variantSale < $regularPrice
                ? $variantSale
                : ($variant ? $regularPrice : (float) $product->final_price);

            $items->push((object) [
                'key' => (string) $key,
                'product' => $product,
                'variant' => $variant,
                'variant_id' => $variant?->id,
                'variant_name' => $variant?->name,
                'variant_image' => $variant?->image,
                'sku' => $variant?->sku ?: $product->sku,
                'option_name' => $variant?->name ?: 'Default product',
                'color' => $color,
                'image' => $variant?->image_url ?: $product->image_url,
                'qty' => $q,
                'max' => $available,
                'adjusted' => $q < (int) $qty,
                'unit_price' => $unitPrice,
                'line_total' => $q * $unitPrice,
            ]);
        }

        return $items;
    }

    public function resolveVariant(Product $product, string $option): ?ProductVariant
    {
        $variants = $product->relationLoaded('variants')
            ? $product->variants
            : $product->variants()->get();

        if ($option === '') {
            return null;
        }

        if (preg_match('/^v(\d+)$/', $option, $m)) {
            return $variants->firstWhere('id', (int) $m[1]);
        }

        return $variants->first(
            fn ($v) => strcasecmp($v->name, $option) === 0
        );
    }

    public function totals(Collection $items, ?string $paymentMethod = null): array
    {
        $setting = Setting::current();

        $subtotal = (float) $items->sum('line_total');
        $fee = (float) $setting->shipping_fee;
        $freeShippingMin = (float) $setting->free_shipping_min;

        $freeShippingEligible = $freeShippingMin > 0
            && $subtotal >= $freeShippingMin;

        $shipping = (
            $items->isEmpty()
            || $fee <= 0
            || $freeShippingEligible
        ) ? 0.0 : $fee;

        $discount = $paymentMethod === 'razorpay'
            ? $this->onlineDiscount($subtotal)
            : 0.0;

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'discount' => $discount,
            'total' => $subtotal + $shipping - $discount,
        ];
    }

    public function onlineDiscount(float $subtotal): float
    {
        $percent = (float) Setting::current()->online_discount_percent;

        return $percent > 0
            ? round($subtotal * $percent / 100, 2)
            : 0.0;
    }

    public function clear(): void
    {
        session()->forget('cart');
    }
}