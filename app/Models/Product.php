<?php

namespace App\Models;

use App\Traits\HasPhotosUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, HasPhotosUrl;

    protected $casts = [
        'photos' => 'array',
    ];
    // Hide 'photos' from API responses
    protected $hidden = ['photos'];

    // Make 'photos_url' visible in API responses
    protected $appends = ['photos_url'];


    protected $fillable = ['name', 'barcode', 'photos', 'description', 'rating'];

    public function storeProducts()
    {
        return $this->hasMany(StoreProduct::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

}
