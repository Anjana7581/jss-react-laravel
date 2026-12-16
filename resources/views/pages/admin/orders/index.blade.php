
@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 sm:px-6 dark:text-gray-400';
        $td = 'px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400';
    @endphp

    <x-common.page-breadcrumb pageTitle="Orders" />
    <x-admin.flash />

    <x-admin.list-card search="Search order no, name or phone...">
        <x-slot:filters>
            <select name="status" onchange="this.form.submit()"
                class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                <option value="">All statuses</option>
                @foreach (\App\Models\Order::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </x-slot:filters>

        <table class="min-w-full">
            <thead class="border-b border-gray-100 dark:border-white/5">
                <tr>
                    <th class="{{ $th }}">Order</th>
                    <th class="{{ $th }}">Customer</th>
                    <th class="{{ $th }}">Items</th>
                    <th class="{{ $th }}">Total / Due</th>
                    <th class="{{ $th }}">Payment</th>
                    <th class="{{ $th }}">Status</th>
                    <th class="{{ $th }}">Date</th>
                    <th class="{{ $th }}">Actions</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($orders as $order)
                    @php
                        $isCod = $order->payment_method === 'cod';
                        $codFee = (float) ($order->cod_confirmation_fee ?? 0);
                        $codFeePaid = in_array($order->payment_status, ['partially_paid', 'paid'], true);
                        $codFeePending = $isCod && $codFee > 0 && !$codFeePaid;
                        $codBalance = $order->payment_status === 'paid' ? 0 : (float) $order->cod_balance;
                    @endphp

                    <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/2">

                        {{-- ORDER NUMBER --}}
                        <td class="{{ $td }}">
                            <span class="font-semibold text-gray-800 dark:text-white/90">
                                {{ $order->order_number }}
                            </span>
                        </td>

                        {{-- CUSTOMER --}}
                        <td class="{{ $td }}">
                            <span class="font-medium text-gray-800 dark:text-white/90">
                                {{ $order->name }}
                            </span>
                            <span class="block text-xs">{{ $order->phone }}</span>
                        </td>

                        {{-- ITEMS --}}
                        <td class="{{ $td }}">
                            @foreach ($order->items->take(2) as $item)
                                <span class="block text-xs">
                                    {{ $item->qty }} ×
                                    {{ \Illuminate\Support\Str::limit($item->display_name, 28) }}

                                    @if ($item->variant_label)
                                        <b class="text-gray-800 dark:text-white/90">
                                            ({{ $item->variant_label }})
                                        </b>
                                    @endif
                                </span>
                            @endforeach

                            @if ($order->items->count() > 2)
                                <span class="block text-xs">
                                    + {{ $order->items->count() - 2 }} more
                                </span>
                            @endif
                        </td>

                        {{-- ORDER TOTAL AND DELIVERY BALANCE --}}
                        <td class="{{ $td }}">
                            <span class="font-semibold text-gray-800 dark:text-white/90">
                                ₹{{ number_format($order->total, 2) }}
                            </span>

                            @if ($isCod)
                                <span class="mt-1 block text-xs font-medium text-amber-700 dark:text-amber-400">
                                    Delivery due: ₹{{ number_format($codBalance, 2) }}
                                </span>
                            @endif
                        </td>

                        {{-- PAYMENT METHOD AND STATUS --}}
                        <td class="{{ $td }}">
                            @if ($isCod)
                                <span class="font-semibold text-gray-800 dark:text-white/90">
                                    COD
                                </span>

                                @if ($codFee <= 0)
                                    <span class="block text-xs text-green-600">
                                        Pay on delivery
                                    </span>
                                @elseif ($codFeePaid)
                                    <span class="block text-xs text-green-600">
                                        ₹{{ number_format($codFee, 2) }} fee paid
                                    </span>
                                @else
                                    <span class="block text-xs font-medium text-red-600">
                                        ₹{{ number_format($codFee, 2) }} fee pending
                                    </span>
                                @endif
                            @else
                                <span class="font-semibold text-gray-800 dark:text-white/90">
                                    Razorpay
                                </span>

                                <span class="block text-xs {{ $order->payment_status === 'paid' ? 'text-green-600' : 'text-red-600' }}">
                                    {{ ucfirst($order->payment_status ?? 'pending') }}
                                </span>
                            @endif
                        </td>

                        {{-- ORDER STATUS --}}
                        <td class="{{ $td }}">
                            <x-admin.order-status :status="$order->status" />
                        </td>

                        {{-- DATE --}}
                        <td class="{{ $td }} whitespace-nowrap">
                            {{ $order->created_at?->format('d M Y, h:i A') }}
                        </td>

                        {{-- ACTIONS --}}
                        <td class="{{ $td }}">
                            <div class="flex items-center gap-2">
                                <x-admin.action-link
                                    type="view"
                                    :href="route('admin.orders.show', $order)"
                                />

                                @if ($order->status === 'cancelled')
                                    <x-admin.delete-button
                                        :action="route('admin.orders.destroy', $order)"
                                    />
                                @endif
                            </div>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500">
                            No orders found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">
        {{ $orders->links() }}
    </div>
@endsection
