<?php

namespace Modules\Video\Http\Controllers;

use App\Http\Controllers\ApiController as ControllersApiController;
use App\Transformers\VideoTransformer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{App, Auth, DB, Validator};
use Modules\Video\Entities\Video;
use Modules\Video\Services\VideoService;

class VideoApiController extends ControllersApiController
{
    public function __construct(private readonly VideoService $service) {}

    public function videos(Request $request)
    {
        $input = $request->all();
        $userId = Auth::id();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);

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
                    ->with(['translations', 'music_album' => function ($query) {
                        $query->select('id');
                    }, 'reciter' => function ($query) {
                        $query->select('id', 'image', 'is_favourite');
                    }])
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
                    $this->status = "false";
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
