{{-- usage: @include('emails.partials-button', ['url' => ..., 'label' => ...]) --}}
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0;">
  <tr>
    <td style="background:#111111;border-radius:8px;">
      <a href="{{ $url }}" style="display:inline-block;padding:13px 26px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;">{{ $label }}</a>
    </td>
  </tr>
</table>
