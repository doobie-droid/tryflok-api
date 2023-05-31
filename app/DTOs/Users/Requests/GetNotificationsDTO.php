<?php

namespace App\DTOs\Users\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;
use App\Constants\Constants;

class GetNotificationsDTO extends DTOAbstract implements DTOInterface
{   
    public $page;
    public $limit;

    protected function configureValidatorRules(): array
    {
        $max_items_count = Constants::MAX_ITEMS_LIMIT;
        return [
            'page' => ['required', 'integer', 'min:1'],
            'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->page = $data['page'] ?? null;
        $this->limit = $data['limit'] ?? null;
        return true;
    }
}
