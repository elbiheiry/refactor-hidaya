<?php

namespace Modules\Video\Http\Controllers;

use App\Http\Controllers\ApiController as ControllersApiController;
use App\Transformers\VideoTransformer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{App, Auth, DB, Validator};
use Modules\Video\Entities\Video;

class VideoApiController extends ControllersApiController
{
    public function videos(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        $userId = Auth::id();

        $lang = $request->header('lang')
            ?? $request->header('Lang')
            ?? $request->input('lang')
            ?? $request->header('Accept-Language');

        $locales = config('translatable.locales', ['en', 'ar', 'fr', 'ur', 'hi', 'id', 'ms', 'tr']);
        if ($lang && in_array($lang, $locales, true)) {
            App::setLocale($lang);
        }

        $validator = Validator::make($request->all(), []);

        if ($this->validate($validator)) {
            try {
                if ($request->music_album_id) {
                    $music_album_id = $request->music_album_id;
                } else {
                    $music_album_id = 0;
                }
                if ($request->reciter_id) {
                    $reciter_id = $request->reciter_id;
                } else {
                    $reciter_id = 0;
                }

                $data = Video::select('videos.id', 'image', 'file', 'type', 'music_album_id', 'reciter_id', DB::raw('IFNULL(video_durations.duration,0) as duration'));

                if ($userId) {
                    $data->leftJoin('video_durations', function ($join) use ($userId) {
                        $join->on('videos.id', '=', 'video_durations.video_id')
                            ->where('video_durations.user_id', '=', $userId);
                    });
                } else {
                    $data->leftJoin('video_durations', function ($join) {
                        $join->on('videos.id', '=', 'video_durations.video_id')
                            ->whereRaw('1 = 0');
                    });
                }

                $data = $data
                    ->where(['videos.status' => 1])
                    ->when($music_album_id, function ($q) use ($music_album_id) {
                        return $q->where('music_album_id', $music_album_id);
                    })
                    ->when($reciter_id, function ($q) use ($reciter_id) {
                        return $q->where('reciter_id', $reciter_id);
                    })
                    ->with([
                        'translations',
                        'music_album' => function ($query) {
                            $query->select('id')->with('translations');
                        },
                        'reciter' => function ($query) {
                            $query->select('id', 'image', 'is_favourite')->with('translations');
                        }
                    ])
                    ->orderBy('videos.id', 'desc')
                    ->paginate(10);

                $transformer = new VideoTransformer();

                if (isset($data[0])) {
                    // Transform the collection
                    $data->getCollection()->transform(function ($video) use ($transformer) {
                        return $transformer->transformVideo($video);
                    });

                    $this->status = "true";
                    $this->message = trans('api_common.videos.success');
                    $this->data['data'] = $data;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.videos.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }
}
