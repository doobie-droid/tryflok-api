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
use App\DTOs\Users\Requests\UpdateBasicDataDTO;
use App\Interactors\Users\UpdateBasicDataInteractor;
use App\DTOs\Users\Requests\UpdatePasswordDTO;
use App\DTOs\Users\Requests\AddItemsToWishListDTO;
use App\Interactors\Users\AddItemsToWishListInteractor;
use App\Interactors\Users\RemoveItemsFromWishListInteractor;
use App\DTOs\Users\Requests\GetNotificationsDTO;
use App\DTOs\Users\Requests\ImportExternalCommunityDTO;
use App\DTOs\Users\Requests\LeaveExternalCommunityDTO;
use App\DTOs\Users\Requests\JoinExternalCommunityDTO;
use App\Interactors\Users\JoinExternalCommunityInteractor;
use App\DTOs\Users\Requests\AnonymousUserTipDTO;
use App\DTOs\Users\Requests\ListUsersDTO;
use App\Queries\Users\ListUsersQuery;
use App\Interactors\Users\AddPaymentAccountInteractor;
use App\DTOs\Users\Requests\AddPaymentAccountDTO;
use App\DTOs\Users\Requests\RemovePaymentAccountDTO;
use App\DTOs\Users\Requests\TipUserDTO;
use App\Interactors\Users\TipUserInteractor;
use App\DTOs\Users\Requests\CancelRecurrentTippingDTO;
use App\DTOs\Users\Requests\ShowDashboardDetailsDTO;
use App\Queries\Users\ShowDashboardDetailsQuery;

