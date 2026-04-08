<?php

use App\Lib\{VIDEOSTREAM, Activity, Attribute, PermissionRole};
use Intervention\Image\ImageManagerStatic as Image;
use Pnlinh\InfobipSms\InfobipSmsService;
use App\CustomClasses\Validations as CustomValidations;
use Illuminate\Support\Facades\{Auth, Storage};

/*
 * function getRule to get validations rule by name
 * params string $name, bool $required
 */

if (!function_exists('getRule')) {

    function getRule($name, $required = false, $nullable = false)
    {
        return CustomValidations::getRule($name, $required, $nullable);
    }
}
if (!function_exists('show_date')) {

    function show_date($date)
    {
        if ($date) {
            return date(env('DATE_FORMAT_PHP', 'm/d/Y'), strtotime($date));
        }
    }
}
if (!function_exists('db_phone')) {

    function db_phone($phone)
    {
        if ($phone) {
            return str_replace([' ', '-'], '', $phone);
        } else {
            return $phone;
        }
    }
}

if (!function_exists('prep_url')) {

    function prep_url($str = '')
    {
        if ($str === 'http://' or $str === '') {
            return '';
        }
        $url = parse_url($str);
        if (!$url or !isset($url['scheme'])) {
            return 'http://' . $str;
        }

        return $str;
    }
}

/* start by yogendra goyal */

if (!function_exists('all_file_upload')) {

    function all_file_upload($file, $path)
    {
        $extension = $file->getClientOriginalExtension();
        $orignalname = $file->getClientOriginalName();
        if (in_array($extension, ['WAV', 'wav', 'FLAC', 'flac', 'AIFF', 'aiff', 'WMA', 'wma', 'jpg', 'png', 'gif', 'JGP', 'PNG', 'GIF'])) {
            $fileNameExt = time() . '-' . rand(1000, 9999);
            $path = 'storage/app/public/albums/' . $path . '/' . $orignalname;
            move_uploaded_file($file, $path);

            return [true, $orignalname, $extension, $orignalname];
        } else {
            return [false, 'You can upload the following format:  WAV, FLAC, AIFF, WMA.', ''];
        }
    }
}

if (!function_exists('image_upload')) {

    function image_upload($file, $path)
    {
        $path = 'storage/app/public/store/' . $path . '/';
        $imgsize = getimagesize($file);
        $width = $imgsize[0];
        $height = $imgsize[1];
        $imgre = calculateDimensions($width, $height, 450, 450);
        $image = $file;
        $extension = $image->getClientOriginalExtension();
        $fileType = $image->getClientMimeType();
        $orignalname = $file->getClientOriginalName();
        $fileNameExt = time() . '-' . rand(1000, 9999);
        $fileName = $fileNameExt . '.' . $extension;               // renameing image
        $fileNamethum = $fileNameExt . '_thumb.' . $extension;
        if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
            $thumb_img = Image::make($image->getRealPath())->resize($imgre['width'], $imgre['height']);
            $thumb_img->save($path . $fileNamethum, 100);
            $image->move($path, $fileName);

            return [true, $path . $fileName, $path . $fileNamethum, $extension, $orignalname, $fileType];
        } else {
            return [false, 'file should be in jpeg, jpg,png,gif format / double extension not allow.', ''];
        }
    }
}

if (!function_exists('video_upload')) {

    function video_upload($file, $path)
    {
        $path = 'storage/app/public/' . $path . '/';
        $extension = $file->getClientOriginalExtension();
        $orignalname = $file->getClientOriginalName();
        $fileNameExt = time() . '-' . rand(1000, 9999);
        $fileName = $fileNameExt . '.' . $extension;               // renameing image
        $fileNamethum = $fileNameExt . '_thumb.' . $extension;
        if (in_array($extension, ['mp4'])) {
            $file->move($path, $fileName);
            $fileNameExt = time() . '-' . rand(1000, 9999);
            $fileNamethum = makeThumbnailFromVideo($path, $fileName, $fileNameExt);
            //$fileName = convertVideo($path, $fileName, $fileNameExt);
            $fileNamethum['duration'] = secondToMinutes($fileNamethum['duration']);

            return [true, $path . $fileName, $path . $fileNamethum['thum'], $fileNamethum['duration'], $extension, $orignalname];
        } else {
            return [false, 'file should be in mp4 format / double extension not allow.', ''];
        }
    }
}

