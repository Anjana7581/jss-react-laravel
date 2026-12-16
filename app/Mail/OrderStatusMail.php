<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\MailSender;
use App\Support\StorePresenter;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent when the admin moves an order to confirmed / shipped / delivered / cancelled.
 */
class OrderStatusMail extends Mailable
{
    public function __construct(public Order $order, public string $status)
    {
    }

    public static function notifiable(): array
    {
        return ['confirmed', 'shipped', 'delivered', 'cancelled'];
    }

    private function copy(): array
    {
        return match ($this->status) {
            'confirmed' => ['Your order is confirmed', 'We have confirmed your order and are getting it ready.', '✅'],
            'shipped' => ['Your order is on the way', 'Good news! Your order has been shipped and is on its way to you.', '🚚'],
            'delivered' => ['Your order was delivered', 'Your order has been delivered. We hope you love it!', '🎉'],
            'cancelled' => ['Your order was cancelled', 'Your order has been cancelled. If you did not ask for this, please contact us.', '❌'],
            default => ['Order update', 'There is an update on your order.', '📦'],
        };
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->copy()[0] . ' — ' . $this->order->order_number
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing(['items.product', 'items.variant']);
        [$headline, $message, $icon] = $this->copy();

        return new Content(
            view: 'emails.order-status',
            with: [
                'brand' => MailSender::brand(),
                'order' => $this->order,
                'data' => StorePresenter::order($this->order),
                'status' => $this->status,
                'headline' => $headline,
                'message' => $message,
                'icon' => $icon,
            ]
        );
    }
}
