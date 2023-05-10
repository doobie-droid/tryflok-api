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
 *      title="Create Digiverse",
 *      description="Create Digiverse payload",
 *      type="object",
 *      required={"title", "description", "price"},
 *      schema="CreateDigiverseRequest"
 * )
 */
class CreateDigiverseDTO extends DTOAbstract implements DTOInterface
{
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
     * price amount
     * @var string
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
     * id of tags to add to collection,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $tags;

    /** whether the digiverse has challenges
     * 
     * @var integer
     * @OA\Property()
     */
    public $is_challenge;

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

            'title' => ['required', 'string'],
            'description' => ['required', 'string'],
            'cover.asset_id' => ['required', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            'trailer.asset_id' => ['sometimes', 'string', 'exists:assets,id', new AssetTypeRule('video')],
            'price' => ['required'],
            'price.amount' => ['required', 'min:0', 'numeric', 'max:10000'],
            'price.interval' => ['required', 'string', 'in:one-off,monthly'],
            'price.interval_amount' => ['required', 'min:1', 'max:1', 'numeric', 'integer'],
            'tags' => ['sometimes'],
            'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
            'is_challenge' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1'],
            'max_subscribers' => ['sometimes', 'nullable', 'integer', 'min:0'],

        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->title = $data['title'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->cover_asset_id = $data['cover']['asset_id'] ?? null;
        $this->trailer_id = $data['trailer']['asset_id'] ?? null;
        $this->price_amount = $data['price']['amount'] ?? null;
        $this->price_interval = $data['price']['interval'] ?? null;
        $this->price_interval_amount = $data['price']['interval_amount'] ?? null;
        $this->tags = $data['tags'] ?? null;
        $this->is_challenge = $data['is_challenge'] ?? null;
        $this->max_subscribers = $data['max_subscribers'] ?? null;
        return true;
    }
}
