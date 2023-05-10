<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Publish Issue",
 *      description="Publish Issue",
 *      type="object",
 *      schema="PublishIssueRequest"
 * )
 */
class PublishIssueDTO extends DTOAbstract implements DTOInterface
{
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
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->id = $data['id'] ?? null;
        $this->issue_id = $data['issue_id'] ?? null;
        return true;
    }
}
