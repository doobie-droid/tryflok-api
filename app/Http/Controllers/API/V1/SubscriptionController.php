<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\DTOs\Subscriptions\Requests\ToggleAutoRenewDTO;

class SubscriptionController extends Controller
{
    /**
     * @OA\Get(
     *      path="account/subscriptions",
     *      operationId="listSubscriptions",
     *      tags={"tags"},
     *      summary="list subscriptions",
     *      description="list subscriptions",
     *      @OA\Response(
     *          response=200,
     *          description="Subscriptions retrieved successfully",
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
     *                           property="account",
     *                           ref="#/components/schemas/Account"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function getUserSubscriptions(Request $request)
    {
        $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
        $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;
        if ($limit > Constants::MAX_ITEMS_LIMIT) {
            $limit = Constants::MAX_ITEMS_LIMIT;
        }
        $user_id = $request->user()->id;
        $subscriptions = Subscription::with('subscriptionable', 'subscriptionable.cover', 'subscriptionable.prices', 'subscriptionable.prices.continent', 'subscriptionable.prices.country', 'subscriptionable.tags', 'subscriptionable.owner')->where('status', 'active')->whereHas('userable', function (Builder $query) use ($user_id) {
            $query->where('user_id', $user_id);
        })->get();

        return $this->respondWithSuccess('Subscriptions retrieved successfully', [
            'subscriptions' => $subscriptions,
        ]);
    }

    /**
     * @OA\Get(
     *      path="subscriptions/{id}",
     *      operationId="toggleAutoRenew",
     *      tags={"subscription"},
     *      summary="toggle auto renew for subscriptions",
     *      description="toggle auto renew for subscriptions",
     *      @OA\Response(
     *          response=200,
     *          description="Subscription updated successfully",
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
     *                           property="account",
     *                           ref="#/components/schemas/Account"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function toggleAutorenew(Request $request, $id)
    {
        $toggleAutoRenewDTO = new ToggleAutoRenewDTO(array_merge($request->all(), ['id' => $id]));

        $user_id = $request->user()->id;
        $subscription = Subscription::with('subscriptionable', 'subscriptionable.cover', 'subscriptionable.owner', 'subscriptionable.prices', 'subscriptionable.prices.continent', 'subscriptionable.prices.country', 'subscriptionable.tags')->where('id', $id)->whereHas('userable', function (Builder $query) use ($user_id) {
            $query->where('user_id', $user_id);
        })->first();

        if (is_null($subscription)) {
            return $this->respondBadRequest('You do not have permission to update this subscription');
        }

        if (isset($request->auto_renew) && ! is_null($request->auto_renew)) {
            $subscription->auto_renew = $request->auto_renew;
        }

        $subscription->save();

        return $this->respondWithSuccess('Subscription updated successfully', [
            'subscription' => $subscription,
        ]);
    }
}
