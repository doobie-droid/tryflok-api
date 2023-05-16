<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\Constants\Roles;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\RevenueResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserResourceWithSensitive;
use App\Jobs\Users\NotifyFollow as NotifyFollowJob;
use App\Jobs\Users\NotifyTipping as NotifyTippingJob;
use App\Jobs\Users\SendReferralEmails as SendReferralEmailsJob;
use App\Jobs\Users\AnonymousUserTip as AnonymousUserTipJob;
use App\Jobs\Users\ExportExternalCommunity as ExportExternalCommunityJob;
use App\Models\Cart;
use App\Models\Collection;
use App\Models\Content;
use App\Models\PaymentAccount;
use App\Models\Subscription;
use App\Models\ExternalCommunity;
use App\Models\User;
use App\Models\UserTip;
use App\Models\Userable;
use App\Models\WalletTransaction;
use App\Rules\AssetType as AssetTypeRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PragmaRX\Countries\Package\Countries as PragmarxCountries;
use \Stripe\Account as StripeAccount;
use \Stripe\AccountLink as StripeAccountLink;
use \Stripe\Stripe;
use \Stripe\Customer;
use \Stripe\StripeClient;
use App\Services\Payment\Providers\Flutterwave\Flutterwave;
use App\Services\Payment\Providers\Stripe\Stripe as StripePayment;
use App\Models\Configuration;
use App\Imports\ExternalCommunitiesImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Resources\ExternalCommunityResource;
use App\DTOs\Users\Requests\ReferUsersDTO;
use App\DTOs\Users\Queries\ShowUserQueryDTO;
use App\Queries\Users\ShowUserQuery;
use App\DTOs\Users\Queries\FollowUserQueryDTO;
use App\Interactors\Users\FollowUserInteractor;
use App\Interactors\Users\UpdateBasicDataInteractor;
use App\DTOs\Users\Requests\UpdatePasswordDTO;
use App\DTOs\Users\Requests\AddItemsToWishListDTO;
use App\Interactors\Users\AddItemsToWishListInteractor;
use App\Interactors\Users\RemoveItemsFromWishListInteractor;
use App\DTOs\Users\Requests\GetNotificationsDTO;

