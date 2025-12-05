<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StoreProduct;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class ProductService
{
    public function createProduct(array $data)
    {
        // Handle photos
        $photoPaths = [];
        if (isset($data['photos'])) {
            $productFolder = 'products/' . Str::slug($data['name']);
            foreach ($data['photos'] as $photo) {
                $photoName = $photo->getClientOriginalName();
                $photoPaths[] = $photo->storeAs($productFolder, $photoName, 'public');
            }
        }

        $product = Product::create([
            'name' => $data['name'],
            'photos' => $photoPaths,
            'description' => $data['description'] ?? null,
            'barcode' => $data['barcode'],
            'category_id' => $data['category_id']
        ]);

        return $product;
    }

    public function updateProduct(array $data, $product)
    {
        $oldFolder = 'products/' . Str::slug($product->name);
        $newFolder = isset($data['name']) ? 'products/' . Str::slug($data['name']) : $oldFolder;

        // new name
        if ($oldFolder !== $newFolder) {
            $this->handleNameChange($oldFolder, $newFolder, $product, $data);
        }

        // new photos
        if (request()->hasFile('photos')) {
            $this->handleNewPhotos($newFolder, $product, $data);
        } else {
            // no new photos
            $data['photos'] = $product->photos;
        }

        $this->deleteUnusedPhotos($product->photos, $data['photos'] ?? []);

        $product->update($data);
        return $product;
    }

    private function handleNameChange($oldFolder, $newFolder, $product, $data)
    {
        if (Storage::disk('public')->exists($oldFolder)) {
            Storage::disk('public')->move($oldFolder, $newFolder);

            if ($product->photos) {
                $data['photos'] = array_map(function ($photo) use ($oldFolder, $newFolder) {
                    return str_replace($oldFolder, $newFolder, $photo);
                }, $product->photos);
                $product->photos = $data['photos'];
            }
        }
    }

    private function handleNewPhotos($newFolder, $product, &$data)
    {
        $photoPaths = $product->photos ?? [];

        foreach (request()->file('photos') as $index => $photo) {

            if (isset($photoPaths[$index]) && Storage::disk('public')->exists($photoPaths[$index])) {
                Storage::disk('public')->delete($photoPaths[$index]);
            }
            $photoName = $photo->getClientOriginalName();
            $photoPaths[$index] = $photo->storeAs($newFolder, $photoName, 'public');
        }

        $data['photos'] = $photoPaths;
    }

    private function deleteUnusedPhotos($oldPhotos, $newPhotos)
    {
        if ($oldPhotos) {
            $unusedPhotos = array_diff($oldPhotos, $newPhotos);
            foreach ($unusedPhotos as $unusedPhoto) {
                if (Storage::disk('public')->exists($unusedPhoto)) {
                    Storage::disk('public')->delete($unusedPhoto);
                }
            }
        }
    }

    public function deleteProduct($id)
    {
        $product = Product::findOrFail($id);

        // delete product photos
        if ($product->photos) {
            foreach ($product->photos as $photo) {
                Storage::disk('public')->delete($photo);
            }
            $folder = 'products/' . Str::slug($product->name);
            Storage::disk('public')->deleteDirectory($folder);
        }

        $product->delete();
    }

    public function getProductDetails($id)
    {
        // Fetch the StoreProduct with its related product and store
        $product = StoreProduct::with(['product', 'store'])->findOrFail($id);

        // Initialize the response array
        $response = [
            'id' => $product->id,
            'name' => $product->product->name,
            'photos' => $product->product->photos_url, // Include the transformed photo URLs
            'description' => $product->product->description,
            'barcode' => $product->product->barcode,
            'rating' => $product->product->rating,
            'created_at' => $product->product->created_at,
            'updated_at' => $product->product->updated_at,
            'price' => $product->price,
            'stock' => $product->stock,
        ];

        // Check if the request has a bearer token
        if ($token = request()->bearerToken()) {
            // Attempt to authenticate the user using the token
            $user = PersonalAccessToken::findToken($token)?->tokenable;

            if ($user) {
                // If the user is authenticated, add the `is_in_favorite` field
                $response['is_in_favorite'] = $product->isInFavorite($user->id);
            }
        }

        // Return the product details
        return $response;
    }
}
