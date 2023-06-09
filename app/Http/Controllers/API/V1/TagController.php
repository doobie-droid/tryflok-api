<?php

namespace App\Http\Controllers\API\V1;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Resources\TagResource;
use App\Models;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Constants\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use App\DTOs\Tags\Requests\CreateTagDTO;
use App\Interactors\Tags\CreateTagInteractor;

class TagController extends Controller
{
    /**
     * @OA\Get(
     *      path="tags",
     *      operationId="listTags",
     *      tags={"tags"},
     *      summary="list tags",
     *      description="list tags",
     *      @OA\Response(
     *          response=200,
     *          description="Tags retrieved successfully",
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
     *                           property="tags",
     *                           ref="#/components/schemas/Tags"
     *                         ),
     *                     ),
     *                  )
     *              )
     *          }
     *       )
     *     )
     */

    public function list(Request $request)
    {
        $page = ctype_digit(strval($request->query('page', 1))) ? $request->query('page', 1) : 1;
        $limit = ctype_digit(strval($request->query('limit', 10))) ? $request->query('limit', 10) : 1;
        if ($limit > Constants::MAX_ITEMS_LIMIT) {
            $limit = Constants::MAX_ITEMS_LIMIT;
        }
        $search = urldecode($request->query('search', ''));

        $tags = Models\Tag::where('name', 'LIKE', "%{$search}%")->where('tag_priority', 1)->orderBy('name')->paginate($limit, ['*'], 'page', $page);

        return $this->respondWithSuccess('Tags retrieved successfully', [
            'tags' => TagResource::collection($tags),
            'current_page' => (int) $tags->currentPage(),
            'items_per_page' => (int) $tags->perPage(),
            'total' => (int) $tags->total(),
        ]);
    }

     /**
     * @OA\Post(
     *      path="tags",
     *      operationId="createTags",
     *      tags={"tags"},
     *      summary="create tags",
     *      description="create tags",
     *      @OA\Response(
     *          response=200,
     *          description="Tags created successfully",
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
     *                           property="tags",
     *                           ref="#/components/schemas/Tags"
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
        $createTagDTO = new CreateTagDTO($request->all());

        if (! $request->user()->hasRole(Roles::ADMIN) && ! $request->user()->hasRole(Roles::SUPER_ADMIN)) {
            return $this->respondBadRequest('You do not have permission to add tags');   
        }

        CreateTagInteractor::execute($createTagDTO);
            
        return $this->respondWithSuccess('Tags created successfully');
    }

    /**
     * @OA\Delete(
     *      path="tags",
     *      operationId="deleteTags",
     *      tags={"tags"},
     *      summary="delete tags",
     *      description="delete tags",
     *      @OA\Response(
     *          response=200,
     *          description="Tags deleted successfully",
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
     *                           property="tags",
     *                           ref="#/components/schemas/Tags"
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
        $tag = Models\Tag::where('id', $id)->first();
        if (is_null($tag))
        {
            return $this->respondBadRequest('Tag not found');
        }

        if (! $request->user()->hasRole(Roles::ADMIN) && ! $request->user()->hasRole(Roles::SUPER_ADMIN)) {
            return $this->respondBadRequest('You do not have permission to add tags');   
        }
     
        $tag->delete();

        return $this->respondWithSuccess('Tags Deleted successfully', [
            'tag' => $tag,
        ]);
    }
}
