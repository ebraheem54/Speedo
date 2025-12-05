<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{

    protected $guarded = [];

    // Relationship to the store_products table
    public function storeProduct()
    {
        return $this->belongsTo(StoreProduct::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
