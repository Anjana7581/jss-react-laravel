<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    // NOTE: 'post_name' was missing here before, so the post office name typed at
    // checkout was silently dropped and never reached the admin / label / invoice.
    protected $fillable = [
        'order_number', 'user_id', 'name', 'phone', 'email', 'address', 'post_name', 'city', 'state',
        'pincode', 'notes', 'subtotal', 'shipping', 'discount', 'total', 'payment_method', 'payment_status', 'cod_confirmation_fee', 'cod_confirmation_paid_at', 'razorpay_order_id', 'razorpay_payment_id', 'status',
    ];

    protected $casts = [
        'cod_confirmation_fee' => 'decimal:2',
        'cod_confirmation_paid_at' => 'datetime',
    ];

    public function getCodBalanceAttribute(): float
    {
        $feeWasPaid = $this->payment_method === 'cod'
            && in_array($this->payment_status, ['partially_paid', 'paid'], true);

        return max(0, (float) $this->total - ($feeWasPaid ? (float) $this->cod_confirmation_fee : 0));
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // phone in WhatsApp format (adds India code 91 to 10 digit numbers)
    public function getWhatsappPhoneAttribute(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->phone);

        return strlen($digits) === 10 ? '91' . $digits : $digits;
    }

    // Full delivery address in one line, post office included
    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address,
            $this->post_name ? 'Post: ' . $this->post_name : null,
            $this->city,
            $this->state,
        ])->filter()->implode(', ') . ($this->pincode ? ' - ' . $this->pincode : '');
    }
}