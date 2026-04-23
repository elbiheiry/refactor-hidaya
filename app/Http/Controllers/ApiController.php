<?php

namespace App\Http\Controllers;

use Modules\User\Entities\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;

/**
 * @OA\Info(
 *      version="1.0.0",
 *      title="Hidaya API Documentation",
 *      description="Islamic content management platform API",
 *      @OA\Contact(
 *          email="support@hidaya.com"
 *      ),
 *      @OA\License(
 *          name="Proprietary",
 *          url="https://hidaya.com/license"
 *      )
 * )
 *
 * @OA\Server(
 *      url="/",
 *      description="API Server"
 * )
 *
 * @OA\SecurityScheme(
 *      securityScheme="bearerAuth",
 *      type="http",
 *      scheme="bearer",
 *      bearerFormat="JWT",
 *      description="Enter your bearer token in the format: Bearer {token}"
 * )
 *
 * @OA\Tag(
 *      name="Authentication",
 *      description="User authentication endpoints"
 * )
 *
 * @OA\Tag(
 *      name="Users",
 *      description="User management endpoints"
 * )
 *
 * @OA\Tag(
 *      name="Quran",
 *      description="Quran chapters and verses"
 * )
 *
 * @OA\Tag(
 *      name="Music",
 *      description="Islamic music and nasheed management"
 * )
 *
 * @OA\Tag(
 *      name="Dua",
 *      description="Dua categories and supplications"
 * )
 *
 * @OA\Tag(
 *      name="Athkar",
 *      description="Daily Athkar (remembrance)"
 * )
 *
 * @OA\Tag(
 *      name="Radio",
 *      description="Islamic radio streams and playlists"
 * )
 *
 * @OA\Tag(
 *      name="Reels",
 *      description="Short Islamic video content"
 * )
 *
 * @OA\Tag(
 *      name="Groups",
 *      description="User groups and communities"
 * )
 *
 * @OA\Tag(
 *      name="Plans",
 *      description="Subscription plans"
 * )
 *
 * @OA\Tag(
 *      name="Quiz",
 *      description="Islamic knowledge quizzes"
 * )
 *
 * @OA\Tag(
 *      name="Common",
 *      description="Common utilities and settings"
 * )
 *
 * @OA\Tag(
 *      name="Location",
 *      description="Location and tenant resolution endpoints"
 * )
 */
class ApiController extends BaseController
{
    use AuthorizesRequests,
        DispatchesJobs,
        ValidatesRequests;

    public $status = 'false';

    public $message = '';

    public $data = [];

    public $token = '';

    public $user_status = 'true';

    /**
     * Controls how empty data should be serialized:
     * - auto: keep empty arrays as []
     * - object: force empty data to {}
     * - array: force empty data to []
     */
    public $empty_data_shape = 'auto';

    public function successResponse($data = [], $message = null, array $additional_data = []): JsonResponse
    {
        $shapeOverride = $this->extractEmptyDataShapeOverride($additional_data);

        return response()->json([
            'status' => 'true',
            'message' => $message,
            'data' => $this->normalizeResponseData($data, $shapeOverride),
            'token' => '',
            'user_status' => 'true',
            'request_data' => request()->all(),
        ] + $additional_data);
    }

    public function errorResponse($data, $message = null, array $additional_data = []): JsonResponse
    {
        $shapeOverride = $this->extractEmptyDataShapeOverride($additional_data);

        return response()->json([
            'status' => 'false',
            'message' => $message,
            'data' => $this->normalizeResponseData($data, $shapeOverride),
            'token' => '',
            'user_status' => 'true',
            'request_data' => request()->all(),
        ] + $additional_data);
    }

    public function response()
    {
        //         ini_set( 'serialize_precision', -1 );
        header('Content-Type: application/json');

        // PERFORMANCE FIX: Use authenticated user instead of querying database
        // This was causing 1-2 second delay on every API call
        if (request()->bearerToken() && Auth::check()) {
            $user = Auth::user();
            if ($user && $user->status != 1) {
                $this->user_status = 'false';
            }
        }

        unset($_REQUEST['message_thumb']);
        $resp = [
            'status' => $this->status,
            'message' => $this->message,
            'data' => $this->normalizeResponseData($this->data),
            'token' => $this->token,
            'user_status' => $this->user_status,
            'request_data' => $_REQUEST,
        ];

        echo json_encode($resp);
        exit();
    }

    public function responseCopy()
    {
        //         ini_set( 'serialize_precision', -1 );
        header('Content-Type: application/json');
        if (isset($_REQUEST['user_id'])) {
            $userData = User::where('id', $_REQUEST['user_id'])->first();
            if ($userData) {
                if ($userData->status != 1) {
                    $this->user_status = 'false';
                }
            } else {
                $this->user_status = 'false';
            }
        }
        unset($_REQUEST['message_thumb']);
        $resp = [
            'status' => $this->status,
            'message' => $this->message,
            'data' => $this->normalizeResponseData($this->data),
            'token' => $this->token,
            'user_status' => $this->user_status,
            'request_data' => $_REQUEST,
        ];

        return json_encode($resp);
        // exit();
    }

    public function validate($validator)
    {
        if ($validator->fails()) {
            foreach ($validator->messages()->getMessages() as $field_name => $messages) {
                if (! isset($firstError)) {
                    $firstError = $messages[0];
                }
                $error[$field_name] = $messages[0];
            }
            $this->message = $firstError;

            return false;
        }

        return true;
    }

    protected function forceEmptyDataAsObject(): void
    {
        $this->empty_data_shape = 'object';
    }

    protected function forceEmptyDataAsArray(): void
    {
        $this->empty_data_shape = 'array';
    }

    protected function normalizeResponseData($data, ?string $shapeOverride = null)
    {
        if ($data instanceof AbstractPaginator) {
            // Paginators are object-shaped payloads by contract.
            return $data;
        }

        $shape = $shapeOverride ?? $this->empty_data_shape;

        if ($shape === 'auto' && $this->isPaginatedRequest()) {
            $shape = 'object';
        }

        if ($data === null || (is_array($data) && $data === [])) {
            return $shape === 'object' ? new \stdClass() : [];
        }

        return $data;
    }

    protected function isPaginatedRequest(): bool
    {
        return request()->has('page') || request()->has('per_page');
    }

    protected function extractEmptyDataShapeOverride(array &$additional_data): ?string
    {
        if (! array_key_exists('empty_data_shape', $additional_data)) {
            return null;
        }

        $shape = $additional_data['empty_data_shape'];
        unset($additional_data['empty_data_shape']);

        if (! in_array($shape, ['object', 'array'], true)) {
            return null;
        }

        return $shape;
    }
}
