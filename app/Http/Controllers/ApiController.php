<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;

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

    public function successResponse($data = [], $message = null, array $additional_data = []): JsonResponse
    {
        return response()->json([
            'status' => 'true',
            'message' => $message,
            'data' => $data,
            'token' => '',
            'user_status' => 'true',
            'request_data' => request()->all(),
        ] + $additional_data);
    }

    public function errorResponse($data, $message = null, array $additional_data = []): JsonResponse
    {
        return response()->json([
            'status' => 'false',
            'message' => $message,
            'data' => $data,
            'token' => '',
            'user_status' => 'true',
            'request_data' => request()->all(),
        ] + $additional_data);
    }

    public function response()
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
            'data' => (object) $this->data,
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
            'data' => (object) $this->data,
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
}
