<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Database\Seeder;


class DatabaseSeeder extends Seeder
{
    public function run()
    {
        User::factory(1)->create([
            'email' => 'admin@admin.com',
            'password' => 'admin',
            'role' => 'admin',
        ]);
        User::factory(1)->create([
            'email' => 'user@user.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        User::factory(10)->create();
        // Create Locations for Users
        $user = User::inRandomOrder()->first();
        $locations = Location::factory(2)->create(['user_id' => $user = User::inRandomOrder()->first()?->id]);

        // Create Stores for each Location
        $locations->each(function ($location) {
            $stores = Store::factory(2)->create(['location_id' => $location->id]);

            // Create Categories and Products for each Store
            $stores->each(function ($store) {
                $categories = Category::factory(2)->create();
                $products = Product::factory(5)->create();

                // Assign Products to Stores
                $products->each(function ($product) use ($store) {
                    StoreProduct::factory()->create([
                        'product_id' => $product->id,
                        'store_id' => $store->id,
                    ]);
                });
            });
        });

    }
}
