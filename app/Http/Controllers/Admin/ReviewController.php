<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = ProductReview::with(['product', 'user'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('comment', 'like', "%{$s}%"))
            ->latest()->paginate(15)->withQueryString();

        return view('pages.admin.reviews.index', [
            'title' => 'Product Reviews',
            'reviews' => $reviews,
        ]);
    }

    public function approve(ProductReview $review)
    {
        $review->update(['status' => 'approved']);
        return back()->with('success', 'Review approved — now visible on product page.');
    }

    public function reject(ProductReview $review)
    {
        $review->update(['status' => 'rejected']);
        return back()->with('success', 'Review rejected — hidden from product page.');
    }

    public function destroy(ProductReview $review)
    {
        $review->delete();
        return back()->with('success', 'Review deleted.');
    }
}