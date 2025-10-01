<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'brand',
        'sku',
        'barcode',
        'distributor_id',
        'cost_price',
        'sale_price',
        'stock_quantity',
        'low_stock_threshold',
        'description',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // Expose computed low stock flag to JSON for frontend usage
    protected $appends = ['is_low_stock'];

    public function distributor()
    {
        return $this->belongsTo(Distributor::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function inventoryAdjustments()
    {
        return $this->hasMany(InventoryAdjustment::class);
    }

    public function isLowStock()
    {
        return $this->stock_quantity <= $this->low_stock_threshold;
    }

    // Accessor for appended attribute
    public function getIsLowStockAttribute(): bool
    {
        return $this->isLowStock();
    }
}
