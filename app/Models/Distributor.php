<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Distributor extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'contact_info',
        'email',
        'phone',
        'address',
        'product_type',
        'is_active',
    ];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
