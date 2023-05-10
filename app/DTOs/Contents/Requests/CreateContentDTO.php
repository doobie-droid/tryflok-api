<?php

namespace App\DTOs\Contents\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use App\Enums;
use App\Rules\AssetType as AssetTypeRule;
use App\Rules\SumCheck as SumCheckRule;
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
     *ID of digiverse
     * @var string
     * @OA\Property()
     */
    public $digiverse_id;

    /**
     *digiverse
     * @var string
     * @OA\Property()
     */
    public $digiverse;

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
     * whether the content is challenge or not
     * @var bool
     * @OA\Property()
     */
    public $is_challenge;

      /**
     * pot size of the content
     * @var string
     * @OA\Property()
     */
    public $pot_size;

      /**
     * minimum contribution of the content
     * @var string
     * @OA\Property()
     */
    public $minimum_contribution;

      /**
     * moderator share of the content
     * @var string
     * @OA\Property()
     */
    public $moderator_share;

      /**
     * loser share of the content
     * @var string
     * @OA\Property()
     */
    public $loser_share;

      /**
     * winner share of the content
     * @var string
     * @OA\Property()
     */
    public $winner_share;

      /**
     * contestants of the content
     * @var string
     * @OA\Property()
     */
    public $contestants;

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
            'title' => ['required', 'string', 'max: 200'],
            'description' => ['required', 'string'],
            'digiverse_id' => ['required', 'exists:collections,id,deleted_at,NULL'],
            'cover.asset_id' => ['required_if:type,pdf,audio,video,newsletter', 'string', 'exists:assets,id', new AssetTypeRule('image')],
            'price' => ['required'],
            'price.amount' => ['required', 'min:0', 'numeric', 'max:1000'],
            'tags' => ['sometimes'],
            'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
            'live_provider' => ['required_if:type,live-video,live-audio', 'string', 'in:youtube,agora'],
            'type' => ['required', 'string', 'in:pdf,audio,video,newsletter,live-audio,live-video'],
            'asset_id' => ['required_if:type,pdf,audio,video', 'required_if:live_provider,youtube', 'nullable', 'exists:assets,id', new AssetTypeRule($this->data['type'])],
            'scheduled_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:now'],
            'article' => ['required_if:type,newsletter', 'string'],
            'is_challenge' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1'],
            'pot_size' => ['required_if:is_challenge,1', 'integer', 'min:0'],
            'minimum_contribution' => ['required_if:is_challenge,1', 'integer', 'min:10'],
            'moderator_share' => ['required_if:is_challenge,1', 'integer', 'max:10', 'min:0'],
            'loser_share' => ['required_if:is_challenge,1', 'integer', 'max:50', 'min:0'],
            'winner_share' => ['required_if:is_challenge,1', 'integer', 'max:100', 'min:45', 'gte:loser_share', new SumCheckRule(['moderator_share', 'loser_share'], 100)],
            'contestants' => ['required_if:is_challenge,1', 'size:2'],
            'contestants.*' => ['required_if:is_challenge,1', 'string', 'distinct', 'exists:users,id,deleted_at,NULL', "not_in:{$this->data['user']->id}"],
            'newsletter_position_elements' => ['sometimes', 'nullable', 'json'],
            'live_type' => ['sometimes', 'nullable', 'string', 'in:broadcast,interactive'],
            'contestants.*.not_in' => 'You cannot make yourself a contestant',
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
        $this->live_type = $data['live_type'] ?? null;
        $this->live_provider = $data['live_provider'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->newsletter_position_elements = $data['newsletter_position_elements'] ?? null;
        $this->contestants = $data['contestants'] ?? null;
        $this->winner_share = $data['winner_share'] ?? null;
        $this->loser_share = $data['loser_share'] ?? null;
        $this->moderator_share = $data['moderator_share'] ?? null;
        $this->asset_id = $data['asset_id'] ?? null;
        $this->scheduled_date = $data['scheduled_date'] ?? null;
        $this->article = $data['article'] ?? null;
        $this->is_challenge = $data['is_challenge'] ?? null;
        $this->pot_size = $data['pot_size'] ?? null;
        $this->minimum_contribution = $data['minimum_contribution'] ?? null;
        $this->user = $data['user'] ?? null;
        return true;
    }
}
