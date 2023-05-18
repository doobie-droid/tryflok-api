<?php

namespace App\Interactors\Users;

use App\Interactors\InteractorInterface;
use App\DTOs\Users\Requests\AddItemsToWishListDTO;
use App\DTOs\DTOInterface;
use InvalidArgumentException;
use Illuminate\Support\Facades\Auth;
use App\Models;

class AddItemsToWishListInteractor implements InteractorInterface
{
    public static function execute(DTOInterface $dto): mixed
    {
        if (!($dto instanceof AddItemsToWishListDTO)) {
            throw new InvalidArgumentException(sprintf('The DTO must be an instance of [%s] but [%s] passed', AddItemsToWishListDTO::class, get_class($dto)));
        }
        $user = Auth::user();
        foreach ($dto->items as $item) {
            $itemModel = null;
            switch ($item['type']) {
                case 'content':
                    $itemModel = Models\Content::where('id', $item['id'])->first();
                    break;
                case 'collection':
                    $itemModel = Models\Collection::where('id', $item['id'])->first();
                    break;
            }

            if (is_null($itemModel)) {
                continue;
            }
            //ensure the user has not purchased the item or added it already
            $wishlistItem = Models\Userable::where('user_id', $user->id)->where('userable_type', $item['type'])->where('userable_id', $itemModel->id)->first();
            if (is_null($wishlistItem)) {
                $wishlistItem = Models\Userable::create([
                    'user_id' => $user->id,
                    'status' => 'wishlist',
                    'userable_type' => $item['type'],
                    'userable_id' => $itemModel->id,
                ]);
            }
        }
        return $wishlistItem;
    }
}
