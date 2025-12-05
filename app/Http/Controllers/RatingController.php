<?php

namespace App\Http\Controllers;

use App\Models\OrderStoreProduct;
use App\Models\Rating;
use App\Models\Store;
use App\Models\StoreProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Rating $rating)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Rating $rating)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Rating $rating)
    {
        //
    }

    public function rateProduct(Request $request, $storeProductId)
    {
        $request->validate([
            'rating' => 'required|integer|between:1,5',
            'review' => 'nullable|string|max:500',
        ]);

        $user = auth()->user();

        // Check if the user has purchased the product and the order is delivered
        $purchase = OrderStoreProduct::where('store_product_id', $storeProductId)
            ->whereHas('order', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('status', 'delivered'); // Ensure the order is delivered
            })
            ->exists();

        if (!$purchase) {
            return response()->json(['error' => 'You can only rate products from delivered orders.'], 403);
        }


        // Check if the user has already rated the product
        $existingRating = Rating::where('user_id', $user->id)
            ->where('store_product_id', $storeProductId)
            ->exists();

        if ($existingRating) {
            return response()->json(['error' => 'You have already rated this product.'], 403);
        }


        // Create the rating
        $rating = Rating::create([
            'user_id' => $user->id,
            'store_product_id' => $storeProductId,
            'rating' => $request->rating,
            'review' => $request->review,
        ]);

        return response()->json(['message' => 'Product rated successfully.', 'rating' => $rating], 201);
    }

    public function getPopularProducts()
    {
        $popularProducts = StoreProduct::withCount('ratings as total_ratings')
            ->withAvg('ratings', 'rating')
            ->orderByDesc('total_ratings')
            ->orderByDesc('ratings_avg_rating')
            ->paginate(10); // 10 products per page

        return response()->json($popularProducts);
    }

    public function getRecommendedProducts()
    {
        $user = auth()->user();

        // Get products from orders the user has made
        $recommendedProducts = StoreProduct::whereHas('orders.order', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
            ->withAvg('ratings', 'rating')
            ->orderByDesc('ratings_avg_rating')
            ->limit(10) // Top 10 recommended products
            ->get();

        return response()->json($recommendedProducts);
    }

    public function getRecommendedStores()
    {
        $user = auth()->user();

        $recommendedStores = Store::select('stores.*', DB::raw('COALESCE(AVG(ratings.rating), 0) as average_rating'))
            ->leftJoin('store_products', 'stores.id', '=', 'store_products.store_id')
            ->leftJoin('ratings', 'store_products.id', '=', 'ratings.store_product_id')
            ->whereExists(function ($query) use ($user) {
                $query->select(DB::raw(1))
                    ->from('orders')
                    ->join('order_store_products', 'orders.id', '=', 'order_store_products.order_id')
                    ->whereColumn('order_store_products.store_product_id', 'store_products.id')
                    ->where('orders.user_id', $user->id)
                    ->where('orders.status', 'delivered');
            })
            ->groupBy('stores.id')
            ->orderByDesc('average_rating')
            ->limit(10)
            ->get();

        return response()->json($recommendedStores);
    }

    public function getPopularStores()
    {
        $query = Store::select([
            'stores.*',
            DB::raw('COALESCE(AVG(ratings.rating), 0) AS average_rating'),
            DB::raw('COALESCE(COUNT(CASE WHEN orders.status = "delivered" THEN 1 END), 0) AS total_purchases')
        ])
            ->leftJoin('store_products', 'stores.id', '=', 'store_products.store_id')
            ->leftJoin('ratings', 'store_products.id', '=', 'ratings.store_product_id')
            ->leftJoin('order_store_products', 'store_products.id', '=', 'order_store_products.store_product_id')
            ->leftJoin('orders', 'order_store_products.order_id', '=', 'orders.id')
            ->groupBy('stores.id')
            ->orderByDesc('total_purchases')
            ->orderByDesc('average_rating')
            ->limit(10)
            ->get();

        return response()->json($query);
    }

    public function getReviews(StoreProduct $storeProduct)
    {
        // Fetch all reviews and ratings for the store product
        $reviews = $storeProduct->ratings()
            ->select('id', 'user_id', 'rating', 'review', 'created_at')
            ->with('user:id,first_name,last_name,profile_photo') // Include user details (optional)
            ->get();

        return response()->json([
            'store_product_id' => $storeProduct->id,
            'reviews' => $reviews,
        ]);
    }
}
