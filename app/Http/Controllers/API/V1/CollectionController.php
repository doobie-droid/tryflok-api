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
use App\DTOs\Digiverses\Requests\ListDigiverseDTO;
use App\Queries\Digiverse\DigiverseQuery;
use App\DTOs\Digiverses\Queries\DigiverseQueryDTO;
use App\Queries\Digiverse\DigiverseCollectionQuery;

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
     *      path="/digiverses/{id}",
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
     *      path="/collections/{id}",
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
     *      path="/digiverses/{id}",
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
        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $digiverse = Collection::where('id', $id)->where('type', 'digiverse')->first();
        if (is_null($digiverse)) {
            return $this->respondBadRequest("Digiverse not found");
        }

        if ($digiverse->user_id !== $user_id) {
            return $this->respondBadRequest('You cannot update to this digiverse because you do not own it');
        }

        $digiverseDTO = new UpdateDigiverseDTO(array_merge($request->all(), ['digiverse' => $digiverse]));

        $digiverse = UpdateDigiverseInteractor::execute($digiverseDTO); 
        $digiverse = Collection::where('id', $digiverse->id)->where('type', 'digiverse')->eagerLoadBaseRelations()->first();           

        return $this->respondWithSuccess('Digiverse updated successfully.', [
            'digiverse' => new CollectionResource($digiverse),
        ]);
    }   

    /**
     * @OA\Patch(
     *      path="/collections/{id}/contents",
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
     *      path="/collections/{id}",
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

    /**
     * @OA\Get(
     *      path="/collections/",
     *      operationId="listDigiverses",
     *      tags={"Collection"},
     *      summary="List Digiverses",
     *      description="List Digiverses",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/listDigiverses")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Digiverses retrieved successfully",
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

    public function listDigiverses(Request $request)
    {
        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $page = $request->query('page', 1);
        $limit = $request->query('limit', 10);

        $keyword = urldecode($request->query('keyword', ''));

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

        $listDigiverseDTO = new ListDigiverseDTO([
            'page' => $page,
            'limit' => $limit,
            'keyword' => $keyword,
            'tags' => $tags,
            'creators' => $creators,
            'max_price' => $maxPrice,
            'min_price' => $minPrice,
            'order_by' => $orderBy,
            'order_direction' => $orderDirection,
        ]);  

        $queryDigiverseDTO = new DigiverseQueryDTO([
            'page' => $listDigiverseDTO->page,
            'limit' => $listDigiverseDTO->limit,
            'keyword' => $listDigiverseDTO->keyword,
            'tags' => $listDigiverseDTO->tags,
            'creators' => $listDigiverseDTO->creators,
            'max_price' => $listDigiverseDTO->max_price,
            'min_price' => $listDigiverseDTO->min_price,
            'order_by' => $listDigiverseDTO->order_by,
            'order_direction' => $listDigiverseDTO->order_direction,
        ]);

        $digiverses = DigiverseQuery::execute($queryDigiverseDTO);      
            
        $digiverses = $digiverses
            ->eagerLoadBaseRelations($user_id)
            ->orderBy('collections.created_at', 'desc')
            ->paginate($listDigiverseDTO->limit, ['*'], 'page', $listDigiverseDTO->page);

        return $this->respondWithSuccess('Digiverses retrieved successfully', [
            'digiverses' => CollectionResource::collection($digiverses),
            'current_page' => (int) $digiverses->currentPage(),
            'items_per_page' => (int) $digiverses->perPage(),
            'total' => (int) $digiverses->total(),
        ]);
    }

        /**
     * @OA\Get(
     *      path="/collections/",
     *      operationId="listDigiverseCollections",
     *      tags={"Digiverse"},
     *      summary="List Digiverse Collections",
     *      description="List Digiverse Collection",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/listDigiverseCollection")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Collections retrieved successfully",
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

    public function listDigiverseCollections(Request $request, $digiverse_id)
    {
        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $digiverse = Collection::where('id', $digiverse_id)->first();
        if (is_null($digiverse)) {
            return $this->respondBadRequest('Digiverse was not found');
        }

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

        $listDigiverseDTO = new ListDigiverseDTO(array_merge($request->only([
            'page' => $page,
            'limit' => $limit,
            'keyword' => $keyword,
            'tags' => $tags,
            'creators' => $creators,
            'max_price' => $maxPrice,
            'min_price' => $minPrice,
            'order_by' => $orderBy,
            'order_direction' => $orderDirection,
            'types' => $types,
        ]), 
        ['digiverse' => $digiverse]));  

        $queryDigiverseCollectionDTO = new DigiverseQueryDTO([
            'page' => $listDigiverseDTO->page,
            'limit' => $listDigiverseDTO->limit,
            'keyword' => $listDigiverseDTO->keyword,
            'tags' => $listDigiverseDTO->tags,
            'creators' => $listDigiverseDTO->creators,
            'max_price' => $listDigiverseDTO->max_price,
            'min_price' => $listDigiverseDTO->min_price,
            'order_by' => $listDigiverseDTO->orderBy,
            'order_direction' => $listDigiverseDTO->orderDirection,
            'types' => $listDigiverseDTO->types,
            'digiverse' => $listDigiverseDTO->digiverse,
            'user_id' => $user_id,
        ]);

        $digiverseCollections = DigiverseCollectionQuery::execute($queryDigiverseCollectionDTO);

        $collections = $digiverseCollections
            ->eagerLoadBaseRelations($user_id)
            ->orderBy("collections.{$listDigiverseDTO->orderBy}", $listDigiverseDTO->orderDirection)
            ->paginate($listDigiverseDTO->limit, ['*'], 'page', $listDigiverseDTO->page);

        return $this->respondWithSuccess('Collections retrieved successfully', [
            'collections' => CollectionResource::collection($collections),
            'current_page' => (int) $collections->currentPage(),
            'items_per_page' => (int) $collections->perPage(),
            'total' => (int) $collections->total(),
        ]);
    }

            /**
     * @OA\Get(
     *      path="/account/digiverses/",
     *      operationId="listUserCreeatedDigiverses",
     *      tags={"Digiverse"},
     *      summary="List User Created Digiverses",
     *      description="List User Created Digiverses",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/list User Created Digiverses")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Digiverses retrieved successfully",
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

    public function listUserCreatedDigiverses(Request $request)
    {
        $user_id = '';
        if (! is_null($request->user())) {
            $user_id = $request->user()->id;
        }

        $page =  $request->query('page', 1);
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

        $listDigiverseDTO = new ListDigiverseDTO(array_merge($request->only([
            'page' => $page,
            'limit' => $limit,
            'keyword' => $keyword,
            'tags' => $tags,
            'creators' => $creators,
            'max_price' => $maxPrice,
            'min_price' => $minPrice,
            'order_by' => $orderBy,
            'order_direction' => $orderDirection,
        ]), 
        ['digiverse' => $digiverse]));

        $queryDigiverseDTO = new DigiverseQueryDTO([
            'page' => $listDigiverseDTO->page,
            'limit' => $listDigiverseDTO->limit,
            'keyword' => $listDigiverseDTO->keyword,
            'tags' => $listDigiverseDTO->tags,
            'creators' => $listDigiverseDTO->creators,
            'max_price' => $listDigiverseDTO->max_price,
            'min_price' => $listDigiverseDTO->min_price,
            'order_by' => $listDigiverseDTO->orderBy,
            'order_direction' => $listDigiverseDTO->orderDirection,
            'user_id' => $user_id,
        ]);

        $digiverses = UserCreatedDigiverseQuery::execute($queryDigiverseDTO);

        $digiverses = $digiverses
            ->eagerLoadBaseRelations($user_id)
            ->orderBy('collections.created_at', 'desc')
            ->paginate($listDigiverseDTO->limit, ['*'], 'page', $listDigiverseDTO->page);

        return $this->respondWithSuccess('Digiverses retrieved successfully', [
            'digiverses' => CollectionResource::collection($digiverses),
            'current_page' => (int) $digiverses->currentPage(),
            'items_per_page' => (int) $digiverses->perPage(),
            'total' => (int) $digiverses->total(),
        ]);
    }

    /**
     * @OA\Get(
     *      path="/digiverse/{id}/reviews",
     *      operationId="listReviews",
     *      tags={"digiverse"},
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

    public function listReviews(Request $request, $id)
    {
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
    }
/**
     * @OA\Delete(
     *      path="/collections/{id}/archive",
     *      operationId="archiveCollection",
     *      tags={"Collection"},
     *      summary="Archive a collection",
     *      description="Archives a collection",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/archiveCollection")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Collection has been archived successfully",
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

    public function archive(Request $request, $id)
    {
        //make sure user owns content
        $user = $request->user();
        $collection = Collection::where('id', $id)->eagerLoadBaseRelations()->first();

        if(is_null($collection)) {
            return $this->respondBadRequest('Collection was not found');
        }

        if ($collection->user_id != $user->id) {
            return $this->respondBadRequest('You do not have permission to update this collection');
        }

        $collection->archived_at = now();
        $collection->save();
        return $this->respondWithSuccess('Collection has been archived successfully', [
            'collection' => new CollectionResource($collection),
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/collections/{id}",
     *      operationId="deleteCollection",
     *      tags={"Collection"},
     *      summary="Delete a collection",
     *      description="Deletes a collection",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(ref="#/components/schemas/deleteCollection")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Collection deleted successfully",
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

    public function delete(Request $request, $id)
    {
        //make sure user owns content
        $user = $request->user();
        $collection = Collection::where('id', $id)->eagerLoadBaseRelations()->first();

        if(is_null($collection)) {
            return $this->respondBadRequest('Collection was not found');
        }

        if ($collection->user_id != $user->id) {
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
    }
}
