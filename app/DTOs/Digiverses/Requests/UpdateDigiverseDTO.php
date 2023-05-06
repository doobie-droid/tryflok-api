<?php

namespace App\DTOs\Digiverses\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Rules\ExistsInAny;
use App\Enums;
use App\Rules\AssetType as AssetTypeRule;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Update Digiverse",
 *      description="Update Digiverse Request",
 *      type="object",
 *      required={"id", "title", "description", "price"},
 *      schema="UpdateDigiverseRequest"
 * )
 */
class UpdateDigiverseDTO extends DTOAbstract implements DTOInterface
{
     /**
     *digiverse
     * @var string
     * @OA\Property()
     */
    public $digiverse;

    /**
     *title of digiverse
     * @var string
     * @OA\Property()
     */
    public $title;

    /**
     * description of user
     * @var string
     * @OA\Property()
     */
    public $description;

    /**
     * id for the cover picture
     * @var string
     * @OA\Property()
     */
    public $cover_asset_id;

     /**
     * whether the content is available
     * @var string
     * @OA\Property()
     */
    public $is_available;

    /**
     * price amount
     * @var \stdClass
     * @OA\Property()
     */
    public $price_amount;

    /**
     * price interval 
     * @var string
     * @OA\Property()
     */
    public $price_interval;

    /**
     * interval duration accompanying the digiverse
     * @var string
     * @OA\Property()
     */
    public $price_interval_amount;

    /**
     * tags accompanying the digiverse
     * @var string
     * @OA\Property()
     */
    public $tags;

    /**
     * tags accompanying the digiverse
     * @var string
     * @OA\Property()
     */
    public $tag_id;

    /**
     * tags action accompanying the digiverse
     * @var string
     * @OA\Property()
     */
    public $tag_action;

    /**
     * subscriber limit for digiverse
     * @var integer
     * @OA\Property()
     */
    public $max_subscribers;

    /**
     * id for the trailer video
     * @var string
     * @OA\Property()
     */
    public $trailer_id;

    protected function configureValidatorRules(): array
    {
        return [
            'title' => ['sometimes', 'string'],
            'description' => ['sometimes', 'string'],
            'cover.asset_id' => ['sometimes', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            'trailer.asset_id' => ['sometimes', 'string', 'exists:assets,id', new AssetTypeRule('video')],
            'price' => ['sometimes'],
            'price.amount' => ['sometimes', 'min:0', 'numeric', 'max:10000'],
            'price.interval' => ['sometimes', 'string', 'in:one-off,monthly'],
            'price.interval_amount' => ['sometimes', 'min:1', 'max:1', 'numeric', 'integer'],
            'tags' => ['sometimes'],
            'tags.*.id' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
            'tags.*.action' => ['required', 'string', 'in:add,remove'],
            'max_subscribers' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'integer', 'min:0', 'max:1'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->digiverse = $data['digiverse'] ?? null;
        $this->title = $data['title'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->cover_asset_id = $data['cover']['asset_id'] ?? null;
        $this->trailer_id = $data['trailer']['asset_id'] ?? null;
        $this->price_amount = $data['price']['amount'] ?? null;
        $this->price_interval = $data['price']['interval'] ?? null;
        $this->price_interval_amount = $data['price']['interval_amount'] ?? null;
        $this->tags = $data['tags'] ?? null;
        $this->tag_id = $data['tags']['id'] ?? null;
        $this->tag_action = $data['tags']['action'] ?? null;
        $this->max_subscribers = $data['max_subscribers'] ?? null;
        $this->is_available = $data['is_available'] ?? null;
        return true;
    }
}
