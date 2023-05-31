<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use App\Rules\AssetType as AssetTypeRule;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="start live",
 *      description="start live",
 *      type="object",
 *      schema="start live Request"
 * )
 */
class StartLiveDTO extends DTOAbstract implements DTOInterface
{
    /**
     * @OA\Property(
     *  property="content",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/startLiveRequest")
     * )
     */
    public $content;

    protected function configureValidatorRules(): array
    {
        return [];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->content = $data['content'] ?? null;
        return true;
    }
}
