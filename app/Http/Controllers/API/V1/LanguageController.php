<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LanguageController extends Controller
{
     /**
     * @OA\Get(
     *      path="languages",
     *      operationId="listLanguages",
     *      tags={"languages"},
     *      summary="list languages",
     *      description="list languages",
     *      @OA\Response(
     *          response=200,
     *          description="Languages retrieved successfully",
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
     *                           property="languages",
     *                           ref="#/components/schemas/Language"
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
        return $this->respondWithSuccess('Languages retrieved successfully', [
            'languages' => Cache::rememberForever('request:languages', function () {
                return Models\Language::orderBy('name')->get();
            }),
        ]);
    }
}
