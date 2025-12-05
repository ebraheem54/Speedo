<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stores\CreateStoreRequest;
use App\Http\Requests\Stores\UpdateStoreRequest;
use App\Models\Store;
use App\Models\StoreProduct;
use App\Services\StoreService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreController extends Controller
{
    protected $storeService;

    public function __construct(StoreService $storeService)
    {
        $this->storeService = $storeService;
    }

    public function index()
    {
        return Store::with(['category', 'location'])->get();
    }

    public function show(Store $store)
    {
        $store = Store::with(['category', 'location'])->find($store->id);
        return response()->json($store);
    }

    public function createStore(CreateStoreRequest $request)
    {
        try {
            $store = $this->storeService->createStore($request->validated());

            return response()->json([
                'message' => 'Store created successfully',
                'store' => $store
            ], 201);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function update(UpdateStoreRequest $request, $id)
    {
        try {
            $store = Store::findOrFail($id);
            if ($request->user()->cannot('update', $store)) {
                abort(403);
            }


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

    public function destroy($id)
    {
        try {
            $this->storeService->deleteStore($id);
            return response()->json(['message' => 'Store deleted successfully.'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    // return a store with its products
    public function getStoreWithProducts(Store $store)
    {
        try {
            $storeWithProducts = $this->storeService->getProducts($store->id);
            return response()->json($storeWithProducts, 200);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }


    public function addProduct(Request $request, Store $store)
    {
        // Validate the request data
        $validatedData = $request->validate([
            'product_id' => 'required|integer',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
        ]);

        // Start a database transaction
        DB::beginTransaction();

        try {
            // Create the product in the store
            $storeProduct = StoreProduct::create([
                'store_id' => $store->id,
                'product_id' => $validatedData['product_id'],
                'price' => $validatedData['price'],
                'stock' => $validatedData['stock'],
            ]);

            // Commit the transaction
            DB::commit();

            // Return a success response with the created product details
            return response()->json([
                'message' => 'Product added successfully',
                'data' => $storeProduct,
            ], 201);

        } catch (Exception $e) {
            // Rollback the transaction in case of an error
            DB::rollBack();

            // Return an error response
            return response()->json([
                'message' => 'Failed to add product',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getNewStores($days = 7)
    {
        return Store::where('created_at', '>=', Carbon::now()->subDays($days))
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
