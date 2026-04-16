<?php

namespace Modules\Reel\Http\Controllers;

use App\Http\Controllers\ApiController;
use Modules\Reel\Entities\{Reel, ReelComment, ReelCommentReport, ReelLike, ReelReport, ReelView};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{App, Auth, DB, Log, Storage, Validator};
use Modules\Reel\Services\ReelService;

class ReelApiController extends ApiController
{
    public function __construct(private readonly ReelService $service)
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

            // Pre-aggregated subqueries replace 8 correlated subqueries per row
            $userReportQ  = DB::table('reel_reports')
                ->selectRaw('reel_id, COUNT(*) as cnt')
                ->where('user_id', $user_id)
                ->groupBy('reel_id');

            $totalReportQ = DB::table('reel_reports')
                ->selectRaw('reel_id, COUNT(*) as cnt')
                ->groupBy('reel_id');

            $likesQ    = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('type', 'LIKE')->groupBy('reel_id');
            $dislikesQ = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('type', 'DISLIKE')->groupBy('reel_id');
            $myLikeQ   = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->where('type', 'LIKE')->groupBy('reel_id');
            $myDisQ    = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->where('type', 'DISLIKE')->groupBy('reel_id');
            $viewsQ    = DB::table('reel_views')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');
            $commentsQ = DB::table('reel_comments')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');

