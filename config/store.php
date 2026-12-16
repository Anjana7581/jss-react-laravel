<?php

return [
    'name' => 'JSS Electronics',
    'short' => 'JSS',
    'tagline' => 'Premium Electronics & Smart Gadgets',
    // 'trust_line' => 'Trusted seller in Kerala',
    // 'slogan' => 'Smart Choice. Better Life.',
    'order_prefix' => 'JSS',

    // CHANGE these:
    'phone' => '+91 97787 11197',
    'whatsapp' => '919778711197',      // country code + number, no + and no spaces
    'email' => 'hello@example.com',
    'address' => "Kerala, India",
    'hours' => 'Mon - Sat · 10:00 AM - 8:00 PM',

    // 'instagram' => 'https://www.instagram.com/_jsselectronics_',
    // 'instagram_handle' => '_jsselectronics_',
    // 'instagram_followers' => '16K+',

    // shipping rules
    // The shop adds all delivery cost into the product price, so NO shipping charge is added at checkout.
    // (Set shipping_fee above 0 later to bring a flat fee back; free_shipping_min is then the free limit.)
    'free_shipping_min' => 0,
    'shipping_fee' => 0,

    // % discount given when the customer pays online (Razorpay). Cash on Delivery gets no discount.
    'online_discount_percent' => 5,

    // Non-refundable amount paid through Razorpay to confirm a COD order.
    'cod_confirmation_fee' => 50,

    // categories featured first on the home page (by slug)
    'featured_categories' => ['unisex-glasses', 'audio', 'wearables'],

    // Meta (Facebook) Pixel ID for ads/SEO tracking. Empty = pixel not loaded.
    // Set via env META_PIXEL_ID so it is easy to change without editing code.
    'meta_pixel_id' => env('META_PIXEL_ID', '1620833872699415'),
];