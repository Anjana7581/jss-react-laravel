
@extends('layouts.app')

@section('content')
@php
    $setting = null;

    try {
        $setting = \App\Models\Setting::current();
    } catch (\Throwable $e) {
        $setting = null;
    }

    $siteName = $setting->site_name ?? 'JSS Electronics';
    $sitePhone = $setting->phone ?? '+91 90000 00000';
    $siteAddress = $setting->address ?? $setting->location ?? 'Shop address line, City, Kerala, India';

    $subtotal = (float) ($order->subtotal ?? $order->items->sum('line_total'));
    $shipping = (float) ($order->shipping ?? 0);
    $discount = (float) ($order->discount ?? 0);

    $total = (float) ($order->total ?? ($subtotal + $shipping - $discount));

    $isCod = $order->payment_method === 'cod';
    $codFee = (float) ($order->cod_confirmation_fee ?? 0);

    $codFeePaid = in_array(
        $order->payment_status,
        ['partially_paid', 'paid'],
        true
    );

    $fullyPaid = $order->payment_status === 'paid';

    $codFeePending = $isCod && $codFee > 0 && !$codFeePaid;

    // Amount remaining after successful advance payment
    $codExpectedBalance = max(0, $total - $codFee);

    // Actual amount due at delivery
    $amountToCollect = $isCod
        ? ($fullyPaid ? 0 : ($codFeePaid ? $codExpectedBalance : $codExpectedBalance))
        : 0;

    // Dispatch eligibility
    $onlinePaymentPending = !$isCod && !$fullyPaid;

    $dispatchBlocked = $codFeePending || $onlinePaymentPending;

    $barcodeUrl = 'https://bwipjs-api.metafloor.com/?bcid=code128&text='
        . urlencode($order->order_number)
        . '&scale=3&height=18&includetext=false&backgroundcolor=FFFFFF';
@endphp

