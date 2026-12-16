<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\MailSender;
use App\Support\StorePresenter;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderConfirmedMail extends Mailable
{
    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order ' . $this->order->order_number . ' confirmed — ' . MailSender::brand()['name']
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing(['items.product', 'items.variant']);

        return new Content(
            view: 'emails.order-confirmed',
            with: [
                'brand' => MailSender::brand(),
                'order' => $this->order,
                'data' => StorePresenter::order($this->order),
            ]
        );
    }
}
