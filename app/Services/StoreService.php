<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Location;
use App\Models\Store;
use App\Models\StoreProduct;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreService
{
    public function createStore(array $data)
    {
        $location = Location::findOrFail($data['location_id']);
        $category = Category::findOrFail($data['category_id']);

        // Handle photos
        $photoPaths = [];
        if (isset($data['photos'])) {
            $storeFolder = 'stores/' . Str::slug($data['name']);

            foreach ($data['photos'] as $key => $photo) {
                if ($key > 1) break;
                $photoName = $photo->getClientOriginalName();
                $photoPaths[$key] = $photo->storeAs($storeFolder, $photoName, 'public');
            }
        }

        $store = Store::create([
            'name' => $data['name'],
            'photos' => $photoPaths,
            'location_id' => $location->id,
            'category_id' => $category->id,
        ]);

        return $store;
    }

    public function updateStore(array $data, $store)
    {

        if (isset($data['location_id'])) {
            $location = Location::findOrFail($data['location_id']);
            $data['location_id'] = $location->id;
        }

        $oldFolder = 'stores/' . Str::slug($store->name);
        $newFolder = isset($data['name']) ? 'stores/' . Str::slug($data['name']) : $oldFolder;

        // new name
        if ($oldFolder !== $newFolder) {
            $this->handleNameChange($oldFolder, $newFolder, $store, $data);
        }

        // new photos
        if (request()->hasFile('photos')) {
            $this->deleteUnusedPhotos($store->photos, $data['photos'] ?? []);
            $this->handleNewPhotos($newFolder, $store, $data);
        } else {
            // no new photos
            $data['photos'] = $store->photos;
        }


        $store->update($data);

        return $store;
    }

    private function handleNameChange($oldFolder, $newFolder, $store, $data)
    {
        if (Storage::disk('public')->exists($oldFolder)) {
            Storage::disk('public')->move($oldFolder, $newFolder);

            if ($store->photos) {
                $data['photos'] = array_map(function ($photo) use ($oldFolder, $newFolder) {
                    return str_replace($oldFolder, $newFolder, $photo);
                }, $store->photos);
                $store->photos = $data['photos'];
            }
        }
    }

    private function deleteUnusedPhotos($oldPhotos, $newPhotos)
    {
        $unusedPhotos = array_diff_assoc($oldPhotos, $newPhotos);
        foreach ($unusedPhotos as $unusedPhoto) {
            if (Storage::disk('public')->exists($unusedPhoto)) {
                Storage::disk('public')->delete($unusedPhoto);
            }
        }
    }

    private function handleNewPhotos($newFolder, $store, &$data)
    {
        $photoPaths = $store->photos ?? [];
        $uploadedPhotos = request()->file('photos');

        if (isset($data['photo_index'])) {
            $index = $data['photo_index'];
            if (isset($uploadedPhotos[$index])) {
                if (isset($photoPaths[$index]) && Storage::disk('public')->exists($photoPaths[$index])) {
                    Storage::disk('public')->delete($photoPaths[$index]);
                }
                $photoName = $uploadedPhotos[$index]->getClientOriginalName();
                $photoPaths[$index] = $uploadedPhotos[$index]->storeAs($newFolder, $photoName, 'public');
            }
        } else {
            foreach ($uploadedPhotos as $key => $photo) {
                if (isset($photoPaths[$key]) && Storage::disk('public')->exists($photoPaths[$key])) {
                    Storage::disk('public')->delete($photoPaths[$key]);
                }
                $photoName = $photo->getClientOriginalName();
                $photoPaths[$key] = $photo->storeAs($newFolder, $photoName, 'public');
            }
        }

        $data['photos'] = $photoPaths;
    }

    public function deleteStore($id)
    {
        $store = Store::findOrFail($id);

        // delete store photos
        if ($store->photos) {
            foreach ($store->photos as $photo) {
                Storage::disk('public')->delete($photo);
            }
            $folder = 'stores/' . Str::slug($store->name);
            Storage::disk('public')->deleteDirectory($folder);
        }

        $store->delete();
    }

    public function getProducts($id)
    {
        $store = Store::with(['category', 'location'])->findOrFail($id);
        $products = StoreProduct::with('product')
            ->where('store_id', $id)
            ->get()
            ->map(function ($storeProduct) {
                $product = $storeProduct->product;
                return [
                    'id' => $product->id,
                    'store_product_id' => $storeProduct->id,
                    'name' => $product->name,
                    'photos' => $product->photos_url,
                    'description' => $product->description,
                    'barcode' => $product->barcode,
                    'rating' => $product->rating,
                    'created_at' => $product->created_at,
                    'updated_at' => $product->updated_at,
                    'price' => $storeProduct->price,
                    'stock' => $storeProduct->stock,
                ];
            });

        return [
            $store,
            $products
        ];
    }
}