if (!function_exists('makeThumbnailFromVideo')) {
    function makeThumbnailFromVideo($source_path, $destination_path): array
    {
        $destination_path = trim($destination_path, '/\\') . '/';
        $path = $destination_path . time() . rand() . '.jpg';
        $storage_path = storage_path("app/public/{$path}");

        if (!is_dir(dirname($storage_path))) {
            makeDirectory(dirname($storage_path), 0777, true, true);
        }

        try {
            $movie = new VIDEOSTREAM();
            $movie->load($source_path);
            $movie->getFrameAtTime(3, 350, 400, 100, $storage_path);
        } catch (\Throwable $exception) {
            \Log::warning('Unable to create video thumbnail.', [
                'source_path' => $source_path,
                'destination_path' => $destination_path,
                'error' => $exception->getMessage(),
            ]);

            return ['thumb' => ''];
        }

        if (!file_exists($storage_path)) {
            return ['thumb' => ''];
        }

        if (config('filesystems.default') === 's3') {
            Storage::put($path, file_get_contents($storage_path));
            file_checker_and_delete($storage_path);
        }

        return ['thumb' => $path];
    }
}

if (!function_exists('convertVideo')) {

    function convertVideo($path, $tmp_file, $new_file)
    {
        $MOVIE = new VIDEOSTREAM();
        $tmpPath = $path . $tmp_file;
        $videoFile = $new_file . '.mp4';
        $detail = [];
        $MOVIE->load($tmpPath);
        $r = ($MOVIE->video_info());
        $s = $MOVIE->getDetailInfo();
        $size = $r['size'];
        $szArr = ['width' => $size['width'], 'height' => $size['height']];
        $MOVIE->convertVideo($path . $videoFile);

        return ['video' => $videoFile, 'duration' => $r['duration']];
    }
}

if (!function_exists('addWaterMarkToVideo')) {
    function addWaterMarkToVideo($source_path, $destination_path)
    {
        $fileNameExt = time() . rand() . '.mp4';
        $destination_path = trim($destination_path, '/\\') . '/' . $fileNameExt;
        $storage_path = storage_path('app/public/' . $destination_path);

        if (!is_dir(dirname($storage_path))) {
            makeDirectory(dirname($storage_path), 0777, true, true);
        }

        try {
            $MOVIE = new VIDEOSTREAM();
            $MOVIE->load($source_path);
            /*$r = $MOVIE->video_info();
            $s = $MOVIE->getDetailInfo();
            $size = $r['size'];
            $szArr = array("width" => $size['width'], "height" => $size['height']);*/
            $output = $MOVIE->addWaterMark($storage_path);
        } catch (\Throwable $exception) {
            \Log::warning('Unable to add watermark to video.', [
                'source_path' => $source_path,
                'destination_path' => $destination_path,
                'error' => $exception->getMessage(),
            ]);

            return ['video' => ''];
        }

        if ($output == 1 && config('filesystems.default') == 's3') {
            if (!file_exists($storage_path)) {
                return ['video' => ''];
            }

            Storage::put($destination_path, file_get_contents($storage_path));
            file_checker_and_delete($storage_path);
        }

        if ($output == 1 && (config('filesystems.default') == 's3' || file_exists($storage_path))) {
            return ['video' => $destination_path];
        }

        return ['video' => ''];
    }
}

if (!function_exists('file_checker')) {

    function file_checker($file, $filename = null)
    {
        /*if( \Request::segment(1)== 'api'){
            if (isset($file) && !empty($file) && file_exists(base_path() . '/' . $file)) {
                $images = ($file);
            } else {
                if ($filename == 'avatar') {
                    $images = ('public/img/avatar.jpg');
                } else if ($filename == 'cover') {
                    $images = ('public/img/cover.jpg');
                } else if ($filename == 'item') {
                    $images = ('public/img/default_profile_background.png');
                } else if ($filename == 'default_profile_background') {
                    $images = ('public/img/default_profile_background.png');
                } else {
                    $images = ('public/img/default.jpeg');
                }
            }
        }else{*/
        if (isset($file) && !empty($file)) {
            $images = Storage::url($file);
            // $images = config('app.cdn_url').$file;
        } else {
            if ($filename == '') {
                $images = '';
            } elseif ($filename == 'avatar') {
                $images = url('public/img/avatar.jpg');
            } elseif ($filename == 'cover') {
                $images = url('public/img/cover.jpg');
            } elseif ($filename == 'item') {
                $images = url('public/img/default_profile_background.png');
            } elseif ($filename == 'default_profile_background') {
                $images = url('public/img/default_profile_background.png');
            } elseif ($filename == 'audio') {
                $images = url('public/audio/audio.mp3');
            } elseif ($filename == 'video') {
                $images = url('public/video/video.mp4');
            } else {
                $images = url('public/img/default.jpeg');
            }
        }

        //}
        return $images;
    }
}