class UserController extends Controller
{
    public function listUsers(Request $request)
    {
        try {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);
            $keyword = urldecode($request->query('keyword', ''));
            $keywords = explode(' ', $keyword);
            $keywords = array_diff($keywords, ['']);

            $max_items_count = Constants::MAX_ITEMS_LIMIT;
            $validator = Validator::make([
                'page' => $page,
                'limit' => $limit,
                'keyword' => $keyword,
            ], [
                'page' => ['required', 'integer', 'min:1'],
                'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
                'keyword' => ['sometimes', 'string', 'max:200'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $users = User::whereHas('roles', function (Builder $query) {
                $query->where('name', Roles::USER);
            });

            if (! empty($keywords)) {
                $users = $users->where(function ($query) use ($keywords) {
                    $query->where('name', 'LIKE', "%{$keywords[0]}%")
                    ->orWhere('username', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('name', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('username', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

            if ($request->user() == null || $request->user()->id == null) {
                $user_id = '';
            } else {
                $user_id = $request->user()->id;
            }

            $users = $users->with('roles', 'profile_picture')
            ->with([
                'followers' => function ($query) use ($user_id) {
                    $query->where('users.id', $user_id);
                },
                'following' => function ($query) use ($user_id) {
                    $query->where('users.id', $user_id);
                },
            ])
            ->withCount('followers', 'following')
            ->withCount('digiversesCreated')
            ->orderBy('created_at', 'asc')
            ->paginate($limit, ['*'], 'page', $page);

            return $this->respondWithSuccess('Users retrieved successfully', [
                'users' => UserResource::collection($users),
                'current_page' => (int) $users->currentPage(),
                'items_per_page' => (int) $users->perPage(),
                'total' => (int) $users->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    /**
     * @OA\Get(
     *      path="users/{id}",
     *      operationId="showUser",
     *      tags={"Users"},
     *      summary="show a single user",
     *      description="shows a single user",
     *      @OA\Response(
     *          response=200,
     *          description="User received successfully",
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
     *                           property="users",
     *                           ref="#/components/schemas/Users"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function showUser(Request $request, $id)
    {
        $user = User::where('id', $id)->orWhere('username', $id)->orWhere('email', $id)->first();

        if (is_null($user)) {
            return $this->respondBadRequest('User not found');
        }

        if ($request->user() == null || $request->user()->id == null) {
            $user_id = '';
        } else {
            $user_id = $request->user()->id;
        }

        $showUserQueryDTO = new ShowUserQueryDTO(['user_id' => $user_id]);
        $user = ShowUserQuery::execute($showUserQueryDTO);
   
        return $this->respondWithSuccess('User retrieved successfully', [
            'user' => new UserResource($user),
        ]);
    }

    /**
     * @OA\Post(
     *      path="account/referrer",
     *      operationId="addRerrer",
     *      tags={"Account"},
     *      summary="add a referrer",
     *      description="adds a referrer",
     *      @OA\Response(
     *          response=200,
     *          description="Login successful",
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

    public function addReferrer(Request $request)
    {
        $referrer = User::where('email', $request->username)->orWhere('username', $request->username)->first();
        if (is_null($referrer)) {
            return $this->respondBadRequest('User not found! Please provide a valid username or email');
        }

        if ($referrer->id === $request->user()->id) {
            return $this->respondBadRequest('You cannot add yourself as a referrer');
        }

        $request->user()->referrer_id = $referrer->id;
        $request->user()->save();

        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->withCount('digiversesCreated')->where('id', $request->user()->id)->first();
        return $this->respondWithSuccess('Login successful', [
            'user' => new UserResourceWithSensitive($user),
        ]);
    }

    /**
     * @OA\Post(
     *      path="account/refer",
     *      operationId="referUsers",
     *      tags={"Account"},
     *      summary="refer users",
     *      description="refers users",
     *      @OA\Response(
     *          response=200,
     *          description="referral emails have been successfully sent",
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

    public function referUsers(Request $request)
    {
        $referUsersDTO = new ReferUsersDTO($request->all());
        $user = $request->user();

        foreach( $referUsersDTO->emails as $email) {
            SendReferralEmailsJob::dispatch([
                'email' => $email,
                'referrer' => $user,
            ]);
        }
        return $this->respondWithSuccess('referral emails have been successfully sent');
    }

    /**
     * @OA\Post(
     *      path="users/{id}/follow",
     *      operationId="followUser",
     *      tags={"User"},
     *      summary="follow user",
     *      description="follow user",
     *      @OA\Response(
     *          response=200,
     *          description="You have successfully followed this user",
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
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function followUser(Request $request, $id)
    {
        if ($id === $request->user()->id) {
            return $this->respondBadRequest("You cannot follow yourself");
        }

        $user = User::where('id', $id)->first();
        if (is_null($user)) {
            return $this->respondBadRequest("User not found");
        }

        $followUserDTO = new FollowUserDTO([
            'user' => $user,
            'follower' => $request->user(),
        ]);

        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }        

        $user = User::where('id', $user->id)->eagerLoadBaseRelations($user_id)->first();

        
        return $this->respondWithSuccess('You have successfully followed this user', [
            'user' => new UserResource($user),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="users/{id}/unfollow",
     *      operationId="unFollowUser",
     *      tags={"User"},
     *      summary="unFollow user",
     *      description="unFollow user",
     *      @OA\Response(
     *          response=200,
     *          description="You have successfully unfollowed this user",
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
     *                           property="user",
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function unfollowUser(Request $request, $id)
    {
        if ($id === $request->user()->id) {
            return $this->respondBadRequest("You cannot unfollow yourself");
        }

        $user = User::where('id', $id)->first();
        if (is_null($user)) {
            return $this->respondBadRequest("User not found");
        }

        $user->followers()->detach($request->user()->id);

        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }  

        $user = User::where('id', $user->id)->eagerLoadBaseRelations()->first();

        return $this->respondWithSuccess('You have successfully unfollowed this user', [
            'user' => new UserResource($user),
        ]);
    }

     /**
     * @OA\Get(
     *      path="account/",
     *      operationId="showAccount",
     *      tags={"Account"},
     *      summary="Show Account",
     *      description="Show Account",
     *      @OA\Response(
     *          response=200,
     *          description="Account retrieved successfully",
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

    public function showAccount(Request $request)
    {
        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->withCount('digiversesCreated')->where('id', $request->user()->id)->first();
        return $this->respondWithSuccess('Account retrieved successfully', [
            'user' => new UserResourceWithSensitive($user),
        ]);
    }

    /**
     * @OA\Delete(
     *      path="account/",
     *      operationId="deleteAccount",
     *      tags={"Account"},
     *      summary="Delete Account",
     *      description="Delete Account",
     *      @OA\Response(
     *          response=200,
     *          description="Account deleted successfully",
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


    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        $request->user()->delete();
        // TO DO: mark all user's contents as unavailable
        // TO DO: ensure that subscribed users cannot renew any subscriptions if user is deleted
        return $this->respondWithSuccess('Account deleted successfully', [
            'user' => new UserResourceWithSensitive($user),
        ]);
    }

    /**
     * @OA\Put(
     *      path="account/password",
     *      operationId="updatePassword",
     *      tags={"Account"},
     *      summary="Update Password",
     *      description="Update Password",
     *      @OA\Response(
     *          response=200,
     *          description="Password changed successfully",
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

    public function updatePassword(Request $request)
    {
        $updatePasswordDTO = new UpdatePasswordDTO($request->all());
        $user = $request->user();

        if (Hash::check($updatePasswordDTO->old, $user->password)) {
            $user->password = Hash::make($updatePasswordDTO->password);
            $user->save();
            $user = User::with('roles', 'profile_picture', 'wallet', 'referrer')->withCount('digiversesCreated')->where('id', $user->id)->first();
            return $this->respondWithSuccess('Password changed successfully', ['user' => new UserResourceWithSensitive($user)]);
        } else {
            return $this->respondBadRequest('Password provided is not correct.');
        }
    }

    /**
     * @OA\Post(
     *      path="account/profile",
     *      operationId="updateBasicData",
     *      tags={"Account"},
     *      summary="Update basic data",
     *      description="Update Basic Data",
     *      @OA\Response(
     *          response=200,
     *          description="User updated successfully",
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

    public function updateBasicData(Request $request)
    {
        $user = $request->user();
        $updateBasicDataDTO = new UpdateBasicDataDTO(array_merge($request->all(), ['user' => $user]));

        if (isset($updateBasicDataDTO->username) && ! is_null($updateBasicDataDTO->username)) {
            $test_username = User::where('username', $updateBasicDataDTO->username)->first();
            if (! is_null($test_username) && $test_username->id !== $request->user()->id) {
                return $this->respondBadRequest('Username is already taken');
            }
        }

        $user = UpdateBasicDataInteractor::execute($updateBasicDataDTO);    
        $user = User::with('roles', 'profile_picture', 'wallet', 'paymentAccounts', 'referrer')->withCount('digiversesCreated')->where('id', $user->id)->first();
        return $this->respondWithSuccess('User updated successfully', [
            'user' => new UserResourceWithSensitive($user),
        ]);
    }

    /**
     * @OA\Post(
     *      path="account/wishlist",
     *      operationId="addItemToWishlist",
     *      tags={"Account"},
     *      summary="Add Item to Wishlist",
     *      description="Add Item to Wishlist",
     *      @OA\Response(
     *          response=200,
     *          description="Items successfully added to wishlist",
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

    public function addItemsToWishList(Request $request)
    {
        $addItemsToWishListDTO = new AddItemsToWishListDTO($request->all());
        $wishlist = AddItemsToWishListInteractor::execute($addItemsToWishListDTO);        

        $wishlist = Userable::where('user_id', $request->user()->id)->where('status', 'wishlist')->with('userable', 'userable.prices', 'userable.prices.continent', 'userable.prices.country', 'userable.tags', 'userable.cover')->get();

        return $this->respondWithSuccess('Items successfully added to wishlist', [
            'wishlist' => $wishlist,
        ]);
    }

    /**
     * @OA\Delete(
     *      path="account/wishlist",
     *      operationId="removeItemsFromWishlist",
     *      tags={"Account"},
     *      summary="Remove Items From Wishlist",
     *      description="Remove Items From Wishlist",
     *      @OA\Response(
     *          response=200,
     *          description="Items successfully removed from wishlist",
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

    public function removeItemsFromWishlist(Request $request)
    {
        $addItemsToWishListDTO = new AddItemsToWishListDTO($request->all());
        $wishlist = RemoveItemsFromWishListInteractor::execute($addItemsToWishListDTO);  

        $wishlist = Userable::where('user_id', $request->user()->id)->where('status', 'wishlist')->with('userable', 'userable.prices', 'userable.prices.continent', 'userable.prices.country', 'userable.tags', 'userable.cover')->get();

        return $this->respondWithSuccess('Items successfully removed from wishlist', [
            'wishlist' => $wishlist,
        ]);
    }

    /**
     * @OA\Get(
     *      path="account/wishlist",
     *      operationId="getWishlist",
     *      tags={"Account"},
     *      summary="Get Wishlist",
     *      description="Get Wishlist",
     *      @OA\Response(
     *          response=200,
     *          description="Wishlist retrieved successfully",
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

    public function getWishlist(Request $request)
    {
        $wishlist = Userable::where('user_id', $request->user()->id)->where('status', 'wishlist')->with('userable', 'userable.prices', 'userable.prices.continent', 'userable.prices.country', 'userable.tags', 'userable.cover')->get();

        return $this->respondWithSuccess('Wishlist retrieved successfully', [
            'wishlist' => $wishlist,
        ]);
    }

    /**
     * @OA\Get(
     *      path="account/revenues",
     *      operationId="listRevenues",
     *      tags={"Account"},
     *      summary="List Revenues",
     *      description="List Revenues",
     *      @OA\Response(
     *          response=200,
     *          description="Revenues retrieved successfully",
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

    public function listRevenues(Request $request)
    {
        $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
        $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;

        $revenues = $request->user()->revenues()->with('revenueable')->where('revenue_from', 'sale')->orderBy('created_at', 'desc')->paginate($limit, ['*'], 'page', $page);
        return $this->respondWithSuccess('Revenues retrieved successfully', [
            'revenues' => RevenueResource::collection($revenues),
            'current_page' => (int) $revenues->currentPage(),
            'items_per_page' => (int) $revenues->perPage(),
            'total' => (int) $revenues->total(),
        ]);
    }

    /**
     * @OA\Get(
     *      path="account/notifications",
     *      operationId="getNotifications",
     *      tags={"Account"},
     *      summary="Get Notifications",
     *      description="Get Notifications",
     *      @OA\Response(
     *          response=200,
     *          description="Notifications retrieved successfully",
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

    public function getNotifications(Request $request)
    {   
        $page = $request->query('page', 1);
        $limit = $request->query('limit', 10);

        $getNotificationsDTO = new GetNotificationsDTO([
            'page' => $page,
            'limit' => $limit,
        ]); 

        $notifications = $request->user()->notifications()->with('notifier', 'notifier.profile_picture', 'notificable')->orderBy('notifications.created_at', 'desc')
        ->paginate($getNotificationsDTO->limit, ['*'], 'page', $getNotificationsDTO->page);

        return $this->respondWithSuccess('Notifications retrieved successfully', [
            'notifications' => NotificationResource::collection($notifications),
            'current_page' => (int) $notifications->currentPage(),
            'items_per_page' => (int) $notifications->perPage(),
            'total' => (int) $notifications->total(),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="account/notifications",
     *      operationId="markAllNotificationsAsRead",
     *      tags={"Account"},
     *      summary="Mark All Notifications As Read",
     *      description="Mark All Notifications As Read",
     *      @OA\Response(
     *          response=200,
     *          description="Notifications have been successfully marked as read",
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

    public function markAllNotificationsAsRead(Request $request)
    {
        $notifications = $request->user()->notifications()->where('viewed', 0)->get();
        foreach ($notifications as $notification) {
            $notification->viewed = 1;
            $notification->save();
        }

        return $this->respondWithSuccess('Notifications have been successfully marked as read');
    }

    /**
     * @OA\Get(
     *      path="account/purchased-items",
     *      operationId="GetPurchasedItems",
     *      tags={"Account"},
     *      summary="Get Purchased Items",
     *      description="Get Purchased Items",
     *      @OA\Response(
     *          response=200,
     *          description="Items retrieved successfully",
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
    

    public function getPurchasedItems(Request $request)
    {
        $items = Userable::where('user_id', $request->user()->id)->where(function ($query) {
            $query->where('status', 'available')->orWhere('status', 'subscription-ended')->orWhere('status', 'content-deleted');
        })->with('userable', 'userable.cover', 'userable.prices', 'userable.prices.continent', 'userable.prices.country', 'userable.tags')->with('subscription')->get();

        return $this->respondWithSuccess('Items retrieved successfully', [
            'items' => $items,
        ]);
    }

    public function addItemsToCart(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'items' => ['required'],
                'items.*.id' => ['required', 'string' ],
                'items.*.type' => ['required', 'string', 'in:collection,content'],
                'items.*.quantity' => ['sometimes', 'required', 'numeric', 'min:1', 'max:1'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            foreach ($request->items as $item) {
                $itemModel = null;
                switch ($item['type']) {
                    case 'content':
                        $itemModel = Content::where('id', $item['id'])->first();
                        break;
                    case 'collection':
                        $itemModel = Collection::where('id', $item['id'])->first();
                        break;
                }
                if (is_null($itemModel)) {
                    continue;
                }
                $cartItem = Cart::where('user_id', $request->user()->id)
                ->where('cartable_id', $itemModel->id)
                ->where('cartable_type', $item['type'])->where('checked_out', 0)->first();
                if (is_null($cartItem)) {
                    Cart::create([
                        'user_id' => $request->user()->id,
                        'cartable_id' => $itemModel->id,
                        'cartable_type' => $item['type'],
                        'quantity' => array_key_exists('quantity', $item) ? $item['quantity'] : 1,
                        'status' => 'in-cart',
                    ]);
                }
            }

            $items = $request->user()->carts()->with('cartable', 'cartable.prices', 'cartable.prices.continent', 'cartable.prices.country', 'cartable.tags', 'cartable.cover')->where('checked_out', 0)->get();

            foreach ($items as $key => $item) {
                if (is_null($item->cartable)) {
                    $item->delete();
                    $items->forget($key);
                }
            }
            return $this->respondWithSuccess('Cart items added successfully', [
                'cart' => $items,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function getCartItems(Request $request)
    {
        try {
            $items = $request->user()->carts()->with('cartable', 'cartable.cover', 'cartable.prices', 'cartable.prices.continent', 'cartable.prices.country', 'cartable.tags')->where('checked_out', 0)->get();

            return $this->respondWithSuccess('Cart items retrieved successfully', [
                'cart' => $items,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function removeItemsFromCart(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'items' => ['required'],
                'items.*.id' => ['required', 'string' ],
                'items.*.type' => ['required', 'string', 'in:collection,content'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            foreach ($request->items as $item) {
                $itemModel = null;
                switch ($item['type']) {
                    case 'content':
                        $itemModel = Content::where('id', $item['id'])->first();
                        break;
                    case 'collection':
                        $itemModel = Collection::where('id', $item['id'])->first();
                        break;
                }
                if (is_null($itemModel)) {
                    continue;
                }
                $cartItem = Cart::where('user_id', $request->user()->id)
                ->where('cartable_id', $itemModel->id)
                ->where('cartable_type', $item['type'])->where('checked_out', 0)->first();
                if (! is_null($cartItem)) {
                    $cartItem->delete();
                }
            }

            $items = $request->user()->carts()->with('cartable', 'cartable.cover', 'cartable.prices', 'cartable.prices.continent', 'cartable.prices.country', 'cartable.tags')->where('checked_out', 0)->get();

            return $this->respondWithSuccess('Cart items deleted successfully', [
                'cart' => $items,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function generateAuthOtp(Request $request)
    {
        try {
            //otp lasts only two minutes
            $otp = $request->user()->otps()->create([
                'purpose' => 'authentication',
                'code' => Str::random(10),
                'expires_at' => now()->addSeconds(60),
            ]);

            return $this->respondWithSuccess('Otp retrieved successfully', [
                'otp' => $otp,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function getPayouts(Request $request)
    {
        try {
            $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
            $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;

            $payouts = $request->user()->payouts()->orderBy('created_at', 'desc')->paginate($limit, ['*'], 'page', $page);
            return $this->respondWithSuccess('Payouts retrieved successfully', [
                'payouts' => $payouts,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function addPaymentAccount(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'provider' => ['required', 'string', 'in:manual,flutterwave'],
                'identifier' => ['required', 'string'],
                'country_code' => ['required', 'string'],
                'currency_code' => ['required', 'string'],
                'bank_code' => ['string', 'required_if:provider,flutterwave'],
                'bank_name' => ['string', 'required_if:provider,flutterwave,manual'],
                'branch_code' => ['string', 'required_if:country_code,GH,UG,TZ'],
                'branch_name' => ['string','required_if:country_code,GH,UG,TZ'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            //make sure a valid country code was supplied
            $countries = new PragmarxCountries;
            $country = $countries->where('cca2', $request->country_code)->first();
            if (is_null($country)) {
                return $this->respondBadRequest('Invalid country code supplied');
            }
            //make sure a valid currency code was supplied
            $validCurrency = false;
            foreach ($countries->where('cca2', $request->country_code)->first()->currencies as $currency) {
                if ($request->currency_code === $currency) {
                    $validCurrency = true;
                    break;
                }
            }
            if (! $validCurrency) {
                return $this->respondBadRequest('Invalid currency code supplied');
            }

            if ($request->provider === 'flutterwave' && in_array($request->country_code, ['GH', 'UG', 'TZ'])) {
                $validator = Validator::make($request->all(), [
                    'branch_code' => ['string', 'required'],
                    'branch_name' => ['string', 'required'],
                ]);

                if ($validator->fails()) {
                    return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
                }
            }

            $accountData = [
                'identifier' => $request->identifier,
                'provider' => $request->provider,
                'country_code' => $request->country_code,
                'currency_code' => $request->currency_code,
            ];

            if (! is_null($request->bank_name)) {
                $accountData['bank_name'] = $request->bank_name;
            }

            if (! is_null($request->bank_code)) {
                $accountData['bank_code'] = $request->bank_code;
            }

            if (! is_null($request->branch_code)) {
                $accountData['branch_code'] = $request->branch_code;
            }

            if (! is_null($request->branch_name)) {
                $accountData['branch_name'] = $request->branch_name;
            }

            $paymentAccount = $request->user()->paymentAccounts()->create($accountData);

            return $this->respondWithSuccess('Payoutment account created successfully', [
                'payment_account' => $paymentAccount,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function addStripePaymentAccount(Request $request)
    {
        try {
            $user = User::where('id', $request->query('id'))->first();
            $country = strtoupper($request->query('country', 'US'));
            if (is_null($user)) {
                return $this->respondBadRequest('User does not exist');
            }

            $allowed_country_codes = ['us', 'gb', 'ca', 'au', 'fr', 'in'];
            if (! in_array(strtolower($country), $allowed_country_codes)) {
                return $this->respondBadRequest('Country is not supported for Stripe Payouts. Permitted countries are United States (US), United Kingdom (GB), Canada (CA), Australia (AU), India (IN), and France (FR)');
            }

            $countries = new PragmarxCountries;
            $currency = '';
            if ($countries->where('cca2', $country)->count() === 0) {
                return $this->respondBadRequest('Invalid country code supplied');
            }
            foreach ($countries->where('cca2', $country)->first()->currencies as $countryCurrency) {
                $currency = $countryCurrency;
                break;
            }

            //first check if user already has stripe setup
            $stripeAccount = $user->paymentAccounts()->where('provider', 'stripe')->first();
            Stripe::setApiKey(config('payment.providers.stripe.secret_key'));
            if (is_null($stripeAccount)) {
                $account = StripeAccount::create([
                    'country' => $country,
                    'type' => 'express',
                    'email' => $user->email,
                ]);

                $accountData = [
                    'identifier' => $account->id,
                    'provider' => 'stripe',
                    'country_code' => $country,
                    'currency_code' => $currency,
                ];
                $stripeAccount = $user->paymentAccounts()->create($accountData);
            } else {
                if ($country !== $stripeAccount->country_code) {
                    //delete the account
                    $stripe = new StripeClient(config('payment.providers.stripe.secret_key'));
                    $stripe->accounts->delete($stripeAccount->identifier, []);
                    //create a new one
                    $account = StripeAccount::create([
                        'country' => $country,
                        'type' => 'express',
                        'email' => $user->email,
                    ]);
                    //update payment account id
                    $stripeAccount->identifier = $account->id;
                    $stripeAccount->country_code = $country;
                    $stripeAccount->currency_code = $currency;
                    $stripeAccount->save();
                }
            }

            $account_links = StripeAccountLink::create([
                'account' => $stripeAccount->identifier,
                'refresh_url' => config('flok.backend_url') . 'api/v1/payments/stripe/connect?id=' . $user->id . '&country=' . $country,
                'return_url' => config('flok.frontend_url'),
                'type' => 'account_onboarding',
            ]);

            return redirect()->to($account_links->url);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }


    public function getPaymentAccount(Request $request)
    {
        try {
            return $this->respondWithSuccess('Payoutment accounts retrieved successfully', [
                'payment_accounts' => $request->user()->paymentAccounts()->get(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function removePaymentAccount(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'accounts' => ['required'],
                'accounts.*' => ['required', 'string', 'exists:payment_accounts,id'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            foreach ($request->accounts as $account_id) {
                $accountModel = PaymentAccount::where('id', $account_id)->where('user_id', $request->user()->id)->first();
                $accountModel->delete();
            }

            return $this->respondWithSuccess('Payoutment accounts deleted successfully', [
                'payment_accounts' => $request->user()->paymentAccounts()->get(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function tipUser(Request $request, $id)
    {
        try {
            $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
                'amount_in_flk' => ['required', 'numeric', 'min:1', 'max:1000000'],
                'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'originating_content_id' => ['sometimes', 'nullable', 'string', 'exists:contents,id,deleted_at,NULL'],
                'originating_client_source' => ['sometimes', 'nullable', 'string', 'in:web,ios,android'],
                'originating_currency' => ['sometimes', 'nullable', 'string'],
                'tip_frequency' => ['sometimes', 'nullable', 'string', 'in:one-off,daily,weekly,monthly'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            if ($id === $request->user()->id) {
                return $this->respondBadRequest("You cannot tip yourself");
            }

            if ((float) $request->user()->wallet->balance < (float) $request->amount_in_flk) {
                return $this->respondBadRequest("You do not have enough Flok cowries to send {$request->amount_in_flk} FLK");
            }
            DB::beginTransaction();
            $userToTip = User::where('id', $id)->first();
            $amount_in_dollars = bcdiv($request->amount_in_flk, 100, 6);
            $newWalletBalance = bcsub($request->user()->wallet->balance, $request->amount_in_flk, 2);
            $transaction = WalletTransaction::create([
                'wallet_id' => $request->user()->wallet->id,
                'amount' => $request->amount_in_flk,
                'balance' => $newWalletBalance,
                'transaction_type' => 'deduct',
                'details' => "You gifted @{$userToTip->username} {$request->amount_in_flk} Flok Cowries",
            ]);
            $transaction->payments()->create([
                'payer_id' => $request->user()->id,
                'payee_id' => $userToTip->id,
                'amount' => $amount_in_dollars,
                'payment_processor_fee' => 0,
                'provider' => 'wallet',
                'provider_id' => $transaction->id,
            ]);
            $request->user()->wallet->balance = $newWalletBalance;
            $request->user()->wallet->save();

            $platform_charge = Constants::TIPPING_CHARGE;
            if ($userToTip->user_charge_type === 'non-profit') {
                $platform_charge = Constants::TIPPING_CHARGE;
            }
            $platform_share = bcmul($amount_in_dollars, $platform_charge, 6);
            $creator_share = bcmul($amount_in_dollars, 1 - $platform_charge, 6);

            $originating_currency = '';
            $originating_content_id = '';
            $originating_client_source = '';
            $revenue = $userToTip->revenues()->create([
                'revenueable_type' => 'user',
                'revenueable_id' => $userToTip->id,
                'amount' => $amount_in_dollars,
                'payment_processor_fee' => 0,
                'platform_share' => $platform_share,
                'benefactor_share' => $creator_share,
                'referral_bonus' => 0,
                'revenue_from' => 'tip',
                'added_to_payout' => 1,
            ]);

            if ( ! is_null($request->originating_currency)) {
                $originating_currency = $request->originating_currency;
                $revenue->originating_currency = $originating_currency;
            }

            if ( ! is_null($request->originating_content_id)) {
                $originating_content_id = $request->originating_content_id;
                $revenue->originating_content_id = $originating_content_id;
            }

            if ( ! is_null($request->originating_client_source)) {
                $originating_client_source = $request->originating_client_source;
                $revenue->originating_client_source = $originating_client_source;
            }

            $revenue->save();

            if (! is_null($revenue->originating_content_id)) {
                $content_tip_count = $userToTip->revenues()->where('originating_content_id', $revenue->originating_content_id)->where('revenue_from', 'tip')->count();
                
                try {
                    $websocket_client = new \WebSocket\Client(config('services.websocket.url'));
                    $websocket_client->text(json_encode([
                        'event' => 'app-update-number-of-tips-for-content',
                        'source_type' => 'app',
                        'content_id' => $revenue->originating_content_id,
                        'tips_count' => $content_tip_count
                    ]));
                    $websocket_client->close();
                } catch (\Exception $exception) {
                    Log::error($exception);
                }
            }

            $creator_share_in_flk = $creator_share * 100;
            $newWalletBalance = bcadd($userToTip->wallet->balance, $creator_share_in_flk, 2);
            $transaction = WalletTransaction::create([
                'wallet_id' => $userToTip->wallet->id,
                'amount' => $creator_share_in_flk,
                'balance' => $newWalletBalance,
                'transaction_type' => 'fund',
                'details' => "@{$request->user()->username} gifted you {$creator_share_in_flk} Flok Cowries",
            ]);
            $userToTip->wallet->balance = $newWalletBalance;
            $userToTip->wallet->save();
            DB::commit();

            $userTip = UserTip::where('tipper_user_id', $request->user()->id)->where('tippee_user_id', $userToTip->id)->where('is_active', 1)->first();            
            if(! is_null($request->tip_frequency) && $request->tip_frequency != 'one-off' && is_null($userTip))
            {
                $userTip = UserTip::create([
                    'tipper_user_id' => $request->user()->id,
                    'tipper_email' => $request->user()->email,
                    'tippee_user_id' => $userToTip->id,
                    'amount_in_flk' => $request->amount_in_flk,
                    'tip_frequency' => $request->tip_frequency,
                    'originating_currency' => $originating_currency,
                    'originating_client_source' => $originating_client_source,
                    'originating_content_id' => $originating_content_id,
                    'last_tip' => now(),
                    'provider' => 'wallet',
                ]);
            }
            NotifyTippingJob::dispatch([
                'tipper' => $request->user(),
                'tippee' => $userToTip,
                'amount_in_flk' => $creator_share_in_flk,
                'wallet_transaction' => $transaction,
                'tipper_email' => '',
            ]);

            return $this->respondWithSuccess('User has been tipped successfully');
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function showDashboardDetails(Request $request)
    {
        try {
            $subcribers_graph_start_date = $request->query('subscribers_graph_start_date', now()->startOfMonth());
            $subcribers_graph_end_date = $request->query('subscribers_graph_end_date', now()->endOfMonth());

            $validator = Validator::make([
                'subscribers_graph_start_date' => $subcribers_graph_start_date,
                'subscribers_graph_end_date' => $subcribers_graph_end_date,
            ], [
                'subscribers_graph_start_date' => ['required', 'date'],
                'subscribers_graph_end_date' => ['required', 'date', 'after_or_equal:subscribers_graph_start_date'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            // get all subscribers
            $digiverses = $request->user()->digiversesCreated()->withCount('subscriptions')->get();
            $total_subscribers_count = 0;
            foreach ($digiverses as $digiverse) {
                $total_subscribers_count = $total_subscribers_count + $digiverse->subscriptions_count;
            }

            // month subscribers
            $digiverses = $request->user()->digiversesCreated()->withCount([
                'subscriptions' => function ($query) {
                    $query->whereDate('created_at', '>=', now()->startOfMonth());
                },
            ])->get();
            $month_subscribers_count = 0;
            foreach ($digiverses as $digiverse) {
                $month_subscribers_count = $month_subscribers_count + $digiverse->subscriptions_count;
            }

            // subscription graph
            $digiverse_ids = $request->user()->digiversesCreated()->pluck('id');
            $subscriptions = Subscription::select(DB::raw('count(id) as subscribers_count, date(created_at) as created_date'))
                                            ->whereDate('created_at', '>=', $subcribers_graph_start_date)
                                            ->whereDate('created_at', '<=', $subcribers_graph_end_date)
                                            ->where('subscriptionable_type', 'collection')
                                            ->whereIn('subscriptionable_id', $digiverse_ids)
                                            ->groupBy('created_date')
                                            ->get()->toArray();

            $subscription_graph = null;
            foreach ($subscriptions as $instance) {
                $subscription_graph[$instance['created_date']] = $instance['subscribers_count'];
            }

            return $this->respondWithSuccess('Dashboard details retrieved successfully', [
                'total_tips' => $request->user()->revenues()->where('revenue_from', 'tip')->sum('benefactor_share'),
                'month_tips' => $request->user()->revenues()->where('revenue_from', 'tip')->whereDate('created_at', '>=', now()->startOfMonth())->sum('benefactor_share'),
                'total_sales' => $request->user()->revenues()->where('revenue_from', 'sale')->sum('benefactor_share'),
                'month_sales' => $request->user()->revenues()->where('revenue_from', 'sale')->whereDate('created_at', '>=', now()->startOfMonth())->sum('benefactor_share'),
                'total_subscribers' => $total_subscribers_count,
                'month_subscribers' => $month_subscribers_count,
                'subscription_graph' => $subscription_graph,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function anonymousUserTip(Request $request)
    {
        try{
            $validator = Validator::make($request->all(), [
                'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'provider' => ['required', 'string', 'in:flutterwave,stripe'],
                'provider_response' => ['required'],
                'provider_response.transaction_id' => ['required_if:provider,flutterwave'],
                'provider_response.id' => ['required_if:provider,stripe', 'string'],
                'amount_in_cents' => ['required_if:provider,stripe', 'integer'],
                'expected_flk_amount' => ['required', 'integer', 'min:1'],
                'originating_content_id' => ['sometimes', 'nullable', 'string', 'exists:contents,id,deleted_at,NULL'],
                'originating_client_source' => ['sometimes', 'nullable', 'string', 'in:web,ios,android'],
                'originating_currency' => ['sometimes', 'nullable', 'string'],
                'tip_frequency' => ['sometimes', 'nullable', 'string', 'in:one-off,daily,weekly,monthly'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            Log::info("Anonymous tipping began");
            $payment_verified = false;
            $amount_in_dollars = 0;
            $fee = 0;
            $expected_flk_based_on_amount = 0;
            $provider_id = '';
            $card_token = '';
            $customer_id = '';
            $naira_to_dollar = Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();

            switch ($request->provider) {
                case 'flutterwave':
                    $flutterwave = new Flutterwave;
                    $req = $flutterwave->verifyTransaction($request->provider_response['transaction_id']);
                    if (($req->status === 'success' && $req->data->status === 'successful')) {
                        $amount_in_dollars = bcdiv($req->data->amount, $naira_to_dollar->value, 2);
                        $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $fee = bcdiv($req->data->app_fee, $naira_to_dollar->value, 2);
                        $provider_id = $req->data->id;
                        $card_token = $req->data->card->token;
                        $payment_verified = true;
                    }
                    break;
                case 'stripe':
                    $stripe = new StripePayment;
                    $amount_in_dollars = bcdiv($request->amount_in_cents, 100, 2);
                    $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;

                    //create a customer
                    $customer = $stripe->createCustomer($request->provider_response['id'], $request->email );
                    // Charge the Customer instead of the card:
                    $charge = $stripe->createCharge($request->amount_in_cents, 'usd', $customer->id);
                    if ($charge->status === 'succeeded')
                    {
                        $customer_id = $customer->id;
                        $fee = bcdiv(bcadd(bcmul(0.029, $charge->amount, 2), 30, 2), 100, 2); //2.9% + 30c convert to dollar
                        $amount_in_dollars = bcdiv($charge->amount, 100, 2);
                        $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;
                        $provider_id = $charge->id;
                        $payment_verified = true;
                    }                 
                    break;
                default:
                    return $this->respondBadRequest('Invalid provider specified');
            }

            if (!$payment_verified) {
                return $this->respondBadRequest('Payment provider did not verify payment');
            }

            AnonymousUserTipJob::dispatch([
                'email' => $request->email,
                'card_token' => $card_token,
                'customer_id' => $customer_id,
                'tippee_id' => $request->id,
                'provider' => $request->provider,
                'provider_id' => $provider_id,
                'amount' => $amount_in_dollars,
                'flk' => $actual_flk_based_on_amount,
                'fee' => $fee,
                'originating_currency' => $request->originating_currency,
                'originating_content_id' => $request->originating_content_id,
                'originating_client_source' => $request->originating_client_source,
                'tip_frequency' => $request->tip_frequency,
                'last_tip' => '',
            ]);            
            Log::info("Anonymous tipping was successful");
            return $this->respondWithSuccess('User has been tipped successfully');
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
    
    public function joinExternalCommunity(Request $request, $id) 
    {
        try {
            $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
                'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'name' => ['sometimes', 'nullable', 'string'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $externalCommunity = ExternalCommunity::where('user_id', $request->id)->where('email', $request->email)->first();
            if (is_null($externalCommunity))
            {
                ExternalCommunity::create([
                    'user_id' => $request->id,
                    'email' => $request->email,
                    'name' => $request->name,
                ]);
            }
            return $this->respondWithSuccess('Community joined successfully');           

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        } 
    }
    
    public function leaveExternalCommunity(Request $request, $id)
    {
        try {
            $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
                'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'email' => ['required', 'string', 'email', 'max:255'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            //make sure email matches
            $externalCommunity = ExternalCommunity::where('user_id', $request->id)->where('email', $request->email)->first();
            if (is_null($externalCommunity))
            {
                return $this->respondBadRequest('You cannot leave this community because your email does not match');
            }
            $externalCommunity->delete();
            return $this->respondWithSuccess('Community left successfully');           

        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
    
    public function importExternalCommunity(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'file' => ['required', 'max:102400', 'mimetypes:text/csv,application/csv,text/comma-separated-values'], // 100MB,
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            Excel::import(new ExternalCommunitiesImport($request->user()->id), $request->file);

            return $this->respondWithSuccess('Community imported successfully');
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    /**
     * @OA\Get(
     *      path="external-community/exports",
     *      operationId="exportExternalCommunity",
     *      tags={"ExternalCommunity"},
     *      summary="Export External Community",
     *      description="Export External Community",
     *      @OA\Response(
     *          response=200,
     *          description="Community exported successfully",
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
     *                           property="external-community",
     *                           ref="#/components/schemas/ExternalCommunity"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    
    public function exportExternalCommunity(Request $request)
    {
        ExportExternalCommunityJob::dispatch([
            'user' => $request->user(),
        ]);
        return $this->respondWithSuccess('Community exported successfully');
    }

    public function cancelRecurrentTipping(Request $request, $id)
    {
        try {
            $validator = Validator::make(array_merge($request->all(), ['id' => $id]), [
                'id' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'email' => ['sometimes', 'string', 'email', 'max:255', 'exists:user_tips,tipper_email'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $userTip = '';
            if ($request->user() == null && $request->email == null) {
                return $this->respondBadRequest('Invalid or missing email field');
            }
    
            if ($request->user() != null) {
                $user_id = $request->user()->id;
                $userTip = UserTip::where('tipper_user_id', $user_id)->where('tippee_user_id', $request->id)->where('is_active', 1)->first();
            }
            if ($request->email != null) {
                $email = $request->email;
                $userTip = UserTip::where('tipper_email', $email)->where('tippee_user_id', $request->id)->where('is_active', 1)->first();
            }
            
            if (is_null($userTip))
            {
                return $this->respondBadRequest('You cannot cancel this tip because you did not create it');
            }

            $userTip->is_active = 0;
            $userTip->save();

            return $this->respondWithSuccess('recurrent tipping cancelled successfully');
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    /**
     * @OA\Get(
     *      path="external-community",
     *      operationId="listExternalCommunity",
     *      tags={"ExternalCommunity"},
     *      summary="List External Community",
     *      description="List External Community",
     *      @OA\Response(
     *          response=200,
     *          description="community retrieved successfully",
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
     *                           property="external-community",
     *                           ref="#/components/schemas/ExternalCommunity"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function listExternalCommunity(Request $request) 
    {
        $page = $request->query('page', 1);
        $limit = $request->query('limit', 10);
        
        $externalCommunity = $request->user()->externalCommunities()->with('owner')
        ->paginate($limit, ['*'], 'page', $page);

        return $this->respondWithSuccess('community retrieved successfully', [
            'externalCommunity' => ExternalCommunityResource::collection($externalCommunity),
            'current_page' => (int) $externalCommunity->currentPage(),
            'items_per_page' => (int) $externalCommunity->perPage(),
            'total' => (int) $externalCommunity->total(),
        ]);
    }
}
