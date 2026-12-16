<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WishlistItem;
use App\Support\StorePresenter;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $items = WishlistItem::where('user_id', $request->user()->id)
            ->with(['product.category', 'product.brand', 'product.variants'])
            ->latest()
            ->get()
            ->filter(fn ($item) => $item->product && $item->product->is_active)
            ->values();

        return response()->json([
            'products' => StorePresenter::productCards($items->pluck('product')),
        ]);
    }

    public function toggle(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $item = WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($item) {
            $item->delete();
            $on = false;
        } else {
            WishlistItem::create(['user_id' => $request->user()->id, 'product_id' => $product->id]);
            $on = true;
        }

        return response()->json([
            'wishlisted' => $on,
            'message' => $on ? 'Product added to wishlist.' : 'Product removed from wishlist.',
            'wishlist_ids' => WishlistItem::where('user_id', $request->user()->id)->pluck('product_id')->all(),
        ]);
    }

    public function destroy(Request $request, Product $product)
    {
        WishlistItem::where('user_id', $request->user()->id)->where('product_id', $product->id)->delete();

        return response()->json([
            'wishlisted' => false,
            'message' => 'Product removed from wishlist.',
            'wishlist_ids' => WishlistItem::where('user_id', $request->user()->id)->pluck('product_id')->all(),
        ]);
    }
}
