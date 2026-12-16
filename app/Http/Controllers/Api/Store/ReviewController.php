<?php

namespace App\Http\Controllers\Api\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:100',
            'comment' => 'required|string|min:5|max:1000',
        ]);

        $userId = $request->user()->id;

        if (ProductReview::where('product_id', $product->id)->where('user_id', $userId)->exists()) {
            return response()->json(['message' => 'You already reviewed this product.'], 422);
        }

        $order = Order::where('user_id', $userId)
            ->whereIn('status', ['delivered', 'completed'])
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest()->first();

        if (! $order) {
            return response()->json(['message' => 'Only customers who purchased this item can review.'], 422);
        }

        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $userId,
            'order_id' => $order->id,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'],
            'status' => 'approved',
        ]);

        return response()->json(['message' => 'Review submitted. Thank you!']);
    }
}
