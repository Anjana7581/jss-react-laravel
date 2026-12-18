
@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Review Details" />
<x-admin.flash />

<x-common.component-card title="Product Review Details">

    <div class="mb-6 flex flex-wrap justify-between gap-3">
        <a href="{{ route('admin.reviews.index') }}"
           class="rounded-lg border border-gray-300 px-4 py-2 text-sm dark:border-gray-700">
            ← Back to reviews
        </a>

        <a href="{{ route('admin.reviews.edit', $review) }}"
           class="rounded-lg bg-brand-500 px-4 py-2 text-sm text-white">
            Edit Review
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        <div class="rounded-xl border border-gray-200 p-5 dark:border-gray-800">
            <h3 class="mb-4 font-semibold text-gray-800 dark:text-white">
                Review Information
            </h3>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Review ID</p>
                <p class="font-medium">#{{ $review->id }}</p>
            </div>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Rating</p>
                <p class="mt-1 text-lg text-amber-500">
                    {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                    <span class="text-sm text-gray-500">({{ $review->rating }}/5)</span>
                </p>
            </div>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Review Title</p>
                <p class="font-medium">{{ $review->title ?: 'No title' }}</p>
            </div>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Comment</p>
                <p class="mt-2 whitespace-pre-line">{{ $review->comment }}</p>
            </div>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Status</p>

                <span class="mt-1 inline-flex rounded-full px-3 py-1 text-xs font-medium
                    {{ $review->status === 'approved'
                        ? 'bg-emerald-100 text-emerald-700'
                        : ($review->status === 'pending'
                            ? 'bg-amber-100 text-amber-700'
                            : 'bg-red-100 text-red-700') }}">
                    {{ ucfirst($review->status) }}
                </span>
            </div>

            <div>
                <p class="text-xs text-gray-500">Submitted</p>
                <p>{{ $review->created_at?->format('d M Y, h:i A') }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 p-5 dark:border-gray-800">
            <h3 class="mb-4 font-semibold text-gray-800 dark:text-white">
                Customer & Product
            </h3>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Customer</p>
                <p class="font-medium">{{ $review->user?->name ?? 'Deleted customer' }}</p>
                <p class="text-sm text-gray-500">{{ $review->user?->email ?? '-' }}</p>
            </div>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Product</p>

                @if($review->product)
                    <a href="{{ route('admin.products.show', $review->product) }}"
                       class="font-medium text-brand-500 hover:underline">
                        {{ $review->product->name }}
                    </a>
                @else
                    <p>Deleted product</p>
                @endif
            </div>

            <div class="mb-4">
                <p class="text-xs text-gray-500">Order</p>
                <p>#{{ $review->order_id ?? '-' }}</p>
            </div>

            <div>
                <p class="text-xs text-gray-500">Last Updated</p>
                <p>{{ $review->updated_at?->format('d M Y, h:i A') }}</p>
            </div>
        </div>

    </div>

    <div class="mt-6 flex flex-wrap gap-3">

        @if($review->status !== 'approved')
            <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">
                @csrf
                <button type="submit"
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm text-white">
                    Approve Review
                </button>
            </form>
        @endif

        @if($review->status !== 'rejected')
            <form method="POST" action="{{ route('admin.reviews.reject', $review) }}">
                @csrf
                <button type="submit"
                        class="rounded-lg bg-gray-200 px-4 py-2 text-sm text-gray-800">
                    Reject Review
                </button>
            </form>
        @endif

        <form method="POST"
              action="{{ route('admin.reviews.destroy', $review) }}"
              onsubmit="return confirm('Permanently delete this review?')">
            @csrf
            @method('DELETE')

            <button type="submit"
                    class="rounded-lg bg-red-600 px-4 py-2 text-sm text-white">
                Delete Review
            </button>
        </form>

    </div>

</x-common.component-card>
@endsection
