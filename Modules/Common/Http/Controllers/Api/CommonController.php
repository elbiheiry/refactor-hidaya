<?php

namespace Modules\Common\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use App\Http\Resources\VerseResource;
use App\Transformers\{FaqTransformer, ReciterTransformer, VideoTransformer, AthkarTransformer, DuaTransformer, MusicTransformer};
use Illuminate\Http\Request;
use Modules\Reciter\Entities\{Reciter, ReciterChapter, ReciterFollower as EntitiesReciterFollower, ReciterVerse, ReciterVerseFavourite as EntitiesReciterVerseFavourite};
use Modules\Common\Entities\{Bookmark, Contact};
use Modules\Quran\Entities\Chapter;
use Modules\Video\Entities\Video;
use Modules\Faq\Entities\Faq;
use Illuminate\Support\Facades\{App, Validator, Auth, Cache, DB, Mail, Config};
use Modules\Athkar\Entities\AthkarCategory as EntitiesAthkarCategory;
use Modules\Cms\Entities\Cms;
use Modules\Dua\Entities\DuaCategory as EntitiesDuaCategory;
use Modules\Music\Entities\MusicAlbum as EntitiesMusicAlbum;

class CommonController extends ApiController
{

    public $locales;
    public function __construct($locales = null)
    {
        $this->locales = $locales ?? config('translatable.locales');

        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    /**
     * @OA\Post(
     *     path="/api/pages/{slug}",
     *     operationId="getPages",
     *     tags={"Common"},
     *     summary="Get page content by slug",
     *     description="Retrieves static page content from CMS by slug identifier",
     *     @OA\Parameter(
     *         name="slug",
     *         in="path",
     *         required=true,
     *         description="Page slug identifier",
     *         @OA\Schema(type="string", example="about-us")
     *     ),
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Page retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Page retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="slug", type="string", example="about-us"),
     *                 @OA\Property(property="title", type="string", example="About Us"),
     *                 @OA\Property(property="content", type="string", example="Page content here...")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Page not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Page not found"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * Get static pages by slug
     *
     * @param Request $request
     * @return void
     */
    public function getPages(Request $request, $slug)
    {
        try {
            $data = Cache::remember('cms_page_' . $slug, now()->addHours(1), function () use ($slug) {
                return Cms::where('slug', $slug)->first();
            });
            if ($data) {
                $this->status = "true";
                $this->message = trans('api_common.page_get_success');
                $this->data = $data;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.page_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * @OA\Post(
     *     path="/api/faq",
     *     operationId="getFaq",
     *     tags={"Common"},
     *     summary="Get FAQ list",
     *     description="Retrieves all frequently asked questions with localized content",
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="FAQs retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="FAQs retrieved successfully"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="title", type="string", example="How to use the app?"),
     *                     @OA\Property(property="ar_description", type="string", example="Arabic description"),
     *                     @OA\Property(property="description", type="string", example="Localized description")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No FAQs found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="FAQs not found"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * Get all FAQs from database
     *
     * @param Request $request
     * @return void
     */
    public function getFaq(Request $request)
    {
        try {
            $transformer = new FaqTransformer();

            $transformedData = Cache::remember('faqs_' . App::getLocale(), now()->addMinutes(30), function () use ($transformer) {
                $data = Faq::select(['id', 'ar_description'])->where('status', 1)->get();
                return $data->map(function ($faq) use ($transformer) {
                    $result = $transformer->transformFaq($faq);
                    $result['ar_description'] = strip_tags($faq->ar_description);
                    $result['description'] = strip_tags($result['description'] ?? '');
                    return $result;
                });
            });

            if ($transformedData[0]) {
                $this->status = "true";
                $this->message = trans('api_common.faq_get_success');
                $this->data = $transformedData;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.faq_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * @OA\Post(
     *     path="/api/contact-us",
     *     operationId="contactUs",
     *     tags={"Common"},
     *     summary="Submit contact form",
     *     description="Submits a contact form and sends email notification to admin",
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "email", "subject", "message"},
     *             @OA\Property(property="name", type="string", example="John Doe"),
     *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
     *             @OA\Property(property="subject", type="string", example="General Inquiry"),
     *             @OA\Property(property="message", type="string", example="I would like to know more about your services.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Contact form submitted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Contact form submitted successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Validation failed"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * Submit contact us form
     *
     * @param Request $request
     * @return void
     */
    public function contactUs(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email',
            'subject' => 'required',
            'message' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $data = new Contact;
                $data->name = $request->name ? $request->name : '';
                $data->email = $request->email ? $request->email : '';
                $data->subject = $request->subject ? $request->subject : '';
                $data->message = $request->message ? $request->message : '';
                $data->save();
                $data = ['name' => $data->name, 'email' => $data->email, 'subject' => $data->subject, 'description' => $data->message];
                $email_subject = 'Contact Us query';
                $admin_email = config('app.admin_email');
                if ($admin_email != "") {
                    Mail::send('emails.contact', $data, function ($message) use ($email_subject, $admin_email) {
                        $message->to($admin_email, env('APP_NAME', ''))->subject($email_subject);
                    });
                }
                $this->status = "true";
                $this->message = trans('api_common.contact.add');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * @OA\Post(
     *     path="/api/settings",
     *     operationId="getSetting",
     *     tags={"Common"},
     *     summary="Get app settings",
     *     description="Retrieves application configuration settings",
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Settings retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Settings retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="verse_in_group", type="integer", example=10),
     *                 @OA\Property(property="repeate_every_verse", type="integer", example=3)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * Get application settings
     *
     * @return void
     */
    public function getSetting()
    {
        try {
            $data['verse_in_group'] = Config::get('constants.verse_in_group');
            $data['repeate_every_verse'] = Config::get('constants.repeate_every_verse');
            $this->status = "true";
            $this->message = trans('api_common.settings');
            $this->data = $data;
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.resturant.somewrong');
            $this->data = [];
        }

        $this->response();
    }

    /**
     * @OA\Post(
     *     path="/api/videos",
     *     operationId="getVideos",
     *     tags={"Common"},
     *     summary="Get video list",
     *     description="Retrieves paginated list of videos filtered by music album or reciter",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="music_album_id", type="integer", example=1, description="Filter by music album ID"),
     *             @OA\Property(property="reciter_id", type="integer", example=5, description="Filter by reciter ID"),
     *             @OA\Property(property="page", type="integer", example=1, description="Page number")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Videos retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Videos retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="data", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="data", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="title", type="string", example="Video Title"),
     *                             @OA\Property(property="image", type="string", example="https://example.com/image.jpg"),
     *                             @OA\Property(property="file", type="string", example="https://example.com/video.mp4"),
     *                             @OA\Property(property="type", type="string", example="video"),
     *                             @OA\Property(property="music_album_id", type="integer", example=1),
     *                             @OA\Property(property="reciter_id", type="integer", example=5),
     *                             @OA\Property(property="duration", type="integer", example=180)
     *                         )
     *                     ),
     *                     @OA\Property(property="per_page", type="integer", example=10),
     *                     @OA\Property(property="total", type="integer", example=50)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No videos found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Videos not found"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="string")
     *         )
     *     )
     * )
     *
     * Get videos by album or reciter
     *
     * @param Request $request
     * @return void
     */
    public function videos(Request $request)
    {

        $input = $request->all();
        $user = Auth::user();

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
                $data = Video::select('videos.id', 'image', 'file', 'type', 'music_album_id', 'reciter_id', DB::raw('IFNULL(video_durations.duration,0) as duration'))
                    ->leftJoin('video_durations', function ($join) use ($user) {
                        $join->on('videos.id', '=', 'video_durations.video_id')
                            ->where('video_durations.user_id', '=', $user->id);
                    })
                    ->where(['videos.status' => 1])
                    ->when($music_album_id, function ($q) use ($music_album_id) {
                        return $q->where('music_album_id', $music_album_id);
                    })
                    ->when($reciter_id, function ($q) use ($reciter_id) {
                        return $q->where('reciter_id', $reciter_id);
                    })
                    ->with(['translations', 'music_album' => function ($query) {
                        $query->select('id')->with('translations');
                    }, 'reciter' => function ($query) {
                        $query->select('id', 'image', 'is_favourite')->with('translations');
                    }])
                    ->orderBy('videos.id', 'desc')->paginate(10);

                $transformer = new VideoTransformer();

                if (isset($data[0])) {
                    // Transform the collection
                    $data->getCollection()->transform(function ($video) use ($transformer) {
                        return $transformer->transformVideo($video);
                    });

                    $this->status = "true";
                    $this->message = trans('api_common.videos.success');
                    $this->data['data'] = $data;
                    // $this->data['similar_music_albums'] = $similar_music_albums ?? [];
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.videos.not_found');
                    $this->data = [];
                    // $this->similar_music_albums = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }
    /**
     * Get reciter IDs for a specific chapter
     *
     * @param int $chapter_id
     * @return array
     */
    public function reciterIds($chapter_id)
    {
        return $verses = ReciterVerse::select('reciter_id')->where(['chapter_id' => $chapter_id])->pluck('reciter_id')->toArray() ?? 0;
    }
    /**
     * Get chapter reciter IDs for streaming
     *
     * @param int $chapter_id
     * @return array
     */
    public function chapterReciterIds($chapter_id)
    {
        return $verses = ReciterChapter::select('reciter_id')->where('chapter_id', $chapter_id)->where('status', 1)->pluck('reciter_id')->toArray() ?? 0;
    }
    /**
     * @OA\Post(
     *     path="/api/reciters",
     *     operationId="getReciters",
     *     tags={"Common"},
     *     summary="Get reciters list",
     *     description="Retrieves paginated list of reciters with optional chapter filter",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="chapter_id", type="integer", example=1, description="Filter by chapter ID"),
     *             @OA\Property(property="page", type="integer", example=1, description="Page number")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Reciters retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reciters retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="data", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="data", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="title", type="string", example="Sheikh Abdul Basit"),
     *                             @OA\Property(property="description", type="string", example="Famous Egyptian reciter"),
     *                             @OA\Property(property="image", type="string", example="https://example.com/image.jpg"),
     *                             @OA\Property(property="is_favourite", type="boolean", example=true),
     *                             @OA\Property(property="verse_count", type="integer", example=45, description="Available when chapter_id is provided"),
     *                             @OA\Property(property="favourite_verse_count", type="integer", example=10, description="Available when chapter_id is provided")
     *                         )
     *                     ),
     *                     @OA\Property(property="per_page", type="integer", example=10),
     *                     @OA\Property(property="total", type="integer", example=100)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No reciters found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Reciters not found"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="string")
     *         )
     *     )
     * )
     *
     * Get list of reciters with optional chapter filter
     *
     * @param Request $request
     * @return void
     */
    public function reciters(Request $request)
    {

        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->chapter_id) {
                    $chapter_id = $request->chapter_id;
                    $reciterIds = $this->reciterIds($chapter_id);
                    // echo "<pre>";
                    // print_r($reciterIds);exit;
                } else {
                    $chapter_id = 0;
                    $reciterIds = 0;
                }
                $data = Reciter::select(['id', 'image', 'is_favourite'])->with('translations')
                    ->where(['status' => 1]);
                if ($request->chapter_id) {
                    $data->whereIn('id', $reciterIds);
                }
                $data = $data->orderBy('id', 'desc')
                    ->paginate(10);

                $transformer = new ReciterTransformer();

                if (isset($data[0])) {
                    // Batch-load verse and favourite verse counts — replaces 2 COUNT queries per reciter (N+1)
                    $verseCountMap    = [];
                    $favVerseCountMap = [];
                    if ($request->chapter_id) {
                        $pageIds = $data->pluck('id');
                        $verseCountMap = ReciterVerse::where('chapter_id', $request->chapter_id)
                            ->whereIn('reciter_id', $pageIds)
                            ->selectRaw('reciter_id, COUNT(*) as cnt')
                            ->groupBy('reciter_id')
                            ->pluck('cnt', 'reciter_id');
                        $favVerseCountMap = EntitiesReciterVerseFavourite::where('user_id', $user->id)
                            ->where('chapter_id', $request->chapter_id)
                            ->whereIn('reciter_id', $pageIds)
                            ->selectRaw('reciter_id, COUNT(*) as cnt')
                            ->groupBy('reciter_id')
                            ->pluck('cnt', 'reciter_id');
                    }

                    // Transform the collection
                    $data->getCollection()->transform(function ($reciter) use ($transformer, $request, $verseCountMap, $favVerseCountMap) {
                        $result = $transformer->transformReciter($reciter);
                        if ($request->chapter_id) {
                            $result['verse_count']          = (int) ($verseCountMap[$reciter->id] ?? 0);
                            $result['favourite_verse_count'] = (int) ($favVerseCountMap[$reciter->id] ?? 0);
                        }
                        return $result;
                    });

                    $this->status = "true";
                    $this->message = trans('api_common.reciters.success');
                    $this->data['data'] = $data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.reciters.not_found');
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

    /**
     * @OA\Post(
     *     path="/api/chapter-reciters",
     *     operationId="getChapterReciters",
     *     tags={"Quran"},
     *     summary="Get chapter reciters",
     *     description="Retrieves paginated list of favourite reciters with optional chapter filter for streaming",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="chapter_id", type="integer", example=1, description="Filter by chapter ID"),
     *             @OA\Property(property="page", type="integer", example=1, description="Page number")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Chapter reciters retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reciters retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="data", type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="data", type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="title", type="string", example="Sheikh Abdul Basit"),
     *                             @OA\Property(property="description", type="string", example="Famous Egyptian reciter"),
     *                             @OA\Property(property="image", type="string", example="https://example.com/image.jpg"),
     *                             @OA\Property(property="is_favourite", type="boolean", example=true),
     *                             @OA\Property(property="status", type="integer", example=1)
     *                         )
     *                     ),
     *                     @OA\Property(property="per_page", type="integer", example=10),
     *                     @OA\Property(property="total", type="integer", example=50)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No reciters found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Reciters not found"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="string")
     *         )
     *     )
     * )
     *
     * Get favourite chapter reciters
     *
     * @param Request $request
     * @return void
     */
    public function chapterReciters(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->chapter_id) {
                    $chapter_id = $request->chapter_id;
                    $reciterIds = $this->chapterReciterIds($chapter_id);
                } else {
                    $chapter_id = 0;
                    $reciterIds = 0;
                }
                $data = Reciter::select(['id', 'image', 'is_favourite', 'status'])->with('translations')
                    ->whereStatus(1)
                    ->whereIsFavourite(true);
                if ($request->chapter_id) {
                    $data->whereIn('id', $reciterIds);
                }
                $data = $data->orderBy('id', 'desc')
                    ->paginate(10);

                $transformer = new ReciterTransformer();

                if (isset($data[0])) {
                    // Transform the collection
                    $data->getCollection()->transform(function ($reciter) use ($transformer) {
                        return $transformer->transformReciter($reciter);
                    });

                    $this->status = "true";
                    $this->message = trans('api_common.reciters.success');
                    $this->data['data'] = $data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.reciters.not_found');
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

    /**
     * @OA\Post(
     *     path="/api/reciter-follower",
     *     operationId="reciterFollower",
     *     tags={"Common"},
     *     summary="Follow/unfollow reciter",
     *     description="Toggle follow status for a reciter (follow if not following, unfollow if already following)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reciter_id"},
     *             @OA\Property(property="reciter_id", type="integer", example=5, description="Reciter ID to follow/unfollow")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Reciter followed/unfollowed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Reciter followed successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="user_id", type="integer", example=10),
     *                 @OA\Property(property="reciter_id", type="integer", example=5)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Validation failed"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * Follow or unfollow a reciter
     *
     * @param Request $request
     * @return void
     */
    public function reciter_follower(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'reciter_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {

                $songs = EntitiesReciterFollower::where('user_id', $user->id)->where('reciter_id', $request->reciter_id)->first();
                if ($songs) {
                    $songs->delete();
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.unfollower');
                    $this->data = $songs;
                } else {
                    $songs = new EntitiesReciterFollower;
                    $songs->user_id = $user->id;
                    $songs->reciter_id = $request->reciter_id;
                    $songs->save();
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.follower');
                    $this->data = $songs;
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    /**
     * @OA\Get(
     *     path="/api/reciter-follower-list",
     *     operationId="reciterFollowerList",
     *     tags={"Common"},
     *     summary="Get followed reciters",
     *     description="Retrieves list of reciters that the authenticated user is following",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Followed reciters retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Followed reciters retrieved successfully"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="user_id", type="integer", example=10),
     *                     @OA\Property(property="reciter_id", type="integer", example=5),
     *                     @OA\Property(property="reciter", type="object",
     *                         @OA\Property(property="id", type="integer", example=5),
     *                         @OA\Property(property="title", type="string", example="Sheikh Abdul Basit"),
     *                         @OA\Property(property="description", type="string", example="Famous Egyptian reciter"),
     *                         @OA\Property(property="image", type="string", example="https://example.com/image.jpg"),
     *                         @OA\Property(property="is_favourite", type="boolean", example=true)
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No followed reciters",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="No followed reciters found"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * Get list of followed reciters
     *
     * @param Request $request
     * @return void
     */
    public function reciter_follower_list(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();
        try {
            $reciters = EntitiesReciterFollower::where(['user_id' => $user->id])
                ->with('reciter.translations')
                ->orderBy('id', 'desc')
                ->get();

            $transformer = new ReciterTransformer();

            if ($reciters) {
                // Transform reciters from followers
                $reciters = $reciters->map(fn($follower) => $transformer->transformReciter($follower->reciter));

                $this->status = "true";
                $this->message = trans('api_common.reciters.follower_list_success');
                $this->data = $reciters;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.reciters.follower_list_fail');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }

        $this->response();
    }

    /**
     * @OA\Post(
     *     path="/api/bookmark",
     *     operationId="bookmark",
     *     tags={"Common"},
     *     summary="Add/remove bookmark",
     *     description="Add or remove bookmark for a specific chapter verse by reciter",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reciter_id", "chapter_id", "verse_number"},
     *             @OA\Property(property="reciter_id", type="integer", example=5, description="Reciter ID"),
     *             @OA\Property(property="chapter_id", type="integer", example=1, description="Chapter ID"),
     *             @OA\Property(property="verse_number", type="integer", example=10, description="Verse number (use -1 to delete all bookmarks for chapter)"),
     *             @OA\Property(property="status", type="integer", example=1, description="1 to add bookmark, 0 to remove")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Bookmark added/removed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Bookmark added successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Validation failed"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * Add or remove bookmark for chapter verse
     *
     * @param Request $request
     * @return void
     */
    public function bookmark(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'reciter_id' => 'required',
            'chapter_id' => 'required',
            'verse_number' => 'required',
        ]);

        if ($this->validate($validator)) {
            try {
                if ($request->status == 1) {
                    $bookmark = Bookmark::where('user_id', $user->id)->where('reciter_id', $request->reciter_id)->where('chapter_id', $request->chapter_id)->where('verse_number', $request->verse_number)->first();

                    if (empty($bookmark)) {
                        Bookmark::where('user_id', $user->id)->where('reciter_id', $request->reciter_id)->where('chapter_id', $request->chapter_id)->delete();

                        $rchapter = ReciterChapter::where(['chapter_id' => $request->chapter_id])->where('reciter_id', $request->reciter_id)->first();
                        $bookmark = new Bookmark;
                        $bookmark->user_id = $user->id;
                        $bookmark->chapter_id = $rchapter->chapter_id;
                        $bookmark->reciter_id = $request->reciter_id;
                        $bookmark->verse_number = $request->verse_number;
                        $bookmark->reciter_chapter_id = $rchapter->id;
                        $bookmark->save();
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.bookmark.success');
                    $this->data = [];
                } else {
                    $r_delete = Bookmark::where(['user_id' => $user->id])->where('chapter_id', $request->chapter_id)->where('reciter_id', $request->reciter_id);
                    if ($request->verse_number != -1) {
                        $r_delete = $r_delete->where('verse_number', $request->verse_number);
                    }
                    $r_delete = $r_delete->delete();
                    $this->status = "true";
                    $this->message = trans('api_common.bookmark.delete');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * @OA\Post(
     *     path="/api/search",
     *     operationId="search",
     *     tags={"Common"},
     *     summary="Global search",
     *     description="Universal search across different content types: QURAN, DUA, ATHKAR, RECITER, ANASHEED",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="lang",
     *         in="header",
     *         required=false,
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         @OA\Schema(type="string", default="en")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"type", "keyword"},
     *             @OA\Property(property="type", type="string", enum={"QURAN", "DUA", "ATHKAR", "RECITER", "ANASHEED"}, example="QURAN", description="Content type to search"),
     *             @OA\Property(property="keyword", type="string", example="Ø§Ù„Ù„Ù‡", description="Search keyword"),
     *             @OA\Property(property="sub_type", type="string", enum={"CHAPTER", "TOPIC"}, example="CHAPTER", description="Sub-type for QURAN search"),
     *             @OA\Property(property="page", type="integer", example=1, description="Page number")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Search results retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Search results retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="data", type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="title", type="string", example="Al-Fatiha"),
     *                         @OA\Property(property="image", type="string", example="https://example.com/image.jpg"),
     *                         @OA\Property(property="description", type="string", example="Description text")
     *                     )
     *                 ),
     *                 @OA\Property(property="per_page", type="integer", example=10),
     *                 @OA\Property(property="total", type="integer", example=50)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No results found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="No results found"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Validation failed"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="false"),
     *             @OA\Property(property="message", type="string", example="Something went wrong"),
     *             @OA\Property(property="data", type="string")
     *         )
     *     )
     * )
     *
     * Universal search across different content types
     *
     * @param Request $request
     * @return void
     */
    public function search(Request $request)
    {
        $input = $request->all();

        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'keyword' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $type = $input['type'];
                $locale = App::getLocale();

                $duaTransformer = new DuaTransformer();
                $athkarTransformer = new AthkarTransformer();
                $reciterTransformer = new ReciterTransformer();
                $musicTransformer = new MusicTransformer();

                switch ($type) {
                    case 'QURAN':
                        $sub_type = isset($input['sub_type']) ? $input['sub_type'] : '';

                        if ($sub_type === 'CHAPTER_VERSES') {
                            // Paginated verse search within a single chapter.
                            // chapter_id is required for this sub_type.
                            $chapterVersesValidator = Validator::make($request->all(), [
                                'chapter_id' => 'required|integer|min:1',
                            ]);
                            if ($this->validate($chapterVersesValidator)) {
                                $cacheKey = 'chapter_verses_search_' . $locale . '_' . md5($request->keyword . $request->chapter_id . ($request->page ?? 1));
                                $data = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($request, $locale) {
                                    return $this->searchChapterVerses($request, $locale);
                                });
                            }
                        } else {
                            $cacheKey = 'chapters_search_' . $locale . '_' . md5($request->keyword . $sub_type . $request->page);

                            if (Cache::has($cacheKey)) {
                                // Retrieve from cache
                                $data = Cache::get($cacheKey);
                            } else {
                                $data = $this->searchVerses($request, $locale);
                                Cache::forever($cacheKey, $data);
                            }
                        }

                        break;

                    case 'DUA':
                        $duaCacheKey = 'search_dua_' . $locale . '_' . md5($request->keyword . ($request->page ?? 1));
                        $data = Cache::remember($duaCacheKey, now()->addMinutes(10), function () use ($request, $duaTransformer) {
                            $q = EntitiesDuaCategory::select(['id', 'image'])->with('translations')->where('status', 1);
                            if ($request->keyword) {
                                $q->whereTranslationLike('title', '%' . $request->keyword . '%');
                            }
                            $result = $q->orderBy('id', 'ASC')->paginate(10);
                            $result->getCollection()->transform(fn($category) => $duaTransformer->transformCategory($category));
                            return $result;
                        });
                        break;

                    case 'ATHKAR':
                        $athkarCacheKey = 'search_athkar_' . $locale . '_' . md5($request->keyword . ($request->page ?? 1));
                        $data = Cache::remember($athkarCacheKey, now()->addMinutes(10), function () use ($request, $athkarTransformer) {
                            $q = EntitiesAthkarCategory::select(['id', 'image'])->with('translations')->where('status', 1);
                            if ($request->keyword) {
                                $q->whereTranslationLike('title', '%' . $request->keyword . '%');
                            }
                            $result = $q->orderBy('id', 'ASC')->paginate(10);
                            $result->getCollection()->transform(fn($category) => $athkarTransformer->transformCategory($category));
                            return $result;
                        });
                        break;

                    case 'RECITER':
                        $reciterCacheKey = 'search_reciter_' . $locale . '_' . md5($request->keyword . ($request->page ?? 1));
                        $data = Cache::remember($reciterCacheKey, now()->addMinutes(10), function () use ($request, $reciterTransformer) {
                            $q = Reciter::select(['id', 'image'])->with('translations')->where('status', 1);
                            if ($request->keyword) {
                                $q->whereTranslationLike('title', '%' . $request->keyword . '%')
                                    ->orWhereTranslationLike('description', '%' . $request->keyword . '%');
                            }
                            $result = $q->orderBy('id', 'ASC')->paginate(10);
                            $result->getCollection()->transform(fn($reciter) => $reciterTransformer->transformReciter($reciter));
                            return $result;
                        });
                        break;

                    case 'ANASHEED':
                        $anasheedCacheKey = 'search_anasheed_' . $locale . '_' . md5($request->keyword . ($request->page ?? 1));
                        $data = Cache::remember($anasheedCacheKey, now()->addMinutes(10), function () use ($request, $musicTransformer) {
                            // has('songs') uses WHERE EXISTS — no leftJoin+groupBy needed
                            $q = EntitiesMusicAlbum::select(['id', 'image'])->with('translations')
                                ->where('status', 1)->has('songs');
                            if ($request->keyword) {
                                $q->whereTranslationLike('title', '%' . $request->keyword . '%');
                            }
                            $result = $q->orderBy('id', 'ASC')->paginate(10);
                            $result->getCollection()->transform(fn($album) => $musicTransformer->transformAlbum($album));
                            return $result;
                        });
                        break;
                    default:
                        break;
                }
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.search.success');
                    $this->data = $data;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.search.not_found');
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

    /**
     * Search verses with advanced filtering
     *
     * @param Request $request
     * @param string $locale
     * @return mixed
     */
    /**
     * Paginated keyword search for verses within a single chapter.
     * Called when sub_type = CHAPTER_VERSES.
     *
     * Request params: keyword, chapter_id, page (optional, default 1)
     */
    protected function searchChapterVerses($request, $locale)
    {
        $search       = normalizedArabic($request->keyword);
        $booleanQuery = buildFulltextBooleanQuery($search);
        $isArabic     = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $request->keyword);
        $rawPattern   = '%' . $request->keyword . '%';
        $chapterId    = (int) $request->chapter_id;

        $q = \Modules\Quran\Entities\Verse::where('chapter_id', $chapterId)
            ->where('status', 1);

        if ($isArabic) {
            $q->whereRaw('MATCH(verses.search_title) AGAINST(? IN BOOLEAN MODE)', [$booleanQuery]);
        } else {
            $q->whereHas(
                'translations',
                fn($t) => $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern)
            );
        }

        return $q->with('translations')
            ->orderBy('verse_number', 'ASC')
            ->paginate(20)
            ->through(fn($verse) => (new VerseResource($verse))->toArray($request));
    }

    protected function searchVerses($request, $locale)
    {
        // normalizedArabic / booleanQuery are only used for Arabic fulltext (search_title column)
        $search       = normalizedArabic($request->keyword);
        $booleanQuery = buildFulltextBooleanQuery($search);
        $subType      = $request->sub_type ?? '';
        $isChapter    = ($subType === 'CHAPTER');
        $isTopic      = ($subType === 'TOPIC');
        // Detect Arabic by the keyword itself — not the UI locale.
        // search_title columns store Arabic text; Arabic keywords must always use FULLTEXT
        // regardless of the user's display language.
        $isArabic     = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $request->keyword);

        // Raw keyword pattern for LIKE against translation tables — do NOT normalize non-Arabic input
        $rawPattern = '%' . $request->keyword . '%';
        // For Arabic text, LIKE on verses.keyword / verses.description should use the
        // normalized form (diacritics stripped) to match how data is stored.
        $likePattern = $isArabic ? ('%' . $search . '%') : $rawPattern;

        // ── Verse match closure ────────────────────────────────────────────────────────
        // Used in both whereHas('verses') [filter] and with(['verses']) [eager load].
        // Arabic  → fulltext MATCH on verses.search_title
        // Other   → EXISTS on verse_translations (locale+title LIKE)
        // TOPIC   → additionally allow verses.keyword / verses.description LIKE
        $verseCondition = function ($q) use ($booleanQuery, $locale, $isTopic, $rawPattern, $likePattern, $isArabic) {
            if ($isArabic) {
                $q->where(function ($inner) use ($booleanQuery) {
                    $inner->whereRaw("MATCH(verses.search_title) AGAINST(? IN BOOLEAN MODE)", [$booleanQuery]);
                });
            } else {
                $q->where(function ($inner) use ($locale, $rawPattern) {
                    $inner->whereHas(
                        'translations',
                        fn($t) =>
                        $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern)
                    );
                });
            }
            if ($isTopic) {
                $q->orWhere('verses.keyword', 'LIKE', $likePattern)
                    ->orWhere('verses.description', 'LIKE', $likePattern);
            }
        };

        // ── Main chapter query ─────────────────────────────────────────────────────────
        $mainQuery = Chapter::select(['chapters.id', 'chapters.image'])
            ->with('translations')
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0);

        if ($isChapter) {
            // Filter chapters by title
            if ($isArabic) {
                $mainQuery->whereRaw("MATCH(chapters.search_title) AGAINST(? IN BOOLEAN MODE)", [$booleanQuery]);
                // Exact match first
                $mainQuery->orderByRaw("CASE WHEN chapters.search_title = ? THEN 0 ELSE 1 END", [$search]);
            } else {
                $mainQuery->whereHas(
                    'translations',
                    fn($t) =>
                    $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern)
                );
                // Exact match first — via correlated EXISTS on chapter_translations
                $mainQuery->orderByRaw(
                    "CASE WHEN EXISTS(
                        SELECT 1 FROM chapter_translations
                        WHERE chapter_translations.chapter_id = chapters.id
                          AND chapter_translations.locale = ?
                          AND chapter_translations.title = ?
                    ) THEN 0 ELSE 1 END",
                    [$locale, $request->keyword]
                );
            }
            // CHAPTER mode: eager-load verses filtered by the same verse search condition.
            $mainQuery->with(['verses' => function ($q) use ($booleanQuery, $locale, $rawPattern, $likePattern, $isArabic, $isTopic) {
                if ($isArabic) {
                    $q->where(function ($inner) use ($booleanQuery) {
                        $inner->whereRaw("MATCH(verses.search_title) AGAINST(? IN BOOLEAN MODE)", [$booleanQuery]);
                    });
                } else {
                    $q->where(function ($inner) use ($locale, $rawPattern) {
                        $inner->whereHas(
                            'translations',
                            fn($t) => $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern)
                        );
                    });
                }
                if ($isTopic) {
                    $q->orWhere('verses.keyword', 'LIKE', $likePattern)
                        ->orWhere('verses.description', 'LIKE', $likePattern);
                }
                $q->with('translations')->orderBy('verse_number', 'ASC');
            }]);
        } else {
            // VERSE / TOPIC mode — filter chapters to those that have at least one matching verse
            $mainQuery->whereHas('verses', $verseCondition);

            // Exact verse match sorts first
            if ($isArabic) {
                $mainQuery->orderByRaw(
                    "CASE WHEN EXISTS(
                        SELECT 1 FROM verses
                        WHERE verses.chapter_id = chapters.id
                          AND verses.search_title = ?
                    ) THEN 0 ELSE 1 END",
                    [$search]
                );
            } else {
                $mainQuery->orderByRaw(
                    "CASE WHEN EXISTS(
                        SELECT 1 FROM verse_translations vt
                        INNER JOIN verses v ON v.id = vt.verse_id
                        WHERE v.chapter_id = chapters.id
                          AND vt.locale = ?
                          AND vt.title = ?
                    ) THEN 0 ELSE 1 END",
                    [$locale, $request->keyword]
                );
            }
            // NOTE: Verses are loaded per-chapter after pagination (see below) to avoid
            // fetching hundreds of rows per chapter (e.g. for common words like "الله").
        }

        // Correlated COUNT — unaffected by absence of leftJoin, counts all verses per chapter
        $mainQuery->withCount('verses');
        $mainQuery->orderBy('chapters.id', 'ASC');

        $paginatedChapters = $mainQuery->paginate(5);

        // ── Per-chapter verse loading (VERSE / TOPIC mode only) ───────────────────────
        // Eager loading all matching verses in a single query (WHERE chapter_id IN (...))
        // is dangerous for common Arabic words like "الله" — it can pull thousands of rows
        // across 5 chapters. Instead, run one small LIMIT-20 query per chapter so we only
        // fetch exactly what we display, using the FULLTEXT index each time.
        $versesByChapter        = [];
        $matchingCountByChapter = [];
        if (!$isChapter) {
            foreach ($paginatedChapters as $chapter) {
                $q = \Modules\Quran\Entities\Verse::where('chapter_id', $chapter->id);
                $verseCondition($q);
                // Fetch 21 rows: if we get fewer than 21 the count equals the result size
                // (zero extra COUNT query). Only run COUNT when the chapter truly has more.
                $rows = $q->with('translations')
                    ->orderBy('verse_number', 'ASC')
                    ->limit(21)
                    ->get();
                $matchingCountByChapter[$chapter->id] = $rows->count() < 21
                    ? $rows->count()
                    : (clone $q)->count();
                $versesByChapter[$chapter->id] = $rows->take(20);
            }
        }

        return $paginatedChapters->through(function ($chapter) use ($isChapter, $versesByChapter, $matchingCountByChapter) {
            if ($isChapter) {
                $verses        = $chapter->verses->take(20);
                $matchingCount = $chapter->verses->count();
            } else {
                $verses        = $versesByChapter[$chapter->id] ?? collect();
                $matchingCount = $matchingCountByChapter[$chapter->id] ?? 0;
            }

            return [
                'id'                    => (int) $chapter->id,
                'title'                 => (string) $chapter->title,
                'image'                 => (string) $chapter->image,
                'verses_count'          => (int) $chapter->verses_count,
                'has_more_verses'       => $matchingCount > 20,
                // toArray() avoids the JSON encode→decode cycle of response()->getData(true)
                'verses'                => VerseResource::collection($verses)->toArray(request()),
            ];
        });
    }
}
