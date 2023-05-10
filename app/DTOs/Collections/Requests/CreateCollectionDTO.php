<?php

namespace App\DTOs\Collections\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use App\Rules\AssetType as AssetTypeRule;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Create Collection",
 *      description="Create Collection payload",
 *      type="object",
 *      required={"title", "description", "price"},
 *      schema="CreateCollectionRequest"
 * )
 */
class CreateCollectionDTO extends DTOAbstract implements DTOInterface
{
    /**
     *ID of digiverse
     * @var string
     * @OA\Property()
     */
    public $digiverse_id;

   /**
     * @OA\Property(
     *  property="digiverse",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/CreateCollectionRequest")
     * )
     */
    public $digiverse;

    /**
     *title of collection
     * @var string
     * @OA\Property()
     */
    public $title;

    /**
     * description of collection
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
     * id of tags to add to collection,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $tags;

    protected function configureValidatorRules(): array
    {
        return [
            'digiverse_id' => ['required', 'exists:collections,id,deleted_at,NULL'],
            'title' => ['required', 'string'],
            'description' => ['required', 'string'],
            'cover.asset_id' => ['required', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            'price' => ['required'],
            'price.amount' => ['required', 'min:0', 'numeric', 'max:10000'],
            'tags' => ['sometimes'],
            'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->digiverse_id = $data['digiverse_id'] ?? null;
        $this->title = $data['title'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->cover_asset_id = $data['cover']['asset_id'] ?? null;
        $this->price_amount = $data['price']['amount'] ?? null;
        $this->tags = $data['tags'] ?? null;
        $this->digiverse = $data['digiverse'] ?? null;
        return true;
    }
}
