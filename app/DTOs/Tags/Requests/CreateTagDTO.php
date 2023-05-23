<?php

namespace App\DTOs\Tags\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Create Tag Request",
 *      description="Create a new tag",
 *      type="object",
 *      required={"tags"},
 *      schema="CreateTagRequest"
 * )
 */
class CreateTagDTO extends DTOAbstract implements DTOInterface
{
     /**
     * tag to be created
     * @var array
     * @OA\Property()
     */
    public $tags;


    protected function configureValidatorRules(): array
    {
        return [
            'tags' => ['required'],
            'tags.*.name' => ['required', 'string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->tags = $data['tags'] ?? null;
        return true;
    }
}
