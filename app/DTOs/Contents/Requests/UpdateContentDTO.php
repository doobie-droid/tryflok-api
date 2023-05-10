<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use App\Rules\AssetType as AssetTypeRule;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Create Content",
 *      description="Create Content payload",
 *      type="object",
 *      schema="CreateContentRequest"
 * )
 */
class CreateContentDTO extends DTOAbstract implements DTOInterface
{
    /**
     * @OA\Property(
     *  property="content",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/UpdateCollectionRequest")
     * )
     */
    public $content;

    /**
     *title of content
     * @var string
     * @OA\Property()
     */
    public $title;

    /**
     * description of content
     * @var string
     * @OA\Property()
     */
    public $description;

    /**
     * @OA\Property(
     *  property="cover",
     *  type="array",
     *  @OA\Items(ref="#/components/schemas/UpdateContentRequest")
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
     * id of tags to add to content,
     * @var array
     * @OA\Property(
     *      @OA\Items(
     *          type="string",
     *      )
     * )
     */
    public $tags;

     /**
     * live provider of the content
     * @var string
     * @OA\Property()
     */
    public $live_provider;

      /**
     * type of the content
     * @var string
     * @OA\Property()
     */
    public $type;

      /**
     * asset ID of the content
     * @var string
     * @OA\Property()
     */
    public $asset_id;

      /**
     * scheduled date of the content
     * @var string
     * @OA\Property()
     */
    public $scheduled_date;

      /**
     * article
     * @var string
     * @OA\Property()
     */
    public $article;

      /**
     * whether the content is available or not
     * @var bool
     * @OA\Property()
     */
    public $is_available;

      /**
     * newsletter position elements of the content
     * @var string
     * @OA\Property()
     */
    public $newsletter_position_elements;

      /**
     * live type of the content
     * @var string
     * @OA\Property()
     */
    public $live_type;
    public $user;

    protected function configureValidatorRules(): array
    {
        return [
            'title' => ['sometimes', 'nullable', 'string', 'max:200', 'min:1'],
            'description' => ['sometimes', 'nullable', 'string'],
            'cover.asset_id' => ['sometimes', 'nullable', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            'live_provider' => ['required_if:type,live-audio,live-video', 'string', 'in:youtube,agora'],
            'asset_id' => ['required_if:type,pdf,audio,video', 'required_if:live_provider,youtube', 'exists:assets,id', new AssetTypeRule($this->data['content']->type)],
            'price' => ['sometimes', 'nullable'],
            'price.amount' => ['sometimes', 'nullable', 'min:0', 'numeric', 'max:1000'],
            'tags' => ['sometimes'],
            'tags.*.id' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
            'tags.*.action' => ['required', 'string', 'in:add,remove'],
            'is_available' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1'],
            'scheduled_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:now'],
            'article' => ['sometimes', 'nullable', 'string'],
            'newsletter_position_elements' => ['sometimes', 'nullable', 'json'],
            'live_type' => ['sometimes', 'nullable', 'string', 'in:broadcast,interactive'],
            'type' => ['sometimes', 'string', 'in:pdf,audio,video,newsletter,live-audio,live-video'],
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
        $this->price_amount = $data['price']['amount'] ?? null;
        $this->tags = $data['tags'] ?? null;
        $this->live_type = $data['live_type'] ?? null;
        $this->live_provider = $data['live_provider'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->newsletter_position_elements = $data['newsletter_position_elements'] ?? null;
        $this->asset_id = $data['asset_id'] ?? null;
        $this->scheduled_date = $data['scheduled_date'] ?? null;
        $this->article = $data['article'] ?? null;
        $this->is_available = $data['is_available'] ?? null;
        $this->content = $data['content'] ?? null;
        $this->user = $data['user'] ?? null;
        return true;
    }
}
