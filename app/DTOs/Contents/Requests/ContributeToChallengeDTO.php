<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="ContributeToChallenge",
 *      description="Contribute to challenge",
 *      type="object",
 *      schema="ContributeToChallengeRequest"
 * )
 */
class ContributeToCallengeDTO extends DTOAbstract implements DTOInterface
{
    /**
     * ID of the content,
     * @var string
     * @OA\Property
     */
    public $id;

    /**
     * amount to be contributed,
     * @var int
     * @OA\Property
     */
    public $amount;

    /**
     * @OA\Property(
     *  property="content",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/ContributeToChallengeRequest")
     * )
     */
    public $content;

    protected function configureValidatorRules(): array
    {
        return [
                'id' => ['required', 'string', 'exists:contents,id,deleted_at,NULL'],
                'amount' => ['required', 'integer'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->id = $data['id'] ?? null;
        $this->amount = $data['amount'] ?? null;
        $this->content = $data['content'] ?? null;
        return true;
    }
}
