<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'city',
        'postal_code',
        'date_of_birth',
        'loyalty_points',
        'account_balance',
        'notes',
        'is_active',
        'total_purchases',
        'total_spent',
    ];

    protected $casts = [
        'loyalty_points' => 'integer',
        'account_balance' => 'decimal:2',
        'total_spent' => 'decimal:2',
        'date_of_birth' => 'date',
        'is_active' => 'boolean',
    ];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function addLoyaltyPoints($points)
    {
        $this->increment('loyalty_points', $points);
        return $this;
    }

    public function redeemLoyaltyPoints($points)
    {
        if ($this->loyalty_points >= $points) {
            $this->decrement('loyalty_points', $points);
            return true;
        }
        return false;
    }

    public function getLoyaltyPointsValue()
    {
        // 100 points = $1 discount
        return $this->loyalty_points / 100;
    }

    public function addToAccountBalance($amount)
    {
        $this->increment('account_balance', $amount);
        return $this;
    }

    public function deductFromAccountBalance($amount)
    {
        if ($this->account_balance >= $amount) {
            $this->decrement('account_balance', $amount);
            return true;
        }
        return false;
    }

    public function updatePurchaseStats($amount)
    {
        $this->increment('total_purchases');
        $this->increment('total_spent', $amount);
        return $this;
    }

    public function getFormattedLoyaltyPoints()
    {
        return number_format($this->loyalty_points);
    }

    public function getFormattedAccountBalance()
    {
        return number_format($this->account_balance, 2);
    }

    public function getFormattedTotalSpent()
    {
        return number_format($this->total_spent, 2);
    }

    public function getLastPurchaseDate()
    {
        return $this->sales()->latest()->first()?->created_at;
    }

    public function getAverageOrderValue()
    {
        return $this->total_purchases > 0 ? $this->total_spent / $this->total_purchases : 0;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeWithLoyaltyPoints($query)
    {
        return $query->where('loyalty_points', '>', 0);
    }

    public function scopeHighValueCustomers($query, $threshold = 1000)
    {
        return $query->where('total_spent', '>=', $threshold);
    }
}
