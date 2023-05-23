<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CountryController extends Controller
{
    /**
     * @OA\Get(
     *      path="countries",
     *      operationId="listCountries",
     *      tags={"countries"},
     *      summary="list countries",
     *      description="list countries",
     *      @OA\Response(
     *          response=200,
     *          description="Countries retrieved successfully",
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
     *                           property="countries",
     *                           ref="#/components/schemas/Country"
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
        return $this->respondWithSuccess('Countries retrieved successfully', [
            'countries' => Cache::rememberForever('request:countries', function () {
                return Models\Country::orderBy('name')->get();
            }),
        ]);
    }
}
