<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Resources\ContentIssueResource;
use App\Http\Resources\ContentResource;
use App\Http\Resources\YoutubeVideoResource;
use App\Jobs\Assets\UploadResource\Html as UploadHtmlJob;
use App\Jobs\Content\DispatchDisableLiveUserable as DispatchDisableLiveUserableJob;
use App\Jobs\Content\DispatchNotificationToFollowers as DispatchNotificationToFollowersJob;
use App\Jobs\Content\DispatchSubscribersNotification as DispatchSubscribersNotificationJob;
use App\Jobs\Content\MigrateYoutubeVideo as MigrateYoutubeVideoJob;
use App\Jobs\Content\MigratePodcastCollection as MigratePodcastJob;
use App\Jobs\Content\NotifyUserForLikedContent as NotifyUserForLikedContentJob;
use App\Jobs\Users\NotifyAddedToChallenge as NotifyAddedToChallengeJob;
use App\Jobs\Users\NotifyChallengeResponse as NotifyChallengeResponseJob;
use App\Jobs\Users\NotifyExternalCommunity as NotifyExternalCommunityJob;
use App\Models\Asset;
use App\Models\Collection;
use App\Models\Content;
use App\Models\ContentSubscriber;
use App\Models\ContentComment;
use App\Models\ContentCommentComment;
use App\Models\ContentLike;
use App\Models\ContentIssue;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Rules\AssetType as AssetTypeRule;
use App\Rules\SumCheck as SumCheckRule;
use App\Services\LiveStream\Agora\RtcTokenBuilder as AgoraRtcToken;
use App\Services\LiveStream\Agora\RtmTokenBuilder as AgoraRtmToken;
use Aws\CloudFront\CloudFrontClient;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Models\Podcast as PodcastModel;
use Verdant\XML2Array;
use App\Interactors\Contents\CreateContentInteractor;
use App\DTOs\Contents\Requests\CreateContentDTO;
use App\Interactors\Contents\UpdateContentInteractor;
use App\DTOs\Contents\Requests\UpdateContentDTO;
use App\DTOs\Contents\Requests\AttachMediaToContentDTO;
use App\DTOs\Contents\Requests\publishIssueDTO;
use App\DTOs\Contents\Requests\CreateIssueDTO;
use App\DTOs\Contents\Requests\YoutubeMigrateDTO;
use App\DTOs\Contents\Requests\VoteOnChallengeDTO;
use App\DTOs\Contents\Requests\RespondToChallengeDTO;
use App\DTOs\Contents\Requests\MigratePodcastDTO;
use App\DTOs\Contents\Requests\ListAssetsDTO;
use App\DTOs\Contents\Requests\JoinLiveDTO;
use App\DTOs\Contents\Requests\ContributeToChallengeDTO;
use App\Interactors\Contents\ContributeToChallengeInteractor;
use App\Interactors\Contents\JoinLiveInteractor;
use App\Interactors\Contents\ContributeToListAssetsInteractor;
use App\Interactors\Contents\StartLiveInteractor;
use App\Interactors\Contents\VoteOnChallengeInteractor;
use App\Interactors\Contents\YoutubeMigrateInteractor;

