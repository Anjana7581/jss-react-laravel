<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="x-apple-disable-message-reformatting">
  <title>@yield('title', $brand['name'])</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
  {{-- hidden preview text shown by the inbox next to the subject --}}
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f3f4f6;">@yield('preview')</div>

  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">

          {{-- Header --}}
          <tr>
            <td align="center" style="background:#000000;padding:22px 24px;">
              <a href="{{ $brand['site_url'] }}" style="text-decoration:none;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:.5px;">
                @if ($brand['logo'])
                  <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" height="40" style="display:inline-block;max-height:40px;border:0;">
                @else
                  {{ $brand['name'] }}
                @endif
              </a>
            </td>
          </tr>

          {{-- Body --}}
          <tr>
            <td style="padding:32px 28px 8px;font-size:15px;line-height:1.65;color:#374151;">
              @yield('content')
            </td>
          </tr>

          {{-- Help --}}
          <tr>
            <td style="padding:8px 28px 28px;font-size:14px;line-height:1.6;color:#6b7280;">
              Need help? Just reply to this email
              @if ($brand['whatsapp_link'])
                or <a href="{{ $brand['whatsapp_link'] }}" style="color:#0068E8;text-decoration:none;font-weight:600;">chat with us on WhatsApp</a>
              @endif
              @if ($brand['phone'])
                or call <a href="tel:{{ preg_replace('/\s+/', '', $brand['phone']) }}" style="color:#0068E8;text-decoration:none;">{{ $brand['phone'] }}</a>
              @endif.
            </td>
          </tr>

          {{-- Footer --}}
          <tr>
            <td align="center" style="background:#f9fafb;border-top:1px solid #e5e7eb;padding:18px 24px;font-size:12px;line-height:1.6;color:#9ca3af;">
              {{ $brand['copyright'] }}<br>
              <a href="{{ $brand['site_url'] }}" style="color:#9ca3af;">{{ $brand['site_url'] }}</a>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