if (!function_exists('file_checker_and_delete')) {

    function file_checker_and_delete($file)
    {
        if (isset($file) && !empty($file) && file_exists(base_path() . '/' . $file)) {
            unlink($file);
        }
    }
}

if (!function_exists('makeDirectory')) {

    function makeDirectory($path, $mode = 0777, $recursive = false, $force = false)
    {
        if ($force) {
            if (!file_exists($path)) {
                return @mkdir($path, $mode, $recursive);
            }
        } else {
            if (!file_exists($path)) {
                return mkdir($path, $mode, $recursive);
            }
        }
    }
}

if (!function_exists('makeDelete')) {

    function makeDelete($path)
    {
        if (file_exists($path)) {
            return rmdir($path);
        }
    }
}

if (!function_exists('renameDirectory')) {

    function renameDirectory($oldpath, $newpath)
    {
        rename($oldpath, $newpath);
    }
}

function createStatus($status, $id, $array = null, $class = 'changeStatus', $path = null)
{
    if (!$array) {
        $array = ['1' => 'Approved', '0' => 'Not Approved'];
    }

    return $html = Form::select('active', $array, $status, ['class' => 'form-control input-border-bottom   ' . $class, 'style' => 'width:85px', 'id' => $id, 'data-path' => routeUser($path)]);
}

function createVerify($status, $id, $array = null, $class = 'changeVerify', $path = null)
{
    if (!$array) {
        $array = ['1' => 'Verify', '0' => 'Not-verify'];
    }

    return $html = Form::select('confirmed', $array, $status, ['class' => 'form-control ' . $class, 'id' => $id, 'data-path' => $path]);
}

function createEditAction($route, $para, $type = null)
{
    if ($type == 'ajax') {
        $html = '<a href="javascript:;" title="' . __('admin_lang.edit') . '"  class="btn btn-xs btn-primary edit-button" data-edit_id ="' . $para['id'] . '"><i class="fas fa-edit"></i></a>';
    } else {
        $html = '<a href="' . routeUser($route, $para) . '" data-toggle="tooltip" data-placement="top" title="' . __('admin_lang.edit') . '"  class="btn btn-xs btn-primary"><i class="fas fa-edit"></i></a>';
    }

    return $html;
}

function createChargeAction($id, $sub_exp_date)
{
    $btn = 'btn-success';
    $title = 'Subscription expire on ' . $sub_exp_date;
    if (strtotime($sub_exp_date) < strtotime(date('Y-m-d'))) {
        $btn = 'btn-danger';
        $title = 'Subscription expired on ' . $sub_exp_date;
    }
    $html = '<a title="' . $title . '" href="javascript:void(0)" class="btn btn-xs ' . $btn . ' chargeamt" id="' . $id . '">';
    $html .= '<i class="fas fa-usd" aria-hidden="true"></i>';
    $html .= '</a>';

    return $html;
}

function createViewAction($route, $para)
{
    $html = '<a href="' . routeUser($route, $para) . '" data-toggle="tooltip" data-placement="top" title="' . __('admin_lang.view') . '" class="btn btn-xs btn-warning"><i class="fas fa-eye"></i></a>';

    return $html;
}

function createIntrestedAction($route, $para)
{
    $html = '<a href="' . routeUser($route, $para) . '" data-toggle="tooltip" data-placement="top" title="' . __('admin_lang.interested') . '" class="btn btn-xs btn-default"><i class="fas fa-ticket "></i></a>';

    return $html;
}

function createDefaultAction($route, $para, $class, $icon, $title)
{
    $html = '<a href="' . routeUser($route, $para) . '" data-toggle="tooltip" data-placement="top" title="' . __('admin_lang.' . $title) . '" class="btn btn-xs btn-' . $class . '"><i class="fas fa-' . $icon . ' "></i></a>';

    return $html;
}

function createDeleteAction($route, $para, $base_route, $role = null)
{
    $html = '<a href="javascript:void(0)" class="btn btn-xs btn-danger del" title="' . __('admin_lang.delete') . '" data-route="' . routeUser($route, $para) . '" data-base_url="' . routeUser($base_route, $role) . '">';
    $html .= '<i class="fas fa-trash"></i>';
    $html .= '</a>';

    return $html;
}

