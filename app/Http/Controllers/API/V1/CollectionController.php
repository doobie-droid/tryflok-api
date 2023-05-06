<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\DTOs\Digiverses\Requests\CreateDigiverseDTO;
use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionResource;
use App\Models\Collection;
use App\Rules\AssetType as AssetTypeRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Interactors\Digiverses\CreateDigiverseInteractor;
use App\DTOs\Digiverses\Requests\ShowDigiverseDTO;
use App\Interactors\Digiverses\ShowDigiverseInteractor;
use App\DTOs\Digiverses\Requests\UpdateDigiverseDTO;
use App\Interactors\Digiverses\UpdateDigiverseInteractor;
use App\DTOs\Collections\Requests\CreateCollectionDTO;
use App\Interactors\Collections\CreateCollectionInteractor;
use App\Interactors\Collections\AddOrRemoveContentInteractor;
use App\DTOs\Collections\Requests\AddOrRemoveContentDTO;
use App\Interactors\Collections\UpdateCollectionInteractor;
use App\DTOs\Collections\Requests\UpdateCollectionDTO;

class CollectionController extends Controller
{
    /**
     * @OA\Post(
     *      path="/digiverses/",
     *      operationId="createDigiverse",
     *      tags={"Digiverse"},
     *      summary="Create Digiverse",
     *      description="Creates a new digiverse",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/createDigiverseRquest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Digiverse has been created successfully",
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
     *                           property="digiverse",
     *                           ref="#/components/schemas/Digiverse"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function createDigiverse(Request $request)
    {
        $digiverseDTO = new CreateDigiverseDTO($request->all());

        $digiverse = CreateDigiverseInteractor::execute($digiverseDTO);

        $digiverse = Collection::where('id', $digiverse->id)->eagerLoadBaseRelations()->first();

        return $this->respondWithSuccess('Digiverse has been created successfully.', [
            'digiverse' => new CollectionResource($digiverse),
        ]);
    }

    /**
     * @OA\Post(
     *      path="/collections/",
     *      operationId="createCollections",
     *      tags={"Collections"},
     *      summary="Create Collection",
     *      description="Creates a new collection",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/createCollectionRquest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Collection has been created successfully",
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
     *                           property="digiverse",
     *                           ref="#/components/schemas/Collection"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function createCollection(Request $request)
    {
        $user = $request->user();
        $digiverse = Collection::where('id', $request->digiverse_id)->where('type', 'digiverse')->first();
        if (is_null($digiverse)) {
            return $this->respondBadRequest("The collection with ID {$request->digiverse_id} is not a digiverse");
        }

        if ($digiverse->user_id !== $user->id) {
            return $this->respondBadRequest('You cannot add to this digiverse because you do not own it');
        }
        $collectionDTO = new CreateCollectionDTO(array_merge($request->all(), ['digiverse' => $digiverse]));
        $collection = CreateCollectionInteractor::execute($collectionDTO); 
        $collection = Collection::where('id', $collection->id)->eagerLoadBaseRelations()->first();           

        return $this->respondWithSuccess('Collection has been created successfully.', [
            'collection' => new CollectionResource($collection),
        ]);
    }

    /**
     * @OA\Get(
     *      path="/digiverses/",
     *      operationId="showDigiverse",
     *      tags={"Digiverse"},
     *      summary="Show Digiverse",
     *      description="shows a single digiverse",
     *      @OA\Response(
     *          response=200,
     *          description="Digiverse has been retrieved successfully",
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
     *                           property="digiverse",
     *                           ref="#/components/schemas/Digiverse"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function showDigiverse(Request $request, $id)
    {
        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $digiverse = Collection::where('id', $id)->eagerLoadBaseRelations($user_id)->first();
        if (is_null($digiverse)) {
            return $this->respondBadRequest('Digiverse was not found');
        }
        $digiverse->content_types_available = $digiverse->contentTypesAvailable($user_id);
        return $this->respondWithSuccess('Digiverse retrieved successfully.', [
            'digiverse' => new CollectionResource($digiverse),
        ]);
    }

    /**
     * @OA\Get(
     *      path="/collections/",
     *      operationId="showCollection",
     *      tags={"Collection"},
     *      summary="Show Collection",
     *      description="shows a single collection",
     *      @OA\Response(
     *          response=200,
     *          description="Collection has been retrieved successfully",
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
     *                           property="collection",
     *                           ref="#/components/schemas/Collection"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function getCollection(Request $request, $id)
    {
        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $collection = Collection::where('id', $id)->eagerLoadBaseRelations($user_id)->first();
        if (is_null($collection)) {
            return $this->respondBadRequest('Collection was not found');
        }
        $collection->content_types_available = $collection->contentTypesAvailable($user_id);
        return $this->respondWithSuccess('Collection retrieved successfully.', [
            'collection' => new CollectionResource($collection),
        ]);
    }

    /**
     * @OA\Patch(
     *      path="/digiverses/",
     *      operationId="updateDigiverse",
     *      tags={"Digiverse"},
     *      summary="Update Digiverse",
     *      description="Updates an existing digiverse",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/updateDigiverseRquest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Digiverse updated successfully",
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
     *                           property="digiverse",
     *                           ref="#/components/schemas/Digiverse"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    
    public function updateDigiverse(Request $request, $id)
    {   
        // Log::info($request->title);
        // $user = $request->user();
        // Log::error($request->title);
        // $digiverse = Collection::where('id', $id)->where('type', 'digiverse')->first();
        // if (is_null($digiverse)) {
        //     return $this->respondBadRequest("Digiverse not found");
        // }

        // if ($digiverse->user_id !== $user->id) {
        //     return $this->respondBadRequest('You cannot update to this digiverse because you do not own it');
        // }

        // $digiverseDTO = new UpdateDigiverseDTO(array_merge($request->all(), ['digiverse' => $digiverse]));

        // $digiverse = UpdateDigiverseInteractor::execute($digiverseDTO); 
        // $digiverse = Collection::where('id', $digiverse->id)->where('type', 'digiverse')->eagerLoadBaseRelations()->first();           

        // return $this->respondWithSuccess('Digiverse updated successfully.', [
        //     'digiverse' => new CollectionResource($digiverse),
        // ]);
    }   

    /**
     * @OA\Patch(
     *      path="/collections/",
     *      operationId="addOrRemoveContents",
     *      tags={"Collection"},
     *      summary="Add or Remove Content",
     *      description="Adds or Removes a content to/from a collection",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/addOrRemoveContentRequest")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Collection contents updated successfully",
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
     *                           property="collection",
     *                           ref="#/components/schemas/Collection"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function addOrRemoveContent(Request $request, $id)
    {
        $user_id = $request->user()->id;
        $collection = Collection::where('id', $id)->eagerLoadBaseRelations($user_id)->first();
        if (is_null($collection)) {
            return $this->respondBadRequest('Collection was not found');
        }

        $collectionDTO = new AddOrRemoveContentDTO(array_merge($request->all(), ['collection' => $collection]));

        $collection = AddOrRemoveContentInteractor::execute($collectionDTO);

        return $this->respondWithSuccess('Collection contents updated successfully.', [
            'collection' => new CollectionResource($collection),
        ]);
    }
   
    /**
     * @OA\Patch(
     *      path="/collections/",
     *      operationId="updateCollection",
     *      tags={"Collection"},
     *      summary="Update a collection",
     *      description="Updates a collection",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/updateCollection")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Collection updated successfully",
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
     *                           property="collection",
     *                           ref="#/components/schemas/Collection"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */
    public function updateCollection(Request $request, $id)
    {
        $user_id = $request->user()->id;
        $collection = Collection::where('id', $id)->eagerLoadBaseRelations($user_id)->first();
        if (is_null($collection)) {
            return $this->respondBadRequest('Collection was not found');
        }

        $collectionDTO = new UpdateCollectionDTO(array_merge($request->all(), ['collection' => $collection]));

        $collection = UpdateCollectionInteractor::execute($collectionDTO);

        $collection = Collection::where('id', $collection->id)->eagerLoadBaseRelations($user_id)->first();

        return $this->respondWithSuccess('Collection updated successfully.', [
            'collection' => new CollectionResource($collection),
        ]);
    }

