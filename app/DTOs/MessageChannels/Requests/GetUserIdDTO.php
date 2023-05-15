<?php

namespace App\DTOs\MessageChannels\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Get User Id",
 *      description="Get Discord User Id request",
 *      type="object",
 *      schema="GetUserIdRequest"
 * )
 */
class GetUserIdDTO extends DTOAbstract implements DTOInterface
{
    /**
     *Access code of the discord user
     * @var string
     * @OA\Property()
     */
    public $code;    

    protected function configureValidatorRules(): array
    {
        return [
            'code' => ['required', 'string'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->code = $data['code'] ?? null;
        return true;
    }
}
