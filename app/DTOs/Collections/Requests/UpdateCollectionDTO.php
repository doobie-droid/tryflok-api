<?php

namespace App\DTOs\Collections\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use App\Rules\AssetType as AssetTypeRule;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Update Collection",
 *      description="Update Collection payload",
 *      type="object",
 *      schema="UpdateCollectionRequest"
 * )
 */
class UpdateCollectionDTO extends DTOAbstract implements DTOInterface
{
    /**
     *title of collection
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
     * @OA\Property(
     *  property="cover",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/UpdateCollectionRequest")
     * )
     */
    public $cover;

    /**
     * price amount
     * @var string
     * @OA\Property()
     */
    public $price_amount;

    /**
     * @OA\Property(
     *  property="price",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/UpdateCollectionRequest")
     * )
     */
    public $price;

    /**
     * @OA\Property(
     *  property="collection",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/UpdateCollectionRequest")
     * )
     */
    public $collection;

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

    /**
     * tag id accompanying the collection
     * @var string
     * @OA\Property()
     */
    public $tag_id;

    /**
     * tag action accompanying the collection
     * @var string
     * @OA\Property()
     */
    public $tag_action;

    protected function configureValidatorRules(): array
    {
        return [
            'title' => ['sometimes', 'nullable', 'string'],
            'description' => ['sometimes', 'nullable', 'string'],
            'cover.asset_id' => ['sometimes', 'nullable', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            'is_available' => ['sometimes', 'integer', 'min:0', 'max:1'],
            'price' => ['sometimes', 'nullable'],
            'price.amount' => ['sometimes', 'min:0', 'numeric', 'max:1000'],
            'tags' => ['sometimes'],
            'tags.*.id' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
            'tags.*.action' => ['required', 'string', 'in:add,remove'],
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
        $this->cover = $data['cover'] ?? null;
        $this->price = $data['price'] ?? null;
        $this->price_amount = $data['price']['amount'] ?? null;
        $this->tags = $data['tags'] ?? null;
        $this->tag_id = $data['tags']['id'];
        $this->tag_action = $data['tags']['action'];
        $this->collection = $data['collection'] ?? null;
        return true;
    }
}
