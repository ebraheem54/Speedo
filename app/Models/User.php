<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{

    use HasFactory, Notifiable, HasApiTokens;


    protected $guarded = [];


    protected $hidden = [
        'password',
        'remember_token',

    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function locations()
    {
        return $this->hasMany(Location::class);
    }

    public function stores()
    {
        return $this->hasMany(Store::class, 'vendor_id');
    }

    // Vendor can have many stores

    public function assignedOrders()
    {
        return $this->hasMany(Order::class, 'driver_id');
    }

    // Driver can have many orders assigned to them

    public function getPhotosUrlAttribute()
    {
        if (empty($this->profile_photo)) {
            return [];
        }

        // Map each relative path to its full URL
        return collect($this->profile_photo)->map(function ($photo) {
            return Storage::disk('public')->url($photo);
        })->toArray();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