class UserController extends Controller
{
    /**
     * @OA\Get(
     *      path="users/",
     *      operationId="generateAuthOtp",
     *      tags={"Users"},
     *      summary="List Users",
     *      description="List Users",
     *      @OA\Response(
     *          response=200,
     *          description="Users retrieved successfully",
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

    public function listUsers(Request $request)
    {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);
            $keyword = urldecode($request->query('keyword', ''));
            
            $listUsersDTO = new ListUsersDTO([
                'page' => $page,
                'limit' => $limit,
                'keyword' => $keyword,
            ]);

            $users = ListUsersQuery::execute($listUsersDTO);            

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
            ->paginate($listUsersDTO->limit, ['*'], 'page', $listUsersDTO->page);

            return $this->respondWithSuccess('Users retrieved successfully', [
                'users' => UserResource::collection($users),
                'current_page' => (int) $users->currentPage(),
                'items_per_page' => (int) $users->perPage(),
                'total' => (int) $users->total(),
            ]);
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

        $showUserQueryDTO = new ShowUserQueryDTO([
            'user_id' => $user_id,
            'user' => $user
        ]);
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

        $followUserDTO = new FollowUserQueryDTO([
            'user' => $user,
            'follower' => $request->user(),
        ]);

        FollowUserInteractor::execute($followUserDTO);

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
    }

    public function getCartItems(Request $request)
    {
        $items = $request->user()->carts()->with('cartable', 'cartable.cover', 'cartable.prices', 'cartable.prices.continent', 'cartable.prices.country', 'cartable.tags')->where('checked_out', 0)->get();

        return $this->respondWithSuccess('Cart items retrieved successfully', [
            'cart' => $items,
        ]);
    }


    public function removeItemsFromCart(Request $request)
    {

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
    }


    /**
     * @OA\Get(
     *      path="account/auth-otp",
     *      operationId="generateAuthOtp",
     *      tags={"Account"},
     *      summary="Generate Auth Otp",
     *      description="Generate Auth Otp",
     *      @OA\Response(
     *          response=200,
     *          description="Otp retrieved successfully",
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

    public function generateAuthOtp(Request $request)
    {
        //otp lasts only two minutes
        $otp = $request->user()->otps()->create([
            'purpose' => 'authentication',
            'code' => Str::random(10),
            'expires_at' => now()->addSeconds(60),
        ]);

        return $this->respondWithSuccess('Otp retrieved successfully', [
            'otp' => $otp,
        ]);
    }

    /**
     * @OA\Get(
     *      path="account/payout",
     *      operationId="getPayouts",
     *      tags={"Account"},
     *      summary="Get Apyouts",
     *      description="Get Payouts",
     *      @OA\Response(
     *          response=200,
     *          description="Payouts retrieved successfully",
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

    public function getPayouts(Request $request)
    {
        $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
        $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;

        $payouts = $request->user()->payouts()->orderBy('created_at', 'desc')->paginate($limit, ['*'], 'page', $page);
        return $this->respondWithSuccess('Payouts retrieved successfully', [
            'payouts' => $payouts,
        ]);
    }

    /**
     * @OA\Post(
     *      path="account/payment-account",
     *      operationId="addPaymentAccount",
     *      tags={"Account"},
     *      summary="Add Payment Account",
     *      description="Add Payment Account",
     *      @OA\Response(
     *          response=200,
     *          description="Payment account created successfully",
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

    public function addPaymentAccount(Request $request)
    {
        $addPaymentAccountDTO = new AddPaymentAccountDTO($request->all());

        //make sure a valid country code was supplied
        $countries = new PragmarxCountries;
        $country = $countries->where('cca2', $addPaymentAccountDTO->country_code)->first();
        if (is_null($country)) {
            return $this->respondBadRequest('Invalid country code supplied');
        }
        //make sure a valid currency code was supplied
        $validCurrency = false;
        foreach ($countries->where('cca2', $addPaymentAccountDTO->country_code)->first()->currencies as $currency) {
            if ($addPaymentAccountDTO->currency_code === $currency) {
                $validCurrency = true;
                break;
            }
        }
        if (! $validCurrency) {
            return $this->respondBadRequest('Invalid currency code supplied');
        }

        if ($addPaymentAccountDTO->provider === 'flutterwave' && in_array($addPaymentAccountDTO->country_code, ['GH', 'UG', 'TZ'])) {
            $validator = Validator::make($request->all(), [
                'branch_code' => ['string', 'required'],
                'branch_name' => ['string', 'required'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
        }

        $paymentAccount = AddPaymentAccountInteractor::execute($addPaymentAccountDTO);

        return $this->respondWithSuccess('Payment account created successfully', [
            'payment_account' => $paymentAccount,
        ]);
    }

    /**
     * @OA\Post(
     *      path="payment/stripe/connect",
     *      operationId="addStripePaymentAccount",
     *      tags={"Account"},
     *      summary="Add Stripe Payment Account",
     *      description="Add Stripe Payment Account",
     *      @OA\Response(
     *          response=200,
     *          description="",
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
     *                           property="payment",
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function addStripePaymentAccount(Request $request)
    {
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
    }

    /**
     * @OA\Get(
     *      path="account/payment-account",
     *      operationId="getPaymentAccount",
     *      tags={"Account"},
     *      summary="Get Payment Account",
     *      description="Get Payment Account",
     *      @OA\Response(
     *          response=200,
     *          description="Payment accounts retrieved successfully",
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


    public function getPaymentAccount(Request $request)
    {
            return $this->respondWithSuccess('Payoutment accounts retrieved successfully', [
                'payment_accounts' => $request->user()->paymentAccounts()->get(),
            ]);
    }

    /**
     * @OA\Delete(
     *      path="account/payment-account",
     *      operationId="removePaymentAccount",
     *      tags={"Account"},
     *      summary="Remove Payment Account",
     *      description="Remove Payment Account",
     *      @OA\Response(
     *          response=200,
     *          description="Payment accounts deleted successfully",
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

    public function removePaymentAccount(Request $request)
    {
        $removePaymentAccountDTO = new RemovePaymentAccountDTO($request->all());

        foreach ($removePaymentAccountDTO->accounts as $account_id) {
            $accountModel = PaymentAccount::where('id', $account_id)->where('user_id', $request->user()->id)->first();
            $accountModel->delete();
        }

        return $this->respondWithSuccess('Payment accounts deleted successfully', [
            'payment_accounts' => $request->user()->paymentAccounts()->get(),
        ]);
    }

    /**
     * @OA\Post(
     *      path="users/{id}/tip",
     *      operationId="tipUsers",
     *      tags={"Users"},
     *      summary="Tip users",
     *      description="Tip users",
     *      @OA\Response(
     *          response=200,
     *          description="User has been tipped successfully",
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
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function tipUser(Request $request, $id)
    {
        $tipUserDTO = new TipUserDTO(array_merge($request->all(), ['id' => $id]));

        if ($id === $request->user()->id) {
            return $this->respondBadRequest("You cannot tip yourself");
        }

        if ((float) $request->user()->wallet->balance < (float) $tipUserDTO->amount_in_flk) {
            return $this->respondBadRequest("You do not have enough Flok cowries to send {$tipUserDTO->amount_in_flk} FLK");
        } 

        TipUserInteractor::execute($tipUserDTO);
        return $this->respondWithSuccess('User has been tipped successfully');
    }

    /**
     * @OA\Get(
     *      path="account/dashboard",
     *      operationId="showDashboardDetails",
     *      tags={"Account"},
     *      summary="Show Dashboard Details",
     *      description="Show Dashboard Details",
     *      @OA\Response(
     *          response=200,
     *          description="Dashboard details retrieved successfully",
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

    public function showDashboardDetails(Request $request)
    {
        $subcribers_graph_start_date = $request->query('subscribers_graph_start_date', now()->startOfMonth());
        $subcribers_graph_end_date = $request->query('subscribers_graph_end_date', now()->endOfMonth());

        $showDashboardDetailsDTO = new ShowDashboardDetailsDTO([
            'subscribers_graph_start_date' => $subcribers_graph_start_date,
            'subscribers_graph_end_date' => $subcribers_graph_end_date,
        ]); 

        $dashboardDetails = ShowDashboardDetailsQuery::execute($showDashboardDetailsDTO);

        return $this->respondWithSuccess('Dashboard details retrieved successfully', [
            'total_tips' => $request->user()->revenues()->where('revenue_from', 'tip')->sum('benefactor_share'),
            'month_tips' => $request->user()->revenues()->where('revenue_from', 'tip')->whereDate('created_at', '>=', now()->startOfMonth())->sum('benefactor_share'),
            'total_sales' => $request->user()->revenues()->where('revenue_from', 'sale')->sum('benefactor_share'),
            'month_sales' => $request->user()->revenues()->where('revenue_from', 'sale')->whereDate('created_at', '>=', now()->startOfMonth())->sum('benefactor_share'),
            'total_subscribers' => $dashboardDetails['total_subscribers'],
            'month_subscribers' => $dashboardDetails['month_subscribers'],
            'subscription_graph' => $dashboardDetails['subscription_graph'],
        ]);
    }

    /**
     * @OA\Post(
     *      path="payments/anonymous-user-tip",
     *      operationId="anonymousUserTip",
     *      tags={"Payments"},
     *      summary="Tip user anonymously",
     *      description="Tip user anonymously",
     *      @OA\Response(
     *          response=200,
     *          description="User has been tipped successfully",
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
     *                           property="payments",
     *                           ref="#/components/schemas/Payment"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function anonymousUserTip(Request $request)
    {
        $anonymousUserTip = new AnonymousUserTipDTO($request->all());

        Log::info("Anonymous tipping began");
        $payment_verified = false;
        $amount_in_dollars = 0;
        $fee = 0;
        $expected_flk_based_on_amount = 0;
        $provider_id = '';
        $card_token = '';
        $customer_id = '';
        $naira_to_dollar = Configuration::where('name', 'naira_to_dollar')->where('type', 'exchange_rate')->first();

        switch ($anonymousUserTip->provider) {
            case 'flutterwave':
                $flutterwave = new Flutterwave;
                $req = $flutterwave->verifyTransaction($anonymousUserTip->provider_response['transaction_id']);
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
                $amount_in_dollars = bcdiv($anonymousUserTip->amount_in_cents, 100, 2);
                $actual_flk_based_on_amount = bcdiv($amount_in_dollars, 1.03, 2) * 100;

                //create a customer
                $customer = $stripe->createCustomer($anonymousUserTip->provider_response['id'], $anonymousUserTip->email );
                // Charge the Customer instead of the card:
                $charge = $stripe->createCharge($anonymousUserTip->amount_in_cents, 'usd', $customer->id);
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
            'email' => $anonymousUserTip->email,
            'card_token' => $card_token,
            'customer_id' => $customer_id,
            'tippee_id' => $anonymousUserTip->id,
            'provider' => $anonymousUserTip->provider,
            'provider_id' => $provider_id,
            'amount' => $amount_in_dollars,
            'flk' => $actual_flk_based_on_amount,
            'fee' => $fee,
            'originating_currency' => $anonymousUserTip->originating_currency,
            'originating_content_id' => $anonymousUserTip->originating_content_id,
            'originating_client_source' => $anonymousUserTip->originating_client_source,
            'tip_frequency' => $anonymousUserTip->tip_frequency,
            'last_tip' => '',
        ]);            
        Log::info("Anonymous tipping was successful");
        return $this->respondWithSuccess('User has been tipped successfully');
    }

    /**
     * @OA\Post(
     *      path="external-community/{id}/join",
     *      operationId="joinExternalCommunity",
     *      tags={"ExternalCommunity"},
     *      summary="Join External Community",
     *      description="Join External Community",
     *      @OA\Response(
     *          response=200,
     *          description="Community joined successfully",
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
    
    public function joinExternalCommunity(Request $request, $id) 
    {
        $joinExternalCommunityDTO = new JoinExternalCommunityDTO(array_merge($request->all(), ['id' => $id]));
        JoinExternalCommunityInteractor::execute($joinExternalCommunityDTO);

        return $this->respondWithSuccess('Community joined successfully');            
    }

    /**
     * @OA\Patch(
     *      path="external-community/{id}/leave",
     *      operationId="leaveExternalCommunity",
     *      tags={"ExternalCommunity"},
     *      summary="Leave External Community",
     *      description="Leave External Community",
     *      @OA\Response(
     *          response=200,
     *          description="Community left successfully",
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
    
    public function leaveExternalCommunity(Request $request, $id)
    {
        $leaveExternalCommunityDTO = new LeaveExternalCommunityDTO(array_merge($request->all(), ['id' => $id]));
        $externalCommunity = ExternalCommunity::where('user_id', $request->id)->first();
        if (is_null($externalCommunity)) {
            return $this->respondBadRequest('Community not found');
        }

        if ($externalCommunity->email != $leaveExternalCommunityDTO->email) {
            return $this->respondBadRequest('You cannot leave this community because your email does not match');   
        }

        $externalCommunity->delete();
        return $this->respondWithSuccess('Community left successfully');           
    }

    /**
     * @OA\Post(
     *      path="external-community/",
     *      operationId="importExternalCommunity",
     *      tags={"ExternalCommunity"},
     *      summary="Import External Community",
     *      description="Import External Community",
     *      @OA\Response(
     *          response=200,
     *          description="Community imported successfully",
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
    
    public function importExternalCommunity(Request $request)
    {
        $importExternalCommunityDTO = new ImportExternalCommunityDTO($request->all());
        Excel::import(new ExternalCommunitiesImport($request->user()->id), $importExternalCommunityDTO->file);

        return $this->respondWithSuccess('Community imported successfully');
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

    /**
     * @OA\Patch(
     *      path="users/{id}/tip",
     *      operationId="cancelRecuurentTipping",
     *      tags={"Users"},
     *      summary="Cancel Recurrent Tipping",
     *      description="Cancel Recurrent Tipping",
     *      @OA\Response(
     *          response=200,
     *          description="recurrent tipping cancelled successfully",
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
     *                           ref="#/components/schemas/User"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function cancelRecurrentTipping(Request $request, $id)
    {
        $cancelRecurrentTippingDTO = new CancelRecurrentTippingDTO(array_merge($request->all(), ['id' => $id]));

        $userTip = '';
        if ($request->user() == null && $cancelRecurrentTippingDTO->email == null) {
            return $this->respondBadRequest('Invalid or missing email field');
        }

        if ($request->user() != null) {
            $user_id = $request->user()->id;
            $userTip = UserTip::where('tipper_user_id', $user_id)->where('tippee_user_id', $cancelRecurrentTippingDTO->id)->where('is_active', 1)->first();
        }
        if ($cancelRecurrentTippingDTO->email != null) {
            $email = $cancelRecurrentTippingDTO->email;
            $userTip = UserTip::where('tipper_email', $email)->where('tippee_user_id', $cancelRecurrentTippingDTO->id)->where('is_active', 1)->first();
        }
        
        if (is_null($userTip))
        {
            return $this->respondBadRequest('You cannot cancel this tip because you did not create it');
        }

        $userTip->is_active = 0;
        $userTip->save();

        return $this->respondWithSuccess('recurrent tipping cancelled successfully');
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
