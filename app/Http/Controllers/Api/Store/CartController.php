<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CartService;
use App\Support\StorePresenter;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private function payload(CartService $cart, ?string $message = null): array
    {
        $items = $cart->items();
        $totals = $cart->totals($items);
        $setting = Setting::current();

        return [
            'items' => $items->map(fn ($i) => StorePresenter::cartItem($i))->values()->all(),
            'count' => (int) $items->sum('qty'),
            'cart_count' => (int) collect(session('cart', []))->sum(),
            'subtotal' => $totals['subtotal'],
            'shipping' => $totals['shipping'],
            'total' => $totals['total'],
            'free_shipping_min' => (float) $setting->free_shipping_min,
            'shipping_fee' => (float) $setting->shipping_fee,
            'online_save' => $cart->onlineDiscount((float) $totals['subtotal']),
            'online_percent_label' => StorePresenter::percentLabel(config('store.online_discount_percent')),
            'message' => $message,
        ];
    }

    private function fail(string $message)
    {
        return response()->json(['message' => $message], 422);
    }

    public function index(CartService $cart)
    {
        return response()->json($this->payload($cart));
    }

    public function add(Request $request, CartService $cartService)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:99'],
            'color' => ['nullable', 'string', 'max:40'],
        ]);

        $product = Product::active()->with('variants')->findOrFail($data['product_id']);
        $bag = session('cart', []);

        $variantId = (int) ($data['variant_id'] ?? 0);

        if ($variantId > 0) {
            $variant = $product->variants->firstWhere('id', $variantId);

            if (! $variant) {
                return $this->fail('The selected product option is invalid.');
            }
            if ((int) $variant->stock < 1) {
                return $this->fail('Sorry, the selected option is out of stock.');
            }

            $key = $product->id . '|v' . $variant->id;
            $limit = (int) $variant->stock;
            $inCart = collect($bag)->filter(fn ($qty, $k) => (string) $k === $key)->sum();
            $label = $product->name . ' (' . ($variant->name ?: 'Selected option') . ')';
        } else {
            if ((int) $product->stock < 1) {
                return $this->fail('Sorry, the default product is out of stock.');
            }

            $key = $product->id . '|default';
            $limit = (int) $product->stock;
            $inCart = (int) ($bag[$key] ?? 0);
            $label = $product->name . ' (Default product)';
        }

        $allowed = $limit - (int) $inCart;

        if ($allowed < 1) {
            return $this->fail('You already have the maximum available quantity in your cart.');
        }

        $bag[$key] = ($bag[$key] ?? 0) + min($data['qty'] ?? 1, $allowed);
        session(['cart' => $bag]);

        return response()->json($this->payload($cartService, $label . ' added to cart.'));
    }

    public function update(Request $request, CartService $cart)
    {
        $bag = [];

        foreach ((array) $request->input('items', []) as $row) {
            $key = (string) ($row['key'] ?? '');
            $qty = (int) ($row['qty'] ?? 0);

            if ($key !== '' && $qty > 0) {
                $bag[$key] = min($qty, 99);
            }
        }

        session(['cart' => $bag]);

        return response()->json($this->payload($cart, 'Cart updated.'));
    }

    public function remove(Request $request, CartService $cart)
    {
        $bag = session('cart', []);
        unset($bag[(string) $request->input('key')]);
        session(['cart' => $bag]);

        return response()->json($this->payload($cart, 'Item removed.'));
    }
}
