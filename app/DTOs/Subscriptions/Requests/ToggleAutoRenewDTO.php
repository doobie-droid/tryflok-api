<?php

namespace App\DTOs\Subscriptions\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Toggle auto renew Request",
 *      description="toggle auto renew",
 *      type="object",
 *      required={"id", "auto_renew"},
 *      schema="ToggleAutoRenewRequest"
 * )
 */
class ToggleAutoRenewDTO extends DTOAbstract implements DTOInterface
{
     /**
     * auto renew value either 0 or 1
     * @var int
     * @OA\Property()
     */
    public $auto_renew;

     /**
     * id of the subscription renew value either 0 or 1
     * @var int
     * @OA\Property()
     */
    public $id;


    protected function configureValidatorRules(): array
    {
        return [
            'id' => ['required', 'string', 'exists:subscriptions,id'],
            'auto_renew' => ['sometimes', 'required', 'numeric', 'integer', 'min:0', 'max:1'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->id = $data['id'] ?? null;
        $this->auto_renew = $data['auto_renew'] ?? null;
        return true;
    }
}
