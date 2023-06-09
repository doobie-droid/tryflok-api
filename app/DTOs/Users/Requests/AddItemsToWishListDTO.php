<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Add Items to Wishlist",
 *      description="Add Items To Wishlist",
 *      type="object",
 *      schema="AddItemsToWishList"
 * )
 */
class AddItemsToWishListDTO extends DTOAbstract implements DTOInterface
{   
    /**
     *items to be added
     * @var array
     * @OA\Property()
     */
    public $items;

    protected function configureValidatorRules(): array
    {
        return [
            'items' => ['required'],
            'items.*.id' => ['required', 'string' ],
            'items.*.type' => ['required', 'string', 'in:collection,content'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->items = $data['items'] ?? null;
        return true;
    }
}
