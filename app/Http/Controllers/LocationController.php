<?php

namespace App\Http\Controllers;


use App\Http\Requests\Locations\LocationRequest;
use App\Models\Location;
use App\Services\LocationService;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class LocationController extends Controller
{
    protected LocationService $locationService;

    public function __construct(LocationService $locationService)
    {
        $this->locationService = $locationService;
    }


    public function userLocations()
    {
        return response()->json(Auth::user()->locations);
    }

    public function show(Location $location)
    {
        if ($location->user_id !== Auth::id()) return response()->json([
            'error' => 'Not Authorized',
        ], 403);
        return response()->json($location);
    }

    // Create a new location for a user
    public function store(LocationRequest $request)
    {
        try {
            $location = $this->locationService->createLocation($request->validated());

            return response()->json($location, 201);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to create the location. Please try again.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    // Update a user's location
    public function update(LocationRequest $request, Location $location)
    {
        try {
            $updatedLocation = $this->locationService->updateLocation($request->validated(), $location);

            return response()->json($updatedLocation);
        } catch (AuthorizationException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 403);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to update the location. Please try again.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    // Delete a user's location
    public function destroy(Location $location)
    {
        try {
            $this->locationService->deleteLocation($location);

            return response()->json([
                'message' => 'Location deleted successfully.',
            ]);
        } catch (AuthorizationException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 403);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to delete the location. Please try again.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }
}
