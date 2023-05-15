<?php

namespace App\DTOs\MessageChannels\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;
use App\Constants\Constants;

/**
 * @OA\Schema(
 *      title="List subscribers",
 *      description="list subscribers",
 *      type="object",
 *      schema="ListSubscribers"
 * )
 */
class ListSUbscribersDTO extends DTOAbstract implements DTOInterface
{   
    public $page;
    public $limit; 
    public $order_by;
    public $order_direction;
    public $expires_in;
    public $keyword;  
    public $messageChannel;

    protected function configureValidatorRules(): array
    {
        $max_items_count = Constants::MAX_ITEMS_LIMIT;
        return [
            'page' => ['required', 'integer', 'min:1'],
            'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
            'order_by' => ['required', 'string', 'in:created_at,end'],
            'order_direction' => ['required', 'string', 'in:asc,desc'],
            'expires_in' => ['required', 'integer', 'min:-1'],
            'keyword' => ['sometimes', 'string', 'max:200'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->page = $data['email'] ?? null;
        $this->limit = $data['limit'] ?? null;
        $this->order_by = $data['order_by'] ?? null;
        $this->order_direction = $data['order_direction'] ?? null;
        $this->expires_in = $data['expires_in'] ?? null;
        $this->keyword = $data['keyword'] ?? null;
        $this->messageChannel = $data['messageChannel'] ?? null;
        return true;
    }
}
