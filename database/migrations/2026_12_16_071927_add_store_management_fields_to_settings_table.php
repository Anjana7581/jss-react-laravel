<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('short_name', 50)->nullable();
            $table->string('order_prefix', 20)->nullable();
            $table->decimal('free_shipping_min', 10, 2)->default(0);
            $table->decimal('shipping_fee', 10, 2)->default(0);
            $table->decimal('online_discount_percent', 5, 2)->default(5);
            $table->decimal('cod_confirmation_fee', 10, 2)->default(50);
            $table->json('featured_categories')->nullable();
            $table->string('meta_pixel_id', 100)->nullable();
        });

        $setting = DB::table('settings')->orderBy('id')->first();

        if ($setting) {
            DB::table('settings')->where('id', $setting->id)->update([
                'short_name' => $setting->short_name ?: config('store.short', 'JSS'),
                'order_prefix' => $setting->order_prefix ?: config('store.order_prefix', 'JSS'),
                'free_shipping_min' => config('store.free_shipping_min', 0),
                'shipping_fee' => config('store.shipping_fee', 0),
                'online_discount_percent' => config('store.online_discount_percent', 5),
                'cod_confirmation_fee' => config('store.cod_confirmation_fee', 50),
                'featured_categories' => json_encode(
                    config('store.featured_categories', ['unisex-glasses', 'audio', 'wearables'])
                ),
                'meta_pixel_id' => config('store.meta_pixel_id'),
                'site_name' => $setting->site_name ?: config('store.name', 'JSS Electronics'),
                'tagline' => $setting->tagline ?: config('store.tagline'),
                'phone' => $setting->phone ?: config('store.phone'),
                'whatsapp' => $setting->whatsapp ?: config('store.whatsapp'),
                'email' => $setting->email ?: config('store.email'),
                'address' => $setting->address ?: config('store.address'),
                'shop_hours' => $setting->shop_hours ?: config('store.hours'),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'short_name',
                'order_prefix',
                'free_shipping_min',
                'shipping_fee',
                'online_discount_percent',
                'cod_confirmation_fee',
                'featured_categories',
                'meta_pixel_id',
            ]);
        });
    }
};