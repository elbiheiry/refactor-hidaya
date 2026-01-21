<?php

namespace Modules\Common\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiController;
use Modules\Common\Entities\ApiLogs;
use Illuminate\Routing\Route;

class ApiLogController extends Controller
{
    /**
     * Where to redirect users after registration.
     *
     * @var string
     */

    /**
     * Get API logs from database
     *
     * @OA\Get(
     *     path="/api/api-log",
     *     tags={"Common"},
     *     summary="Get API logs",
     *     description="Retrieve paginated list of API request logs (admin/debugging)",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Logs retrieved"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function get()
    {
        $ApiLogs = ApiLogs::orderBy('id', 'desc')->paginate(100);
        return ['status' => "true", 'data' => $ApiLogs, 'message' => "Order time should be 30 minutes ahead of now."];
    }
}