<style>
    .shipping-label {
        width: 100%;
        max-width: 480px;
        margin: 20px auto;
        padding: 20px;
        background: #fff;
        color: #000;
        border: 1px solid #d1d5db;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 12px;
        line-height: 1.4;
    }

    .label-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding-bottom: 10px;
        border-bottom: 2px solid #000;
    }

    .label-header strong {
        font-size: 15px;
        font-weight: 700;
    }

    .payment-type {
        font-size: 11px;
        font-weight: 700;
        border: 1px solid #000;
        padding: 3px 8px;
        white-space: nowrap;
    }

    .dispatch-warning {
        margin-top: 12px;
        padding: 10px;
        border: 2px solid #b91c1c;
        background: #fef2f2;
        color: #991b1b;
        text-align: center;
        font-size: 13px;
        font-weight: 800;
    }

    .label-section {
        padding: 12px 0;
        border-bottom: 1px solid #999;
    }

    .section-heading {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: .7px;
        margin-bottom: 6px;
        text-transform: uppercase;
    }

    .customer-name {
        font-size: 17px;
        font-weight: 700;
        margin: 0 0 5px;
    }

    .customer-address {
        font-size: 13px;
        line-height: 1.5;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .customer-phone {
        font-size: 13px;
        font-weight: 700;
        margin: 5px 0 0;
    }

    .from-details {
        font-size: 12px;
        line-height: 1.6;
    }

    .details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .detail-item {
        padding: 9px 8px 9px 0;
        border-bottom: 1px solid #ddd;
    }

    .detail-label {
        display: block;
        font-size: 9px;
        font-weight: 700;
        color: #555;
        letter-spacing: .5px;
        margin-bottom: 3px;
    }

    .detail-value {
        font-size: 12px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .collection {
        padding: 12px 0;
        border-bottom: 2px solid #000;
    }

    .collection-title {
        font-size: 10px;
        font-weight: 700;
        margin: 0 0 4px;
    }

    .collection-amount {
        font-size: 22px;
        font-weight: 800;
        margin: 0;
    }

    .collection-note {
        font-size: 10px;
        margin: 5px 0 0;
        line-height: 1.5;
    }

    .barcode-section {
        text-align: center;
        padding: 14px 0 0;
    }

    .barcode-section img {
        display: block;
        width: 85%;
        height: 55px;
        object-fit: fill;
        margin: 0 auto;
    }

    .barcode-number {
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 2px;
        margin: 5px 0 0;
    }

    .remarks {
        overflow-wrap: anywhere;
    }

    @media print {
        @page {
            size: A5 portrait;
            margin: 8mm;
        }

        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }

        body * {
            visibility: hidden !important;
        }

        #print-area,
        #print-area * {
            visibility: visible !important;
        }

        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 0;
            border: none;
            box-shadow: none;
            box-sizing: border-box;
        }

        .no-print {
            display: none !important;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>

<x-common.page-breadcrumb :pageTitle="'Shipping Label ' . $order->order_number" />

{{-- ACTIONS --}}
<div class="no-print mb-4 flex gap-2">

    <a href="{{ route('admin.orders.show', $order->id) }}"
       class="px-4 py-2 border rounded text-sm">
        ← Back
    </a>

    <button onclick="window.print()"
            class="px-4 py-2 bg-black text-white rounded text-sm">
        Print Label
    </button>

</div>

{{-- SHIPPING LABEL --}}
<div id="print-area" class="shipping-label">

    {{-- HEADER --}}
    <div class="label-header">
        <strong>{{ strtoupper($siteName) }}</strong>

        <span class="payment-type">
            {{ $isCod ? 'COD' : 'PREPAID' }}
        </span>
    </div>

    {{-- DISPATCH WARNING --}}
    @if ($dispatchBlocked)
        <div class="dispatch-warning">
            ⚠ DO NOT DISPATCH

            @if ($codFeePending)
                <div style="font-size:11px;margin-top:4px;font-weight:600;">
                    COD confirmation fee of ₹{{ number_format($codFee, 2) }} is pending.
                </div>
            @elseif ($onlinePaymentPending)
                <div style="font-size:11px;margin-top:4px;font-weight:600;">
                    Online payment has not been verified.
                </div>
            @endif
        </div>
    @endif

    {{-- DELIVERY ADDRESS --}}
    <div class="label-section">

        <div class="section-heading">Deliver To</div>

        <p class="customer-name">{{ $order->name }}</p>

        <p class="customer-address">
            {{ $order->address }},
            @if ($order->post_name)
                Post: {{ $order->post_name }},
            @endif
            {{ $order->city }},
            {{ $order->state }} - {{ $order->pincode }}
        </p>

        <p class="customer-phone">
            Phone: {{ $order->phone }}
        </p>

    </div>

    {{-- SELLER ADDRESS --}}
    <div class="label-section">

        <div class="section-heading">Return Address</div>

        <div class="from-details">
            <strong>{{ $siteName }}</strong><br>
            {{ $siteAddress }}<br>
            Phone: {{ $sitePhone }}
        </div>

    </div>

    {{-- ORDER DETAILS --}}
    <div class="details-grid">

        <div class="detail-item">
            <span class="detail-label">ORDER ID</span>
            <span class="detail-value">{{ $order->order_number }}</span>
        </div>

        <div class="detail-item">
            <span class="detail-label">ORDER DATE</span>
            <span class="detail-value">
                {{ $order->created_at?->format('d-m-Y') }}
            </span>
        </div>

        <div class="detail-item">
            <span class="detail-label">TOTAL ITEMS</span>
            <span class="detail-value">
                {{ $order->items->sum('qty') }}
            </span>
        </div>

        <div class="detail-item">
            <span class="detail-label">PAYMENT METHOD</span>
            <span class="detail-value">
                {{ $isCod ? 'Cash on Delivery' : 'Razorpay / Online' }}
            </span>
        </div>

        <div class="detail-item">
            <span class="detail-label">ORDER STATUS</span>
            <span class="detail-value">
                {{ ucfirst($order->status ?? 'Pending') }}
            </span>
        </div>

        <div class="detail-item">
            <span class="detail-label">PAYMENT STATUS</span>
            <span class="detail-value">
                @if ($isCod)
                    @if ($codFee <= 0)
                        Pay on delivery
                    @elseif ($codFeePaid)
                        Confirmation fee paid
                    @else
                        Fee payment pending
                    @endif
                @else
                    {{ ucfirst($order->payment_status ?? 'Pending') }}
                @endif
            </span>
        </div>

    </div>

    {{-- COLLECTION --}}
    <div class="collection">

        @if ($isCod)

            @if ($codFeePending)
                <p class="collection-title">
                    EXPECTED DELIVERY COLLECTION AFTER FEE PAYMENT
                </p>
            @else
                <p class="collection-title">
                    AMOUNT TO COLLECT ON DELIVERY
                </p>
            @endif

            <p class="collection-amount">
                ₹{{ number_format($amountToCollect, 2) }}
            </p>

            @if ($codFee <= 0)
                <p class="collection-note">
                    No advance confirmation fee required.
                    Collect the full order amount from the customer on delivery.
                </p>

            @elseif ($codFeePaid && !$fullyPaid)
                <p class="collection-note">
                    ₹{{ number_format($codFee, 2) }}
                    COD confirmation fee already paid online.
                    Collect the remaining balance on delivery.
                </p>

            @elseif ($fullyPaid)
                <p class="collection-note">
                    This order is fully paid. No amount needs to be collected.
                </p>

            @else
                <p class="collection-note" style="color:#b91c1c;font-weight:700;">
                    ₹{{ number_format($codFee, 2) }}
                    confirmation fee is still pending.
                    Do not dispatch until payment is verified.
                </p>
            @endif

        @else

            <p class="collection-title">
                ONLINE PAYMENT
            </p>

            @if ($fullyPaid)
                <p class="collection-amount">
                    PAID
                </p>

                <p class="collection-note">
                    Full online payment received: ₹{{ number_format($total, 2) }}.
                    Nothing to collect on delivery.
                </p>
            @else
                <p class="collection-amount" style="font-size:18px;color:#b91c1c;">
                    PAYMENT PENDING
                </p>

                <p class="collection-note" style="color:#b91c1c;font-weight:700;">
                    Do not dispatch until online payment is verified.
                </p>
            @endif

        @endif

    </div>

    {{-- PACKAGE CONTENTS / REMARKS --}}
    @if ($order->notes || $order->items->isNotEmpty())

        <div class="label-section remarks">

            <div class="section-heading">
                Package Contents / Remarks
            </div>

            @foreach ($order->items as $item)
                <div style="margin-bottom:5px;">

                    <strong>{{ $item->qty }} ×</strong>
                    {{ $item->display_name }}

                    @if ($item->variant_label)
                        — <strong>{{ $item->variant_label }}</strong>
                    @endif

                    @if ($item->sku)
                        <div style="font-size:10px;color:#555;">
                            SKU: {{ $item->sku }}
                        </div>
                    @endif

                </div>
            @endforeach

            @if ($order->notes)
                <br>
                <strong>Customer Notes:</strong><br>
                {{ $order->notes }}
            @endif

        </div>

    @endif

    {{-- BARCODE --}}
    <div class="barcode-section">

        <img src="{{ $barcodeUrl }}" alt="Order Barcode">

        <p class="barcode-number">
            {{ $order->order_number }}
        </p>

    </div>

</div>
@endsection
