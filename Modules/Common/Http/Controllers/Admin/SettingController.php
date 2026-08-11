<?php

namespace Modules\Common\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\{File, Artisan, Validator};

class SettingController extends Controller
{

    public $pageUrl = "setting";
    public $langPath = "setting";
    public $pageTitle = 'Admin | Manage';

    public function index(Request $request)
    {
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function store(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'verse_in_group' => 'required|integer',
            'repeate_every_verse' => 'required|integer',

        ]);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $filename = 'f' . gmdate('YmdHis');
                $path = base_path() . '/config/';
                File::put($path . $filename, '<?php ' . "\n");
                File::append($path . $filename, 'return [' . "\n");
                File::append($path . $filename, "'verse_in_group' => " . $input['verse_in_group'] . ",\n");
                File::append($path . $filename, "'repeate_every_verse' => " . $input['repeate_every_verse'] . ",\n");
                File::append($path . $filename, "'force_update_android' => " . $input['force_update_android'] . ",\n");
                File::append($path . $filename, "'force_update_ios' => " . $input['force_update_ios'] . ",\n");
                File::append($path . $filename, "'apple_review_ios_version' => '" . addslashes($input['apple_review_ios_version']) . "',\n");
                File::append($path . $filename, "'apple_review_ios_version_string' => '" . addslashes($input['apple_review_ios_version_string']) . "',\n");
                File::append($path . $filename, '];');
                @rename($path . $filename, $path . 'constants.php');
                session()->flash('alert-success', trans("admin_lang.record_update_success"));
                Artisan::call('config:clear');
                Artisan::call('cache:clear');
                sleep(3);
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $message = trans("admin_lang.record_update_failed");
                session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }
}
