@extends('emails.layout')

@section('title', 'Order ' . $order->order_number . ' confirmed')
@section('preview', 'Thank you! Your order ' . $order->order_number . ' has been placed.')

@section('content')
  <h1 style="margin:0 0 14px;font-size:24px;line-height:1.3;color:#111827;">Thank you, {{ \Illuminate\Support\Str::words($data['name'], 1, '') }}! ✅</h1>
  <p style="margin:0 0 6px;">Your order <strong>{{ $data['order_number'] }}</strong> has been placed
    @if ($data['is_cod'])
      and your {{ \App\Support\StorePresenter::rupees($data['cod_fee']) }} COD confirmation fee has been received.
    @else
      and your online payment is confirmed.
    @endif
  </p>
  <p style="margin:0 0 6px;color:#6b7280;font-size:13px;">Placed on {{ $data['created_at'] }}</p>

  @include('emails.partials-order', ['data' => $data])

  @if ($order->user_id)
    @include('emails.partials-button', ['url' => $brand['account_url'] . '/orders/' . $data['order_number'], 'label' => 'View your order →'])
  @else
    <p style="margin:22px 0 0;">We will contact you on <strong>{{ $data['phone'] }}</strong> if we need anything.</p>
  @endif

  <p style="margin:18px 0 0;">Thank you for shopping with <strong>{{ $brand['name'] }}</strong>.</p>
@endsection
