<?php

namespace Modules\Notification\Http\Controllers\Admin;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Notification\Lib\PushNotification;
use Modules\User\Entities\UserDevices;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{

    public $pageUrl = "notification";
    public $langPath = "notification";
    public function __construct() {}
    public function index(Request $request)
    {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => 'notification',
            'pagePath' => 'notification',
            'tenants' => Tenant::pluck('name', 'id')->toArray(),
        ];
        return view('notification::admin.notification.create', $data);
    }

    public function sendNotification(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'tenant_id' => 'nullable|exists:tenants,id',
        ]);

        $message = ['title' => $request['title'], 'description' => $request['message']];
        $tenantId = $request->input('tenant_id');

        if ($tenantId) {
            $androidTokens = UserDevices::query()
                ->join('users', 'users.id', '=', 'user_id')
                ->where('users.tenant_id', $tenantId)
                ->where('device_type', 'ANDROID')
                ->where('users.notification_permissions', 1)
                ->whereNotNull('device_id')
                ->where('device_id', '!=', '')
                ->pluck('device_id')
                ->unique()
                ->values()
                ->all();

            foreach ($androidTokens as $token) {
                PushNotification::sendAndroidNotification($token, $message, '', 'ADMIN_BULK', false);
            }

            UserDevices::query()
                ->join('users', 'users.id', '=', 'user_id')
                ->where('users.tenant_id', $tenantId)
                ->where('device_type', 'IOS')
                ->whereNotNull('device_id')
                ->where('device_id', '!=', '')
                ->where('device_id', '!=', 'simulator')
                ->where('users.notification_permissions', 1)
                ->chunk(200, fn(Collection $devices) => PushNotification::sendAlertMsg($devices->pluck('device_id')->toArray(), $message, '', 'ADMIN_BULK'));
        } else {
            PushNotification::adminNotifyAll($message, '', 'ADMIN_BULK');
        }

        session()->flash('alert-success', trans("admin_lang.record_add_success"));

        return redirectRoute($this->pageUrl . '.index');
    }

    public function subscribeTokensToTopic()
    {
        $tokens = UserDevices::query()
            ->join('users', 'users.id', '=', 'user_id')
            ->where('device_type', 'ANDROID')
            ->where('notification_permissions', 1)
            ->pluck('device_id')->toArray();

        $url = "https://iid.googleapis.com/iid/v1:batchAdd";

        $headers = [
            'Authorization: Bearer ' . PushNotification::getAccessToken(),
            'Content-Type: application/json',
            'access_token_auth: true'
        ];

        $topic = 'users';

        // Firebase allows only up to 1000 tokens per request
        $chunks = array_chunk($tokens, 1000);  // Split the tokens into batches of 1000

        foreach ($chunks as $batch) {
            $data = [
                'to' => "/topics/" . $topic,
                'registration_tokens' => $batch // Send the batch of 1000 or fewer tokens
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $result = curl_exec($ch);
            curl_close($ch);

            // Log or handle the result for each batch
            Log::info('Batch result: ' . $result);
        }

        return response()->json(['message' => 'Tokens successfully subscribed in batches']);

        // PushNotification::subscribeToTopic($tokens, 'users');
    }
}
