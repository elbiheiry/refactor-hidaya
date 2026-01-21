<?php

namespace Modules\Reel\Http\Controllers;

use App\Http\Controllers\ApiController;
use Modules\Reel\Entities\{Reel, ReelComment, ReelCommentReport, ReelLike, ReelReport, ReelView};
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
     * @OA\Get(
     *     path="/api/reels/list",
     *     tags={"Reels"},
     *     summary="Get list of reels",
     *     description="Retrieve paginated list of reels with likes, dislikes, views, and comments count",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="Filter reels by specific user ID",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reels fetched successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     *
     * @OA\Get(
     *     path="/api/reels/details",
     *     tags={"Reels"},
     *     summary="Get specific reel details",
     *     description="Retrieve detailed information about a specific reel",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="reel_id",
     *         in="query",
     *         description="Base64 encoded reel ID",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reel details fetched successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     * 
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/add",
     *     tags={"Reels"},
     *     summary="Upload a new reel",
     *     description="Upload a video reel with optional description",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"video"},
     *                 @OA\Property(property="video", type="string", format="binary", description="Video file (mp4, mov)"),
     *                 @OA\Property(property="description", type="string", description="Optional reel description")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reel added successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/delete",
     *     tags={"Reels"},
     *     summary="Delete a reel",
     *     description="Delete a reel and all associated comments, likes, and views",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reel_id"},
     *             @OA\Property(property="reel_id", type="integer", description="ID of the reel to delete")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reel deleted successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/like-dislike",
     *     tags={"Reels"},
     *     summary="Like or dislike a reel",
     *     description="Add or remove like/dislike from a reel",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reel_id", "type", "status"},
     *             @OA\Property(property="reel_id", type="integer", description="ID of the reel"),
     *             @OA\Property(property="type", type="string", enum={"LIKE", "DISLIKE"}, description="Type of action"),
     *             @OA\Property(property="status", type="integer", enum={0, 1}, description="0=remove, 1=add")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Action completed successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/comment/add",
     *     tags={"Reels"},
     *     summary="Add comment to reel",
     *     description="Post a comment on a reel",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reel_id", "comment"},
     *             @OA\Property(property="reel_id", type="integer", description="ID of the reel"),
     *             @OA\Property(property="comment", type="string", description="Comment text")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Comment added successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Get(
     *     path="/api/reels/comment/list",
     *     tags={"Reels"},
     *     summary="Get reel comments",
     *     description="Retrieve paginated list of comments for a specific reel",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="reel_id",
     *         in="query",
     *         description="ID of the reel",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Comments fetched successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/comment/delete",
     *     tags={"Reels"},
     *     summary="Delete a comment",
     *     description="Remove a comment from a reel",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"comment_id"},
     *             @OA\Property(property="comment_id", type="integer", description="ID of the comment to delete")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Comment deleted successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/view",
     *     tags={"Reels"},
     *     summary="Add view to reel",
     *     description="Increment view count for a reel",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reel_id"},
     *             @OA\Property(property="reel_id", type="integer", description="ID of the reel")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="View added successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/report",
     *     tags={"Reels"},
     *     summary="Report a reel",
     *     description="Report a reel for inappropriate or offensive content",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reel_id"},
     *             @OA\Property(property="reel_id", type="integer", description="ID of the reel to report"),
     *             @OA\Property(property="message", type="string", description="Optional report message")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reel reported successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/reels/comment/report",
     *     tags={"Reels"},
     *     summary="Report a reel comment",
     *     description="Report a comment for inappropriate or offensive content",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reel_id", "reel_comment_id"},
     *             @OA\Property(property="reel_id", type="integer", description="ID of the reel"),
     *             @OA\Property(property="reel_comment_id", type="integer", description="ID of the comment to report"),
     *             @OA\Property(property="message", type="string", description="Optional report message")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Comment reported successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
