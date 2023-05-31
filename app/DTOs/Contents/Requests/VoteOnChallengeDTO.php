<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="VoteOnChallenge",
 *      description="Vote on challenge",
 *      type="object",
 *      schema="VoteOnChallengeRequest"
 * )
 */
class VoteOnChallengeDTO extends DTOAbstract implements DTOInterface
{
    /**
     * ID of the user,
     * @var string
     * @OA\Property
     */
    public $contestant;

    /**
     * @OA\Property(
     *  property="content",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/VoteOnChallengeRequest")
     * )
     */
    public $content;
    public $id;

    protected function configureValidatorRules(): array
    {
        return [
            'contestant' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
            'id' => ['required', 'string', 'exists:contents,id,deleted_at,NULL']
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->content = $data['content'] ?? null;
        $this->contestant = $data['contestant'] ?? null;
        $this->id = $data['id'] ?? null;
        return true;
    }
}
