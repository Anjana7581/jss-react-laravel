@extends('emails.layout')

@section('title', 'Welcome to ' . $brand['name'])
@section('preview', 'Your account is ready. Start shopping now.')

@section('content')
  <h1 style="margin:0 0 14px;font-size:24px;line-height:1.3;color:#111827;">Welcome, {{ \Illuminate\Support\Str::words($user->name, 1, '') }}! 👋</h1>
  <p style="margin:0 0 14px;">Thank you for creating an account with <strong>{{ $brand['name'] }}</strong>. Your account is ready.</p>
  <p style="margin:0 0 6px;">With your account you can:</p>
  <ul style="margin:0 0 6px;padding-left:20px;">
    <li>track your orders from start to delivery,</li>
    <li>save your delivery addresses for faster checkout,</li>
    <li>keep your favourite products in your wishlist.</li>
  </ul>

  @include('emails.partials-button', ['url' => $brand['shop_url'], 'label' => 'Start shopping →'])

  <p style="margin:0;">Happy shopping,<br><strong>{{ $brand['name'] }}</strong></p>
@endsection
