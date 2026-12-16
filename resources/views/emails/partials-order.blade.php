{{-- Order summary table. Needs: $data (StorePresenter::order) --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0 6px;border-top:1px solid #e5e7eb;">
  @foreach ($data['items'] as $item)
    <tr>
      <td style="padding:14px 0;border-bottom:1px solid #f1f5f9;vertical-align:top;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
          <tr>
            @if ($item['image'])
              <td width="60" style="vertical-align:top;padding-right:12px;">
                <img src="{{ $item['image'] }}" alt="" width="52" height="52" style="display:block;width:52px;height:52px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;">
              </td>
            @endif
            <td style="vertical-align:top;font-size:14px;color:#111827;">
              <strong>{{ $item['name'] }}</strong>
              @if ($item['variant_label'])
                <br><span style="color:#6b7280;font-size:13px;">Colour: {{ $item['variant_label'] }}</span>
              @endif
              <br><span style="color:#6b7280;font-size:13px;">{{ $item['qty'] }} × {{ \App\Support\StorePresenter::rupees($item['price']) }}</span>
            </td>
            <td align="right" style="vertical-align:top;font-size:14px;font-weight:700;color:#111827;white-space:nowrap;">
              {{ \App\Support\StorePresenter::rupees($item['line_total']) }}
            </td>
          </tr>
        </table>
      </td>
    </tr>
  @endforeach
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:#374151;">
  <tr>
    <td style="padding:5px 0;">Subtotal</td>
    <td align="right" style="padding:5px 0;">{{ \App\Support\StorePresenter::rupees($data['subtotal']) }}</td>
  </tr>
  @if ($data['shipping'] > 0)
    <tr>
      <td style="padding:5px 0;">Shipping</td>
      <td align="right" style="padding:5px 0;">{{ \App\Support\StorePresenter::rupees($data['shipping']) }}</td>
    </tr>
  @endif
  @if ($data['discount'] > 0)
    <tr>
      <td style="padding:5px 0;color:#047857;">Online payment discount</td>
      <td align="right" style="padding:5px 0;color:#047857;">− {{ \App\Support\StorePresenter::rupees($data['discount']) }}</td>
    </tr>
  @endif
  <tr>
    <td style="padding:10px 0 5px;border-top:1px solid #e5e7eb;font-size:16px;font-weight:700;color:#111827;">Order total</td>
    <td align="right" style="padding:10px 0 5px;border-top:1px solid #e5e7eb;font-size:16px;font-weight:700;color:#111827;">{{ \App\Support\StorePresenter::rupees($data['total']) }}</td>
  </tr>
  <tr>
    <td style="padding:5px 0;">Payment</td>
    <td align="right" style="padding:5px 0;">{{ $data['is_cod'] ? 'Cash on Delivery' : 'Paid online (Razorpay)' }}</td>
  </tr>
  @if ($data['is_cod'])
    @if ($data['cod_fee'] > 0)
      <tr>
        <td style="padding:5px 0;">COD confirmation fee ({{ $data['cod_fee_paid'] ? 'paid' : 'pending' }})</td>
        <td align="right" style="padding:5px 0;">{{ \App\Support\StorePresenter::rupees($data['cod_fee']) }}</td>
      </tr>
    @endif
    <tr>
      <td style="padding:5px 0;font-weight:700;color:#111827;">Pay on delivery</td>
      <td align="right" style="padding:5px 0;font-weight:700;color:#111827;">{{ \App\Support\StorePresenter::rupees($data['cod_balance']) }}</td>
    </tr>
  @endif
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px;background:#f9fafb;border-radius:8px;">
  <tr>
    <td style="padding:14px 16px;font-size:13px;line-height:1.7;color:#4b5563;">
      <strong style="color:#111827;">Delivery address</strong><br>
      {{ $data['name'] }} · {{ $data['phone'] }}<br>
      {{ $data['address'] }}<br>
      @if ($data['post_name'])Post: {{ $data['post_name'] }}<br>@endif
      {{ $data['city'] }}, {{ $data['state'] }} - {{ $data['pincode'] }}
    </td>
  </tr>
</table>
