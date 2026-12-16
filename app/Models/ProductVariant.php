<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'price',
        'sale_price',
        'attributes',
        'stock',
        'image',
        'sort_order',
        'description',
        'specifications',
    ];

    protected $casts = [
        'attributes' => 'array',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'specifications' => 'array',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image
            ? asset('storage/' . $this->image)
            : null;
    }

    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->price ?? $this->product?->price ?? 0);
    }

    public function getOnSaleAttribute(): bool
    {
        $regular = $this->effective_price;

        $sale = $this->sale_price !== null
            ? (float) $this->sale_price
            : (float) ($this->product?->sale_price ?? 0);

        return $sale > 0 && $sale < $regular;
    }

    public function getFinalPriceAttribute(): float
    {
        if ($this->sale_price !== null) {
            return (float) $this->sale_price;
        }

        if ($this->price === null && $this->product?->on_sale) {
            return (float) $this->product->final_price;
        }

        return $this->effective_price;
    }

    public function getDiscountPercentAttribute(): int
    {
        $regular = $this->effective_price;
        $final = $this->final_price;

        if ($regular <= 0 || $final >= $regular) {
            return 0;
        }

        return (int) round((1 - ($final / $regular)) * 100);
    }
}