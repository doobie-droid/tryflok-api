<?php

namespace App\DTOs\Digiverses\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Show Digiverse",
 *      description="Show Digiverse",
 *      type="object",
 *      required={"id"},
 *      schema="ShowDigiverseRequest"
 * )
 */
class ShowDigiverseDTO extends DTOAbstract implements DTOInterface
{
    /**
     *id  of digiverse
     * @var string
     * @OA\Property()
     */
    public $id;

    protected function configureValidatorRules(): array
    {
        return [
            'id' => ['required', 'string', 'exists:collections,id,deleted_at,NULL'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->id = $data['id'] ?? null;
        return true;
    }
}
