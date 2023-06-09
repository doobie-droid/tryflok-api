<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Content;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Interactors\Reviews\CreateReviewInteractor;
use App\DTOs\Reviews\Requests\CreateReviewDTO;

class ReviewController extends Controller
{
    /**
     * @OA\Post(
     *      path="reviews/{id}",
     *      operationId="createReviews",
     *      tags={"reviews"},
     *      summary="create reviews",
     *      description="create reviews",
     *      @OA\Response(
     *          response=200,
     *          description="Review recorded successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="review",
     *                           ref="#/components/schemas/Review"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function create(Request $request)
    {
        $itemModel = null;

        switch ($request->type) {
            case 'content':
                $itemModel = Content::where('id', $request->id)->first();
                break;
            case 'collection':
                $itemModel = Collection::where('id', $request->id)->first();
                break;
            case 'review':
                $itemModel = Review::where('id', $request->id)->first();
                break;
        }

        if (is_null($itemModel)) {
            return $this->respondBadRequest('Invalid public ID supplied for ' . ucfirst($request->type));
        }

        $createReviewDTO = new CreateReviewDTO(array_merge($request->all(), ['itemModel' => $itemModel]));
        $review = CreateReviewInteractor::execute($createReviewDTO);

        return $this->respondWithSuccess('Review recorded successfully', [
            'review' => $review,
        ]);
    }

    /**
     * @OA\Get(
     *      path="reviews",
     *      operationId="listReviews",
     *      tags={"reviews"},
     *      summary="list reviews",
     *      description="list reviews",
     *      @OA\Response(
     *          response=200,
     *          description="Reviews retrieved successfully",
     *          content={
     *              @OA\MediaType(
     *                  mediaType="application/json",
     *                  @OA\Schema(
     *                      @OA\Property(
     *                         property="status",
     *                         type="string",
     *                         description="The response status - error or success"
     *                     ),
     *                     @OA\Property(
     *                         property="message",
     *                         type="string",
     *                         description="The response message"
     *                     ),
     *                     @OA\Property(
     *                         property="data",
     *                         type="object",
     *                         description="The response data",
     *                         @OA\Property(
     *                           property="review",
     *                           ref="#/components/schemas/Review"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function listReviews(Request $request, $id)
    {
        $review = Review::where('id', $id)->first();
        if (is_null($review)) {
            return $this->respondBadRequest('Invalid review ID supplied');
        }
        $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
        $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;
        if ($limit > Constants::MAX_ITEMS_LIMIT) {
            $limit = Constants::MAX_ITEMS_LIMIT;
        }

        $reviews = $review->reviews()->with('user', 'user.profile_picture', 'user.roles')
        ->orderBy('created_at', 'desc')
        ->paginate($limit, ['*'], 'page', $page);
        return $this->respondWithSuccess('Reviews retrieved successfully', [
            'reviews' => $reviews,
        ]);
    }
}
