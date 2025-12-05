<?php

namespace App\Services;

use App\Models\Location;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class LocationService
{
    // Create a new location for a user
    public function createLocation(array $data): Location
    {
        $user = Auth::user();
        $existingLocation = $user->locations()
            ->where('longitude', $data['longitude'])
            ->where('latitude', $data['latitude'])
            ->first();
        if ($existingLocation && $existingLocation->id === $user->id) {
            throw new Exception('This location already exists for the user.');
        }
        return $user->locations()->create($data);
    }

    // Update a user's location
    public function updateLocation(array $data, Location $location): Location
    {
        // Ensure the authenticated user owns the location
        if ($location->user_id !== Auth::id()) {
            throw new AuthorizationException('You are not authorized to update this location.');
        }

        $location->update($data);

        return $location;
    }

    // Delete a user's location
    public function deleteLocation(Location $location): void
    {
        // Ensure the authenticated user owns the location
        if ($location->user_id !== Auth::id()) {
            throw new AuthorizationException('You are not authorized to delete this location.');
        }

        $location->delete();
    }

}