function createFloorAction($route, $para, $base_route, $role = null)
{
    $html = '<a href="javascript:void(0)" class="btn btn-xs btn-primary add_floor" title="' . __('admin_lang.add_floor') . '" data-route="' . routeUser($route, $para) . '" data-base_url="' . routeUser($base_route, $role) . '">';
    $html .= __('admin_lang.add_floor');
    $html .= '</a>';

    return $html;
}

function checkRolePermission($key, $screen = 0)
{
    if (Auth::user()->role_id == 1) {
        return true;
    }
    $role_id = Auth::user()->role_id;
    $q = \App\Models\Permission::where('role_id', $role_id)->whereHas('getUserPermission', function ($q) use ($key) {
        $q->where('name', $key);
    });
    $data = $q->count();
    if ($data > 0) {
        return true;
    } else {
        if ($screen == 0) {
            echo view('errors.permission_denied');
            exit;
        } else {
            return false;
        }
    }
}

function checkPermission($user_id, $permission_id)
{
    $data = PermissionRole::where('user_id', $user_id)->where('permission_id', $permission_id)->first();
    if (isset($data)) {
        if ($data->permission == 1) {
            return true;
        } else {
            return false;
        }
    } else {
        return false;
    }
}

if (!function_exists('setActivity')) {

    function setActivity($type, $type_id, $user_id, $title, $data, $slient = null, $other_id = 0)
    {
        //$result = PushNotification::Notify($user_id, $data, $type, $type_id, array(), $title,$slient);
        $message = $data;
        $data = new Activity;
        $data->notify_from = Auth::user()->id;
        $data->user_id = implode(',', $user_id);
        $data->table_name = $type;
        $data->table_column_id = $type_id;
        $data->other_id = isset($message['value']) ? $message['value'] : 0;
        $data->title = $message['title'];
        $data->description = $message['description'];
        $data->is_read = '0';
        $data->start_date = $message['start_date'];
        $data->end_date = $message['end_date'];
        $data->save();

        return 'true';
    }
}

/* yogendra */

function createSelfDeleteAction($id)
{
    $html = '<a href="javascript:void(0)" class="btn btn-xs btn-danger del_dis" id="' . encrypt($id) . '">';
    $html .= '<i class="fa fa-trash"></i>';
    $html .= '</a>';

    return $html;
}

function createEnDeleteAction($id, $school_id = 0)
{
    $html = '<a href="javascript:void(0)" class="btn btn-xs btn-danger del_dis" id="' . $id . '" data-school="' . $school_id . '">';
    $html .= '<i class="fa fa-trash"></i>';
    $html .= '</a>';

    return $html;
}

function createLink($url, $val, $target = '')
{
    $html = '<a href="' . $url . '" class="custom_link"> ' . $val . '</a>';
    if ($target != '') {
        $html = '<a href="' . $url . '" class="custom_link"> ' . $val . '</a>';
    } else {
        $html = '<a target="_blank" href="' . $url . '" class="custom_link"> ' . $val . '</a>';
    }

    return $html;
}

function pr($arr, $isStop = 0)
{
    echo '<pre>';
    print_r($arr);
    echo '<pre>';
    if ($isStop) {
        exit('stopping');
    }
}

function YMDDateFormat($date)
{
    return date('Y-m-d h:m:A', strtotime($date));
}

function dateFormat($date)
{
    return date('M d, Y', strtotime($date));
}

function imageError()
{
    return 'Only these formats are allowed : jpeg,jpg,png,gif,bmp,ico.';
}

function uniqueRandomString($name)
{
    $string = substr(base_convert(sha1(uniqid(mt_rand())), 16, 36), 0, 4);

    return strtoupper($name . $string);
}

function userUrl($url)
{
    if (Auth::user()->role_id == '2') {
        return url('subadmin/' . $url);
    }
    if (Auth::user()->role_id == '3') {
        return url('subadmin/' . $url);
    } elseif (Auth::user()->role_id == '5') {
        return url('internship/' . $url);
    } else {
        return url('admin/' . $url);
    }
}

function redirectUser($url)
{
    if (Auth::user()->role_id == '2') {
        return redirect('subadmin/' . $url);
    } elseif (Auth::user()->role_id == '3') {
        return redirect('subadmin/' . $url);
    } elseif (Auth::user()->role_id == '5') {
        return redirect('internship/' . $url);
    } else {
        return redirect('admin/' . $url);
    }
}

