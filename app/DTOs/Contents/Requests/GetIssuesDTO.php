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
    public $user_id;
    public $content;

    protected function configureValidatorRules(): array
    {
        $max_items_count = Constants::MAX_ITEMS_LIMIT;
        return [
            'page' => ['required', 'integer', 'min:1'],
            'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
            'keyword' => ['sometimes', 'string', 'max:200'],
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
        $this->user_id = $data['user_id'] ?? null;
        $this->content = $data['content'] ?? null;
        return true;
    }
}
