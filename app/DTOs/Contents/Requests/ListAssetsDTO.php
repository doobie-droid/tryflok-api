<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="ListAssets",
 *      description="List Assets",
 *      type="object",
 *      schema="ListAssetsRequest"
 * )
 */
class ListAssetsDTO extends DTOAbstract implements DTOInterface
{
    /**
     * ID of the content,
     * @var string
     * @OA\Property
     */
    public $access_token;

    protected function configureValidatorRules(): array
    {
        return [
            'access_token' => ['sometimes', 'string', 'exists:anonymous_purchases,access_token'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->access_token = $data['access_token'] ?? null;
        return true;
    }
}