class ContentController extends Controller
{
     /**
     * @OA\Post(
     *      path="/contents/",
     *      operationId="createContent",
     *      tags={"Content"},
     *      summary="Create Content",
     *      description="Creates a new content",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/createContentRquest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Content has been created successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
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
        $user = $request->user();
        if (!in_array($request->type, ['live-video']) && isset($request->is_challenge) && (int) $request->is_challenge === 1) {
            return $this->respondBadRequest("Only live video content can be a challenge");
        }

        $digiverse = Collection::where('id', $request->digiverse_id)->where('type', 'digiverse')->first();
        if (is_null($digiverse)) {
            return $this->respondBadRequest("The collection with ID {$request->digiverse_id} is not a digiverse");
        }

        if ($digiverse->user_id !== $user->id) {
            return $this->respondBadRequest('You cannot add to this digiverse because you do not own it');
        }

        $contentDTO = new CreateContentDTO(array_merge($request->all(), ['user' => $user], ['digiverse' => $digiverse]));
        $content = CreateContentInteractor::execute($contentDTO);

        $content = Content::where('id', $content->id)->eagerLoadBaseRelations()->eagerLoadSingleContentRelations()->first();

        return $this->respondWithSuccess('Content has been created successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/contents/{id}",
     *      operationId="updateContent",
     *      tags={"Content"},
     *      summary="Update Content",
     *      description="Updates an existing content",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/updateContentRquest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Content has been updated successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function update(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->eagerLoadBaseRelations()->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        if ($content->user_id !== $user->id) {
            return $this->respondBadRequest('You do not have permission to update this content');
        }

        $contentDTO = new UpdateContentDTO(array_merge($request->all(), ['user' => $user], ['content' => $content]));

        if (!is_null($contentDTO->is_available)) {
            // ensure that asset content is ready before it can be marked as available
            if (in_array($content->type, ['video', 'pdf', 'audio', 'newsletter']) && $content->assets()->first()->processing_complete != 1) {
                return $this->respondBadRequest("Hey there! We are making some optimizations to your content, please wait till you get a notification that it is ready then you can mark it as available.");
            }
            $content->is_available = $contentDTO->is_available;
        }

        $content = UpdateContentInteractor::execute($contentDTO); 

        return $this->respondWithSuccess('Content has been updated successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/contents/{id}/archive",
     *      operationId="updateContent",
     *      tags={"Content"},
     *      summary="Archive Content",
     *      description="Archives a content",
     *      @OA\Response(
     *          response=200,
     *          description="Content has been archived successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function archive(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->eagerLoadBaseRelations()->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        if ($content->user_id !== $user->id) {
            return $this->respondBadRequest('You do not have permission to update this content');
        }
        $content->archived_at = now();
        $content->save();
        return $this->respondWithSuccess('Content has been archived successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/contents/{id}",
     *      operationId="deleteContent",
     *      tags={"Content"},
     *      summary="Delete Content",
     *      description="Deletes a content",
     *      @OA\Response(
     *          response=200,
     *          description="Content deleted successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function delete(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->eagerLoadBaseRelations()->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        if ($content->user_id !== $user->id) {
            return $this->respondBadRequest('You do not have permission to update this content');
        }

        // make sure there are no active purchases
        $active_purchases = $content->userables()->where('status', 'available')->count();
        if ($active_purchases > 0) {
            return $this->respondBadRequest('You cannot delete a content that has active purchases');
        }

        $content_holder = $content;
        $content->delete();
        if ($content_holder->digiverses->first()->podcastContents->isEmpty()) {
            PodcastModel::where('digiverse_id', $content->digiverses->first()->id)->delete();
        }
        return $this->respondWithSuccess('Content deleted successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Post(
     *      path="/contents/{id}/attach-media",
     *      operationId="attachMediaToContent",
     *      tags={"Content"},
     *      summary="Attach Content",
     *      description="Attaches media to a content",
     *      @OA\Response(
     *          response=200,
     *          description="Assets attached successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function attachMediaToContent(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        if ($content->user_id !== $user->id) {
            return $this->respondBadRequest('You cannot edit this content because you do not own it');
        }
        
        $contentDTO =  new AttachMediaToContentDTO($request->all());

        foreach ($contentDTO->asset_ids as $asset_id) {
            $content->assets()->attach($asset_id, [
                'id' => Str::uuid(),
                'purpose' => 'attached-media',
            ]);
        }

        return $this->respondWithSuccess('Assets attached successfully');
    }

    /**
     * @OA\Post(
     *      path="/contents/{id}/issues",
     *      operationId="createIssue",
     *      tags={"Content"},
     *      summary="Create Issue",
     *      description="Create Issue",
     *      @OA\Response(
     *          response=200,
     *          description="Issue has been created successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function createIssue(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        if ($content->user_id !== $user->id) {
            return $this->respondBadRequest('You do not have permission to create an issue for this content');
        }

        if ($content->type !== 'newsletter') {
            return $this->respondBadRequest('Issues can only be created for newletters');
        }

        $contentDTO =  new CreateIssueDTO($request->all());

        $issue = $content->issues()->create([
            'title' => $contentDTO->title,
            'description' => $contentDTO->description,
            'is_available' => 0,
        ]);

        return $this->respondWithSuccess('Issue has been created successfully', [
            'issue' => $issue->with('content')->first(),
        ]);
    }

    /**
     * @OA\Put(
     *      path="/contents/{id}/issues",
     *      operationId="updateIssue",
     *      tags={"Content"},
     *      summary="Update Issue",
     *      description="Update Issue",
     *      @OA\Response(
     *          response=200,
     *          description="Issue has been updated successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function updateIssue(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }
        $issueDTO = new updateIssueDTO(array_merge($request->all(), ['id' => $id]));

        $content = Content::where('id', $issueDTO->id)->first();

        if ($content->user_id !== $user->id) {
            return $this->respondBadRequest('You do not have permission to create an issue for this content');
        }

        if ($content->type !== 'newsletter') {
            return $this->respondBadRequest('Issues can only be created or updated for newletters');
        }

        $issue = $content->issues()->where('id', $issueDTO->issue_id)->first();

        if (!is_null($request->title)) {
            $issue->title = $request->title;
        }

        if (!is_null($request->description)) {
            $issue->description = $request->description;
        }

        $issue->save();

        return $this->respondWithSuccess('Issue has been updated successfully', [
            'issue' => $issue->with('content')->first(),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/contents/{id}/issues",
     *      operationId="publishIssue",
     *      tags={"Content"},
     *      summary="Publish Issue",
     *      description="Publish Issue",
     *      @OA\Response(
     *          response=200,
     *          description="Issue has been publish successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function publishIssue(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }
        $issueDTO = new publishIssueDTO(array_merge($request->all(), ['id' => $id]));

        $content = Content::where('id', $issueDTO->id)->first();

        if ($content->user_id !== $user->id) {
            return $this->respondBadRequest('You do not have permission to create an issue for this content');
        }

        if ($content->type !== 'newsletter') {
            return $this->respondBadRequest('Issues can only be created or updated for newletters');
        }

        $issue = $content->issues()->where('id', $issueDTO->issue_id)->first();

        if ($issue->is_available !== 1) {
            $issue->is_available = 1;
            $issue->save();
            DispatchSubscribersNotificationJob::dispatch([
                'content' => $content,
            ]);
        }

        return $this->respondWithSuccess('Issue has been published successfully', [
            'issue' => $issue->with('content')->first(),
        ]);
    }

    /**
     * @OA\Get(
     *      path="/contents/{id}",
     *      operationId="showContent",
     *      tags={"Content"},
     *      summary="Show Content",
     *      description="Show Content",
     *      @OA\Response(
     *          response=200,
     *          description="Content retrieved successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function show(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        $content = Content::where('id', $id)
            ->eagerLoadBaseRelations($user_id)
            ->eagerLoadSingleContentRelations($user_id)
            ->first();
        return $this->respondWithSuccess('Content retrieved successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Get(
     *      path="/contents/{id}/insights",
     *      operationId="GetContentInsights",
     *      tags={"Content"},
     *      summary="Get Content Insights",
     *      description="Get Content Insights",
     *      @OA\Response(
     *          response=200,
     *          description="Insights retrieved successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function getContentInsights(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        if ($request->user()->id !== $content->user_id) {
            return $this->respondBadRequest('Only owner of content can view this information');
        }

        return $this->respondWithSuccess('Insights retrieved successfully', [
            'all_time_views' => $content->views()->count(),
            'year_views' => $content->views()->whereDate('created_at', '>=', now()->startOfYear())->count(),
            'month_views' => $content->views()->whereDate('created_at', '>=', now()->startOfMonth())->count(),
            'day_views' => $content->views()->whereDate('created_at', '=', today())->count(),
            'all_time_sales' => $content->revenues()->where('revenue_from', 'sale')->count(),
            'year_sales' => $content->revenues()->where('revenue_from', 'sale')->whereDate('created_at', '>=', now()->startOfYear())->count(),
            'month_sales' => $content->revenues()->where('revenue_from', 'sale')->whereDate('created_at', '>=', now()->startOfMonth())->count(),
            'day_sales' => $content->revenues()->where('revenue_from', 'sale')->whereDate('created_at', '>=', today())->count(),
            'subscribers' => $content->subscribers()->count(),
        ]);
    }

    public function listTrending(Request $request)
    {
        try {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);

            $keyword = urldecode($request->query('keyword', ''));
            $keywords = explode(' ', $keyword);
            $keywords = array_diff($keywords, ['']);

            $types = $request->query('types', '');
            $types = explode(',', urldecode($types));
            $types = array_diff($types, ['']);

            $tags = $request->query('tags', '');
            $tags = explode(',', urldecode($tags));
            $tags = array_diff($tags, ['']);

            $creators = $request->query('creators', '');
            $creators = explode(',', urldecode($creators));
            $creators = array_diff($creators, ['']);

            $maxPrice = $request->query('max_price', -1);
            $minPrice = $request->query('min_price', 0);

            $orderBy = $request->query('order_by', 'created_at');
            $orderDirection = $request->query('order_direction', 'desc');

            $activeLiveContent = $request->query('active_live_content', 'false');
            $challengeOnly = $request->query('challenge_only', 'false');

            $max_items_count = Constants::MAX_ITEMS_LIMIT;
            $validator = Validator::make([
                'page' => $page,
                'limit' => $limit,
                'keyword' => $keyword,
                'tags' => $tags,
                'creators' => $creators,
                'max_price' => $maxPrice,
                'min_price' => $minPrice,
                'order_by' => $orderBy,
                'order_direction' => $orderDirection,
                'type' => $types,
                'active_live_content' => $activeLiveContent,
                'challenge_only' => $challengeOnly,
            ], [
                'page' => ['required', 'integer', 'min:1'],
                'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
                'keyword' => ['sometimes', 'string', 'max:200'],
                'max_price' => ['required', 'integer', 'min:-1'],
                'min_price' => ['required', 'integer', 'min:0'],
                'order_by' => ['required', 'string', 'in:created_at,price,views,reviews,scheduled_date'],
                'order_direction' => ['required', 'string', 'in:asc,desc'],
                'types' => ['sometimes'],
                'type.*' => ['required', 'string'],
                'tags' => ['sometimes'],
                'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
                'creators' => ['sometimes'],
                'creators.*' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'active_live_content' => ['sometimes', 'in:true,false'],
                'challenge_only' => ['sometimes', 'in:true,false'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $contents = Content::where('is_available', 1)
                ->whereNull('archived_at')
                ->where('is_adult', 0)
                ->where('approved_by_admin', 1)
                ->whereHas('digiverses', function (Builder $query) {
                    $query->where('is_available', 1)
                        ->where('is_adult', 0)
                        ->where('approved_by_admin', 1);
                })->where(function ($query) {
                    $query->whereNull('live_ended_at')->orWhere('live_ended_at', '>=', now()->subHours(2));
                })->where(function ($query) {
                    $query->whereNull('scheduled_date')->orWhere('scheduled_date', '>=', now()->subHours(24));
                });

            if ($request->user() == null || $request->user()->id == null) {
                $user_id = '';
            } else {
                $user_id = $request->user()->id;
            }

            if (!empty($keywords)) {
                $contents = $contents->where(function ($query) use ($keywords) {
                    $query->where('title', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

            if (!empty($types)) {
                $contents = $contents->whereIn('type', $types);
            }

            if (!empty($tags)) {
                $contents = $contents->whereHas('tags', function (Builder $query) use ($tags) {
                    $query->whereIn('tags.id', $tags);
                });
            }

            if (!empty($creators)) {
                $contents = $contents->whereIn('user_id', $creators);
            }

            if ($activeLiveContent === 'true') {
                $contents = $contents->where(function ($query) {
                    $query->where('live_status', 'active')
                        ->orWhere('live_status', 'inactive');
                });
            }

            if ($challengeOnly === 'true') {
                $contents = $contents->where('is_challenge', 1);
            }

            $contents = $contents
                ->eagerLoadBaseRelations($user_id)
                ->orderBy("contents.{$orderBy}", $orderDirection)
                ->orderBy('contents.trending_points', 'desc')
                ->paginate($limit, ['*'], 'page', $page);

            return $this->respondWithSuccess('Contents retrieved successfully', [
                'contents' => ContentResource::collection($contents),
                'current_page' => (int) $contents->currentPage(),
                'items_per_page' => (int) $contents->perPage(),
                'total' => (int) $contents->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function listContents(Request $request, $collection_id)
    {
        try {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);

            $keyword = urldecode($request->query('keyword', ''));
            $keywords = explode(' ', $keyword);
            $keywords = array_diff($keywords, ['']);

            $types = $request->query('types', '');
            $types = explode(',', urldecode($types));
            $types = array_diff($types, ['']);

            $tags = $request->query('tags', '');
            $tags = explode(',', urldecode($tags));
            $tags = array_diff($tags, ['']);

            $creators = $request->query('creators', '');
            $creators = explode(',', urldecode($creators));
            $creators = array_diff($creators, ['']);

            $maxPrice = $request->query('max_price', -1);
            $minPrice = $request->query('min_price', 0);

            $orderBy = $request->query('order_by', 'created_at');
            $orderDirection = $request->query('order_direction', 'desc');

            $activeLiveContent = $request->query('active_live_content', 'false');
            $challengeOnly = $request->query('challenge_only', 'false');

            $max_items_count = Constants::MAX_ITEMS_LIMIT;
            $validator = Validator::make([
                'id' => $collection_id,
                'page' => $page,
                'limit' => $limit,
                'keyword' => $keyword,
                'tags' => $tags,
                'creators' => $creators,
                'max_price' => $maxPrice,
                'min_price' => $minPrice,
                'order_by' => $orderBy,
                'order_direction' => $orderDirection,
                'type' => $types,
                'active_live_content' => $activeLiveContent,
                'challenge_only' => $challengeOnly,
            ], [
                'id' => ['required', 'string', 'exists:collections,id,deleted_at,NULL'],
                'page' => ['required', 'integer', 'min:1'],
                'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
                'keyword' => ['sometimes', 'string', 'max:200'],
                'max_price' => ['required', 'integer', 'min:-1'],
                'min_price' => ['required', 'integer', 'min:0'],
                'order_by' => ['required', 'string', 'in:created_at,price,views,reviews,scheduled_date'],
                'order_direction' => ['required', 'string', 'in:asc,desc'],
                'types' => ['sometimes'],
                'type.*' => ['required', 'string'],
                'tags' => ['sometimes'],
                'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
                'creators' => ['sometimes'],
                'creators.*' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
                'active_live_content' => ['sometimes', 'in:true,false'],
                'challenge_only' => ['sometimes', 'in:true,false'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
            $collection = Collection::where('id', $request->collection_id)->first();
            $contents = $collection->contents()
                ->whereNull('archived_at')
                ->where(function ($query) {
                    $query->whereNull('live_ended_at')->orWhere('live_ended_at', '>=', now()->subHours(2));
                });

            if ($request->user() == null || $request->user()->id == null) {
                $user_id = '';
            } else {
                $user_id = $request->user()->id;
            }

            if ($user_id !== $collection->user_id) {
                $contents = $contents->where('is_available', 1)->where('approved_by_admin', 1);
            }

            if (!empty($keywords)) {
                $contents = $contents->where(function ($query) use ($keywords) {
                    $query->where('title', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

            if (!empty($types)) {
                $contents = $contents->whereIn('type', $types);
            }

            if (!empty($tags)) {
                $contents = $contents->whereHas('tags', function (Builder $query) use ($tags) {
                    $query->whereIn('tags.id', $tags);
                });
            }

            if (!empty($creators)) {
                $contents = $contents->whereIn('user_id', $creators);
            }

            if ($activeLiveContent === 'true') {
                $contents = $contents->where(function ($query) {
                    $query->where('live_status', 'active')
                        ->orWhere('live_status', 'inactive');
                });
            }

            if ($challengeOnly === 'true') {
                $contents = $contents->where('is_challenge', 1);
            }

            $contents = $contents
                ->eagerLoadBaseRelations($user_id)
                ->orderBy("contents.{$orderBy}", $orderDirection)
                ->paginate($limit, ['*'], 'page', $page);

            return $this->respondWithSuccess('Contents retrieved successfully', [
                'contents' => ContentResource::collection($contents),
                'current_page' => (int) $contents->currentPage(),
                'items_per_page' => (int) $contents->perPage(),
                'total' => (int) $contents->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function getIssues(Request $request, $id)
    {
        try {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);

            $keyword = urldecode($request->query('keyword', ''));
            $keywords = explode(' ', $keyword);
            $keywords = array_diff($keywords, ['']);

            $max_items_count = Constants::MAX_ITEMS_LIMIT;

            $validator = Validator::make([
                'id' => $id,
                'page' => $page,
                'limit' => $limit,
                'keyword' => $keyword,
            ], [
                'id' => ['required', 'string', 'exists:contents,id,deleted_at,NULL'],
                'page' => ['required', 'integer', 'min:1'],
                'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
                'keyword' => ['sometimes', 'string', 'max:200'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
            $content = Content::where('id', $id)->first();
            $issues = $content->issues();
            if ($request->user()->id !== $content->user_id) {
                $issues = $issues->where('is_available', 1);
            }

            if (!empty($keywords)) {
                $issues = $issues->where(function ($query) use ($keywords) {
                    $query->where('title', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

            $issues = $issues
                ->with('content')
                ->orderBy('content_issues.created_at', 'desc')
                ->paginate($limit, ['*'], 'page', $page);
            return $this->respondWithSuccess('Issues retrieved successfully', [
                'issues' => ContentIssueResource::collection($issues),
                'current_page' => (int) $issues->currentPage(),
                'items_per_page' => (int) $issues->perPage(),
                'total' => (int) $issues->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    /**
     * @OA\Get(
     *      path="/contents/issues/{id}",
     *      operationId="GetSingleIssue",
     *      tags={"Content"},
     *      summary="Get Single Issue",
     *      description="Get Single Issue",
     *      @OA\Response(
     *          response=200,
     *          description="Issue retrieved successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function getSingleIssue(Request $request, $id)
    {
        $issue = ContentIssue::where('id', $id)->first();
        if(is_null($issue)) {
            return $this->respondBadRequest("Content Issue not found");
        }
        return $this->respondWithSuccess('Issue retrieved successfully', [
            'issue' => new ContentIssueResource($issue->with('content')->first()),
        ]);
    }

        /**
     * @OA\Post(
     *      path="/contents/{id}/subscription",
     *      operationId="SubscribeToContent",
     *      tags={"Content"},
     *      summary="Subscribe to content",
     *      description="Subscribe to content",
     *      @OA\Response(
     *          response=200,
     *          description="You have been successfully subscribed",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function subscribeToContent(Request $request, $id)
    {
        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        $content->subscribers()->syncWithoutDetaching([
            $request->user()->id => [
                'id' => Str::uuid(),
            ],
        ]);
        return $this->respondWithSuccess('You have been successfully subscribed');
    }

    /**
     * @OA\Delete(
     *      path="/contents/{id}/subscription",
     *      operationId="UnsubscribeToContent",
     *      tags={"Content"},
     *      summary="Unsubscribe from content",
     *      description="Unsubscribe from content",
     *      @OA\Response(
     *          response=200,
     *          description="You have successfully unsubscribed",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function unsubscribeFromContent(Request $request, $id)
    {
        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }
        $content->subscribers()->detach([$request->user()->id]);
        return $this->respondWithSuccess('You have successfully unsubscribed');
    }

    /**
     * @OA\Post(
     *      path="/contents/{id}/live'",
     *      operationId="StartLive",
     *      tags={"Content"},
     *      summary="Start Live",
     *      description="Start Live",
     *      @OA\Response(
     *          response=200,
     *          description="Channel started successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function startLive(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        if ($content->type !== 'live-video' && $content->type !== 'live-audio') {
            return $this->respondBadRequest('Live broadcasts can only be started for live content types');
        }

        if ($content->user_id !== $request->user()->id) {
            return $this->respondBadRequest('Only the creator can start the live broadcast');
        }

        $startLiveInteractor = StartLiveInteractor::execute($content);
            
        return $this->respondWithSuccess('Channel started successfully', [
            'rtc_token' => $startLiveInteractor->rtc_token,
            'rtm_token' => $startLiveInteractor->rtm_token,
            'channel_name' => $startLiveInteractor->channel->value,
            'uid' => 0,
            'asset' => $startLiveInteractor->asset_url,
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/contents/{id}/live'",
     *      operationId="JoinLive",
     *      tags={"Content"},
     *      summary="Join Live",
     *      description="Join Live",
     *      @OA\Response(
     *          response=200,
     *          description="Channel joined successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function joinLive(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        $joinLiveDTO = new JoinLiveDTO(array_merge($request->all(), ['content' => $content]));

        if ($joinLiveDTO->content->type !== 'live-video' && $joinLiveDTO->content->type !== 'live-audio') {
            return $this->respondBadRequest('Live broadcasts can only be joined for live content types');
        }

        $user_id = '';
        $access_token = '';
        $device_token = '';

        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        if (!is_null($joinLiveDTO->access_token)) {
            $access_token = $joinLiveDTO->access_token;
        }

        if (!is_null($joinLiveDTO->device_token)) {
            $device_token = $joinLiveDTO->device_token;
        }

        if (!$joinLiveDTO->content->isFree() && !$joinLiveDTO->content->userHasPaid($user_id, $access_token) && !($joinLiveDTO->content->user_id == $user_id)) {
            return $this->respondBadRequest('You do not have access to this live because you have not purchased it');
        }

        $channel = $joinLiveDTO->content->metas()->where('key', 'channel_name')->first();
        if ($joinLiveDTO->content->live_provider == 'agora') {
            $rtc_token = $joinLiveDTO->content->metas()->where('key', 'rtc_token')->first();
            $rtm_token = $joinLiveDTO->content->metas()->where('key', 'rtm_token')->first();
            if (is_null($rtc_token) || $rtc_token->value == '' || is_null($rtm_token) || $rtm_token->value == '') {
                return $this->respondBadRequest('You cannot join a broadcast that has not been started');
            }
        }

        if ($joinLiveDTO->content->live_status !== 'active') {
            return $this->respondBadRequest('You cannot join a broadcast that has not been started');
        }

        $joinLiveInteractor = new JoinLiveInteractor($channel);
        $joinLive = $joinLiveInteractor->execute($joinLiveDTO);
            
        return $this->respondWithSuccess('Channel joined successfully', [
            'rtc_token' => $joinLive->rtc_token,
            'rtm_token' => $joinLive->rtm_token,
            'channel_name' => $channel,
            'uid' => (int) $joinLive->join_count,
            'subscribers_count' => (int) $joinLive->join_count,
            'asset' => $asset_url,
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/contents/{id}/leave-live",
     *      operationId="LeaveLive",
     *      tags={"Content"},
     *      summary="Leave Live",
     *      description="Leave Live",
     *      @OA\Response(
     *          response=200,
     *          description="Channel left successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function leaveLive(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        if ($content->type !== 'live-video' && $content->type !== 'live-audio') {
            return $this->respondBadRequest('Live broadcasts can only be left for live content types');
        }
        $content->subscribers()->detach([$request->user()->id]);

        return $this->respondWithSuccess('Channel left successfully');
    }

    /**
     * @OA\Delete(
     *      path="/contents/{id}/live",
     *      operationId="EndLive",
     *      tags={"Content"},
     *      summary="End Live",
     *      description="End Live",
     *      @OA\Response(
     *          response=200,
     *          description="Channel ended successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function endLive(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        if ($content->type !== 'live-video' && $content->type !== 'live-audio') {
            return $this->respondBadRequest('Live broadcasts can only be ended for live content types');
        }

        if ($content->user_id !== $request->user()->id) {
            return $this->respondBadRequest('Only the creator can start the live broadcast');
        }

        if ($content->live_status !== 'active') {
            return $this->respondWithSuccess('Channel ended successfully');
        }

        $content->live_status = 'ended';
        $content->live_ended_at = now();
        $content->save();

        DispatchDisableLiveUserableJob::dispatch([
            'live_content' => $content,
        ]);
        return $this->respondWithSuccess('Channel ended successfully');
    }

     /**
     * @OA\Get(
     *      path="/contents/{id}/reviews",
     *      operationId="ListReviews",
     *      tags={"Content"},
     *      summary="List Reviews",
     *      description="List Reviews",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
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
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }
        $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
        $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;
        if ($limit > Constants::MAX_ITEMS_LIMIT) {
            $limit = Constants::MAX_ITEMS_LIMIT;
        }

        $reviews = $content->reviews()->with('user', 'user.profile_picture', 'user.roles')->orderBy('created_at', 'desc')->paginate($limit, ['*'], 'page', $page);
        return $this->respondWithSuccess('Reviews retrieved successfully', [
            'reviews' => $reviews,
        ]);
    }

    /**
     * @OA\Get(
     *      path="/contents/{id}/assets",
     *      operationId="ListAssets",
     *      tags={"Content"},
     *      summary="List Assets",
     *      description="List Assets",
     *      @OA\Response(
     *          response=200,
     *          description="Assets retrieved successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function listAssets(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        $assetsDTO = new ListAssetsDTO($request->all());

        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $access_token = $request->query('access_token', 1);

        if (!$content->isFree() && !$content->userHasPaid($user_id, $access_token) && !($content->user_id == $user_id)) {
            return $this->respondBadRequest('You are not permitted to view the assets of this content');
        }

        $assetInteractor = ListAssetsInteractor::execute();
     
        return $this->respondWithSuccess('Assets retrieved successfully', [
            'assets' => $content->assets()->with('resolutions')->wherePivot('purpose', 'content-asset')->get(),
            'cookies' => $assetInteractor->cookies,
            'cookies_expire' => $assetInteractor->expires,
        ]);
    }

    /**
     * @OA\Post(
     *      path="/contents/{id}/views",
     *      operationId="AddViews",
     *      tags={"Content"},
     *      summary="Add Views",
     *      description="Add Views",
     *      @OA\Response(
     *          response=200,
     *          description="View recorded successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function addViews(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $content->views()->create([
            'user_id' => $user_id,
        ]);

        $content = $content->eagerLoadBaseRelations()->first();

        return $this->respondWithSuccess('View recorded successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/contents/{id}/respond-to-challenge",
     *      operationId="RespondToChallenge",
     *      tags={"Content"},
     *      summary="Respond To Challenge",
     *      description="Respond To Challenge",
     *      @OA\Response(
     *          response=200,
     *          description="Your response has been recorded successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function respondToChallenge(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        $challengeDTO = new RespondToChallengeDTO($request->all());

        $contestant = $content->challengeContestants()->where('user_id', $request->user()->id)->first();
        if (is_null($contestant)) {
            return $this->respondBadRequest('You cannot respond to this challenge because you are not a contestant');
        }

        switch ($challengeDTO->action) {
            case 'accept':
                $contestant->status = 'accepted';
                $contestant->save();
                NotifyChallengeResponseJob::dispatch($content, $request->user(), $contestant->status);
                break;
            case 'decline':
                $contestant->status = 'declined';
                $contestant->save();
                NotifyChallengeResponseJob::dispatch($content, $request->user(), $contestant->status);
                break;
        }

        $content = $content->eagerLoadBaseRelations()->eagerLoadSingleContentRelations()->first();

        return $this->respondWithSuccess('Your response has been recorded successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/contents/{id}/contribute-to-challenge",
     *      operationId="ContributeToChallenge",
     *      tags={"Content"},
     *      summary="Contribute To Challenge",
     *      description="Contribute To Challenge",
     *      @OA\Response(
     *          response=200,
     *          description="Your contribution has been recorded successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function contributeToChallenge(Request $request, $id)
    {
        $content = Content::where('id', $request->id)->first();
        if(is_null($content)) {
            return $this->respondBadRequest('Content not found');
        }

        $challengeDTO = new ContributeToChallengeDTO(array_merge($request->all(), ['content' => $content]));

        if ((int) $challengeDTO->content->is_challenge !== 1) {
            return $this->respondBadRequest('You can only contribute to a challenge');
        }

        $user = $request->user();

        $all_contestants_accepted = true;
        foreach ($challengeDTO->content->challengeContestants as $contestant) {
            if ($contestant->status !== 'accepted') {
                $all_contestants_accepted = false;
                break;
            }
        }

        if (!$all_contestants_accepted) {
            return $this->respondBadRequest('Both contestants need to accept this challenge before you can contribute to it');
        }

        if ($challengeDTO->content->live_status === 'ended') {
            return $this->respondBadRequest('You cannot contribute to a challenge that has ended');
        }

        $pot_size = $challengeDTO->content->metas()->where('key', 'pot_size')->first();
        if ((int) $pot_size->value === 0) {
            return $this->respondBadRequest('You cannot contribute to a challenge with a pot size of 0');
        }

        $minimum_contribution = $challengeDTO->content->metas()->where('key', 'minimum_contribution')->first();
        $previous_contribution = $challengeDTO->content->challengeContributions()->where('user_id', $user->id)->first();
        $total_contribution_amount = (int) $challengeDTO->amount;
        if (!is_null($previous_contribution)) {
            $total_contribution_amount += (int) $previous_contribution->amount;
        }

        if ((int) $minimum_contribution->value > (int) $total_contribution_amount) {
            return $this->respondBadRequest("Contribution amount must be at least {$minimum_contribution->value} Flok Cowries");
        }

        if ((int) $challengeDTO->amount > (int) $user->wallet->balance) {
            return $this->respondBadRequest("You do not have enough Flok Cowries to contribute to this challenge");
        }

        $content = ContributeToChallengeInteractor::execute($challengeDTO);

        $content = $content->eagerLoadBaseRelations()->eagerLoadSingleContentRelations()->first();

        return $this->respondWithSuccess('Your contribution has been recorded successfully', [
            'content' => new ContentResource($content),
        ]);
    }

     /**
     * @OA\Get(
     *      path="/contents/{id}/vote-on-challenge",
     *      operationId="VoteOnChallenge",
     *      tags={"Content"},
     *      summary="Vote On Challenge",
     *      description="Vote On Challenge",
     *      @OA\Response(
     *          response=200,
     *          description="Content has been created successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function voteOnChallenge(Request $request, $id)
    {
        $challengeDTO = new VoteOnChallengeDTO(array_merge($request->all(), ['id' => $id]));

        $content = Content::where('id', $challengeDTO)->first();

        if ((int) $content->is_challenge !== 1) {
            return $this->respondBadRequest('You can only vote on a challenge');
        }

        if (is_null($content->live_ended_at)) {
            return $this->respondBadRequest('You can only vote after the challenge has ended');
        }

        $voting_window = Constants::CHALLENGE_VOTE_WINDOW_IN_MINUTES;
        if ($content->live_ended_at->lte(now()->subMinutes($voting_window))) {
            return $this->respondBadRequest("You can only vote whithin the first {$voting_window} minutes after the live has ended");
        }

        $contestant = $content->challengeContestants()->where('user_id', $challengeDTO->contestant)->first();
        if (is_null($contestant)) {
            return $this->respondBadRequest('You can only vote for users listed as contestants in the challenge');
        }

        $user = $request->user();
        $user_contributed = false;
        $contribution = $content->challengeContributions()->where('user_id', $user->id)->first();
        if (!is_null($contribution)) {
            $user_contributed = true;
        }

        $post_size = $content->metas()->where('key', 'pot_size')->first();

        $user_vote = $content->challengeVotes()->where('voter_id', $user->id)->first();

        if ((int) $post_size->value > 0 && $user_contributed === false) {
            return $this->respondBadRequest('You can only vote on this challenge if you contribute to the pot');
        }

        if (!is_null($user_vote)) {
            return $this->respondBadRequest('You have already cast a vote before');
        }

        $content->challengeVotes()->create([
            'voter_id' => $user->id,
            'contestant_id' => $request->contestant,
        ]);

        $content = $content
            ->eagerLoadBaseRelations()
            ->eagerLoadSingleContentRelations()
            ->first();

        return $this->respondWithSuccess('Your vote has been recorded successfully', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Get(
     *      path="/contents/proxy-asset/{path}",
     *      operationId="ProxyAsset",
     *      tags={"Content"},
     *      summary="Proxy Asset",
     *      description="Proxy Asset",
     *      @OA\Response(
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function proxyAsset(Request $request, $path)
    {
        try {
            $headers = $request->header();
            $x_cookie = '';
            if (array_key_exists('x-cookie', $headers)) {
                $x_cookie = $headers['x-cookie'][0];
            }
            $cloudfront_url = join_path(config('flok.private_media_url'), $path);
            $client = new GuzzleClient;
            $response = $client->get($cloudfront_url, [
                'headers' => [
                    'Cookie' => $x_cookie,
                ],
            ]);

            $headers = $response->getHeaders();
            $content_type = "text/html";
            foreach ($headers as $name => $value) {
                if (strtolower($name) === 'content-type') {
                    $content_type = $value[0];
                }
            }
            return response($response->getBody())->header('Content-Type', $content_type);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    /**
     * @OA\Post(
     *      path="/contents/youtube-migrate",
     *      operationId="YoutubeMigrate",
     *      tags={"Content"},
     *      summary="Migrate youtube videos to a digiverse",
     *      description="Migrate youtube videos to a digiverse",
     *      @OA\Response(
     *          response=200,
     *          description="Content has been created successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function youtubeMigrate(Request $request)
    {
        $user = $request->user();
        $youtubeDTO = new YoutubeMigrateDTO($request->all());
        $digiverse = Collection::where('id', $youtubeDTO->digiverse_id)->where('type', 'digiverse')->first();

        if ($digiverse->user_id !== $user->id) {
            return $this->respondBadRequest('You cannot add to this digiverse because you do not own it');
        }

        YoutubeMigrateInteractor::execute($youtubeDTO);

        return $this->respondWithSuccess('Content has been created successfully');
    }

    /**
     * @OA\Post(
     *      path="/contents/podcast-migrate",
     *      operationId="PodcastMigrate",
     *      tags={"Content"},
     *      summary="Migrate podcasts to a digiverse",
     *      description="Migrate podcasts to a digiverse",
     *      @OA\Response(
     *          response=200,
     *          description="Podcasts have been added successfully",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function podcastMigrate(Request $request)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $podcastDTO = new MigratePodcastDTO($request->all());
        $digiverse = Collection::where('id', $podcastDTO->digiverse_id)->where('type', 'digiverse')->first();

        if ($digiverse->user_id !== $user->id) {
            return $this->respondBadRequest('You cannot add to this digiverse because you do not own it');
        }

        $digiverse_full = PodcastModel::where('digiverse_id', $podcastDTO->digiverse_id)->first();
        if ($digiverse_full) {
            return $this->respondBadRequest("This Digiverse already has a collection of podcasts in it. Create a new digiverse to add Podcast Content.");
        }

        $podcast_exists = PodcastModel::where('rss_link', $podcastDTO->rssLink)->first();
        if ($podcast_exists) {
            return $this->respondBadRequest("This Rss Link has already been added to TryFlok By a different user. If you claim ownership of the podcast, contact USER SUPPORT");
        }

        $client = new GuzzleClient;
        $response = $client->get($podcastDTO->rssLink);
        $headers = $response->getHeaders();

        foreach ($headers as $name => $value) {
            if (strtolower($name) === 'content-type' && str_contains($value[0], 'xml')) {
                MigratePodcastJob::dispatch([
                    'rssLink' => $podcastDTO->rssLink,
                    'digiverse' => $digiverse,
                    'user' => $user,
                ]);
                return $this->respondWithSuccess('Podcasts have been added successfully');
            }
        }
        return $this->respondBadRequest('Invalid Rss Link');
    }

    /**
     * @OA\Post(
     *      path="/contents/{id}/like",
     *      operationId="LikeContent",
     *      tags={"Content"},
     *      summary="Like a content",
     *      description="Like a content",
     *      @OA\Response(
     *          response=200,
     *          description="You have Liked this content",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function likeContent(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        //check if the user has liked the content already
        $contentLike = ContentLike::where('content_id', $id)
            ->where('user_id', $user_id)
            ->first();

        if (is_null($contentLike)) //user has not liked the content before; create
        {
            ContentLike::create([
                'user_id' => $user_id,
                'content_id' => $id,
            ]);
        }
        $content = Content::where('id', $id)->eagerLoadBaseRelations($user_id)->eagerLoadSingleContentRelations()->first();

        $likee = User::where('id', $content->user_id)->first();
        NotifyUserForLikedContentJob::dispatch([
            'content' => $content,
            'liker' => $request->user(),
            'likee' => $likee,
        ]);
        return $this->respondWithSuccess('You have liked this content', [
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/contents/{id}/like",
     *      operationId="UnlikeContent",
     *      tags={"Content"},
     *      summary="Unlike a content",
     *      description="Unlike a content",
     *      @OA\Response(
     *          response=200,
     *          description="You have unliked this content",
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
     *                           property="content",
     *                           ref="#/components/schemas/Content"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function unlikeContent(Request $request, $id)
    {
        $user = '';
        if (! is_null($request->user())) {
            $user = $request->user();
        }

        $content = Content::where('id', $id)->first();
        if (is_null($content)) {
            return $this->respondBadRequest("Content not found");
        }

        $contentLike = ContentLike::where('user_id', $user_id)->first();
        if (!is_null($contentLike)) {
            $contentLike->where('user_id', $user_id)->delete();
        }
        $content = Content::where('id', $id)->eagerLoadBaseRelations($user_id)->eagerLoadSingleContentRelations()->first();

        return $this->respondWithSuccess('You have unliked this content', [
            'content' => new ContentResource($content),
        ]);
    }
}
