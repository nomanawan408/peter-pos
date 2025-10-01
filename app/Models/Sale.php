<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'subtotal',
        'tax_amount',
        'discount_type',
        'discount_value',
        'loyalty_discount',
        'total_amount',
        'discounted_total',
        'loyalty_points_redeemed',
        'payment_method',
        'transaction_id',
        'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discounted_total' => 'decimal:2',
        'loyalty_points_redeemed' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function calculateTax()
    {
        return $this->subtotal * 0.13; // 13% tax
    }

    public function calculateDiscount()
    {
        if (!$this->discount_type || !$this->discount_value) {
            return 0;
        }

        if ($this->discount_type === 'percentage') {
            return ($this->total_amount * $this->discount_value) / 100;
        }

        return min($this->discount_value, $this->total_amount);
    }

    public function calculateDiscountedTotal()
    {
        $discountAmount = $this->calculateDiscount();
        return $this->total_amount - $discountAmount;
    }

    protected static function booted()
    {
        static::saving(function ($sale) {
            if ($sale->discount_type && $sale->discount_value) {
                $sale->discounted_total = $sale->calculateDiscountedTotal();
            } else {
                $sale->discounted_total = $sale->total_amount;
            }
        });
    }
}
