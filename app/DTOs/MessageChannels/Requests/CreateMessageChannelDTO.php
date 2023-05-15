<?php

namespace App\DTOs\MessageChannels\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;
use App\Rules\AssetType as AssetTypeRule;

/**
 * @OA\Schema(
 *      title="Create Message Channel",
 *      description="Create message channel request",
 *      type="object",
 *      schema="CreateMessageChannel"
 * )
 */
class CreateMessageChannelDTO extends DTOAbstract implements DTOInterface
{
    /**
     *name of the group/channel
     * @var string
     * @OA\Property()
     */
    public $group_name;
    
    /**
     * id of the group/channel
     * @var string
     * @OA\Property()
     */
    public $group_id;

    /**
     * telegram user id of the group/channel owner
     * @var string
     * @OA\Property()
     */
    public $channel_user_id;

     /**
     * provider of the channel, either telegram or discord
     * @var string
     * @OA\Property()
     */
    public $provider;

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

    protected function configureValidatorRules(): array
    {
        return [
            'group_name' => ['required', 'string'],
            'group_id' => ['required_if:provider,discord', 'string'],
            'channel_user_id' => ['required_if:provider,telegram', 'string'],
            'provider' => ['required', 'string', 'in:telegram,discord,whatsapp'],
            'type' => ['required', 'string', 'in:group,channel'],
            'price' => ['required'],
            'price.amount' => ['required', 'min:0', 'numeric', 'max:1000'],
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
        $this->group_id = $data['group_id'] ?? null;
        $this->channel_user_id = $data['channel_user_id'] ?? null;
        $this->provider = $data['provider'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->price = $data['price'] ?? null;
        $this->currency = $data['currency'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->cover = $data['cover'] ?? null;
        return true;
    }
}
