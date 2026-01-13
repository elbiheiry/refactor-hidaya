<?php

namespace Modules\Reel\Http\Controllers;

use App\Http\Controllers\ApiController;
use Modules\Reel\Entities\{Reel, ReelComment, ReelCommentReport, ReelLike, ReelReport, ReelView};
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{App, Auth, Storage, Validator};

class ReelApiController extends ApiController
{
    public function __construct()
    {
        if (isset(getallheaders()['lang'])) {
            App::setLocale(getallheaders()['lang']);
        } elseif (isset(getallheaders()['Lang'])) {
            App::setLocale(getallheaders()['Lang']);
        }
    }

    /**
     * Get list of reels with likes, dislikes, and views
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Reels fetched successfully.","data":{"current_page":1,"data":[{"id":1,"video":"url","image":"url","description":"text","user":{"name":"User Name"},"likes_count":10,"dislikes_count":2,"views_count":100,"comments_count":5}]}}'])]
    #[QueryParameter(name: 'user_id', type: 'int', required: false, description: 'Filter by user ID')]
    public function listReel(Request $request)
    {
        try {
            $user_id = Auth::user()->id;
            $reels = Reel::where('status', 1)->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id and user_id = ' . $user_id . ')=0')->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id)<5');
            if ($request->user_id) {
                $reels = $reels->where('user_id', $request->user_id);
            }
            $reels = $reels->with('user')->withCount('likes', 'dislikes', 'isLike', 'isDislike', 'views', 'comments')->orderBy('id', 'desc')->paginate(20);
            if (isset($reels[0])) {
                $this->status = 'true';
                $this->message = trans('api_common.reels.success');
                $this->data = $reels;
            } else {
                $this->status = 'true';
                $this->message = trans('api_common.reels.not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = 'false';
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Get specific reel details
     * @param Request $request
     * 
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Reel details fetched successfully.","data":[{"id":1,"video":"url","image":"url","description":"text","user":{"name":"User Name"},"likes_count":10,"dislikes_count":2,"views_count":100,"comments_count":5}}]'])]
    public function reelDetails(Request $request)
    {
        try {
            $user_id = Auth::user()->id;
            $reel = Reel::where('id', base64_decode($request->reel_id))->where('status', 1)->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id and user_id = ' . $user_id . ')=0')->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id)<5')->with('user')->withCount('likes', 'dislikes', 'isLike', 'isDislike', 'views', 'comments')->first();
            if ($reel) {
                $this->status = 'true';
                $this->message = trans('api_common.reels.details_success');
                $this->data = $reel->toArray();
            } else {
                $this->status = 'true';
                $this->message = trans('api_common.reels.not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = 'false';
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Upload and add a new reel
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Reel added successfully.","data":[]}'])]
    #[QueryParameter(name: 'video', type: 'file', required: true, description: 'Video file (mp4, mov)'), QueryParameter(name: 'description', type: 'string', required: false, description: 'Reel description')]
    public function addReel(Request $request)
    {
        $request->validate([
            'video' => 'required|mimes:mp4,MP4,mov,MOV',
        ]);

        $filePath = Storage::put('reels', $request->file('video'));

        $reels = new Reel;
        $reels->user_id = Auth::id();
        $reels->video = $filePath;
        $reels->image = makeThumbnailFromVideo(Storage::url($filePath), 'reels/')['thumb'];
        $reels->description = $request->description ?? '';
        $reels->status = 0;
        $reels->save();

        return $this->successResponse(message: trans('api_common.reels.add_success'));
    }

    /**
     * Delete a reel and its associated data
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Reel deleted successfully.","data":[]}'])]
    #[QueryParameter(name: 'reel_id', type: 'int', required: true)]
    public function deleteReel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                ReelComment::where('reel_id', $request->reel_id)->delete();
                ReelLike::where('reel_id', $request->reel_id)->delete();
                ReelView::where('reel_id', $request->reel_id)->delete();
                Reel::where('id', $request->reel_id)->delete();
                $this->status = 'true';
                $this->message = trans('api_common.reels.delete_reel');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Like or dislike a reel
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Action completed successfully.","data":{"id":1,"likes_count":10,"dislikes_count":2,"is_like_count":1,"is_dislike_count":0}}'])]
    #[QueryParameter(name: 'reel_id', type: 'int', required: true), QueryParameter(name: 'type', type: 'string', required: true, description: 'LIKE or DISLIKE'), QueryParameter(name: 'status', type: 'int', required: true, description: '0 to remove, 1 to add')]
    public function reelLikeDislike(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            'type' => 'required|in:LIKE,DISLIKE',
            'status' => 'required|in:0,1',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                if ($request->status == 0) {
                    ReelLike::where(['reel_id' => $request->reel_id])->where('user_id', $user_id)->where('type', $request->type)->delete();
                } else {
                    $reels = ReelLike::where(['reel_id' => $request->reel_id])->where('user_id', $user_id)->where('type', $request->type);
                    if ($reels->count() == 0) {
                        ReelLike::where(['reel_id' => $request->reel_id, 'user_id' => $user_id])->delete();
                        $reels = new ReelLike;
                        $reels->reel_id = $request->reel_id;
                        $reels->user_id = $user_id;
                        $reels->type = $request->type;
                        $reels->save();
                    }
                }
                $reel = Reel::with('user')->withCount('likes', 'dislikes', 'isLike', 'isDislike', 'views', 'comments')->find($request->reel_id);
                $this->status = 'true';
                $this->message = trans('api_common.reels.like_dislike');
                $this->data = $reel;
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Add comment to a reel
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Comment added successfully.","data":{"id":1,"comment":"Nice video","user":{"name":"User Name"}}}'])]
    #[QueryParameter(name: 'reel_id', type: 'int', required: true), QueryParameter(name: 'comment', type: 'string', required: true)]
    public function addComment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            'comment' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = new ReelComment;
                $reels->reel_id = $request->reel_id;
                $reels->user_id = $user_id;
                $reels->comment = $request->comment;
                $reels->save();
                $reel = ReelComment::with('user')->find($reels->id);
                $this->status = 'true';
                $this->message = trans('api_common.reels.add_comment');
                $this->data = $reel;
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get list of comments for a reel
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Comments fetched successfully.","data":{"current_page":1,"data":[{"id":1,"comment":"Nice video","user":{"name":"User Name"}}]}}'])]
    #[QueryParameter(name: 'reel_id', type: 'int', required: true)]
    public function listComment(Request $request)
    {
        try {
            $user_id = Auth::user()->id;
            $reels = ReelComment::where('reel_id', $request->reel_id)->whereRaw('(SELECT COUNT(*) from reel_comment_reports where reel_comment_id=reel_comments.id and user_id = ' . $user_id . ')=0')->whereRaw('(SELECT COUNT(*) from reel_comment_reports where reel_comment_id=reel_comments.id)<5')->with('user')->orderBy('id', 'desc')->paginate(20);
            if (isset($reels[0])) {
                $this->status = 'true';
                $this->message = trans('api_common.reels.list_comment');
                $this->data = $reels;
            } else {
                $this->status = 'true';
                $this->message = trans('api_common.reels.comment_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = 'false';
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Delete a comment from reel
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Comment deleted successfully.","data":[]}'])]
    #[QueryParameter(name: 'comment_id', type: 'int', required: true)]
    public function deleteComment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'comment_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                ReelComment::where('id', $request->comment_id)->delete();
                $this->status = 'true';
                $this->message = trans('api_common.reels.delete_comment');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Add view count to a reel
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"View added successfully.","data":[]}'])]
    #[QueryParameter(name: 'reel_id', type: 'int', required: true)]
    public function addView(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = ReelView::where(['reel_id' => $request->reel_id])->where('user_id', $user_id);
                if ($reels->count() == 0) {
                    $reels = new ReelView;
                    $reels->reel_id = $request->reel_id;
                    $reels->user_id = $user_id;
                    $reels->save();
                }

                $this->status = 'true';
                $this->message = trans('api_common.reels.add_view');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Report a reel for inappropriate content
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Reel reported successfully.","data":[]}'])]
    #[QueryParameter(name: 'reel_id', type: 'int', required: true), QueryParameter(name: 'message', type: 'string', required: false, description: 'Report reason')]
    public function reportReel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            // 'message' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = ReelReport::where(['reel_id' => $request->reel_id])->where('user_id', $user_id);
                if ($reels->count() == 0) {
                    $reels = new ReelReport;
                    $reels->reel_id = $request->reel_id;
                    $reels->user_id = $user_id;
                    $reels->message = $request->message ?? '';
                    $reels->save();
                }

                $this->status = 'true';
                $this->message = trans('api_common.reels.add_report');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Report a reel comment for inappropriate content
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Comment reported successfully.","data":[]}'])]
    #[QueryParameter(name: 'reel_id', type: 'int', required: true), QueryParameter(name: 'reel_comment_id', type: 'int', required: true), QueryParameter(name: 'message', type: 'string', required: false, description: 'Report reason')]
    public function reportReelComment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            'reel_comment_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = ReelCommentReport::where(['reel_id' => $request->reel_id])->where('reel_comment_id', $request->reel_comment_id)->where('user_id', $user_id);
                if ($reels->count() == 0) {
                    $reels = new ReelCommentReport;
                    $reels->reel_id = $request->reel_id;
                    $reels->user_id = $user_id;
                    $reels->reel_comment_id = $request->reel_comment_id;
                    $reels->message = $request->message ?? '';
                    $reels->save();
                }

                $this->status = 'true';
                $this->message = trans('api_common.reels.add_comment_report');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
}
