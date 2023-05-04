<?php

namespace App\Http\Controllers;

use App\Utils\RestResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(title="Flok API", version="1")
 *  @OA\Get(
 *     path="/example/endpoint",
 *     @OA\Response(response="200", description="An example endpoint")
 * )
 */

class Controller extends BaseController
{
    use AuthorizesRequests;
    use DispatchesJobs;
    use ValidatesRequests;
    use RestResponse;
}