function redirectRoute($name, $pream = null)
{
    // Check if using admin guard (for Spatie permissions)
    if (Auth::guard('admin')->check()) {
        if (isset($pream)) {
            return redirect()->route('admin.' . $name, $pream);
        } else {
            return redirect()->route('admin.' . $name);
        }
    }

    // Fallback to default auth guard with role_id
    if (!Auth::check()) {
        return redirect()->route('admin.login');
    }

    if (Auth::user()->role_id == '2') {
        if (isset($pream)) {
            return redirect()->route('subadmin.' . $name, $pream);
        } else {
            return redirect()->route('subadmin.' . $name);
        }
    } elseif (Auth::user()->role_id == '3') {
        if (isset($pream)) {
            return redirect()->route('subadmin.' . $name, $pream);
        } else {
            return redirect()->route('subadmin.' . $name);
        }
    } elseif (Auth::user()->role_id == '5') {
        if (isset($pream)) {
            return redirect()->route('internship.' . $name, $pream);
        } else {
            return redirect()->route('internship.' . $name);
        }
    } else {
        if (isset($pream)) {
            return redirect()->route('admin.' . $name, $pream);
        } else {
            return redirect()->route('admin.' . $name);
        }
    }
}

function routeUser($name, $pream = null)
{
    // Check if using admin guard (for Spatie permissions)
    if (Auth::guard('admin')->check()) {
        if (isset($pream)) {
            return route('admin.' . $name, $pream);
        } else {
            return route('admin.' . $name);
        }
    }

    // Fallback to default auth guard with role_id
    if (!Auth::check()) {
        return route('admin.login');
    }

    if (Auth::user()->role_id == '2') {
        if (isset($pream)) {
            return route('subadmin.' . $name, $pream);
        } else {
            return route('subadmin.' . $name);
        }
    } elseif (Auth::user()->role_id == '3') {
        if (isset($pream)) {
            return route('subadmin.' . $name, $pream);
        } else {
            return route('subadmin.' . $name);
        }
    } elseif (Auth::user()->role_id == '5') {
        if (isset($pream)) {
            return route('internship.' . $name, $pream);
        } else {
            return route('internship.' . $name);
        }
    } else {
        if (isset($pream)) {
            return route('admin.' . $name, $pream);
        } else {
            return route('admin.' . $name);
        }
    }
}

function routeFormUser($name)
{
    if (Auth::user()->role_id == '2') {
        return 'subadmin.' . $name;
    } elseif (Auth::user()->role_id == '3') {
        return 'subadmin.' . $name;
    } elseif (Auth::user()->role_id == '5') {
        return 'subadmin.' . $name;
    } else {
        return 'admin.' . $name;
    }
}

function generateRandomString($length = 10)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }

    return $randomString;
}

function calculateDimensions($width, $height, $maxwidth, $maxheight)
{

    if ($width != $height) {
        if ($width > $height) {
            $t_width = $maxwidth;
            $t_height = (($t_width * $height) / $width);
            //fix height
            if ($t_height > $maxheight) {
                $t_height = $maxheight;
                $t_width = (($width * $t_height) / $height);
            }
        } else {
            $t_height = $maxheight;
            $t_width = (($width * $t_height) / $height);
            //fix width
            if ($t_width > $maxwidth) {
                $t_width = $maxwidth;
                $t_height = (($t_width * $height) / $width);
            }
        }
    } else {
        $t_width = $t_height = min($maxheight, $maxwidth);
    }

    return ['height' => (int) $t_height, 'width' => (int) $t_width];
}

function getSession()
{
    $current_date = date('Y');
    $year_array = [];
    $date = '';
    $date_next = '';

    for ($i = 1; $i <= 10; $i++) {
        $b = $current_date + 1;
        $a = $current_date . '-' . substr($b, 2, 2);
        $year_array[$a] = $a;
        $current_date++;
    }

    return $year_array;
}

function secondToMinutes($seconds)
{
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds - ($hours * 3600)) / 60);
    //$minutes = floor($seconds / 60);
    //$houes = floor($minutes / 60);
    $secondsleft = $seconds % 60;
    if ($minutes < 10) {
        $minutes = '0' . $minutes;
    }
    if ($hours < 10) {
        $hours = '0' . $hours;
    }
    if ($secondsleft < 10) {
        $secondsleft = '0' . $secondsleft;
    }

    return $hours . ':' . $minutes . ':' . $secondsleft;
}

function generateOtp($length = 4)
{
    return rand(1000, 9999);
}

