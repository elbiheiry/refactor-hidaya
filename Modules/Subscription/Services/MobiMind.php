<?php

namespace Modules\Subscription\Services;

use App\Enums\Subscriber;
use Modules\Subscription\Entities\UserTransaction;
use Modules\User\Entities\User;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MobiMind
{
    public $packages;
    public function __construct()
    {
        $this->packages = [
            'Zain' => [
                [
                    'id' => 99943039,
                    'name' => 'Daily',
                    'days' => 1
                ],
            ],

            'Mobily' => [
                [
                    'id' => 99942353,
                    'name' => 'Daily',
                    'days' => 1
                ],
                [
                    'id' => 99942935,
                    'name' => 'Weekly',
                    'days' => 7
                ],
                [
                    'id' => 99942936,
                    'name' => 'Monthly',
                    'days' => 30
                ],
            ],

            'STC' => [
                [
                    'id' => 99942866,
                    'name' => 'Daily',
                    'days' => 1
                ],
                [
                    'id' => 99943040,
                    'name' => 'Weekly',
                    'days' => 7
                ],
                [
                    'id' => 99943041,
                    'name' => 'Monthly',
                    'days' => 30
                ],
            ],
        ];
    }

    protected function generateToken()
    {
        $credentials = config('mobimind.username') . ':' . config('mobimind.password');
        $token = "Basic " . base64_encode($credentials);

        return $token;
    }

    /**
     * Generate a unique ClickID.
     *
     * @return string
     */
    protected function generateClickID(): string
    {
        // Generate a random string of up to 50 characters
        $clickID = substr(bin2hex(random_bytes(25)), 0, 50);
        // session(['clickID' => $clickID]);
        session()->put('clickID', $clickID);
        return $clickID;
    }

    protected function headersToBase64Text()
    {
        $headers = request()->header(); // Get all request headers

        // // Ensure ClickID is included
        // $headers['ClickID'][0] = $this->generateClickID();

        // Add Authorization header if required
        // $headers['Authorization'][0] = $this->generateToken();

        // Flatten headers array
        foreach ($headers as $key => $value) {
            $headers[$key] = $value[0];
        }

        // Convert headers to JSON and Base64 encode
        $jsonHeader = json_encode($headers);
        $base64Header = base64_encode($jsonHeader);

        return $base64Header;
    }

    public function encodeUserIp($ip)
    {
        // Get the end user's IP address
        $userIp = Request::ip();

        // Encode the IP address to Base64 UTF-8
        $base64Ip = base64_encode($userIp);

        return $base64Ip;
    }

    public function AntiFraud($request)
    {
        $base64Header = $this->headersToBase64Text();
        $clickID = $this->generateClickID(); // Get ClickID automatically

        $url = 'https://antifraud.cgparcel.net/AntiFraud/Prepare/?Page=1'
            . '&ChannelID=' . $request->input('channelID')
            . '&ClickID=' . $clickID
            . '&Headers=' . $base64Header
            . '&UserIP=' . base64_encode($request->input('ip'));

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HEADER => true, // include headers in the output
        ]);

        $response = curl_exec($curl);

        // Separate headers and body
        $header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $raw_headers = substr($response, 0, $header_size);
        $body = substr($response, $header_size); // this is the response body without headers

        curl_close($curl);

        $headers = [];
        $header_lines = explode("\r\n", trim($raw_headers));
        foreach ($header_lines as $line) {
            if (strpos($line, ':') !== false) {
                [$key, $value] = explode(': ', $line, 2);
                $headers[$key] = $value;
            }
        }
        // Prepare data to be written to the file
        $data = [
            'timestamp' => now(),
            'MCPuniqid' => $headers['MCPuniqid'] ?? null,
            'AntiFrauduniqid' => $headers['AntiFrauduniqid'] ?? null,
            'url' => $url,
            'clickID' => $clickID,
            // 'response' => $body,
        ];

        // Convert the data to a string (formatted as JSON)
        $dataString = json_encode($data, JSON_PRETTY_PRINT);
        $filePath = storage_path('app/anti_fraud_data.json');

        if (file_exists($filePath)) {
            // Delete the file
            unlink($filePath);

            // Store the data in a custom file (append mode)
            Storage::disk('local')->append('anti_fraud_data.json', $dataString . PHP_EOL);
        } else {
            // Store the data in a custom file (write mode)
            Storage::disk('local')->put('anti_fraud_data.json', $dataString . PHP_EOL);
        }

        $data = [
            'headers' => $headers,
            'response' => $body, // only the body
            'clickID' => $clickID,
            'url' => $url,
            'ip' => $request->input('ip'),
        ];

        return response()->json($data);
    }

    public function pinRequest($request)
    {
        $token = $this->generateToken();

        $data = [
            "API" => [
                'ClickID' => $request->input('clickID'), // Use ClickID automatically
                'MSISDN' => (int) '966' . $request->input('phone'),
                "ChannelID" => (int) $request->input('channelID'),
                "SPID" => (int) config('mobimind.profileID'),
                "LanguageID" => $request->input('locale') == 'en' ? 3 : 2,
                "AntiFrauduniqid" => $request->input('AntiFrauduniqid')
            ]
        ];

        if ($request->input('operator') === 'STC') {
            unset($data['API']['SPID']);
            $data['API'] = array_merge($data['API'], [
                'IP' => Request::ip(),
                'Merchant_ID' => 1433,
                'Platform' => $request->input('platform'),
            ]);

            $data1 = base64_encode(json_encode($data));

            $url = 'https://apisdp.digitalsp.net/api/v1/PINRequest/Redirect?OP=SA_STC&Data=' . $data1 . '&K=NGY1NWMyNWQwODk2NGNjYzhmYmFlZmNhY2RiYzAyZjc=';
            $response = $url;

            return $response;
        } else {
            $url = 'http://apisdp.digitalsp.net/api/V1/PINRequest';
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($data),

                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json; charset=UTF-8',
                    "Authorization: $token"
                ],
            ]);
            $response = curl_exec($curl);

            curl_close($curl);

            return json_decode($response, true);
        }
    }


    public function pinApprove($request)
    {
        $token = $this->generateToken();

        $data = [
            "API" => [
                'ClickID' => $request->input('clickID'), // Use ClickID automatically
                'MSISDN' => (int) '966' . $request->input('phone'),
                "ChannelID" => (int) $request->input('channelID'),
                "SPID" => (int) config('mobimind.profileID'),
                "LanguageID" => $request->input('locale') == 'en' ? 3 : 2,
                "Pin" => (int) $request->input('otp'),
                "AntiFrauduniqId" => $request->input('AntiFrauduniqid')
            ]
        ];

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'http://apisdp.digitalsp.net/api/V1/PINVerify',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json; charset=UTF-8',
                "Authorization: $token"
            ],
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Extract the access_token
        return $responseData;
    }

    public function callback($request)
    {
        try {
            $phone = Str::replace('966', '', $request->input('MSISDN'));
            $password = rand(10000000, 99999999);
            $data = [
                'phone_code' => '966',
                'role_id' => 2,
                'is_deleted' => 0,
                'status' => '1'
            ];

            if ($request->get('STATUS') === 'ACT-SB') {
                $data['password'] = bcrypt($password);
            }

            $user = User::updateOrCreate([
                'phone_number' => $phone,
            ], $data);

            // $transaction = $user->transactions()->latest()->first();

            if ($request->get('STATUS') === 'ACT-SB') {
                $request['message'] = $request->input('locale') == 'ar' ? 'يرجى استخدام كلمة المرور التالية لدخول الحساب:' . $password : 'Please use this password to enter your account: ' . $password;
                $request['password'] = $password;
                $request['username'] = strlen($user->phone_number) > 9 ? $user->phone_number : $user->phone_code . $user->phone_number;
                $request['dynamic'] = 1;
                $request['channelID'] = $request->ChannelID;
                $request['phone'] = strlen($user->phone_number) > 9 ? $user->phone_number : $user->phone_code . $user->phone_number;

                $this->sendSMS($request);
            }

            $days = $this->getDaysByChannelId($request->input('ChannelID'));

            $transaction = UserTransaction::create([
                'user_id' => $user->id,
                'status' => $request->input('STATUS'),
                'reason' => $request->input('Reason') ?? null,
                'RequestID' => $request->input('RequestID') ?? null,
                'channel_id' => $request->input('ChannelID') ?? null,
                'Price' => $request->input('Price') ?? null,
                'ClickID' => $request->input('password') ?? null,
                'AntiFrauduniqid' => $request->input('AntiFrauduniqid') ?? null,
                'end_at' => now()->addDays($days)
            ]);

            return [
                'status' => 'success',
                'message' => 'Transaction created successfully',
                'transaction' => $transaction,
                // 'request' => $request->all(),
            ];
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    private function getDaysByChannelId($channelId)
    {
        foreach ($this->packages as $operatorPackages) {
            foreach ($operatorPackages as $package) {
                if ($package['id'] == $channelId) {
                    return $package['days'];
                }
            }
        }

        return null; // or throw an exception if not found
    }

    public function SyncUser($request)
    {
        $user = User::where('phone_number', $request->input('phone'))->first();
        $data = [];

        if ($user) {

            $user->is_deleted = 0;
            $user->status = 1;

            $user->save();

            $data['user'] = [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone_number,
                'is_plan_purchase' => $user->isPlanPurchaseForLP(),
            ];

            $transaction = $user->transactions()->latest()->first();

            if (isset($transaction)) {
                $data['transaction'] = [
                    'id' => $transaction->id,
                    'status' => Subscriber::getValue($transaction->status),
                    'reason' => $transaction->reason,
                    'end_at' => $transaction->end_at,
                    'channel_id' => $transaction->channel_id
                ];
            } else {
                $data['transaction'] = null;
            }
        }

        return $data;
    }

    public function sendSMS($request)
    {
        $token = $this->generateToken();

        $data = [
            "API" => [
                'ClickID' => $request['clickID'] ?? $this->generateClickID(), // Use ClickID automatically
                'MSISDN' => (int) $request['phone'],
                "ChannelID" => (int) $request['channelID'],
                "SPID" => (int) config('mobimind.profileID'),
                "LanguageID" => $request['locale'] == 'en' ? 3 : 2,
                "Text" =>  $request['message'],
                "Dynamic" => $request['dynamic'] ?? 0,
                "PortalPassword" => $request['password'] ?? null,
                "PortalUser" => $request['username'] ?? null,
            ]
        ];

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'http://apisdp.digitalsp.net/api/V1/MT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json; charset=UTF-8',
                "Authorization: $token"
            ],
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        // Decode the JSON response
        $responseData = json_decode($response, true);

        // Extract the access_token
        return $responseData;
    }

    public function unsubscribeUrl($request): string
    {
        // Base unsubscribe URL
        $baseUrl = 'http://ussu.digitalsp.net/Unsubscribe';

        // Generate a unique transaction ID (must be unique per request)
        $transactionId = strtoupper(Str::random(12)); // Example: 'A1B2C3D4E5F6'

        // Partner key from config
        $partnerKey = config('mobimind.password'); // make sure to set this in your config

        // Ensure MSISDN format is correct
        $msisdn = '966' . ltrim($request->phone, '0');

        // Create the hash using HMAC-SHA256
        $text = $request->channelID . $msisdn . $transactionId;
        $hash = hash_hmac('sha256', $text, $partnerKey);
        $locale = $request->locale == 'en' ? 3 : 2;

        // Build final URL
        $unsubscribeUrl = "{$baseUrl}?ChannelID={$request->channelID}&msisdn={$msisdn}&TransactionID={$transactionId}&Hash={$hash}&languageID={$locale}";

        return $unsubscribeUrl;
    }
}
