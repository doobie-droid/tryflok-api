<?php

namespace App\DTOs\Payments\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Pay Via wallet",
 *      description="Pay via request",
 *      type="object",
 *      schema="PayViaWalletRequest"
 * )
 */
class PayViaWalletDTO extends DTOAbstract implements DTOInterface
{   
    /**
     *items to be paid for
     * @var string
     * @OA\Property()
     */
    public $items;

    protected function configureValidatorRules(): array
    {
        return [
            'items' => ['required'],
            'items.*.id' => ['required', 'string' ],
            'items.*.type' => ['required', 'string', 'in:collection,content'],
            'items.*.price' => ['required'],
            'items.*.price.amount' => ['required', 'numeric', 'min:0'],
            'items.*.price.id' => ['required', 'string', 'exists:prices,id,deleted_at,NULL'],
            'items.*.price.interval' => ['required', 'string', 'in:monthly,one-off'],
            'items.*.price.interval_amount' => ['required','min:1', 'max:1', 'numeric', 'integer'],
            'items.*.originating_client_source' => ['sometimes', 'nullable', 'string', 'in:web,ios,android'],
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
