<?php

namespace App\Mail;

use App\Models\User;
use App\Support\MailSender;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetMail extends Mailable
{
    public function __construct(public User $user, public string $token)
    {
    }

    public function resetUrl(): string
    {
        return url('/reset-password/' . $this->token) . '?email=' . urlencode($this->user->email);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reset your password — ' . MailSender::brand()['name']);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-reset',
            with: [
                'brand' => MailSender::brand(),
                'user' => $this->user,
                'resetUrl' => $this->resetUrl(),
                'minutes' => (int) config('auth.passwords.users.expire', 60),
            ]
        );
    }
}
