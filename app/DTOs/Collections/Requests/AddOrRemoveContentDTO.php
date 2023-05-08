<?php

namespace App\DTOs\Collections\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Add or Remove Content",
 *      description="Add or Remove Content",
 *      type="object",
 *      schema="AddOrRemoveContent"
 * )
 */
class AddOrRemoveContentDTO extends DTOAbstract implements DTOInterface
{
    /**
     *Contents to be added or removed
     * @var string
     * @OA\Property()
     */
    public $contents;

    /**
     *ID of Contents to be added or removed
     * @var string
     * @OA\Property()
     */
    public $contents_id;

    /**
     *Action to be taken on Contents
     * @var string
     * @OA\Property()
     */
    public $contents_action;
    public $collection;


    protected function configureValidatorRules(): array
    {
        return [
            'contents' => ['required'],
            'contents.*.id' => ['required', 'string', 'exists:contents,id,deleted_at,NULL'],
            'contents.*.action' => ['required', 'string', 'in:add,remove'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->contents = $data['contents'] ?? null;
        $this->content_id = $data['content_id'] ?? null;
        $this->content_action = $data['content_action'] ?? null;
        $this->collection = $data['collection'] ?? null;
        return true;
    }
}
