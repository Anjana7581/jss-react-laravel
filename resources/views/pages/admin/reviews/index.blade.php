@extends('layouts.app')
@section('content')
<x-common.page-breadcrumb pageTitle="Product Reviews" />
<x-admin.flash />

<x-common.component-card title="Product Reviews">
  <div class="mb-4 flex gap-2">
    @foreach(['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $label)
      <a href="{{ route('admin.reviews.index', ['status' => $k]) }}" class="rounded-full border px-4 py-1.5 text-sm {{ request('status') == $k ? 'bg-black text-white' : '' }}">{{ $label }}</a>
    @endforeach
  </div>
  <table class="w-full text-left text-sm">
    <thead><tr class="border-b"><th class="px-3 py-2">Product</th><th class="px-3 py-2">Customer</th><th class="px-3 py-2">Rating</th><th class="px-3 py-2">Review</th><th class="px-3 py-2">Status</th><th class="px-3 py-2 text-right">Action</th></tr></thead>
    <tbody>
      @forelse($reviews as $r)
      <tr class="border-b align-top">
        <td class="px-3 py-3"><a href="{{ route('admin.products.show', $r->product) }}" class="font-medium">{{ $r->product?->name }}</a><br><span class="text-xs text-gray-500">Order #{{ $r->order_id ?? '-' }} • Verified Purchase</span></td>
        <td class="px-3 py-3">{{ $r->user?->name }}<br><span class="text-xs text-gray-500">{{ $r->created_at?->format('d M Y') }}</span></td>
        <td class="px-3 py-3">{{ str_repeat('★', $r->rating) }}{{ str_repeat('☆', 5 - $r->rating) }}</td>
        <td class="px-3 py-3"><b>{{ $r->title }}</b><br>{{ $r->comment }}</td>
        <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs {{ $r->status == 'approved' ? 'bg-emerald-100 text-emerald-700' : ($r->status == 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">{{ ucfirst($r->status) }}</span></td>
        <td class="px-3 py-3 text-right whitespace-nowrap">
          @if($r->status != 'approved')<form method="POST" action="{{ route('admin.reviews.approve', $r) }}" class="inline">@csrf<button class="rounded bg-emerald-600 px-3 py-1 text-xs text-white">Approve</button></form>@endif
          @if($r->status != 'rejected')<form method="POST" action="{{ route('admin.reviews.reject', $r) }}" class="inline">@csrf<button class="rounded bg-gray-200 px-3 py-1 text-xs">Reject</button></form>@endif
          <form method="POST" action="{{ route('admin.reviews.destroy', $r) }}" class="inline" onsubmit="return confirm('Delete this review?')">@csrf @method('DELETE')<button class="rounded bg-red-100 px-3 py-1 text-xs text-red-700">Delete</button></form>
        </td>
      </tr>
      @empty
      <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">No reviews yet.</td></tr>
      @endforelse
    </tbody>
  </table>
  <div class="mt-4">{{ $reviews->links() }}</div>
</x-common.component-card>
@endsection