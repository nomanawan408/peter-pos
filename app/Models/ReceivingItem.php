<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReceivingItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'receiving_id',
        'product_id',
        'quantity',
    ];

    public function receiving()
    {
        return $this->belongsTo(Receiving::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}




