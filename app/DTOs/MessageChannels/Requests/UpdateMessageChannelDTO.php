<?php

namespace App\DTOs\MessageChannels\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;
use App\Rules\AssetType as AssetTypeRule;

/**
 * @OA\Schema(
 *      title="Update Message Channel",
 *      description="Update message channel request",
 *      type="object",
 *      schema="UpdateMessageChannel"
 * )
 */
class UpdateMessageChannelDTO extends DTOAbstract implements DTOInterface
{
    /**
     *name of the group/channel
     * @var string
     * @OA\Property()
     */
    public $group_name;

     /**
     * type of the channel, either group or channel
     * @var string
     * @OA\Property()
     */
    public $type;

     /**
     * description of the channel
     * @var string
     * @OA\Property()
     */
    public $description;

    /**
     * currency of the channel
     * @var string
     * @OA\Property()
     */
    public $currency;

    /**
     * price of the channel,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $price;

     /**
     * cover of the channel,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $cover;
    public $messageChannel;

    protected function configureValidatorRules(): array
    {
        return [
            'group_name' => ['sometimes', 'string'],
            'type' => ['sometimes', 'string', 'in:group,channel'],
            'price' => ['sometimes'],
            'price.amount' => ['sometimes', 'min:0', 'numeric', 'max:1000'],
            'currency' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'cover.asset_id' => ['sometimes', 'string', 'exists:assets,id', new AssetTypeRule('image')],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->group_name = $data['group_name'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->price = $data['price'] ?? null;
        $this->currency = $data['currency'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->cover = $data['cover'] ?? null;
        $this->messageChannel = $data['messageChannel'] ?? null;
        return true;
    }
}
