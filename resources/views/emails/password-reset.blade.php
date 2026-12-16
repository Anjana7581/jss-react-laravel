@extends('emails.layout')

@section('title', 'Reset your password')
@section('preview', 'Use this link to choose a new password.')

@section('content')
  <h1 style="margin:0 0 14px;font-size:24px;line-height:1.3;color:#111827;">Reset your password 🔑</h1>
  <p style="margin:0 0 6px;">Hi {{ \Illuminate\Support\Str::words($user->name, 1, '') }}, we received a request to reset the password of your {{ $brand['name'] }} account.</p>
  <p style="margin:0 0 6px;">Click the button below to choose a new password. This link is valid for {{ $minutes }} minutes.</p>

  @include('emails.partials-button', ['url' => $resetUrl, 'label' => 'Choose a new password'])

  <p style="margin:0 0 6px;font-size:13px;color:#6b7280;">If the button does not work, copy this link into your browser:<br>
    <a href="{{ $resetUrl }}" style="color:#0068E8;word-break:break-all;">{{ $resetUrl }}</a></p>
  <p style="margin:14px 0 0;font-size:13px;color:#6b7280;">If you did not ask for this, you can safely ignore this email — your password will not change.</p>
@endsection
