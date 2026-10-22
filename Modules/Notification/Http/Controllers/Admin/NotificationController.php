<?php

namespace Modules\Notification\Http\Controllers\Admin;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Notification\Lib\PushNotification;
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
            'tenants' => Tenant::query()->where('status', 1)->pluck('name', 'id')->toArray(),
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
        $tenantId = $request->filled('tenant_id') ? (int) $request->input('tenant_id') : null;

        if ($tenantId) {
            $counts = $this->sendNotificationsToTenant($tenantId, $message);

            if (($counts['android_count'] + $counts['ios_count']) === 0) {
                session()->flash('alert-danger', 'No recipient devices found for the selected tenant.');
                return redirectRoute($this->pageUrl . '.index');
            }
        } else {
            PushNotification::adminNotifyAll($message, '', 'ADMIN_BULK');
        }

        session()->flash('alert-success', trans("admin_lang.record_add_success"));

        return redirectRoute($this->pageUrl . '.index');
    }

    private function sendNotificationsToTenant(?int $tenantId, array $message): array
    {
        $androidQuery = DB::table('user_devices')
            ->join('users', 'users.id', '=', 'user_devices.user_id')
            ->where('user_devices.device_type', 'ANDROID')
            ->where('users.notification_permissions', 1)
            ->whereNotNull('user_devices.device_id')
            ->where('user_devices.device_id', '!=', '');

        $iosQuery = DB::table('user_devices')
            ->join('users', 'users.id', '=', 'user_devices.user_id')
            ->where('user_devices.device_type', 'IOS')
            ->where('users.notification_permissions', 1)
            ->whereNotNull('user_devices.device_id')
            ->where('user_devices.device_id', '!=', '')
            ->where('user_devices.device_id', '!=', 'simulator');

        if ($tenantId) {
            $androidQuery->where('users.tenant_id', $tenantId)->where('device_type', 'ANDROID');
            $iosQuery->where('users.tenant_id', $tenantId)->where('device_type', 'IOS');
        }

        $androidTokens = $androidQuery
            ->pluck('user_devices.device_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $androidResults = [];

        foreach ($androidTokens as $token) {
            $androidResults[] = PushNotification::sendAndroidNotification($token, $message, '', 'ADMIN_BULK', false);
        }

        $iosTokens = $iosQuery
            ->pluck('user_devices.device_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $iosResults = [];

        if (!empty($iosTokens)) {
            foreach (array_chunk($iosTokens, 200) as $batch) {
                $iosResults[] = PushNotification::sendAlertMsg($batch, $message, '', 'ADMIN_BULK');
            }
        }

        $counts = [
            'tenant_id' => $tenantId,
            'android_count' => count($androidTokens),
            'ios_count' => count($iosTokens),
            'android_results' => $androidResults,
            'ios_results' => $iosResults,
        ];

        Log::info('Notification tenant send summary', $counts);

        return $counts;
    }

    public function subscribeTokensToTopic()
    {
        $tokens = DB::table('user_devices')
            ->join('users', 'users.id', '=', 'user_devices.user_id')
            ->where('device_type', 'ANDROID')
            ->where('notification_permissions', 1)
            ->pluck('user_devices.device_id')->toArray();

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
