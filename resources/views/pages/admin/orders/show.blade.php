
@extends('layouts.app')

@section('content')
    @php
        $th = 'px-5 py-3 text-start text-xs font-medium text-gray-500 dark:text-gray-400';
        $td = 'px-5 py-3 text-start text-sm text-gray-600 dark:text-gray-300';
        $label = 'py-2 pe-4 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 align-top w-28';
        $value = 'py-2 text-sm text-gray-800 dark:text-white/90';

        $waText = 'Hi ' . $order->name . ', this is ' . config('store.name') . ' regarding your order ' . $order->order_number . '.';

        $isCod = $order->payment_method === 'cod';
        $codFee = (float) ($order->cod_confirmation_fee ?? 0);
        $codFeePaid = in_array($order->payment_status, ['partially_paid', 'paid'], true);
        $isFullyPaid = $order->payment_status === 'paid';
        $codFeePending = $isCod && $codFee > 0 && !$codFeePaid;

        $codBalance = $isFullyPaid ? 0 : (float) $order->cod_balance;

        $canProcessCod = !$isCod || $codFee <= 0 || $codFeePaid;
    @endphp

    <x-common.page-breadcrumb :pageTitle="'Order ' . $order->order_number" />
    <x-admin.flash />

    <div class="grid gap-6 lg:grid-cols-3">

        {{-- ORDER ITEMS --}}
        <div class="rounded-xl border border-gray-200 bg-white dark:border-white/5 dark:bg-white/3 lg:col-span-2">

            <div class="flex items-center justify-between px-5 py-4">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Order Items</h3>
                <x-admin.order-status :status="$order->status" />
            </div>

            {{-- PACKING SUMMARY --}}
            <div style="margin:0 20px 16px;padding:12px 14px;border:1px dashed #fcd34d;background:#fffbeb;border-radius:10px">
                <div style="font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#92400e;margin-bottom:8px">
                    📦 Packing Summary — {{ $order->items->sum('qty') }} unit(s)
                </div>

                @foreach ($order->items as $item)
                    <div style="font-size:14px;color:#111827;margin-bottom:5px">
                        <strong>{{ $item->qty }} ×</strong>
                        {{ $item->display_name }}

                        @if ($item->variant_label)
                            — <strong>{{ $item->variant_label }}</strong>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- PRODUCT DETAILS TABLE --}}
            <div class="max-w-full overflow-x-auto border-t border-gray-100 dark:border-white/5">
                <table class="min-w-full">
                    <thead class="border-b border-gray-100 dark:border-white/5">
                        <tr>
                            <th class="{{ $th }}">Product details</th>
                            <th class="{{ $th }}">Unit price</th>
                            <th class="{{ $th }}">Quantity</th>
                            <th class="{{ $th }}">Line total</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="{{ $td }}">
                                    <div class="flex items-start gap-3">

                                        @if ($item->display_image)
                                            <img
                                                src="{{ $item->display_image }}"
                                                alt="{{ $item->display_name }}"
                                                style="width:64px;height:64px;flex:none;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;background:#fff"
                                            >
                                        @endif

                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-800 dark:text-white/90">
                                                {{ $item->display_name }}
                                            </div>

                                            @if ($item->variant_label)
                                                <div class="mt-1">
                                                    <span style="display:inline-block;padding:3px 10px;border-radius:999px;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;font-size:12px;font-weight:600">
                                                        Selected option: {{ $item->variant_label }}
                                                    </span>
                                                </div>
                                            @endif

                                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                SKU: {{ $item->sku ?: '-' }}
                                            </div>

                                            @if ($item->variant && $item->variant->description)
                                                <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                                    {{ $item->variant->description }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="{{ $td }} whitespace-nowrap">
                                    ₹{{ number_format($item->price, 2) }}
                                </td>

                                <td class="{{ $td }} whitespace-nowrap">
                                    {{ $item->qty }} {{ $item->unit }}
                                </td>

                                <td class="{{ $td }} whitespace-nowrap font-medium">
                                    ₹{{ number_format($item->line_total, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- ORDER PAYMENT SUMMARY --}}
            <div class="space-y-3 border-t border-gray-100 px-5 py-5 text-sm dark:border-white/5">

                <div class="flex justify-between text-gray-500 dark:text-gray-400">
                    <span>Subtotal</span>
                    <span>₹{{ number_format($order->subtotal, 2) }}</span>
                </div>

                @if ($order->shipping > 0)
                    <div class="flex justify-between text-gray-500 dark:text-gray-400">
                        <span>Shipping</span>
                        <span>₹{{ number_format($order->shipping, 2) }}</span>
                    </div>
                @endif

                @if ($order->discount > 0)
                    <div class="flex justify-between text-green-600">
                        <span>Online payment discount</span>
                        <span>− ₹{{ number_format($order->discount, 2) }}</span>
                    </div>
                @endif

                <div class="flex justify-between border-t border-gray-100 pt-3 text-base font-bold text-gray-800 dark:border-white/5 dark:text-white/90">
                    <span>Order Total</span>
                    <span>₹{{ number_format($order->total, 2) }}</span>
                </div>

                @if ($isCod)
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/50 dark:bg-amber-900/10">

                        <div class="mb-3 font-semibold text-amber-900 dark:text-amber-300">
                            COD Payment Breakdown
                        </div>

                        <div class="flex justify-between gap-3 text-sm text-gray-700 dark:text-gray-300">
                            <span>Confirmation fee</span>
                            <span class="font-semibold">
                                ₹{{ number_format($codFee, 2) }}
                            </span>
                        </div>

                        @if ($codFee <= 0)
                            <div class="mt-2 text-xs text-green-700 dark:text-green-400">
                                No advance confirmation fee required. Customer pays the full amount on delivery.
                            </div>
                        @elseif ($codFeePaid)
                            <div class="mt-2 flex items-center justify-between gap-3 text-sm">
                                <span>Confirmation fee status</span>
                                <span class="font-semibold text-green-700 dark:text-green-400">
                                    Paid via Razorpay
                                </span>
                            </div>
                        @else
                            <div class="mt-2 flex items-center justify-between gap-3 text-sm">
                                <span>Confirmation fee status</span>
                                <span class="font-semibold text-red-600">
                                    Payment pending
                                </span>
                            </div>
                        @endif

                        <div class="mt-3 flex justify-between gap-3 border-t border-amber-200 pt-3 font-bold text-gray-900 dark:border-amber-900/50 dark:text-white">
                            <span>
                                {{ $isFullyPaid ? 'Remaining amount' : 'Balance to collect on delivery' }}
                            </span>
                            <span>₹{{ number_format($codBalance, 2) }}</span>
                        </div>

                        @if ($codFeePending)
                            <div class="mt-3 rounded-md bg-red-100 p-3 text-xs font-medium text-red-800 dark:bg-red-900/20 dark:text-red-300">
                                ⚠ Confirmation fee is unpaid. Do not dispatch this order until the ₹{{ number_format($codFee, 2) }} payment is verified.
                            </div>
                        @elseif ($codFeePaid)
                            <div class="mt-3 text-xs text-green-700 dark:text-green-400">
                                ✓ Confirmation fee received. Collect the remaining balance from the customer on delivery.
                            </div>
                        @endif

                    </div>
                @else
                    <div class="flex justify-between gap-3 text-sm">
                        <span>Online payment status</span>
                        <span class="font-semibold">
                            {{ ucfirst($order->payment_status ?? 'pending') }}
                        </span>
                    </div>
                @endif
            </div>
        </div>

        {{-- CUSTOMER DETAILS AND ADMIN ACTIONS --}}
        <div class="space-y-6">

            {{-- CUSTOMER DETAILS --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/5 dark:bg-white/3">

                <h3 class="mb-3 text-base font-semibold text-gray-800 dark:text-white/90">
                    Customer Details
                </h3>

                <table class="w-full">
                    <tbody>
                        <tr>
                            <td class="{{ $label }}">Name</td>
                            <td class="{{ $value }}">{{ $order->name }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Phone</td>
                            <td class="{{ $value }}">{{ $order->phone }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Email</td>
                            <td class="{{ $value }}">{{ $order->email ?: '-' }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Address</td>
                            <td class="{{ $value }}">
                                {{ $order->address }}<br>
                                @if ($order->post_name)
                                    Post office: {{ $order->post_name }}<br>
                                @endif
                                {{ $order->city }}, {{ $order->state }} - {{ $order->pincode }}
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Payment</td>
                            <td class="{{ $value }}">{{ strtoupper($order->payment_method) }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Payment status</td>
                            <td class="{{ $value }}">
                                @if ($isCod && $codFee <= 0)
                                    COD — Pay on delivery
                                @elseif ($isCod && $codFeePaid)
                                    COD fee paid
                                @elseif ($isCod)
                                    COD fee pending
                                @else
                                    {{ ucfirst($order->payment_status ?? 'pending') }}
                                @endif
                            </td>
                        </tr>

                        @if ($isCod)
                            <tr>
                                <td class="{{ $label }}">COD fee</td>
                                <td class="{{ $value }}">
                                    ₹{{ number_format($codFee, 2) }}
                                    ({{ $codFee <= 0 ? 'Not required' : ($codFeePaid ? 'Paid' : 'Pending') }})
                                </td>
                            </tr>

                            <tr>
                                <td class="{{ $label }}">COD balance</td>
                                <td class="{{ $value }} font-semibold">
                                    ₹{{ number_format($codBalance, 2) }}
                                </td>
                            </tr>
                        @endif

                        <tr>
                            <td class="{{ $label }}">Razorpay ID</td>
                            <td class="{{ $value }} break-all">
                                {{ $order->razorpay_payment_id ?: '-' }}
                            </td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Notes</td>
                            <td class="{{ $value }}">{{ $order->notes ?: '-' }}</td>
                        </tr>

                        <tr>
                            <td class="{{ $label }}">Placed</td>
                            <td class="{{ $value }}">
                                {{ $order->created_at?->format('d M Y, h:i A') }}
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="mt-4 flex flex-wrap gap-2">
                    <a
                        href="https://wa.me/{{ $order->whatsapp_phone }}?text={{ rawurlencode($waText) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="rounded-lg bg-green-500 px-4 py-2 text-sm font-medium text-white hover:bg-green-600"
                    >
                        WhatsApp
                    </a>

                    <a
                        href="tel:{{ preg_replace('/\s+/', '', $order->phone) }}"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Call
                    </a>
                </div>
            </div>

            {{-- SHIPPING LABEL AND INVOICE --}}
            <div class="flex flex-wrap gap-2">

                <a
                    href="{{ route('admin.orders.label', $order->id) }}"
                    style="background:#111827;color:#ffffff;border:1px solid #111827;display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:8px;font-size:14px;font-weight:600;text-decoration:none;"
                >
                    📦 Shipping Label
                </a>

                <a
                    href="{{ route('admin.orders.invoice', $order->id) }}"
                    style="background:#465fff;color:#ffffff;border:1px solid #465fff;display:inline-flex;align-items:center;gap:6px;padding:10px 16px;border-radius:8px;font-size:14px;font-weight:600;text-decoration:none;"
                >
                    🧾 Tax Invoice
                </a>

            </div>

            {{-- UPDATE ORDER STATUS --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-white/5 dark:bg-white/3">

                <h3 class="mb-3 text-base font-semibold text-gray-800 dark:text-white/90">
                    Update Order Status
                </h3>

                @if ($order->status === 'cancelled')

                    <p class="text-sm text-gray-500">
                        This order is cancelled and cannot be changed.
                    </p>

                @else

                    @if ($codFeePending)
                        <div class="mb-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-900/10 dark:text-red-300">
                            The COD confirmation fee is still pending. Verify the Razorpay payment before dispatching this order.
                        </div>
                    @elseif ($isCod && $codFee <= 0)
                        <div class="mb-3 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700 dark:border-green-900/50 dark:bg-green-900/10 dark:text-green-300">
                            No confirmation fee is required. The customer will pay on delivery.
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('admin.orders.update', $order) }}"
                        class="space-y-3"
                    >
                        @csrf
                        @method('PATCH')

                        <x-admin.select
                            name="status"
                            label="Status"
                            placeholder=""
                            :options="\App\Models\Order::STATUSES"
                            :value="$order->status"
                        />

                        <button
                            type="submit"
                            class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600"
                        >
                            Save Status
                        </button>
                    </form>

                @endif
            </div>

            <a
                href="{{ route('admin.orders.index') }}"
                class="inline-block text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400"
            >
                ← Back to orders
            </a>

        </div>
    </div>
@endsection
