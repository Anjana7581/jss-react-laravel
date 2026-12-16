<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'site_name',
        'short_name',
        'tagline',
        'order_prefix',

        'logo',
        'phone',
        'email',
        'address',
        'location',
        'shop_hours',
        'map_embed',

        'facebook',
        'instagram',
        'youtube',
        'x_link',
        'whatsapp',

        'footer_about',
        'footer_copyright',
        'marquee_text',

        'about_page',
        'privacy_page',
        'terms_page',
        'shipping_page',
        'returns_page',
        'contact_page',

        'free_shipping_min',
        'shipping_fee',
        'online_discount_percent',
        'cod_confirmation_fee',
        'featured_categories',
        'meta_pixel_id',
    ];

    protected $casts = [
        'free_shipping_min' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'online_discount_percent' => 'decimal:2',
        'cod_confirmation_fee' => 'decimal:2',
        'featured_categories' => 'array',
    ];

    /**
     * Always return the same settings row.
     */
    public static function current(): static
    {
        return static::first() ?? static::create([
            'site_name' => config('store.name', 'JSS Electronics'),
            'short_name' => config('store.short', 'JSS'),
            'tagline' => config('store.tagline'),
            'order_prefix' => config('store.order_prefix', 'JSS'),

            'phone' => config('store.phone'),
            'whatsapp' => config('store.whatsapp'),
            'email' => config('store.email'),
            'address' => config('store.address'),
            'shop_hours' => config('store.hours'),

            'free_shipping_min' => config('store.free_shipping_min', 0),
            'shipping_fee' => config('store.shipping_fee', 0),
            'online_discount_percent' => config('store.online_discount_percent', 5),
            'cod_confirmation_fee' => config('store.cod_confirmation_fee', 50),

            'featured_categories' => config(
                'store.featured_categories',
                ['unisex-glasses', 'audio', 'wearables']
            ),

            'meta_pixel_id' => config('store.meta_pixel_id'),
        ]);
    }
}