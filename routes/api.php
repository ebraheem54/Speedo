<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StoreProductController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Middleware\EnsureUserHasAdminRole;
use App\Http\Middleware\EnsureUserHasDriverRole;
use App\Http\Middleware\EnsureUserHasVendorRole;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Auth
Route::post('/register/verify-otp', [OtpController::class, 'verifyOtp']);
// product
Route::get('/products/{id}', [ProductController::class, 'show']);

// Store Routes
Route::get('/stores', [StoreController::class, 'index']);
Route::get('/stores/{store}', [StoreController::class, 'show']);
Route::get('/stores/{store}/products', [StoreController::class, 'getStoreWithProducts']);
Route::get('/products/store-products', [StoreProductController::class, 'index']);
Route::get('/stores-new', [StoreController::class, 'getNewStores']);

// Rating routes
Route::get('/popular-products', [RatingController::class, 'getPopularProducts']);
Route::get('/popular-stores', [RatingController::class, 'getPopularStores']);
Route::get('/store-products/{storeProduct}/reviews', [RatingController::class, 'getReviews']);
// Search Route
Route::get('/search', [ProductController::class, 'search']);

// Category
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);
Route::get('/products/{category}', [ProductController::class, 'getProductsByCategory']);
// Protected Routes (Require Authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);

    // User Routes
    Route::get('/user', [UserController::class, 'show']);
    Route::post('/user', [UserController::class, 'update']);
    Route::delete('/user', [UserController::class, 'destroy']);



    // Location Routes
    Route::get('/locations', [LocationController::class, 'userLocations']);
    Route::get('/locations/{location}', [LocationController::class, 'show']);
    Route::post('/locations', [LocationController::class, 'store']);
    Route::put('/locations/{location}', [LocationController::class, 'update']);
    Route::delete('/locations/{location}', [LocationController::class, 'destroy']);

    // Order Routes
    Route::get('/orders', [OrderController::class, 'getOrders']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders/checkout', [OrderController::class, 'checkout']);
    Route::put('/orders/{order}/cancel', [OrderController::class, 'cancelOrder']);

    // Favorite Routes
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{productId}', [FavoriteController::class, 'destroy']);

    // Rating Routes
    Route::post('/rating/{id}', [RatingController::class, 'rateProduct']);

    Route::get('/recommended-products', [RatingController::class, 'getRecommendedProducts']);
    Route::get('/recommended-stores', [RatingController::class, 'getRecommendedStores']);


});

// Admin Routes (Require Admin Middleware)
Route::middleware(['auth:sanctum', EnsureUserHasAdminRole::class])->prefix('admin')->group(function () {
    Route::get('/users', [AdminController::class, 'getAllUsers']);
    Route::get('/drivers', [AdminController::class, 'getAllDrivers']);
    Route::get('/vendors', [AdminController::class, 'getAllVendors']);
    Route::get('/user/{user}', [AdminController::class, 'getUser']);


    Route::get('/stores', [AdminController::class, 'listStores']);
    Route::get('/products', [ProductController::class, 'index']);

    // manage stores
    Route::post('/stores', [StoreController::class, 'createStore']);

    Route::delete('/stores/{id}', [StoreController::class, 'destroy']);
    Route::post('/stores/add-product/{store}', [StoreController::class, 'addProduct']);
    // manage products

    Route::post('/products', [ProductController::class, 'store']);
    Route::post('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    Route::get('/products-raw/{product}', [ProductController::class, 'showRawProduct']);
    Route::put('/products/{id}', [ProductController::class, 'update']);

    Route::post('/vendors', [AdminController::class, 'registerVendor']);
    Route::post('/drivers', [AdminController::class, 'registerDriver']);

    // categories
    Route::post('/categories', [CategoryController::class, 'store']);

});
Route::middleware(['auth:sanctum', EnsureUserHasVendorRole::class])->prefix('vendor')->group(function () {
// Vendor Routes
    Route::get('/my-stores', [VendorController::class, 'myStores']);
    Route::get('stores/{store}', [VendorController::class, 'show']);

    Route::post('/stores/{store}', [StoreController::class, 'update']);

    Route::post('/{store}/add-product', [VendorController::class, 'addProductToStore']);
    Route::post('/{store}/products/bulk', [StoreProductController::class, 'bulkAddProductsToStore']);

    Route::delete('/{store}/remove-product', [VendorController::class, 'removeProductFromStore']);
    Route::put('/{store}/update-product', [VendorController::class, 'updateProductDetails']);
    Route::get('/{store}/products', [VendorController::class, 'getStoreProducts']);
    Route::post('/{store}/original-product', [VendorController::class, 'registerNewProduct']);

    Route::get('/{store}/orders', [VendorController::class, 'storeOrders']);
});

Route::middleware(['auth:sanctum', EnsureUserHasDriverRole::class])->prefix('driver')->group(function () {
    Route::put('/{order}/change-status', [DriverController::class, 'changeOrderStatus']);
    Route::get('/orders/active', [DriverController::class, 'getDriverActiveOrders']);
    Route::get('/orders/delivered', [DriverController::class, 'getDriverDeliveredOrders']);
    Route::get('/order/{id}', [DriverController::class, 'getDriverOrder']);

});
