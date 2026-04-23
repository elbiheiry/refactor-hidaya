<?php

namespace Modules\Notification\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Modules\User\Entities\User;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Lib\PushNotification;

class NotificationController extends Controller
{
    protected $status = "false";
    protected $message = "";
    protected $data = [];

    /**
     * Update notification permissions for the authenticated user
     *
     * @param Request $request
     * @return void
     */
    public function notificationPermissions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            $this->status = "false";
            $this->message = $validator->errors()->first();
            return $this->response();
        }

        $user_data = User::where('id', Auth::user()->id)->first();
        if (!empty($user_data)) {
            $user_data->notification_permissions = $request['status'];
            $user_data->save();
            $this->status = "true";
            $this->data = $user_data;
            if ($request['status'] == 1) {
                $this->message = trans('api_user.get_profile.notification_on');
            } else {
                $this->message = trans('api_user.get_profile.notification_off');
            }
        } else {
            $this->status = "false";
            $this->message = trans('api_user.get_profile.error');
            $this->data = new \stdClass();
        }

        return $this->response();
    }

    /**
     * Get user notifications
     *
     * @param Request $request
     * @return void
     */
    public function getNotification(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $notifications = Notification::where('user_id', $user_id)
                ->orderBy('id', 'desc')
                ->paginate(10);
            if (isset($notifications[0])) {
                foreach ($notifications as $k => $noti) {
                    if ($noti->is_read == 0) {
                        $noti->is_read = 1;
                        $noti->save();
                    }
                    $sender_info = User::getBasicInfo($noti->sender_id);
                    $this->forceEmptyDataAsObject();
                    $notifications[$k]['sent_at'] = $noti->created_at->diffForHumans();
                    if ($noti->type == 'POSTADD') {
                        $data['sender_into'] = $sender_info;
                    } else {
                        $data['sender_into'] = $sender_info;
                    }

                    $notifications[$k]->sender_info = $data['sender_into'];
                }
                $this->status = "true";
                $this->message = trans('api_common.notification.success');
                $this->data = $notifications;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.notification.not_found');
                $this->data = collect([]);
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        return $this->response();
    }

    /**
     * Remove single or all user notifications
     *
     * @param Request $request
     * @return void
     */
    public function removeNotification(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            if (isset($input['notification_id']) && $input['notification_id'] != "'") {
                Notification::where('id', $input['notification_id'])->where('user_id', $user_id)->delete();
            } else {
                Notification::where('user_id', $user_id)->delete();
            }

            $this->status = "true";
            $this->message = trans('api_common.notification.delete');
            $this->data = collect([]);
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        return $this->response();
    }

    /**
     * Send push notification for chat messages
     *
     * @param Request $request
     * @return void
     */
    public function chatNotification(Request $request)
    {
        $other_user_id = $request->other_user_id;
        $msg_permission = User::select('message_permission')->find($other_user_id);
        if ($msg_permission && $msg_permission->message_permission) {
            $user_id = $request->user_id;
            $chatData =  DB::table("message")->select('message.*', 'first_name', 'last_name', 'users.thumb_image as user_thumb_image')->join('users', 'users.id', 'message.user_id')->where('other_user_id', $other_user_id)->orderBy('message.id', 'desc')->first();
            $message = [
                'title' => $chatData->first_name . " " . $chatData->last_name,
                'description' => $chatData->message_type == "TEXT" ? base64_decode($chatData->msg) : $chatData->message_type
            ];
            //$data = json_encode(['user_id'=>$user_id,'other_user_id'=>$other_user_id]);
            $data = json_encode(['type' => 'CHAT', 'chat_data' => $chatData]);
            PushNotification::NotifyAll($other_user_id, $message, $data);
        }
        $this->data = new \stdClass();
        return $this->response();
    }

    /**
     * Send JSON response
     */
    private function response()
    {
        return response()->json([
            'status' => $this->status,
            'message' => $this->message,
            'data' => $this->data
        ]);
    }
}