    public function listDigiverses(Request $request)
    {
        try {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);

            $keyword = urldecode($request->query('keyword', ''));
            $keywords = explode(' ', $keyword);
            $keywords = array_diff($keywords, ['']);

            $tags = $request->query('tags', '');
            $tags = explode(',', urldecode($tags));
            $tags = array_diff($tags, ['']);

            $creators = $request->query('creators', '');
            $creators = explode(',', urldecode($creators));
            $creators = array_diff($creators, ['']);

            $maxPrice = $request->query('max_price', -1);
            $minPrice = $request->query('min_price', 0);

            $orderBy = $request->query('order_by', 'created_at');
            $orderDirection = $request->query('order_direction', 'asc');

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
            ], [
                'page' => ['required', 'integer', 'min:1'],
                'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
                'keyword' => ['sometimes', 'string', 'max:200'],
                'max_price' => ['required', 'integer', 'min:-1'],
                'min_price' => ['required', 'integer', 'min:0'],
                'order_by' => ['required', 'string', 'in:created_at,price,views,reviews'],
                'order_direction' => ['required', 'string', 'in:asc,desc'],
                'tags' => ['sometimes'],
                'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
                'creators' => ['sometimes'],
                'creators.*' => ['required', 'string', 'exists:users,id,deleted_at,NULL'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $digiverses = Collection::where('type', 'digiverse')
                ->where('is_available', 1)
                ->where('approved_by_admin', 1)
                ->where('is_adult', 0)
                ->where('show_only_in_collections', 0)
                ->whereHas('contents', function (Builder $query) {
                    $query->where('is_available', 1)->where('approved_by_admin', 1)
                        ->whereNull('archived_at')
                        ->where(function ($query) {
                            $query->whereNull('live_ended_at')->orWhereDate('live_ended_at', '>=', now()->subHours(12));
                        });
                });

            if (!empty($keywords)) {
                $digiverses = $digiverses->where(function ($query) use ($keywords) {
                    $query->where('title', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

            if (!empty($tags)) {
                $digiverses = $digiverses->whereHas('tags', function (Builder $query) use ($tags) {
                    $query->whereIn('tags.id', $tags);
                });
            }

            if (!empty($creators)) {
                $digiverses = $digiverses->whereIn('user_id', $creators);
            }

            if ($request->user() == null || $request->user()->id == null) {
                $user_id = '';
            } else {
                $user_id = $request->user()->id;
            }

            $digiverses = $digiverses
                ->eagerLoadBaseRelations($user_id)
                ->orderBy('collections.created_at', 'desc')
                ->paginate($limit, ['*'], 'page', $page);

            return $this->respondWithSuccess('Digiverses retrieved successfully', [
                'digiverses' => CollectionResource::collection($digiverses),
                'current_page' => (int) $digiverses->currentPage(),
                'items_per_page' => (int) $digiverses->perPage(),
                'total' => (int) $digiverses->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function listDigiverseCollections(Request $request, $digiverse_id)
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

            $max_items_count = Constants::MAX_ITEMS_LIMIT;
            $validator = Validator::make([
                'id' => $digiverse_id,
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
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }
            $digiverse = Collection::where('id', $digiverse_id)->first();
            $collections = $digiverse->collections()->whereNull('archived_at');

            if ($request->user() == null || $request->user()->id == null) {
                $user_id = '';
            } else {
                $user_id = $request->user()->id;
            }

            if ($user_id !== $digiverse->user_id) {
                $collections = $collections->where('is_available', 1)->where('approved_by_admin', 1);
            }

            if (!empty($keywords)) {
                $collections = $collections->where(function ($query) use ($keywords) {
                    $query->where('title', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

            if (!empty($types)) {
                $collections = $collections->whereIn('type', $types);
            }

            if (!empty($tags)) {
                $collections = $collections->whereHas('tags', function (Builder $query) use ($tags) {
                    $query->whereIn('tags.id', $tags);
                });
            }

            if (!empty($creators)) {
                $collections = $collections->whereIn('user_id', $creators);
            }

            $collections = $collections
                ->eagerLoadBaseRelations($user_id)
                ->orderBy("collections.{$orderBy}", $orderDirection)
                ->paginate($limit, ['*'], 'page', $page);

            return $this->respondWithSuccess('Collections retrieved successfully', [
                'collections' => CollectionResource::collection($collections),
                'current_page' => (int) $collections->currentPage(),
                'items_per_page' => (int) $collections->perPage(),
                'total' => (int) $collections->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function listUserCreatedDigiverses(Request $request)
    {
        try {
            $page = $request->query('page', 1);
            $limit = $request->query('limit', 10);

            $keyword = urldecode($request->query('keyword', ''));
            $keywords = explode(' ', $keyword);
            $keywords = array_diff($keywords, ['']);

            $tags = $request->query('tags', '');
            $tags = explode(',', urldecode($tags));
            $tags = array_diff($tags, ['']);

            $maxPrice = $request->query('max_price', -1);
            $minPrice = $request->query('min_price', 0);

            $orderBy = $request->query('order_by', 'created_at');
            $orderDirection = $request->query('order_direction', 'asc');

            $max_items_count = Constants::MAX_ITEMS_LIMIT;
            $validator = Validator::make([
                'page' => $page,
                'limit' => $limit,
                'keyword' => $keyword,
                'tags' => $tags,
                'max_price' => $maxPrice,
                'min_price' => $minPrice,
                'order_by' => $orderBy,
                'order_direction' => $orderDirection,
            ], [
                'page' => ['required', 'integer', 'min:1'],
                'limit' => ['required', 'integer', 'min:1', "max:{$max_items_count}"],
                'keyword' => ['sometimes', 'string', 'max:200'],
                'max_price' => ['required', 'integer', 'min:-1'],
                'min_price' => ['required', 'integer', 'min:0'],
                'order_by' => ['required', 'string', 'in:created_at,price,views,reviews'],
                'order_direction' => ['required', 'string', 'in:asc,desc'],
                'tags' => ['sometimes'],
                'tags.*' => ['required', 'string', 'exists:tags,id,deleted_at,NULL'],
            ]);

            if ($validator->fails()) {
                return $this->respondBadRequest('Invalid or missing input fields', $validator->errors()->toArray());
            }

            $digiverses = Collection::where('type', 'digiverse')->where('user_id', $request->user()->id);

            if (!empty($keywords)) {
                $digiverses = $digiverses->where(function ($query) use ($keywords) {
                    $query->where('title', 'LIKE', "%{$keywords[0]}%")
                        ->orWhere('description', 'LIKE', "%{$keywords[0]}%");
                    for ($i = 1; $i < count($keywords); $i++) {
                        $query->orWhere('title', 'LIKE', "%{$keywords[$i]}%")
                            ->orWhere('description', 'LIKE', "%{$keywords[$i]}%");
                    }
                });
            }

            if (!empty($tags)) {
                $digiverses = $digiverses->whereHas('tags', function (Builder $query) use ($tags) {
                    $query->whereIn('tags.id', $tags);
                });
            }

            if ($request->user() == null || $request->user()->id == null) {
                $user_id = '';
            } else {
                $user_id = $request->user()->id;
            }

            $digiverses = $digiverses
                ->eagerLoadBaseRelations($user_id)
                ->orderBy('collections.created_at', 'desc')
                ->paginate($limit, ['*'], 'page', $page);

            return $this->respondWithSuccess('Digiverses retrieved successfully', [
                'digiverses' => CollectionResource::collection($digiverses),
                'current_page' => (int) $digiverses->currentPage(),
                'items_per_page' => (int) $digiverses->perPage(),
                'total' => (int) $digiverses->total(),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function listReviews(Request $request, $id)
    {
        try {
            $collection = Collection::where('id', $id)->first();
            if (is_null($collection)) {
                return $this->respondBadRequest('Invalid collection ID supplied');
            }
            $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
            $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;
            if ($limit > Constants::MAX_ITEMS_LIMIT) {
                $limit = Constants::MAX_ITEMS_LIMIT;
            }

            $reviews = Cache::remember('request:collection#' . $collection->id . ':reviews:' . url()->full(), Constants::MINUTE_CACHE_TIME * 5, function () use ($page, $limit, $request, $collection) {
                $reviews = $collection->reviews()->with('user', 'user.profile_picture', 'user.roles')->orderBy('created_at', 'desc')->paginate($limit, ['*'], 'page', $page);
                return $reviews;
            });

            return $this->respondWithSuccess('Reviews retrieved successfully', [
                'reviews' => $reviews,
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function archive(Request $request, $id)
    {
        try {
            //make sure user owns content
            $collection = Collection::where('id', $id)->where('user_id', $request->user()->id)
                ->eagerLoadBaseRelations()
                ->first();

            if (is_null($collection)) {
                return $this->respondBadRequest('You do not have permission to update this collection');
            }

            $collection->archived_at = now();
            $collection->save();
            return $this->respondWithSuccess('Collection has been archived successfully', [
                'collection' => new CollectionResource($collection),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }

    public function delete(Request $request, $id)
    {
        try {
            //make sure user owns content
            $collection = Collection::where('id', $id)->where('user_id', $request->user()->id)
                ->eagerLoadBaseRelations()
                ->first();
            if (is_null($collection)) {
                return $this->respondBadRequest('You do not have permission to delete this collection');
            }

            // make sure there are no active purchases
            $active_purchases = $collection->userables()->where('status', 'available')->count();
            if ($active_purchases > 0) {
                return $this->respondBadRequest('You cannot delete a collection that has active purchases. Archive the collection instead');
            }

            $collection->delete();
            $collection->podcast()->delete();
            return $this->respondWithSuccess('Collection deleted successfully', [
                'collection' => new CollectionResource($collection),
            ]);
        } catch (\Exception $exception) {
            Log::error($exception);
            return $this->respondInternalError('Oops, an error occurred. Please try again later.');
        }
    }
}
