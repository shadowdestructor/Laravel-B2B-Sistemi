<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuoteItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'quote_id',
        'product_id',
        'quantity',
        'unit_price',
        'total_price',
        'notes'
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($quoteItem) {
            $quoteItem->total_price = $quoteItem->quantity * $quoteItem->unit_price;
        });

        static::updating(function ($quoteItem) {
            $quoteItem->total_price = $quoteItem->quantity * $quoteItem->unit_price;
        });
    }

    // Relationships
    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Accessors
    public function getTotalAttribute()
    {
        return $this->quantity * $this->unit_price;
    }
}