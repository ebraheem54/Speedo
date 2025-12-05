<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;

trait HasPhotosUrl
{
    // Define the accessor for the "photos_url" attribute
    public function getPhotosUrlAttribute()
    {
        if (empty($this->photos)) {
            return [];
        }

        // Map each relative path to its full URL
        return collect($this->photos)->map(function ($photo) {
            return Storage::disk('public')->url($photo);
        })->toArray();
    }

}
