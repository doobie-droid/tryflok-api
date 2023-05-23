<?php

namespace App\DTOs\Reviews\Requests;

use App\DTOs\DTOInterface;
use App\DTOs\DTOAbstract;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Schema(
 *      title="Create Review Request",
 *      description="create Review",
 *      type="object",
 *      required={"id", "type", "rating", "comment"},
 *      schema="CreateReviewRequest"
 * )
 */
class CreateReviewDTO extends DTOAbstract implements DTOInterface
{
     /**
     * type of the reviewable either content, collection or review
     * @var string
     * @OA\Property()
     */
    public $type;

     /**
     * rating of the review from 1 to 5
     * @var string
     * @OA\Property()
     */
    public $rating;

    /**
     * comment of the review
     * @var string
     * @OA\Property()
     */
    public $comment;

     /**
     * id of the reviewable either content, collection or review
     * @var int
     * @OA\Property()
     */
    public $id;
    public $itemModel;


    protected function configureValidatorRules(): array
    {
        return [
            'id' => ['required', 'string' ],
            'type' => ['required', 'string', 'in:content,collection,review'],
            'rating' => ['required_without:comment', 'numeric', 'min:1', 'max:5'],
            'comment' => ['required_without:rating', 'string' ],
        ];
    }

    protected function configureValidationMessages(): array
    {
        return [];
    }

    protected function map(array $data): bool
    {
        $this->id = $data['id'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->rating = $data['rating'] ?? null;
        $this->comment = $data['comment'] ?? null;
        $this->itemModel = $data['itemModel'] ?? null;
        return true;
    }
}
