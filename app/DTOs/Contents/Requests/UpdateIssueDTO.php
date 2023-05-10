<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Update Issue",
 *      description="Update Issue",
 *      type="object",
 *      schema="UpdateIssueRequest"
 * )
 */
class UpdateIssueDTO extends DTOAbstract implements DTOInterface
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

     /**
     * id of the content,
     * @var string
     * @OA\Property
     */
    public $id;

    /**
     * id of the issue,
     * @var string
     * @OA\Property
     */
    public $issue_id;

    protected function configureValidatorRules(): array
    {
        return [
            'id' => ['required', 'string', 'exists:contents,id,deleted_at,NULL'],
            'issue_id' => ['required', 'string', 'exists:content_issues,id'],
            'title' => ['sometimes', 'nullable', 'string', 'max:200', 'min:1'],
            'description' => ['sometimes', 'nullable', 'string'],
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
        $this->id = $data['id'] ?? null;
        $this->issue_id = $data['issue_id'] ?? null;
        return true;
    }
}
