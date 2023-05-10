<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Attach Media To Content",
 *      description="Attach Media To Content",
 *      type="object",
 *      schema="AttachMediaToContentRequest"
 * )
 */
class AttachMediaToContentDTO extends DTOAbstract implements DTOInterface
{
    /**
     * id of assets to be attached to content,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $asset_ids;

    protected function configureValidatorRules(): array
    {
        return [
            'asset_ids' => ['required'],
            'asset_ids.*' => ['sometimes', 'nullable', 'string', 'exists:assets,id'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->asset_ids = $data['asset_ids'] ?? null;
        return true;
    }
}
