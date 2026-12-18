<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\WishlistItem;
use App\Support\StorePresenter;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WishlistController extends Controller
{
    /**
     * Get authenticated user's wishlist.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $wishlistItems = WishlistItem::where('user_id', $userId)
            ->with([
                'product.category',
                'product.brand',
                'product.variants',
                'variant',
            ])
            ->latest()
            ->get()
            ->filter(fn ($item) =>
                $item->product && $item->product->is_active
            )
            ->values();

        $products = StorePresenter::productCards(
            $wishlistItems->pluck('product')->unique('id')->values()
        );

        return response()->json([
            'products' => $products,
            'wishlist_items' => $wishlistItems->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => (int) $item->product_id,
                'variant_id' => $item->variant_id
                    ? (int) $item->variant_id
                    : null,
            ])->values(),
            'wishlist_ids' => $wishlistItems
                ->whereNull('variant_id')
                ->pluck('product_id')
                ->values(),
        ]);
    }

    /**
     * Toggle an exact product/variant wishlist entry.
     */
    public function toggle(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $validated = $request->validate([
            'variant_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;
        $variantId = $validated['variant_id'] ?? null;

        if ($variantId !== null) {
            $exists = ProductVariant::where('id', $variantId)
                ->where('product_id', $product->id)
                ->exists();

            if (!$exists) {
                throw ValidationException::withMessages([
                    'variant_id' => [
                        'The selected variant does not belong to this product.',
                    ],
                ]);
            }
        }

        $query = WishlistItem::where('user_id', $userId)
            ->where('product_id', $product->id);

        if ($variantId === null) {
            $query->whereNull('variant_id');
        } else {
            $query->where('variant_id', $variantId);
        }

        $item = $query->first();

        if ($item) {
            $item->delete();
            $wishlisted = false;
        } else {
            WishlistItem::create([
                'user_id' => $userId,
                'product_id' => $product->id,
                'variant_id' => $variantId,
            ]);

            $wishlisted = true;
        }

        return $this->wishlistResponse(
            $userId,
            $wishlisted
                ? 'Product added to wishlist.'
                : 'Product removed from wishlist.',
            $wishlisted
        );
    }

    /**
     * Remove an exact product/variant wishlist entry.
     */
    public function destroy(Request $request, Product $product)
    {
        $validated = $request->validate([
            'variant_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;
        $variantId = $validated['variant_id'] ?? null;

        $query = WishlistItem::where('user_id', $userId)
            ->where('product_id', $product->id);

        if ($variantId === null) {
            $query->whereNull('variant_id');
        } else {
            $query->where('variant_id', $variantId);
        }

        $query->delete();

        return $this->wishlistResponse(
            $userId,
            'Product removed from wishlist.',
            false
        );
    }

    /**
     * Return the latest wishlist state.
     */
    private function wishlistResponse(
        int $userId,
        string $message,
        bool $wishlisted
    ) {
        $items = WishlistItem::where('user_id', $userId)
            ->get(['id', 'product_id', 'variant_id']);

        return response()->json([
            'wishlisted' => $wishlisted,
            'message' => $message,
            'wishlist_ids' => $items
                ->whereNull('variant_id')
                ->pluck('product_id')
                ->values(),
            'wishlist_items' => $items->map(fn ($item) => [
                'id' => (int) $item->id,
                'product_id' => (int) $item->product_id,
                'variant_id' => $item->variant_id
                    ? (int) $item->variant_id
                    : null,
            ])->values(),
        ]);
    }
}
