
@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Edit Review" />
<x-admin.flash />

<x-common.component-card title="Edit Product Review">

    <div class="mb-5">
        <a href="{{ route('admin.reviews.show', $review) }}"
           class="text-sm text-brand-500 hover:underline">
            ← Back to review details
        </a>
    </div>

    <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            <div>
                <label class="mb-2 block text-sm font-medium">
                    Customer
                </label>

                <input
                    type="text"
                    value="{{ $review->user?->name ?? 'Deleted customer' }}"
                    disabled
                    class="w-full rounded-lg border border-gray-300 bg-gray-100 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                >
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium">
                    Product
                </label>

                <input
                    type="text"
                    value="{{ $review->product?->name ?? 'Deleted product' }}"
                    disabled
                    class="w-full rounded-lg border border-gray-300 bg-gray-100 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                >
            </div>

            <div>
                <label for="rating" class="mb-2 block text-sm font-medium">
                    Rating
                </label>

                <select
                    name="rating"
                    id="rating"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                >
                    @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}"
                            @selected((string) old('rating', $review->rating) === (string) $i)>
                            {{ $i }} Star{{ $i > 1 ? 's' : '' }}
                        </option>
                    @endfor
                </select>

                @error('rating')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="mb-2 block text-sm font-medium">
                    Review Status
                </label>

                <select
                    name="status"
                    id="status"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                >
                    <option value="pending" @selected(old('status', $review->status) === 'pending')>
                        Pending
                    </option>

                    <option value="approved" @selected(old('status', $review->status) === 'approved')>
                        Approved
                    </option>

                    <option value="rejected" @selected(old('status', $review->status) === 'rejected')>
                        Rejected
                    </option>
                </select>

                @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label for="title" class="mb-2 block text-sm font-medium">
                    Review Title
                </label>

                <input
                    type="text"
                    name="title"
                    id="title"
                    maxlength="255"
                    value="{{ old('title', $review->title) }}"
                    placeholder="Enter review title"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900"
                >

                @error('title')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label for="comment" class="mb-2 block text-sm font-medium">
                    Review Comment
                </label>

                <textarea
                    name="comment"
                    id="comment"
                    rows="7"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-3 text-sm dark:border-gray-700 dark:bg-gray-900"
                    placeholder="Enter review comment"
                >{{ old('comment', $review->comment) }}</textarea>

                @error('comment')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            <button
                type="submit"
                class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600"
            >
                Save Changes
            </button>

            <a
                href="{{ route('admin.reviews.show', $review) }}"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm dark:border-gray-700"
            >
                Cancel
            </a>
        </div>

    </form>

</x-common.component-card>
@endsection
