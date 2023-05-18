<?php

namespace App\DTOs\Payments\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

class FreeItemsDTO extends DTOAbstract implements DTOInterface
{   
    public $items;

    protected function configureValidatorRules(): array
    {
        return [
            'items' => ['required'],
            'items.*.id' => ['required', 'string' ],
            'items.*.type' => ['required', 'string', 'in:collection,content'],
            'items.*.price' => ['required'],
            'items.*.price.amount' => ['required', 'numeric', 'min:0', 'max:0'],
            'items.*.price.id' => ['required', 'string', 'exists:prices,id'],
            'items.*.price.interval' => ['required', 'string', 'in:monthly,one-off'],
            'items.*.price.interval_amount' => ['required','min:1', 'max:1', 'numeric', 'integer'],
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
