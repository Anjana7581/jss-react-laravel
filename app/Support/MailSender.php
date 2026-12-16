<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One safe place to send customer emails.
 * A broken mail server must NEVER break signup, checkout or an admin action,
 * so every error is only logged.
 */
class MailSender
{
    public static function send(?string $to, Mailable $mail): bool
    {
        $to = trim((string) $to);

        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            Mail::to($to)->send($mail);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Store details shown in every email (name, logo, contact, links). */
    public static function brand(): array
    {
        $s = Setting::first();
        $name = $s?->site_name ?: config('store.name');
        $wa = preg_replace('/\D/', '', (string) ($s?->whatsapp ?: config('store.whatsapp')));

        return [
            'name' => $name,
            'tagline' => $s?->tagline ?: config('store.tagline'),
            'logo' => $s?->logo ? asset('storage/' . $s->logo) : null,
            'email' => $s?->email ?: config('mail.from.address'),
            'phone' => $s?->phone ?: config('store.phone'),
            'whatsapp_link' => $wa !== '' ? 'https://wa.me/' . $wa : null,
            'address' => $s?->address ?: config('store.address'),
            'site_url' => url('/'),
            'shop_url' => url('/shop'),
            'account_url' => url('/account'),
            'copyright' => $s?->footer_copyright ?: '© ' . date('Y') . ' ' . $name . '. All Rights Reserved.',
        ];
    }
}
