<?php

namespace App\Services;

use App\Models\Favorite;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FavoriteService
{


    public function addFavorite(array $data): Favorite
    {
        $existingFavorite = Favorite::where('store_product_id', $data['store_product_id'])
            ->where('user_id', auth()->id())
            ->first();

        if ($existingFavorite) {
            throw new RuntimeException('This product is already in your favorites.');
        }

        return DB::transaction(function () use ($data) {
            return Favorite::create([
                'store_product_id' => $data['store_product_id'],
                'user_id' => auth()->id(),
            ]);
        });
    }


    public function deleteFavorite($id)
    {


        $favorite = Favorite::find($id);

        if (!$favorite) {
            throw new RuntimeException('favortie not found.');
        }

        if ($favorite->user_id !== auth()->id()) {
            throw new RuntimeException('Unauthorized action. ');
        }

        $favorite->delete();

    }

}