            $query = DB::table('reels')
                ->leftJoin('users', 'users.id', '=', 'reels.user_id')
                ->leftJoinSub($userReportQ,  'ur',  fn($j) => $j->on('ur.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($totalReportQ, 'tr',  fn($j) => $j->on('tr.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($likesQ,       'lk',  fn($j) => $j->on('lk.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($dislikesQ,    'dlk', fn($j) => $j->on('dlk.reel_id', '=', 'reels.id'))
                ->leftJoinSub($myLikeQ,      'ml',  fn($j) => $j->on('ml.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($myDisQ,       'mdl', fn($j) => $j->on('mdl.reel_id', '=', 'reels.id'))
                ->leftJoinSub($viewsQ,       'vw',  fn($j) => $j->on('vw.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($commentsQ,    'cm',  fn($j) => $j->on('cm.reel_id',  '=', 'reels.id'))
                ->select([
                    'reels.id',
                    'reels.video',
                    'reels.image',
                    'reels.description',
                    'reels.user_id',
                    'reels.created_at',
                    'reels.updated_at',
                    'users.name as _user_name',
                    'users.profile_picture as _user_pic',
                    DB::raw('COALESCE(lk.cnt,  0) as likes_count'),
                    DB::raw('COALESCE(dlk.cnt, 0) as dislikes_count'),
                    DB::raw('COALESCE(ml.cnt,  0) as is_like_count'),
                    DB::raw('COALESCE(mdl.cnt, 0) as is_dislike_count'),
                    DB::raw('COALESCE(vw.cnt,  0) as views_count'),
                    DB::raw('COALESCE(cm.cnt,  0) as comments_count'),
                ])
                ->where('reels.status', 1)
                ->where(fn($q) => $q->whereNull('ur.cnt')->orWhere('ur.cnt', 0))
                ->where(fn($q) => $q->whereNull('tr.cnt')->orWhere('tr.cnt', '<', 5))
                ->orderBy('reels.id', 'desc');

            if ($request->user_id) {
                $query->where('reels.user_id', $request->user_id);
            }

            $reels = $query->paginate(20);

            $reels->getCollection()->transform(function ($reel) {
                $reel->video = file_checker($reel->video, 'avatar');
                $reel->image = file_checker($reel->image, 'avatar');
                $reel->user  = (object) ['id' => $reel->user_id, 'name' => $reel->_user_name, 'profile_picture' => file_checker($reel->_user_pic, 'avatar')];
                unset($reel->_user_name, $reel->_user_pic);
                return $reel;
            });

            if (isset($reels[0])) {
                $this->status  = 'true';
                $this->message = trans('api_common.reels.success');
                $this->data    = $reels;
            } else {
                $this->status  = 'true';
                $this->message = trans('api_common.reels.not_found');
                $this->data    = [];
            }
        } catch (\Exception $ex) {
            $this->status  = 'false';
            $this->message = trans('api_common.somewrong');
            $this->data    = [];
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
            $reel_id = base64_decode($request->reel_id);

            // Pre-aggregated subqueries replace 8 correlated subqueries
            $userReportQ  = DB::table('reel_reports')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->groupBy('reel_id');
            $totalReportQ = DB::table('reel_reports')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');
            $likesQ       = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('type', 'LIKE')->groupBy('reel_id');
            $dislikesQ    = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('type', 'DISLIKE')->groupBy('reel_id');
            $myLikeQ      = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->where('type', 'LIKE')->groupBy('reel_id');
            $myDisQ       = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->where('type', 'DISLIKE')->groupBy('reel_id');
            $viewsQ       = DB::table('reel_views')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');
            $commentsQ    = DB::table('reel_comments')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');

            $reel = DB::table('reels')
                ->leftJoin('users', 'users.id', '=', 'reels.user_id')
                ->leftJoinSub($userReportQ,  'ur',  fn($j) => $j->on('ur.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($totalReportQ, 'tr',  fn($j) => $j->on('tr.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($likesQ,       'lk',  fn($j) => $j->on('lk.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($dislikesQ,    'dlk', fn($j) => $j->on('dlk.reel_id', '=', 'reels.id'))
                ->leftJoinSub($myLikeQ,      'ml',  fn($j) => $j->on('ml.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($myDisQ,       'mdl', fn($j) => $j->on('mdl.reel_id', '=', 'reels.id'))
                ->leftJoinSub($viewsQ,       'vw',  fn($j) => $j->on('vw.reel_id',  '=', 'reels.id'))
                ->leftJoinSub($commentsQ,    'cm',  fn($j) => $j->on('cm.reel_id',  '=', 'reels.id'))
                ->select([
                    'reels.id',
                    'reels.video',
                    'reels.image',
                    'reels.description',
                    'reels.user_id',
                    'reels.created_at',
                    'reels.updated_at',
                    'users.name as _user_name',
                    'users.profile_picture as _user_pic',
                    DB::raw('COALESCE(lk.cnt,  0) as likes_count'),
                    DB::raw('COALESCE(dlk.cnt, 0) as dislikes_count'),
                    DB::raw('COALESCE(ml.cnt,  0) as is_like_count'),
                    DB::raw('COALESCE(mdl.cnt, 0) as is_dislike_count'),
                    DB::raw('COALESCE(vw.cnt,  0) as views_count'),
                    DB::raw('COALESCE(cm.cnt,  0) as comments_count'),
                ])
                ->where('reels.id', $reel_id)
                ->where('reels.status', 1)
                ->where(fn($q) => $q->whereNull('ur.cnt')->orWhere('ur.cnt', 0))
                ->where(fn($q) => $q->whereNull('tr.cnt')->orWhere('tr.cnt', '<', 5))
                ->first();

            if ($reel) {
                $reel->video = file_checker($reel->video, 'avatar');
                $reel->image = file_checker($reel->image, 'avatar');
                $reel->user  = (object) ['id' => $reel->user_id, 'name' => $reel->_user_name, 'profile_picture' => file_checker($reel->_user_pic, 'avatar')];
                unset($reel->_user_name, $reel->_user_pic);

                $this->status  = 'true';
                $this->message = trans('api_common.reels.details_success');
                $this->data    = $reel;
            } else {
                $this->status  = 'true';
                $this->message = trans('api_common.reels.not_found');
                $this->data    = [];
            }
        } catch (\Exception $ex) {
            $this->status  = 'false';
            $this->message = trans('api_common.somewrong');
            $this->data    = [];
        }
        $this->response();
    }

    private function resolveStoredVideoPath(string $filePath): string
    {
        $diskName = config('filesystems.default');

        if ($diskName === 's3') {
            return Storage::url($filePath);
        }

        try {
            return Storage::path($filePath);
        } catch (\Throwable $exception) {
            Log::warning('Unable to resolve reel video path from storage disk.', [
                'disk' => $diskName,
                'file' => $filePath,
                'error' => $exception->getMessage(),
            ]);
        }

        $normalizedPath = ltrim(str_replace('\\', '/', $filePath), '/');
        $publicPath = storage_path('app/public/' . $normalizedPath);

        if (is_file($publicPath)) {
            return $publicPath;
        }

        return storage_path('app/' . $normalizedPath);
    }

    private function generateReelThumbnail(string $filePath): string
    {
        $sourcePath = $this->resolveStoredVideoPath($filePath);
        $isRemoteFile = preg_match('/^https?:\/\//i', $sourcePath) === 1;

        if (! $isRemoteFile && ! is_file($sourcePath)) {
            Log::warning('Reel video file was not found for thumbnail generation.', [
                'file' => $filePath,
                'resolved_path' => $sourcePath,
            ]);

            return '';
        }

        try {
            $thumbnail = makeThumbnailFromVideo($sourcePath, 'reels/');

            return $thumbnail['thumb'] ?? '';
        } catch (\Throwable $exception) {
            Log::warning('Unable to generate reel thumbnail.', [
                'file' => $filePath,
                'resolved_path' => $sourcePath,
                'error' => $exception->getMessage(),
            ]);

            return '';
        }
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
            'video' => 'required|file|mimes:mp4,MP4,mov,MOV',
        ]);

        try {
            $filePath = Storage::put('reels', $request->file('video'));
            $thumbnailPath = $this->generateReelThumbnail($filePath);

            $reels = new Reel;
            $reels->user_id = Auth::id();
            $reels->video = $filePath;
            $reels->image = $thumbnailPath;
            $reels->description = $request->description ?? '';
            $reels->status = 0;
            $reels->save();

            return $this->successResponse(
                data: ['reel_id' => $reels->id],
                message: trans('api_common.reels.add_success')
            );
        } catch (\Throwable $exception) {
            Log::error('Reel upload failed.', [
                'user_id' => Auth::id(),
                'error' => $exception->getMessage(),
            ]);

            return $this->errorResponse([], trans('api_common.somewrong'));
        }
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
                $userReportQ  = DB::table('reel_reports')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->groupBy('reel_id');
                $totalReportQ = DB::table('reel_reports')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');
                $likesQ       = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('type', 'LIKE')->groupBy('reel_id');
                $dislikesQ    = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('type', 'DISLIKE')->groupBy('reel_id');
                $myLikeQ      = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->where('type', 'LIKE')->groupBy('reel_id');
                $myDisQ       = DB::table('reel_likes')->selectRaw('reel_id, COUNT(*) as cnt')->where('user_id', $user_id)->where('type', 'DISLIKE')->groupBy('reel_id');
                $viewsQ       = DB::table('reel_views')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');
                $commentsQ    = DB::table('reel_comments')->selectRaw('reel_id, COUNT(*) as cnt')->groupBy('reel_id');

                $reel = DB::table('reels')
                    ->leftJoin('users', 'users.id', '=', 'reels.user_id')
                    ->leftJoinSub($userReportQ,  'ur',  fn($j) => $j->on('ur.reel_id',  '=', 'reels.id'))
                    ->leftJoinSub($totalReportQ, 'tr',  fn($j) => $j->on('tr.reel_id',  '=', 'reels.id'))
                    ->leftJoinSub($likesQ,       'lk',  fn($j) => $j->on('lk.reel_id',  '=', 'reels.id'))
                    ->leftJoinSub($dislikesQ,    'dlk', fn($j) => $j->on('dlk.reel_id', '=', 'reels.id'))
                    ->leftJoinSub($myLikeQ,      'ml',  fn($j) => $j->on('ml.reel_id',  '=', 'reels.id'))
                    ->leftJoinSub($myDisQ,       'mdl', fn($j) => $j->on('mdl.reel_id', '=', 'reels.id'))
                    ->leftJoinSub($viewsQ,       'vw',  fn($j) => $j->on('vw.reel_id',  '=', 'reels.id'))
                    ->leftJoinSub($commentsQ,    'cm',  fn($j) => $j->on('cm.reel_id',  '=', 'reels.id'))
                    ->select([
                        'reels.id',
                        'reels.video',
                        'reels.image',
                        'reels.description',
                        'reels.user_id',
                        'reels.created_at',
                        'reels.updated_at',
                        'users.name as _user_name',
                        'users.profile_picture as _user_pic',
                        DB::raw('COALESCE(lk.cnt,  0) as likes_count'),
                        DB::raw('COALESCE(dlk.cnt, 0) as dislikes_count'),
                        DB::raw('COALESCE(ml.cnt,  0) as is_like_count'),
                        DB::raw('COALESCE(mdl.cnt, 0) as is_dislike_count'),
                        DB::raw('COALESCE(vw.cnt,  0) as views_count'),
                        DB::raw('COALESCE(cm.cnt,  0) as comments_count'),
                    ])
                    ->where('reels.id', $request->reel_id)
                    ->first();

                if ($reel) {
                    $reel->video = file_checker($reel->video, 'avatar');
                    $reel->image = file_checker($reel->image, 'avatar');
                    $reel->user  = (object) ['id' => $reel->user_id, 'name' => $reel->_user_name, 'profile_picture' => file_checker($reel->_user_pic, 'avatar')];
                    unset($reel->_user_name, $reel->_user_pic);
                }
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

            // Replace correlated subqueries with pre-aggregated LEFT JOINs
            $userRptQ  = DB::table('reel_comment_reports')
                ->selectRaw('reel_comment_id, COUNT(*) as cnt')
                ->where('user_id', $user_id)
                ->groupBy('reel_comment_id');

            $totalRptQ = DB::table('reel_comment_reports')
                ->selectRaw('reel_comment_id, COUNT(*) as cnt')
                ->groupBy('reel_comment_id');

            $reels = DB::table('reel_comments')
                ->leftJoin('users', 'users.id', '=', 'reel_comments.user_id')
                ->leftJoinSub($userRptQ,  'ucr', fn($j) => $j->on('ucr.reel_comment_id',  '=', 'reel_comments.id'))
                ->leftJoinSub($totalRptQ, 'tcr', fn($j) => $j->on('tcr.reel_comment_id',  '=', 'reel_comments.id'))
                ->select([
                    'reel_comments.id',
                    'reel_comments.reel_id',
                    'reel_comments.user_id',
                    'reel_comments.comment',
                    'reel_comments.created_at',
                    'reel_comments.updated_at',
                    'users.name as _user_name',
                    'users.profile_picture as _user_pic',
                ])
                ->where('reel_comments.reel_id', $request->reel_id)
                ->where(fn($q) => $q->whereNull('ucr.cnt')->orWhere('ucr.cnt', 0))
                ->where(fn($q) => $q->whereNull('tcr.cnt')->orWhere('tcr.cnt', '<', 5))
                ->orderBy('reel_comments.id', 'desc')
                ->paginate(20);

            $reels->getCollection()->transform(function ($row) {
                $row->user = (object) ['id' => $row->user_id, 'name' => $row->_user_name, 'profile_picture' => file_checker($row->_user_pic, 'avatar')];
                unset($row->_user_name, $row->_user_pic);
                return $row;
            });

            if (isset($reels[0])) {
                $this->status  = 'true';
                $this->message = trans('api_common.reels.list_comment');
                $this->data    = $reels;
            } else {
                $this->status  = 'true';
                $this->message = trans('api_common.reels.comment_not_found');
                $this->data    = [];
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