function sendInfobipMessage($message, $phone_code, $phone_number)
{
    try {
        $recipients = $phone_code . $phone_number;

        if (str_replace('+', '', $phone_code) == 90) {
            $from = 908505404793;
        } else {
            $from = config('app.infobip_from');
        }
        $username = config('app.infobip_username');
        $password = config('app.infobip_password');

        $infobip = new InfobipSmsService($from, $username, $password);
        $recipients = str_replace('+', '', $recipients);
        $res = $infobip->send($recipients, $message);
        /*$recipients = str_replace('+', '', $recipients);
        InfobipSms::send($recipients, $message);*/
    } catch (\Exception $ex) {
    }
}

function sendOtp($phone, $country_code, $type = '', $password = '')
{
    if (isset($phone) && isset($country_code)) {
        $OTP_ACCOUNT_NO = '11032402';
        $OTP_USERNAME = 'sjs.vercode';
        $OTP_PASSWORD = 'aas55694914';
        $phonecode = str_replace('+', '', $country_code);
        $mob = $phonecode . $phone; // Mobile Number
        $curl = curl_init();

        $msg = smsTemplate($type, $password);
        //         echo "https://api.accessyou.com/sms/sendsms-vercode.php?msg=".$msg."&phone=".$mob."&user=".$OTP_USERNAME."&pwd=".$OTP_PASSWORD."&accountno=".$OTP_ACCOUNT_NO;die;
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://api.accessyou.com/sms/sendsms-vercode.php?msg=' . urlencode($msg)
                . '&phone=' . $mob . '&user='
                . $OTP_USERNAME . '&pwd=' . $OTP_PASSWORD . '&accountno=' . $OTP_ACCOUNT_NO,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);
        //      echo $response;die();
    }
}

function getAttrs($attrTypeId, $attributesjson)
{
    $attrs = Attribute::where('status', 1)->where('attribute_type_id', $attrTypeId)->get();
    $html = '';
    $i = 0;

    foreach ($attrs as $attrData) {

        $html .= '<input type="hidden" name="Attribute[' . $attrTypeId . '][attid][att_id][]" id="attid" value="' . $attrData->id . '">';
        $html .= '<input type="hidden" name="Attribute[' . $attrTypeId . '][attrlabel][attr_label][]" id="attrlabel" value="' . $attrData->title . '">';
        $html .= '<tr>';
        $html .= '<td>' . ucfirst($attrData->title) . '</td>';
        $html .= '<td><input type = "text" name = "Attribute[' . $attrTypeId . '][attrprice][attr_price][]" id = "size_price" value=""></td>';
        $html .= '</tr>';
        $i++;
    }
    echo $html;
}

function getTimeByLyrics($lyrics = '')
{
    if ($lyrics != '') {
        $lines = preg_split("/\r\n|\n|\r/", $lyrics);
        $arr = [];
        /*$values = [];
        $lines = array_filter($lines);
        foreach($lines as $line){
            $values[] = $line;
        }
        $counter = 0;
        for($i=0; $i<count($values)/2; $i++){
            $arr[] = ['time'=>trim(str_replace(['[',']'],'',$values[$counter])), 'verse'=>trim($values[$counter+1])];
            $counter+=2;
        }*/
        foreach ($lines as $line) {
            preg_match_all("#\[(.*?)\]#", $line, $matches);
            if (isset($matches[0][0])) {
                if ((int) str_replace([':', '.', '[', ']'], '', $matches[0][0])) {
                    $arr[] = ['time' => str_replace(['[', ']'], '', $matches[0][0]), 'verse' => str_replace($matches[0][0], '', $line)];
                }
            }
        }

        return json_encode($arr, JSON_UNESCAPED_UNICODE);
    } else {
        return '';
    }
}


