<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiController;
use App\Models\ApiLogs;
use Illuminate\Routing\Route;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","data":{"current_page":1,"data":[{"id":1,"endpoint":"/api/endpoint","method":"GET","response_time":"0.25s"}],"total":100},"message":"API logs fetched successfully."}'])]
    public function get()
    {
        $ApiLogs = ApiLogs::orderBy('id', 'desc')->paginate(100);
        return ['status' => "true", 'data' => $ApiLogs, 'message' => "Order time should be 30 minutes ahead of now."];
    }
}
