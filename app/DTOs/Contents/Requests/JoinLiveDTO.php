<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="JoinLive",
 *      description="Join a live",
 *      type="object",
 *      schema="JoinLiveRequest"
 * )
 */
class JoinLiveDTO extends DTOAbstract implements DTOInterface
{
    /**
     * access token of the user,
     * @var string
     * @OA\Property
     */
    public $access_token;

    /**
     * device token of the user,
     * @var string
     * @OA\Property
     */
    public $device_token;

    /**
     * @OA\Property(
     *  property="content",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/JoinLiveChallengeRequest")
     * )
     */
    public $content;
    public $channel;

    protected function configureValidatorRules(): array
    {
        return [
            'access_token' => ['sometimes', 'string', 'exists:anonymous_purchases,access_token'],
            'device_token' => ['sometimes', 'string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->access_token = $data['access_token'] ?? null;
        $this->device_token = $data['device_token'] ?? null;
        $this->content = $data['content'] ?? null;
        $this->channel = $data['channel'] ?? null;
        return true;
    }
}
