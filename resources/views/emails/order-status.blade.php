@extends('emails.layout')

@section('title', $headline . ' — ' . $order->order_number)
@section('preview', $message)

@section('content')
  <h1 style="margin:0 0 14px;font-size:24px;line-height:1.3;color:#111827;">{{ $icon }} {{ $headline }}</h1>
  <p style="margin:0 0 6px;">Hi {{ \Illuminate\Support\Str::words($data['name'], 1, '') }}, {{ $message }}</p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:16px 0 0;">
    <tr>
      <td style="background:#f3f4f6;border-radius:999px;padding:7px 16px;font-size:13px;color:#111827;">
        Order <strong>{{ $data['order_number'] }}</strong> · Status: <strong>{{ $data['status_label'] }}</strong>
      </td>
    </tr>
  </table>

  @if ($status === 'cancelled' && $data['cod_fee_paid'])
    <p style="margin:16px 0 0;font-size:13px;color:#6b7280;">Note: the COD confirmation fee is non-refundable as per our policy.</p>
  @endif

  @include('emails.partials-order', ['data' => $data])

  @if ($order->user_id)
    @include('emails.partials-button', ['url' => $brand['account_url'] . '/orders/' . $data['order_number'], 'label' => 'Track your order →'])
  @endif
@endsection
