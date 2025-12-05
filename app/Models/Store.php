<?php

namespace App\Models;

use App\Traits\HasPhotosUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasFactory, HasPhotosUrl;

    protected $guarded = [];

    protected $casts = [
        'photos' => 'array',
    ];
    // Hide 'photos' from API responses
    protected $hidden = ['photos'];

    // Make 'photos_url' visible in API responses
    protected $appends = ['photos_url'];

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }


    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function storeProducts()
    {

        return $this->hasMany(StoreProduct::class);
    }

}
