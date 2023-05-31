<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Create Issue",
 *      description="Create Issue",
 *      type="object",
 *      schema="CreateIssueRequest"
 * )
 */
class CreateIssueDTO extends DTOAbstract implements DTOInterface
{
    /**
     * title of the issue,
     * @var string
     * @OA\Property
     */
    public $title;

    /**
     * description of the issue,
     * @var string
     * @OA\Property
     */
    public $description;

    protected function configureValidatorRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200', 'min:1'],
            'description' => ['required', 'string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->title = $data['title'] ?? null;
        $this->description = $data['description'] ?? null;
        return true;
    }
}
