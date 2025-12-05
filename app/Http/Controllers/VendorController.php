<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stores\UpdateStoreRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Services\ProductService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VendorController extends Controller
{


    protected $productService;

    protected $storeService;

    public function __construct(ProductService $productService, $storeService)
    {
        $this->productService = $productService;
        $this->storeService = $storeService;

    }

    // Vendor applies for adding a store
    public function applyForStore(Request $request)
    {
        $request->validate([
            'store_name' => 'required|string|max:255',
            'store_description' => 'required|string',
        ]);

        $store = new Store();
        $store->vendor_id = Auth::id();  // Associate store with the logged-in vendor
        $store->name = $request->store_name;
        $store->description = $request->store_description;
        $store->save();

        return response()->json(['message' => 'Store application submitted successfully.']);
    }

    public function myStores()
    {

        return response()->json([Store::where('vendor_id', Auth::id())->get()]);
    }

    public function show(Store $store)
    {
        if ($store->vendor_id === Auth::id()) return response()->json($store);
        return response()->json(['message' => 'You are not authorized', 403]);
    }


    public function update(UpdateStoreRequest $request, Store $store)
    {
        if ($request->user()->cannot('update', $store)) {
            abort(403);
        }
        try {


            $data = array_filter($request->validated());

            if (empty($data)) {
                return response()->json([
                    'error' => 'No data provided for update.',
                ], 400);
            }

            $store = $this->storeService->updateStore($data, $store);
            return response()->json([
                'message' => 'Store updated successfully',
                'store' => $store
            ], 200);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function addProductToStore(Request $request, $storeId)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'price' => 'required|numeric',
            'stock' => 'required|integer|min:1',
        ]);


        // Ensure the vendor owns the store and that the product isn't private
        $store = Store::findOrFail($storeId);
        $product = Product::find($request->product_id);
        if ($product->category_id !== $store->category_id) {
            return response()->json(['message' => 'category mismatch .'], 400);
        }
        if (!$product || $product->is_private) {
            abort(403);
        }
        if ($request->user()->cannot('update', $store)) {
            abort(403);
        }


        // Check if the product is already added to the store
        $storeProduct = StoreProduct::where('store_id', $storeId)
            ->where('product_id', $request->product_id)
            ->first();

        if ($storeProduct) {
            return response()->json(['message' => 'Product already exists in the store.'], 400);
        }

        // Create a new StoreProduct entry
        $storeProduct = new StoreProduct();
        $storeProduct->store_id = $storeId;
        $storeProduct->product_id = $request->product_id;
        $storeProduct->price = $request->price;
        $storeProduct->stock = $request->stock;
        $storeProduct->save();

        return response()->json(['message' => 'Product added to store successfully.']);
    }

    public function bulkAddProductsToStore(Request $request, Store $store)
    {
        // Validate the request
        $request->validate([
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.price' => 'required|numeric',
            'products.*.stock' => 'required|integer|min:1',
        ]);


        // Ensure the vendor owns the store
        if ($request->user()->cannot('update', $store)) {
            abort(403, 'Unauthorized');
        }

        // Prepare data for bulk insertion
        $productsToInsert = [];
        $errors = [];

        foreach ($request->products as $index => $productData) {
            $product = Product::find($productData['product_id']);

            // Validate product and category
            if (!$product || $product->is_private) {
                $errors[] = "Product ID {$productData['product_id']} is invalid or private.";
                continue;
            }

            if ($product->category_id !== $store->category_id) {
                $errors[] = "Category mismatch for product ID {$productData['product_id']}.";
                continue;
            }

            // Check if the product is already in the store
            $exists = StoreProduct::where('store_id', $store->id)
                ->where('product_id', $productData['product_id'])
                ->exists();

            if ($exists) {
                $errors[] = "Product ID {$productData['product_id']} already exists in the store.";
                continue;
            }

            // Add product to the insertion list
            $productsToInsert[] = [
                'store_id' => $storeId,
                'product_id' => $productData['product_id'],
                'price' => $productData['price'],
                'stock' => $productData['stock'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // If there are errors, return them
        if (!empty($errors)) {
            return response()->json(['errors' => $errors], 400);
        }

        // Perform bulk insertion
        DB::table('store_products')->insert($productsToInsert);

        return response()->json(['message' => 'Products added to store successfully.']);
    }

    // Remove products from the store
    public function removeProductFromStore(Request $request, $storeId)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        // Ensure the vendor owns the store
        $store = Store::findOrFail($storeId);
        if ($request->user()->cannot('update', $store)) {
            abort(403);
        }


        // Find and delete the StoreProduct
        $storeProduct = StoreProduct::where('store_id', $storeId)
            ->where('product_id', $request->product_id)
            ->first();

        if (!$storeProduct) {
            return response()->json(['message' => 'Product not found in this store.'], 404);
        }

        $storeProduct->delete();

        return response()->json(['message' => 'Product removed from store successfully.']);
    }

    public function updateProductDetails(Request $request, $storeId)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'price' => 'required|numeric',
            'stock' => 'required|integer|min:1',
        ]);

        // Ensure the vendor owns the store
        $store = Store::findOrFail($storeId);
        if ($request->user()->cannot('update', $store)) {
            abort(403);
        }


        // Find the StoreProduct entry
        $storeProduct = StoreProduct::where('store_id', $storeId)
            ->where('product_id', $request->product_id)
            ->first();

        if (!$storeProduct) {
            return response()->json(['message' => 'Product not found in this store.'], 404);
        }

        // Update the product details
        $storeProduct->price = $request->price;
        $storeProduct->stock = $request->stock;
        $storeProduct->save();

        return response()->json(['message' => 'Product details updated successfully.']);
    }

    public function getStoreProducts($storeId)
    {
        // Ensure the vendor owns the store
        $store = Store::findOrFail($storeId);

        $storeProducts = StoreProduct::where('store_id', $storeId)->get();

        return response()->json(['store_products' => $storeProducts]);
    }


    // Apply for adding a new product (admin approval needed)
    public function registerNewProduct(Request $request, Store $store)
    {


        if ($request->user()->cannot('update', $store)) {
            abort(403);
        }


        $validated = $request->validate([
            'name' => 'required|string',
            'photos' => 'nullable|array',
            'photos.*' => 'image|mimes:jpg,jpeg,png,gif',
            'description' => 'nullable|string',
            'barcode' => 'sometimes|string|unique:products,barcode',
            'rating' => 'nullable|integer|min:0|max:5',
            'price' => 'required|numeric',
            'stock' => 'required|integer|min:1',
            'category_id' => 'required|exists:categories,id',

        ]);

        if ($validated['category_id'] !== $store->category_id) {
            return response()->json(['message' => 'category mismatch .'], 400);
        }

        try {
            $product = $this->productService->createProduct($validated);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        $product->is_private = True;
        $product->save();

        // Create a new StoreProduct entry
        $storeProduct = new StoreProduct();
        $storeProduct->store_id = $store->id;
        $storeProduct->product_id = $product->id;
        $storeProduct->price = $request->price;
        $storeProduct->stock = $request->stock;
        $storeProduct->save();

        return response()->json(['message' => 'Product added to store successfully.', $product, $storeProduct]);
    }

    public function storeOrders(Store $store)
    {
        if (Auth::user()->cannot('update', $store)) {
            abort(403);
        }

        $storeId = $store->id;
        $orders = Order::whereHas('orderStoreProducts.storeProduct', function ($query) use ($storeId) {
            $query->where('store_id', $storeId);
        })->with(['orderStoreProducts.storeProduct'])->get();

        return response()->json($orders);
    }
}
