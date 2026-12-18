<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = ProductReview::with(['product', 'user', 'order'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('rating'), function ($query) use ($request) {
                $query->where('rating', $request->rating);
            })
            ->when($request->filled('product_id'), function ($query) use ($request) {
                $query->where('product_id', $request->product_id);
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = trim($request->q);

                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('comment', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($product) use ($search) {
                            $product->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => ProductReview::count(),
            'pending' => ProductReview::where('status', 'pending')->count(),
            'approved' => ProductReview::where('status', 'approved')->count(),
            'rejected' => ProductReview::where('status', 'rejected')->count(),
        ];

        return view('pages.admin.reviews.index', [
            'title' => 'Product Reviews',
            'reviews' => $reviews,
            'stats' => $stats,
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(ProductReview $review)
    {
        $review->load(['product', 'user', 'order']);

        return view('pages.admin.reviews.show', [
            'title' => 'Review Details',
            'review' => $review,
        ]);
    }

    public function edit(ProductReview $review)
    {
        $review->load(['product', 'user']);

        return view('pages.admin.reviews.edit', [
            'title' => 'Edit Review',
            'review' => $review,
        ]);
    }

    public function update(Request $request, ProductReview $review)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['required', 'string'],
            'status' => [
                'required',
                Rule::in(['pending', 'approved', 'rejected']),
            ],
        ]);

        $review->update($data);

        return redirect()
            ->route('admin.reviews.show', $review)
            ->with('success', 'Review updated successfully.');
    }

    public function approve(ProductReview $review)
    {
        $review->update(['status' => 'approved']);

        return back()->with(
            'success',
            'Review approved — now visible on the product page.'
        );
    }

    public function reject(ProductReview $review)
    {
        $review->update(['status' => 'rejected']);

        return back()->with(
            'success',
            'Review rejected — hidden from the product page.'
        );
    }

    public function destroy(ProductReview $review)
    {
        $review->delete();

        return redirect()
            ->route('admin.reviews.index')
            ->with('success', 'Review permanently deleted.');
    }
}
