<?php

namespace Modules\AlbumBanner\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{App, Cache};
use Modules\AlbumBanner\Entities\AlbumBanner;
use Modules\AlbumBanner\Services\AlbumBannerService;

class AlbumBannerApiController extends ApiController
{
    public function __construct(private readonly AlbumBannerService $service)
    {
        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    public function album_banners(Request $request)
    {
        try {
            $locale       = App::getLocale();
            $cacheKey     = "album_banners:{$locale}";
            $select_fields = "id,{$locale}_title as title";

            $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($select_fields) {
                return AlbumBanner::with(['music_album' => function ($query) use ($select_fields) {
                    $query->selectRaw($select_fields);
                }])->where('status', 1)->get();
            });

            if (isset($data[0])) {
                $this->status  = "true";
                $this->message = trans('api_common.album_banner.success');
                $this->data    = $data;
            } else {
                $this->status  = "false";
                $this->message = trans('api_common.album_banner.not_found');
                $this->data    = [];
            }
        } catch (\Exception $ex) {
            $this->status  = "false";
            $this->message = trans('api_common.somewrong');
            $this->data    = [];
        }
        $this->response();
    }
}
