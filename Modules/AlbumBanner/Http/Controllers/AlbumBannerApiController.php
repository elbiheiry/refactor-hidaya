<?php

namespace Modules\AlbumBanner\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Modules\AlbumBanner\Entities\AlbumBanner;
use Illuminate\Support\Facades\App;

class AlbumBannerApiController extends ApiController
{
    public function __construct()
    {
        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    public function album_banners(Request $request)
    {
        $input = $request->all();
        try {
            $locale = App::getLocale();
            $select_fields = "id," . $locale . "_title as title";
            $data = AlbumBanner::with(array('music_album' => function ($query) use ($select_fields) {
                $query->selectRaw($select_fields);
            }))->where('status', 1)->get();
            if (isset($data[0])) {
                $this->status = "true";
                $this->message = trans('api_common.album_banner.success');
                $this->data = $data;
            } else {
                $this->status = "false";
                $this->message = trans('api_common.album_banner.not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }
}
