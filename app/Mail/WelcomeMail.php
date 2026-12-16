<?php

namespace App\Mail;

use App\Models\User;
use App\Support\MailSender;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class WelcomeMail extends Mailable
{
    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Welcome to ' . MailSender::brand()['name'] . '!');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.welcome',
            with: ['brand' => MailSender::brand(), 'user' => $this->user]
        );
    }
}
