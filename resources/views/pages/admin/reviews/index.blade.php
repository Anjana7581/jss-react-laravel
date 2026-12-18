
@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Product Reviews" />
<x-admin.flash />

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6">

    <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
        <p class="text-sm text-gray-500">Total Reviews</p>
        <h3 class="mt-2 text-2xl font-bold text-gray-800 dark:text-white">
            {{ $stats['total'] }}
        </h3>
    </div>

    <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900 dark:bg-amber-900/10">
        <p class="text-sm text-amber-700">Pending Reviews</p>
        <h3 class="mt-2 text-2xl font-bold text-amber-700">
            {{ $stats['pending'] }}
        </h3>
    </div>

    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-900 dark:bg-emerald-900/10">
        <p class="text-sm text-emerald-700">Approved Reviews</p>
        <h3 class="mt-2 text-2xl font-bold text-emerald-700">
            {{ $stats['approved'] }}
        </h3>
    </div>

    <div class="rounded-xl border border-red-200 bg-red-50 p-5 dark:border-red-900 dark:bg-red-900/10">
        <p class="text-sm text-red-700">Rejected Reviews</p>
        <h3 class="mt-2 text-2xl font-bold text-red-700">
            {{ $stats['rejected'] }}
        </h3>
    </div>

</div>

<x-common.component-card title="Review Management">

    <form method="GET" action="{{ route('admin.reviews.index') }}"
          class="mb-6 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">

        <input
            type="text"
            name="q"
            value="{{ request('q') }}"
            placeholder="Search product, customer or review..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
        >

        <select name="status"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All statuses</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="approved" @selected(request('status') === 'approved')>Approved</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
        </select>

        <select name="rating"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All ratings</option>
            @for($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected((string) request('rating') === (string) $i)>
                    {{ $i }} Star{{ $i > 1 ? 's' : '' }}
                </option>
            @endfor
        </select>

        <select name="product_id"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900">
            <option value="">All products</option>
            @foreach($products as $product)
                <option value="{{ $product->id }}"
                    @selected((string) request('product_id') === (string) $product->id)>
                    {{ $product->name }}
                </option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit"
                    class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600">
                Filter
            </button>

            <a href="{{ route('admin.reviews.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm dark:border-gray-700">
                Reset
            </a>
        </div>

    </form>

    <div class="mb-4 text-sm text-gray-500">
        Showing {{ $reviews->firstItem() ?? 0 }}–{{ $reviews->lastItem() ?? 0 }}
        of {{ $reviews->total() }} reviews
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-left text-sm">

            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-800">
                    <th class="px-3 py-3">Product</th>
                    <th class="px-3 py-3">Customer</th>
                    <th class="px-3 py-3">Rating</th>
                    <th class="px-3 py-3">Review</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-3 py-3 text-right">Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse($reviews as $r)

                    <tr class="border-b border-gray-100 align-top dark:border-gray-800">

                        <td class="px-3 py-4">
                            <a href="{{ $r->product ? route('admin.products.show', $r->product) : '#' }}"
                               class="font-medium text-brand-500 hover:underline">
                                {{ $r->product?->name ?? 'Deleted product' }}
                            </a>

                            <div class="mt-1 text-xs text-gray-500">
                                Order #{{ $r->order_id ?? '-' }}
                            </div>
                        </td>

                        <td class="px-3 py-4">
                            <div class="font-medium">
                                {{ $r->user?->name ?? 'Deleted customer' }}
                            </div>

                            <div class="mt-1 text-xs text-gray-500">
                                {{ $r->user?->email ?? '-' }}
                            </div>

                            <div class="mt-1 text-xs text-gray-500">
                                {{ $r->created_at?->format('d M Y') }}
                            </div>
                        </td>

                        <td class="px-3 py-4 whitespace-nowrap">
                            <span class="text-amber-500">
                                {{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}
                            </span>
                            <div class="text-xs text-gray-500">
                                {{ $r->rating }}/5
                            </div>
                        </td>

                        <td class="px-3 py-4 max-w-xs">
                            <div class="font-semibold">
                                {{ $r->title ?: 'No title' }}
                            </div>

                            <p class="mt-1 text-gray-500 line-clamp-2">
                                {{ $r->comment }}
                            </p>

                            <a href="{{ route('admin.reviews.show', $r) }}"
                               class="mt-2 inline-block text-xs font-medium text-brand-500 hover:underline">
                                Read full review →
                            </a>
                        </td>

                        <td class="px-3 py-4">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium
                                {{ $r->status === 'approved'
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : ($r->status === 'pending'
                                        ? 'bg-amber-100 text-amber-700'
                                        : 'bg-red-100 text-red-700') }}">
                                {{ ucfirst($r->status) }}
                            </span>
                        </td>

                        <td class="px-3 py-4 text-right whitespace-nowrap">

                            <div class="flex justify-end gap-2">

                                <a href="{{ route('admin.reviews.edit', $r) }}"
                                   class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs hover:bg-gray-50 dark:border-gray-700">
                                    Edit
                                </a>

                                @if($r->status !== 'approved')
                                    <form method="POST" action="{{ route('admin.reviews.approve', $r) }}">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs text-white">
                                            Approve
                                        </button>
                                    </form>
                                @endif

                                @if($r->status !== 'rejected')
                                    <form method="POST" action="{{ route('admin.reviews.reject', $r) }}">
                                        @csrf
                                        <button type="submit"
                                                class="rounded-lg bg-gray-200 px-3 py-1.5 text-xs text-gray-800">
                                            Reject
                                        </button>
                                    </form>
                                @endif

                                <form method="POST"
                                      action="{{ route('admin.reviews.destroy', $r) }}"
                                      onsubmit="return confirm('Permanently delete this review? This action cannot be undone.')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="rounded-lg bg-red-100 px-3 py-1.5 text-xs text-red-700">
                                        Delete
                                    </button>
                                </form>

                            </div>

                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-10 text-center text-gray-500">
                            No reviews found.
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>
    </div>

    <div class="mt-5">
        {{ $reviews->links() }}
    </div>

</x-common.component-card>
@endsection
