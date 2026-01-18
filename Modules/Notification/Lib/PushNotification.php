<?php

namespace Modules\Notification\Lib;

use Pushok\Client;
use Pushok\Payload;
use Pushok\AuthProvider;
use Pushok\Notification;
use Pushok\Payload\Alert;
use App\Models\UserDevices;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Google_Client;
use GuzzleHttp\Client as GuzzleClient;

class PushNotification
{

    public $live = false;

    public static  function sendAlertMsg($device_tokens, $message, $dictionary = '', $type = '', $sound = '', $silent = 0)
    {
        $options = [
            'key_id' => 'SF9J45W55J', // The Key ID obtained from Apple developer account
            'team_id' => 'K3R975VS5B', // The Team ID obtained from Apple developer account
            'app_bundle_id' => 'com.hidaya.iosapp', // The bundle ID for app obtained from Apple developer account
            'private_key_path' => base_path("public/AuthKey_SF9J45W55J.p8"), // Path to private key
            'private_key_secret' => null // Private key secret
        ];

        $authProvider = AuthProvider\Token::create($options);

        $alert = Alert::create()->setTitle($message['title']);
        $alert = $alert->setBody($message['description']);

        $body = array(
            'alert' => $message['description'],
            'dictionary' => $dictionary,
            'type' => $type,
            'sound' => "default",
            'badge' => 1,
            "content-available" => 1
        );

        $payloadd = json_encode($body);

        $payload = Payload::create()->setAlert($alert);

        //set notification sound to default
        $payload->setSound('default');

        //add custom value to your notification, needs to be customized

        $payload->setCustomValue('data', $payloadd);

        $notifications = [];
        // $device_tokens = ['839CD612DE7734D3287C6108F8622B9D5CD145A2AB864703BE843493D913620B'];
        foreach ($device_tokens as $deviceToken) {
            $notifications[] = new Notification($payload, $deviceToken);
        }

        $client = new Client($authProvider, env('APP_ENV') === 'local' ? false : true);
        $client->addNotifications($notifications);

        $responses = $client->push(); // returns an array of ApnsResponseInterface (one Response per Notification)

        return true;
    }

