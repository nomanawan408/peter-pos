<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Receiving extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'notes',
    ];

    public function items()
    {
        return $this->hasMany(ReceivingItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}




