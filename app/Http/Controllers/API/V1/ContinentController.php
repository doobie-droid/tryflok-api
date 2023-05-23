<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ContinentController extends Controller
{
    /**
     * @OA\Get(
     *      path="continents",
     *      operationId="listContinents",
     *      tags={"continents"},
     *      summary="list continets",
     *      description="list continents",
     *      @OA\Response(
     *          response=200,
     *          description="Continents retrieved successfully",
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
     *                           property="continents",
     *                           ref="#/components/schemas/Continent"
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
        return $this->respondWithSuccess('Continents retrieved successfully', [
            'continents' => Cache::rememberForever('request:continents', function () {
                return Models\Continent::orderBy('name')->get();
            }),
        ]);
    }
}