function normalizedArabic($input)
{
    //Remove honorific sign
    $input = str_replace("\u{0610}", "", $input); // ARABIC SIGN SALLALLAHOU ALAYHE WA SALLAM
    $input = str_replace("\u{0611}", "", $input); // ARABIC SIGN ALAYHE ASSALLAM
    $input = str_replace("\u{0612}", "", $input); // ARABIC SIGN RAHMATULLAH ALAYHE
    $input = str_replace("\u{0613}", "", $input); // ARABIC SIGN RADI ALLAHOU ANHU
    $input = str_replace("\u{0614}", "", $input); // ARABIC SIGN TAKHALLUS

    //Remove koranic annotation
    $input = str_replace("\u{0615}", "", $input); // ARABIC SMALL HIGH TAH
    $input = str_replace("\u{0616}", "", $input); // ARABIC SMALL HIGH LIGATURE ALEF WITH LAM WITH YEH
    $input = str_replace("\u{0617}", "", $input); // ARABIC SMALL HIGH ZAIN
    $input = str_replace("\u{0618}", "", $input); // ARABIC SMALL FATHA
    $input = str_replace("\u{0619}", "", $input); // ARABIC SMALL DAMMA
    $input = str_replace("\u{061A}", "", $input); // ARABIC SMALL KASRA
    $input = str_replace("\u{06D6}", "", $input); // ARABIC SMALL HIGH LIGATURE SAD WITH LAM WITH ALEF MAKSURA
    $input = str_replace("\u{06D7}", "", $input); // ARABIC SMALL HIGH LIGATURE QAF WITH LAM WITH ALEF MAKSURA
    $input = str_replace("\u{06D8}", "", $input); // ARABIC SMALL HIGH MEEM INITIAL FORM
    $input = str_replace("\u{06D9}", "", $input); // ARABIC SMALL HIGH LAM ALEF
    $input = str_replace("\u{06DA}", "", $input); // ARABIC SMALL HIGH JEEM
    $input = str_replace("\u{06DB}", "", $input); // ARABIC SMALL HIGH THREE DOTS
    $input = str_replace("\u{06DC}", "", $input); // ARABIC SMALL HIGH SEEN
    $input = str_replace("\u{06DD}", "", $input); // ARABIC END OF AYAH
    $input = str_replace("\u{06DE}", "", $input); // ARABIC START OF RUB EL HIZB
    $input = str_replace("\u{06DF}", "", $input); // ARABIC SMALL HIGH ROUNDED ZERO
    $input = str_replace("\u{06E0}", "", $input); // ARABIC SMALL HIGH UPRIGHT RECTANGULAR ZERO
    $input = str_replace("\u{06E1}", "", $input); // ARABIC SMALL HIGH DOTLESS HEAD OF KHAH
    $input = str_replace("\u{06E2}", "", $input); // ARABIC SMALL HIGH MEEM ISOLATED FORM
    $input = str_replace("\u{06E3}", "", $input); // ARABIC SMALL LOW SEEN
    $input = str_replace("\u{06E4}", "", $input); // ARABIC SMALL HIGH MADDA
    $input = str_replace("\u{06E5}", "", $input); // ARABIC SMALL WAW
    $input = str_replace("\u{06E6}", "", $input); // ARABIC SMALL YEH
    $input = str_replace("\u{06E7}", "", $input); // ARABIC SMALL HIGH YEH
    $input = str_replace("\u{06E8}", "", $input); // ARABIC SMALL HIGH NOON
    $input = str_replace("\u{06E9}", "", $input); // ARABIC PLACE OF SAJDAH
    $input = str_replace("\u{06EA}", "", $input); // ARABIC EMPTY CENTRE LOW STOP
    $input = str_replace("\u{06EB}", "", $input); // ARABIC EMPTY CENTRE HIGH STOP
    $input = str_replace("\u{06EC}", "", $input); // ARABIC ROUNDED HIGH STOP WITH FILLED CENTRE
    $input = str_replace("\u{06ED}", "", $input); // ARABIC SMALL LOW MEEM

    //Remove tashkeel
    $input = str_replace("\u{064B}", "", $input); // ARABIC FATHATAN
    $input = str_replace("\u{064C}", "", $input); // ARABIC DAMMATAN
    $input = str_replace("\u{064D}", "", $input); // ARABIC KASRATAN
    $input = str_replace("\u{064E}", "", $input); // ARABIC FATHA
    $input = str_replace("\u{064F}", "", $input); // ARABIC DAMMA
    $input = str_replace("\u{0650}", "", $input); // ARABIC KASRA
    $input = str_replace("\u{0651}", "", $input); // ARABIC SHADDA
    $input = str_replace("\u{0652}", "", $input); // ARABIC SUKUN
    $input = str_replace("\u{0653}", "", $input); // ARABIC MADDAH ABOVE
    $input = str_replace("\u{0654}", "", $input); // ARABIC HAMZA ABOVE
    $input = str_replace("\u{0655}", "", $input); // ARABIC HAMZA BELOW
    $input = str_replace("\u{0656}", "", $input); // ARABIC SUBSCRIPT ALEF
    $input = str_replace("\u{0657}", "", $input); // ARABIC INVERTED DAMMA
    $input = str_replace("\u{0658}", "", $input); // ARABIC MARK NOON GHUNNA
    $input = str_replace("\u{0659}", "", $input); // ARABIC ZWARAKAY
    $input = str_replace("\u{065A}", "", $input); // ARABIC VOWEL SIGN SMALL V ABOVE
    $input = str_replace("\u{065B}", "", $input); // ARABIC VOWEL SIGN INVERTED SMALL V ABOVE
    $input = str_replace("\u{065C}", "", $input); // ARABIC VOWEL SIGN DOT BELOW
    $input = str_replace("\u{065D}", "", $input); // ARABIC REVERSED DAMMA
    $input = str_replace("\u{065E}", "", $input); // ARABIC FATHA WITH TWO DOTS
    $input = str_replace("\u{065F}", "", $input); // ARABIC WAVY HAMZA BELOW
    $input = str_replace("\u{0670}", "", $input); // ARABIC LETTER SUPERSCRIPT ALEF

    //Replace special Alef characters with normal Alef
    $input = str_replace("\u{0622}", "\u{0627}", $input); // ALEF MADDA
    $input = str_replace("\u{0623}", "\u{0627}", $input); // ALEF HAMZA ABOVE
    $input = str_replace("\u{0625}", "\u{0627}", $input); // ALEF HAMZA BELOW
    $input = str_replace("\u{0671}", "\u{0627}", $input); // ALEF HAMZA SAKEN

    //Replace special Yeh characters with normal Yeh
    $input = str_replace("\u{0649}", "\u{064A}", $input); // YEH DOTLESS
    $input = str_replace("\u{0626}", "\u{064A}", $input); // YEH HAMZA

    //Replace special Waw characters with normal Waw
    $input = str_replace("\u{0624}", "\u{0648}", $input); // WAW HAMZA

    //Replace special Heh characters with normal Heh
    $input = str_replace("\u{0629}", "\u{0647}", $input); // TEH MARBUTA

    // Replace Arabic ligature for Allah (ﷲ) with its expanded form
    $input = str_replace("\u{FDF2}", "\u{0627}\u{0644}\u{0644}\u{0647}", $input); // ARABIC LIGATURE ALLAH -> الله

    // Remove tatweel (kashida) used for elongation in some texts
    $input = str_replace("\u{0640}", "", $input); // TATWEEL

    //Removing HTML Tags
    $input = preg_replace("/<[^>]*>/", "", $input);

    //Removing all special characters left
    $regex = '/[^\p{L}\p{M}\p{N}\p{Pc}\p{Cf}\s]+/u';
    $input = preg_replace($regex, '', $input);

    //Removing the underscore
    $input = str_replace('_', '', $input);

    //remove double spaces
    $input = preg_replace('/\s+/', ' ', $input);

    return $input;
}

