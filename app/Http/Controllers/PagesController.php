<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Cms\Entities\Cms;
use App\Models\ContactInquiry;
use EmailProvider;
use App\Lib\AudioStream;

class PagesController extends Controller
{

    /**
     * about rander about page
     * @param  none
     * @return none
     */
    public function about(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $page = Cms::selectRaw($lang . '_title as title,' . $lang . '_content as content')->where('slug', 'about-us')->first();

        return view('page')->with('page', $page);
    }

    /**
     * terms_use rander terms of use page
     * @param  none
     * @return none
     */
    public function termsOfUsePage(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $pageModel = Cms::where('slug', 'terms-and-condition')->first();
        $translation = $pageModel ? $pageModel->translate($lang) : null;
        $page = (object) [
            'title' => $translation->title ?? 'Terms and Conditions',
            'content' => $translation->description ?? '',
        ];
        return view('page')->with('page', $page);
    }

    public function support(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $page = Cms::selectRaw($lang . '_title as title,' . $lang . '_content as content')->where('slug', 'support')->first();
        return view('page')->with('page', $page);
    }

    public function prayerTime(Request $request)
    {
        $city = $request->city;
        $country = $request->country;
        $month = $request->month;
        $year = $request->year;
        $title = $request->title;
        $latitude = $request->latitude;
        $longitude = $request->longitude;
        $method = $request->method;
        $message = '';
        try {
            //$url = 'http://api.aladhan.com/v1/calendarByCity/'.$year.'/'.$month.'?city='.$city.'&country='.$country.'&method=10&month='.$month.'&year='.$year;
            //$data = file_get_contents($url);
            //$data = @file_get_contents("http://api.aladhan.com/v1/calendarByCity/".$year."/".$month."?".http_build_query(['city'=>$city,'country'=>$country,'method'=>10,'month'=>$month,'year'=>$year]));
            //https://api.aladhan.com/v1/calendar/2025/1?latitude=51.5194682&longitude=-0.1360365&method=3&shafaq=general&tune=5%2C3%2C5%2C7%2C9%2C-1%2C0%2C8%2C-6&timezonestring=UTC&calendarMethod=UAQ
            $end_point = "https://api.aladhan.com/v1/calendar/" . $year . "/" . $month . "?latitude=" . $latitude . "&longitude=" . $longitude . "&method=" . $method . "&shafaq=general";
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $end_point,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_TIMEOUT => 30000,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "GET",
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                ),
            ));
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);

            if ($err) {
                $data = [
                    'data' => [],
                    'title' => $title,
                    'city' => $city,
                    'country' => $country,
                    'message' => $err,
                ];
                return view('prayer_time')->with($data);
            } else {
                if (!empty($response)) {
                    $response = json_decode($response);
                    //pr($response,1);
                    if (isset($response->code) && $response->code == 200) {
                        $data = $response->data;
                    } elseif (isset($response->code) && $response->code == 400) {
                        $data = [];
                        $message = $response->data;
                    } elseif ($response->message) {
                        $data = [];
                        $message = $response->message;
                    } else {
                        $data = [];
                        $message = 'Unable to fetch data, please try again.';
                    }
                    $data = [
                        'data' => $data,
                        'title' => $title,
                        'city' => $city,
                        'country' => $country,
                        'message' => $message,
                    ];
                    return view('prayer_time')->with($data);
                } else {
                    $message = 'Unable to fetch data, please try again.';
                    $data = [
                        'data' => [],
                        'title' => $title,
                        'city' => $city,
                        'country' => $country,
                        'message' => $message,
                    ];
                    return view('prayer_time')->with($data);
                }
            }
        } catch (\Exception $e) {
            $message = 'Unable to fetch data, please try after some time.';
            $data = [
                'data' => [],
                'title' => $title,
                'city' => $city,
                'country' => $country,
                'message' => $message,
            ];
            return view('prayer_time')->with($data);
        }
    }

    /**
     * privacy_policy rander privacy policy page
     * @param  none
     * @return none
     */
    public function privacyPolicyPage(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $pageModel = Cms::where('slug', 'privacy-policy')->first();
        $translation = $pageModel ? $pageModel->translate($lang) : null;
        $page = (object) [
            'title' => $translation->title ?? 'Privacy Policy',
            'content' => $translation->description ?? '',
        ];
        return view('page')->with('page', $page);
    }

    /**
     * faqPage rander privacy policy page
     * @param  none
     * @return none
     */
    public function faqPage(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $faqs = \Modules\Faq\Entities\Faq::selectRaw('id,' . $lang . '_title as title,' . $lang . '_description as description')->where('status', 1)->get();
        return view('faq')->with('faqs', $faqs);
    }

    /**
     * contact rander contact page
     * @param  none
     * @return none
     */
    public function contact()
    {
        return view('contact-us');
    }

    /**
     * send_inquiry send inquiry
     * @param  none
     * @return none
     */
    public function send_inquiry(Request $request)
    {
        $input = $request->all();

        $validator = Validator::make($input, [
            'name' => getRule('name', true),
            'email' => getRule('email', true),
            'phone' => getRule('phone', false, true),
            'subject' => 'required|max:100',
            'message' => 'required|max:1000',
            // 'g-recaptcha-response'  =>  getRule('g-recaptcha-response', false)
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();

            session()->flash('alert-danger', 'Errors! Please correct the following errors and submit again.');
            return back()->withErrors($errors)->withInput();
        } else {

            $response = ContactInquiry::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'subject' => $input['subject'],
                'message' => $input['message'],
                'user_ip' => $request->ip()
            ]);

            // send email to admin
            EmailProvider::sendMail(
                'admin-notify-inquiry-mail',
                [
                    'name' => $input['name'],
                    'email' => env('ADMIN_EMAIL', 'shlokjodha@gmail.com'),
                    'inquiry_email' => $input['email'],
                    'phone' => $input['phone'],
                    'subject' => $input['subject'],
                    'message' => $input['message']
                ]
            );

            // send email to user
            EmailProvider::sendMail(
                'user-thanku-inquiry-mail',
                [
                    'name' => $input['name'],
                    'email' => $input['email'],
                    'inquiry_email' => $input['email'],
                    'phone' => $input['phone'],
                    'subject' => $input['subject'],
                    'message' => $input['message']
                ]
            );

            session()->flash('alert-success', 'Thank you for contacting us. We will back to you soon.');
            return back();
        }
    }

    public function passwordChanged()
    {
        return view('password-changed');
    }
    public function deepLinking()
    {

        return view('deep linking');
    }

    public function audioStream(Request $request, $file_id)
    {
        $input = $request->all();
        $file_id = decrypt($file_id);
        $file_path = ("storage/app/public/audio/$file_id");
        /*if ($stream = fopen($file_path, 'r')) {
            while (!feof($stream)) {
                echo fread($stream, 1024);
            }
            fclose($stream);
        }
        return response()->streamDownload(function () use ($file_id) {
            $file_path = url("storage/app/public/audio/$file_id");
            if ($stream = fopen($file_path, 'r')) {
                while (!feof($stream)) {
                    echo fread($stream, 1024);
                }
                fclose($stream);
            }
        }, 'file-name.wav');*/
        $stream = new AudioStream($file_path);
        $stream->start();
    }

    /**
     * Handle deep links and redirect to app stores if app is not installed
     * @param Request $request
     * @param string $type - Type of content (reel, reciter, etc.)
     * @param string $id - Content ID
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function deepLink(Request $request, $type = null, $id = null)
    {
        // Get user agent to detect device type
        $userAgent = $request->header('User-Agent');

        // Store URLs from config
        $androidStoreUrl = 'https://play.google.com/store/apps/details?id=app.hidaya';
        $iosStoreUrl =  'https://apps.apple.com/eg/app/quran-hidaya-%D9%82%D8%B1%D8%A2%D9%86-%D9%87%D8%AF%D8%A7%D9%8A%D8%A9/id1566553099';
        $appScheme = 'hidaya://';

        // Build deep link URL for the app
        $deepLinkPath = '';

        if ($type && $id) {
            $deepLinkPath = "{$type}/{$id}";
        }

        // Preserve query parameters in the deep link
        $queryParams = $request->query();
        $queryString = '';
        if (!empty($queryParams)) {
            $queryString = '?' . http_build_query($queryParams);
        }

        $appDeepLink = $appScheme . $deepLinkPath . $queryString;

        // Detect device type
        $isAndroid = stripos($userAgent, 'Android') !== false;
        $isIOS = (stripos($userAgent, 'iPhone') !== false ||
            stripos($userAgent, 'iPad') !== false ||
            stripos($userAgent, 'iPod') !== false);

        // For web browsers (not mobile), show a landing page
        if (!$isAndroid && !$isIOS) {
            return view('deep-link', [
                'androidStoreUrl' => $androidStoreUrl,
                'iosStoreUrl' => $iosStoreUrl,
                'appDeepLink' => $appDeepLink,
                'type' => $type,
                'id' => $id
            ]);
        }

        // Determine store URL based on device
        $storeUrl = $isAndroid ? $androidStoreUrl : $iosStoreUrl;

        // Return view with JavaScript that attempts to open app and falls back to store
        return view('deep-link-redirect', [
            'appDeepLink' => $appDeepLink,
            'storeUrl' => $storeUrl,
            'isAndroid' => $isAndroid,
            'isIOS' => $isIOS
        ]);
    }
}
