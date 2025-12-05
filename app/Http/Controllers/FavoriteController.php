<?php

namespace App\Http\Controllers;

use App\Http\Requests\Favorite\FavoriteRequest;
use App\Models\StoreProduct;
use App\Services\FavoriteService;
use Exception;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FavoriteController extends Controller
{
    protected $favoriteService;

    public function __construct(FavoriteService $favoriteService)
    {
        $this->favoriteService = $favoriteService;
    }

    public function index()
    {
        // Get the authenticated user's ID
        $userId = auth()->user()->id;

        // Fetch store products that the user has favorited, including the favorite ID
        $favoriteStoreProducts = StoreProduct::whereHas('favorites', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })
            ->with([
                'product' => function ($query) {
                    $query->select('id', 'name', 'description', 'photos');
                },
                'store' => function ($query) {
                    $query->select('id', 'name');
                },
                'favorites' => function ($query) use ($userId) {
                    $query->where('user_id', $userId)->select('id', 'store_product_id', 'user_id');
                }
            ])
            ->get();

        // Transform the store products and include the favorite ID
        $transformedStoreProducts = $favoriteStoreProducts->map(function ($storeProduct) use ($userId) {
            return [
                'store_product_id' => $storeProduct->id,
                'favorite_id' => $storeProduct->favorites->first()->id,
                'store_id' => $storeProduct->store_id,
                'price' => $storeProduct->price,
                'stock' => $storeProduct->stock,
                'name' => $storeProduct->product->name,
                'photos' => $storeProduct->product->photos_url,
                'description' => $storeProduct->product->description,

            ];
        });

        return response()->json($transformedStoreProducts);
    }

    public function store(FavoriteRequest $request)
    {
        try {
            $this->favoriteService->addFavorite($request->validated());
            return response()->json(['message' => "added Successfuly"], 200);

        } catch (RuntimeException $e) {

            return response()->json(['message' => $e->getMessage()], 400);

        } catch (Exception $e) {

            return response()->json(['message' => 'added falid', "error" => $e->getMessage()], 500);

        }
    }


    public function destroy(int $productId)
    {
        try {
            $this->favoriteService->deleteFavorite($productId);
            return response()->json(['message' => "deleted Successfuly"], 200);

        } catch (RuntimeException $e) {
            log::error('error when added favorite', ['error' => $e->getMessage()]);
            return response()->json(['message' => $e->getMessage()], 400);

        } catch (Exception $e) {
            log::error('error when added favorite', ['error' => $e->getMessage()]);

            return response()->json(["message" => "deleted falid", "error" => $e->getMessage()], 500);
        }

    }
}
