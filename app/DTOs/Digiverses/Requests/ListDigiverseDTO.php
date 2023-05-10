<?php

namespace App\DTOs\Digiverses\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;
use App\Constants\Constants;

/**
 * @OA\Schema(
 *      title="List Digiverse",
 *      description="List Digiverse payload",
 *      type="object",
 *      schema="ListDigiverseRequest"
 * )
 */
class ListDigiverseDTO extends DTOAbstract implements DTOInterface
{
    /**
     * page to search
     * @var string
     * @OA\Property()
     */
    public $page;

    /**
     * limit to search
     * @var string
     * @OA\Property()
     */
    public $limit;

    /**
     * keyword to search
     * @var string
     * @OA\Property()
     */
    public $keyword;

    /**
     * page to search
     * @var string
     * @OA\Property()
     */
    public $max_price;

    /**
     * page to search
     * @var string
     * @OA\Property()
     */
    public $min_price;

    /**
     * page to search
     * @var string
     * @OA\Property()
     */
    public $order_by;

    /**
     * page to search
     * @var string
     * @OA\Property()
     */
    public $order_direction;

    /**
     * id of tags to search,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $tags;

    /**
     * page to search
     * @var string
     * @OA\Property()
     */
    public $creators;

    /**
     * page to search
     * @var string
     * @OA\Property()
     */
    public $type;
    public $digiverse;

    protected function configureValidatorRules(): array
    {
        $max_items_count = Constants::MAX_ITEMS_LIMIT;
        return [
            'page' => ['required', 'integer', 'min:1'],
            'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
            'keyword' => ['sometimes', 'string', 'max:200'],
            'max_price' => ['required', 'integer', 'min:-1'],
            'min_price' => ['required', 'integer', 'min:0'],
            'order_by' => ['required', 'string', 'in:created_at,price,views,reviews'],
            'order_direction' => ['required', 'string', 'in:asc,desc'],
            'tags' => ['sometimes'],
            'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
            'creators' => ['sometimes'],
            'creators.*' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
            'types' => ['sometimes'],
            'type.*' => ['required', 'string'],
            'digiverse' => ['sometimes'],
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
        $this->keyword = $data['keyword'] ?? null;
        $this->max_price = $data['max_price'] ?? null;
        $this->min_price = $data['min_price'] ?? null;
        $this->order_by = $data['order_by'] ?? null;
        $this->order_direction = $data['order_direction'] ?? null;
        $this->tags = $data['tags'] ?? null;
        $this->creators = $data['creators'] ?? null;
        $this->types = $data['types'] ?? null;
        $this->digiverse = $data['digiverse'] ?? null;
        return true;
    }
}
