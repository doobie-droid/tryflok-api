<?php

namespace App\DTOs\Digiverses\Queries;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Constants\Constants;

class DigiverseQueryDTO extends DTOAbstract implements DTOInterface {
    public $page;
    public $limit;
    public $keyword;
    public $max_price;
    public $min_price;
    public $order_by;
    public $order_direction;
    public $tags;
    public $creators;
    public $types;
    public $digiverse;
    public $user_id;
    public $challenge_only;
    public $active_live_content;
    public $collection;

    protected function configureValidatorRules(): array
    {
        $max_items_count = Constants::MAX_ITEMS_LIMIT;
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', "max:{$max_items_count}"],
            'keyword' => ['sometimes', 'string', 'max:200'],
            'max_price' => ['sometimes', 'integer', 'min:-1'],
            'min_price' => ['sometimes', 'integer', 'min:0'],
            'order_by' => ['sometimes', 'string', 'in:created_at,price,views,reviews'],
            'order_direction' => ['sometimes', 'string', 'in:asc,desc'],
            'tags' => ['sometimes'],
            'tags.*' => ['sometimes', 'string', 'exists:tags,id,deleted_at,NULL'],
            'creators' => ['sometimes'],
            'creators.*' => ['sometimes', 'string', 'exists:users,id,deleted_at,NULL'],
            'types' => ['sometimes'],
            'type.*' => ['required', 'string'],
            'digiverse' => ['sometimes'],
            'active_live_content' => ['sometimes', 'in:true,false'],
            'challenge_only' => ['sometimes', 'in:true,false'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [

        ];
    }

    protected function map(array $data): bool
    {
        $this->page = $data['page'] ?? '';
        $this->limit = $data['limit'] ?? false;
        $this->keyword = $data['keyword'] ?? null;
        $this->min_price = $data['min_price'] ?? null;
        $this->max_price = $data['max_price'] ?? null;
        $this->order_by = $data['order_by'] ?? null;
        $this->order_direction = $data['order_direction'] ?? null;
        $this->tags = $data['tags'] ?? null;
        $this->creators = $data['creators'] ?? null;
        $this->types = $data['types'] ?? null;
        $this->digiverse = $data['digiverse'] ?? null;
        $this->user_id = $data['user_id'] ?? null;
        $this->active_live_content = $data['active_live_content'] ?? null;
        $this->challenge_only = $data['challenge_only'] ?? null;
        $this->collection = $data['collection'] ?? null;
        return true;
    }
}