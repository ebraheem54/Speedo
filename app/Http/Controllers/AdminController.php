<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;


class AdminController extends Controller
{

    // get all Users
    public function getAllUsers()
    {
        return response()->json(User::where('role', 'user')->get());
    }

    // get all drivers
    public function getAllDrivers()
    {
        return response()->json(User::where('role', 'driver')->get());
    }

    // get all vendors
    public function getAllVendors()
    {
        return response()->json(User::where('role', 'vendor')->get());
    }

    public function getUser(User $user)
    {
        if ($user->role === 'user') {
            $user->load('orders');
            return response()->json($user);
        }
        return response()->json($user);
    }


    // delete user by id
    public function deleteUser()
    {

    }

    // Register vendor
    public function registerVendor(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'password' => 'required|string|min:8',
            'store_name' => 'required|string', // Add store name to the request
            'location_id' => 'required|exists:locations,id', // Validate location_id
            'category_id' => 'required|exists:categories,id', // Validate category_id
        ]);

        // Generate a unique email address
        $baseEmail = Str::slug($request->first_name); // Convert name to a URL-friendly format

        $email = $this->generateUniqueEmail($baseEmail);

        // Create the user
        $user = new User();
        $user->first_name = $request->first_name;
        $user->last_name = $request->last_name;
        $user->email = $email;
        $user->password = bcrypt($request->password);
        $user->role = 'vendor'; // Assign the "vendor" role
        $user->save();

        // Create a default store for the vendor
        $store = new Store();
        $store->name = $request->store_name;
        $store->vendor_id = $user->id; // Associate the store with the vendor
        $store->location_id = $request->location_id; // Set location_id
        $store->category_id = $request->category_id; // Set category_id
        $store->save();

        return response()->json([
            'message' => 'Vendor registered successfully.',
            'email' => $email, // Return the generated email
            'store' => $store, // Return the created store
        ]);
    }

    // Register driver

    /**
     * Generate a unique email address.
     *
     * @param string $baseEmail
     * @return string
     */
    private function generateUniqueEmail($baseEmail)
    {
        $email = $baseEmail . '@speedo.com';
        $count = 1;

        // Check if the email already exists
        while (User::where('email', $email)->exists()) {
            $email = $baseEmail . $count . '@speedo.com'; // Append a number if the email exists
            $count++;
        }

        return $email;
    }

    public function registerDriver(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'password' => 'required|string|min:8',
        ]);

        // Generate a unique email address
        $baseEmail = Str::slug($request->first_name); // Convert name to a URL-friendly format
        $email = $this->generateUniqueEmail($baseEmail);

        // Create the user
        $user = new User();
        $user->first_name = $request->first_name;
        $user->last_name = $request->last_name;
        $user->email = $email;
        $user->password = bcrypt($request->password);


        $user->role = 'driver'; // Assign the "driver" role
        $user->is_available = True;
        $user->save();
        return response()->json([
            'message' => 'Driver registered successfully.',
            'email' => $email, // Return the generated email
        ]);
    }


}
