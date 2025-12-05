<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Store;
use App\Models\StoreProduct;

class SearchService
{
    public function search(string $query): array
    {
        // Fetch stores matching the query
        $stores = Store::where('name', 'LIKE', "%{$query}%")
            ->with(['category', 'location'])
            ->get();

        // Fetch categories matching the query
        $categories = Category::where('name', 'LIKE', "%{$query}%")->get();

        // Fetch StoreProducts with their associated Product and Store
        $storeProducts = StoreProduct::whereHas('product', function ($q) use ($query) {
            $q->where('name', 'LIKE', "%{$query}%")
                ->orWhere('description', 'LIKE', "%{$query}%");
        })
            ->select('id', 'product_id', 'store_id', 'price', 'stock') // Select only specific fields
            ->with([
                'product' => function ($query) {
                    $query->select('id', 'name', 'description', 'photos'); // Select specific fields from Product
                }
            ])
            ->with([
                'store' => function ($query) {
                    $query->select('id', 'name'); // Select specific fields from Store
                }
            ])
            ->get();

        $transformedStoreProducts = $storeProducts->map(function ($storeProduct) {
            return [
                'id' => $storeProduct->id,
                'store_id' => $storeProduct->store_id,
                'price' => $storeProduct->price,
                'stock' => $storeProduct->stock,
                'name' => $storeProduct->product->name,
                'photos' => $storeProduct->product->photos_url,
                'description' => $storeProduct->product->description,
            ];
        });
        return [
            'stores' => $stores,
            'categories' => $categories,
            'products' => $transformedStoreProducts,
        ];
    }
}