    public static function sendIOSAuthNotification($reg_id, $message, $data = '', $type = "")
    {
        $authKey = base_path("public/AuthKey_SU235MQ2VM.p8");
        $teamId = 'P3MD5K99ZZ';
        $tokenId = 'SU235MQ2VM';
        $bundleId = 'com.hidaya.iosapp';
        $devToken = 'ecffdc85e78377352005686bcc3fd8079fedcdcbd6a53c9a4af8d916a9262665';

        $notification_payload = [
            'alert' => [
                'title' => "Hello local",
                'body' => "Hello from  local Hidaya"
            ]
        ];
        $production = false;
        $token_key = file_get_contents($authKey);

        $jwt_header = [
            'alg' => 'ES256',
            'kid' => $tokenId
        ];

        $jwt_payload = [
            'iss' => $teamId,
            'iat' => time()
        ];

        $raw_token_data = PushNotification::b64($jwt_header, true) . "." . PushNotification::b64($jwt_payload, true);
        $signature = '';
        openssl_sign($raw_token_data, $signature, $token_key, 'SHA256');
        $jwt = $raw_token_data . "." . PushNotification::b64($signature);

        $request_body = json_encode($notification_payload);
        $endpoint = $production ? 'https://api.push.apple.com/3/device' : 'https://api.development.push.apple.com/3/device';
        foreach ($reg_id as $devToken) {
            $url = "$endpoint/$devToken";
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POSTFIELDS => $request_body,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
                CURLOPT_HTTPHEADER => [
                    "content-type: application/json",
                    "authorization: bearer $jwt",
                    "apns-topic: $bundleId"
                ]
            ]);
            $response = curl_exec($ch);
            $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
        }
        header('Content-Type: text/plain');

        echo "-----";
        echo "HTTP Code: $httpcode\n";
        echo "cURL Error: " . var_export($err, true) . "\n";
        echo "Response: \n$response\n";
    }
    public static function b64($raw, $json = false)
    {
        if ($json) $raw = json_encode($raw);
        return str_replace('=', '', strtr(base64_encode($raw), '+/', '-_'));
    }
    public static function sendIOSNotification($device_tokens, $message, $data = '')
    {

        $passphrase = 'kweeke123';
        $pem = base_path("public/push.pem");
        //$apns_url = 'gateway.push.apple.com';
        $apns_url = 'gateway.sandbox.push.apple.com';

        $ctx = stream_context_create();
        stream_context_set_option($ctx, 'ssl', 'local_cert', $pem);
        stream_context_set_option($ctx, 'ssl', 'passphrase', $passphrase);
        //stream_context_set_option($ctx, 'ssl', 'local_cert', APPPATH.'services/YachtMe_APN_Dis_Certificates.pem');

        $fp = stream_socket_client('ssl://' . $apns_url . ':2195', $err, $errstr, 60, STREAM_CLIENT_CONNECT | STREAM_CLIENT_PERSISTENT, $ctx);
        if (!$fp) {
            exit("Failed to connect: $err $errstr" . PHP_EOL);
        }
        $body['aps'] = array(
            'alert' => array(
                'title' => $message['title'],
                'body' => $message['description'],
            ),
            'data' => $data,
            'sound' => 'default',
            'badge' => 1
        );
        // Encode the payload as JSON
        $payload = json_encode($body);
        foreach ($device_tokens as $device_token) {
            // Build the binary notification
            $msg = chr(0) . pack('n', 32) . pack('H*', $device_token) . pack('n', strlen($payload)) . $payload;
            // Send it to the server
            $result = fwrite($fp, $msg, strlen($msg));
        }
        // Close the connection to the server
        fclose($fp);
    }

    public static function sendAndroidNotification($target, $message, $data = '', $type = "", $isTopic = false)
    {
        $accessToken = self::getAccessToken();
        if (is_array($target)) {
            if (sizeof($target) == 1) {
                $target = $target[0];
            }
        }

        $targetKey = $isTopic ? 'topic' : 'token';

        $notificationData = [
            "message" => [
                $targetKey => $target,
                "notification" => [
                    "title" => $message['title'],
                    "body" => $message['description'],
                ],
                "data" => [
                    "title" => $message['title'],
                    "body" => $message['description'],
                    "type" => $type,
                    "custom_data" => $data,
                    "content_available" => "1",
                    "force-start" => "1",
                    "click_action" => "FCM_PLUGIN_ACTIVITY",
                    "sound" => "default"
                ],
                "android" => [
                    "priority" => "high",
                    "notification" => [
                        "click_action" => "FCM_PLUGIN_ACTIVITY",
                        "sound" => "default"
                    ]
                ]
            ]
        ];

        $dataString = json_encode($notificationData);

        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/v1/projects/hidaya-42279/messages:send');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $dataString);

        $result = curl_exec($ch);
        curl_close($ch);
        // dd($result);

        return $result;
    }

    public static function getAccessToken()
    {
        // Path to the service account key file (the JSON file you downloaded)
        $serviceAccountPath = storage_path('firebase.json');

        // Create a new Google client instance
        $client = new Google_Client();
        $client->setAuthConfig($serviceAccountPath);

        // Set the required scopes for Firebase Cloud Messaging
        $client->addScope('https://www.googleapis.com/auth/cloud-platform');

        // Generate and return the OAuth 2.0 access token
        if ($client->isAccessTokenExpired()) {
            $client->fetchAccessTokenWithAssertion();
        }

        return $client->getAccessToken()['access_token'];
    }

    public static function subscribeToTopic(array $tokens, $topic)
    {
        $url = "https://iid.googleapis.com/iid/v1:batchAdd";

        $headers = [
            'Authorization: Bearer ' . self::getAccessToken(),
            'Content-Type: application/json',
            'access_token_auth: true'
        ];

        $data = [
            'to' => "/topics/" . $topic,
            'registration_tokens' => $tokens // array, ["fsa...", "fffd..."]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $result = curl_exec($ch);
        curl_close($ch);
        return json_decode($result, true);
    }

    public static function NotifyAll($users, $message = [], $data = "", $type = "")
    {
        $users = is_array($users) ? $users : explode(',', $users);
        $deviceinfo_android = \App\Models\UserDevices::join('users', 'users.id', '=', 'user_id')->whereIn('user_id', $users)->where('device_type', 'ANDROID')->where('notification_permissions', 1)->value('device_id');
        $deviceinfo_iso = \App\Models\UserDevices::join('users', 'users.id', '=', 'user_id')->whereIn('user_id', $users)->where('device_type', 'IOS')->where('notification_permissions', 1)->pluck('device_id')->toArray();
        if (!empty($deviceinfo_android)) {
            PushNotification::sendAndroidNotification($deviceinfo_android, $message, $data, $type, false);
        }
        if (!empty($deviceinfo_iso)) {
            PushNotification::sendAlertMsg($deviceinfo_iso, $message, $data, $type);
        }
    }

    public static function adminNotifyAll($message = [], $data = "", $type = "")
    {
        PushNotification::sendAndroidNotification('users', $message, $data, $type, true);

        UserDevices::query()
            ->join('users', 'users.id', '=', 'user_id')
            ->where('device_type', 'IOS')
            ->whereNotNull('device_id')
            ->where('device_id', '!=', '')
            ->where('device_id', '!=', 'simulator')
            ->where('users.notification_permissions', 1)
            ->chunk(200, fn(Collection $devices) => PushNotification::sendAlertMsg($devices->pluck('device_id')->toArray(), $message, $data, $type));
    }
}