function preprocessKeyword($keyword)
{
    // Convert the keyword to lowercase for case-insensitive matching
    $processedKeyword = strtolower(normalizedArabic($keyword));

    // Tokenization: Split the keyword into individual words
    $tokens = explode(' ', $processedKeyword);

    // Optionally, you can remove punctuation marks or perform other preprocessing steps here

    // Join the processed tokens back into a single string
    $processedKeyword = implode(' ', $tokens);

    return $processedKeyword;
}

/**
 * Build a boolean-mode fulltext query string from a keyword.
 * Example: "الله mercy" => "+الله* +mercy*"
 * Handles Arabic definite article "ال" for flexible matching
 */
function buildFulltextBooleanQuery($keyword)
{
    $normalized = normalizedArabic($keyword);
    $normalized = mb_strtolower($normalized, 'UTF-8');
    $tokens = preg_split('/\s+/u', trim($normalized));
    $parts = [];
    foreach ($tokens as $t) {
        $t = preg_replace('/[^\p{L}\p{N}]+/u', '', $t);
        if ($t === '') {
            continue;
        }

        // Check if token starts with "ال" (definite article)
        $startsWithAl = mb_substr($t, 0, 2, 'UTF-8') === 'ال';

        if ($startsWithAl) {
            // If it has "ال", search for both versions: with and without
            $withoutAl = mb_substr($t, 2, null, 'UTF-8');
            if ($withoutAl !== '') {
                $parts[] = '+(' . $t . '* ' . $withoutAl . '*)';
            } else {
                $parts[] = '+' . $t . '*';
            }
        } else {
            // If it doesn't have "ال", search for both: as-is and with "ال" prefix
            $withAl = 'ال' . $t;
            $parts[] = '+(' . $t . '* ' . $withAl . '*)';
        }
    }

    return implode(' ', $parts);
}
