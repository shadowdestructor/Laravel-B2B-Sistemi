<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Quote extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'buyer_company_id',
        'quote_number',
        'status',
        'subtotal',
        'tax_amount',
        'total_amount',
        'valid_until',
        'notes',
        'terms_conditions',
        'sent_at',
        'responded_at'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'valid_until' => 'date',
        'sent_at' => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['quote_number', 'status', 'total_amount'])
            ->logOnlyDirty();
    }

    // Global Scope for Tenant Isolation
    protected static function booted()
    {
        static::addGlobalScope('company', function (Builder $builder) {
            if (auth()->check() && auth()->user()->company_id) {
                $builder->where(function ($query) {
                    $query->where('company_id', auth()->user()->company_id)
                        ->orWhere('buyer_company_id', auth()->user()->company_id);
                });
            }
        });

        static::creating(function ($quote) {
            if (!$quote->quote_number) {
                $quote->quote_number = static::generateQuoteNumber();
            }
        });
    }

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function buyerCompany()
    {
        return $this->belongsTo(Company::class, 'buyer_company_id');
    }

    public function items()
    {
        return $this->hasMany(QuoteItem::class);
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeExpired($query)
    {
        return $query->where('valid_until', '<', now())
            ->where('status', '!=', 'accepted')
            ->where('status', '!=', 'rejected');
    }

    public function scopeActive($query)
    {
        return $query->where('valid_until', '>=', now())
            ->whereIn('status', ['sent']);
    }

    // Methods
    public static function generateQuoteNumber()
    {
        $prefix = 'QUO';
        $date = now()->format('Ymd');
        $sequence = static::whereDate('created_at', today())->count() + 1;

        return $prefix . $date . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function calculateTotals()
    {
        $this->subtotal = $this->items->sum('total_price');
        $this->tax_amount = $this->subtotal * 0.18; // 18% KDV
        $this->total_amount = $this->subtotal + $this->tax_amount;
        $this->save();
    }

    public function isExpired()
    {
        return $this->valid_until < now() && !in_array($this->status, ['accepted', 'rejected']);
    }

    public function canBeAccepted()
    {
        return $this->status === 'sent' && !$this->isExpired();
    }

    public function canBeRejected()
    {
        return $this->status === 'sent' && !$this->isExpired();
    }

    public function accept()
    {
        if ($this->canBeAccepted()) {
            $this->update([
                'status' => 'accepted',
                'responded_at' => now()
            ]);
            return true;
        }
        return false;
    }

    public function reject()
    {
        if ($this->canBeRejected()) {
            $this->update([
                'status' => 'rejected',
                'responded_at' => now()
            ]);
            return true;
        }
        return false;
    }

    public function send()
    {
        if ($this->status === 'draft') {
            $this->update([
                'status' => 'sent',
                'sent_at' => now()
            ]);
            return true;
        }
        return false;
    }

    public function convertToOrder()
    {
        if ($this->status !== 'accepted') {
            return null;
        }

        $orderData = [
            'company_id' => $this->company_id,
            'buyer_company_id' => $this->buyer_company_id,
            'status' => 'pending',
            'notes' => "Converted from Quote #{$this->quote_number}"
        ];

        $order = Order::create($orderData);

        foreach ($this->items as $quoteItem) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $quoteItem->product_id,
                'quantity' => $quoteItem->quantity,
                'unit_price' => $quoteItem->unit_price,
            ]);
        }

        $order->calculateTotals();

        return $order;
    }
}