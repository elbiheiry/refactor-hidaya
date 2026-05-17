<?php

namespace Modules\Athkar\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\{Validator, Auth, App, Cache, DB};
use Illuminate\Http\Request;
use Modules\Athkar\Entities\{AthkarSubcategory, AthkarSubcategoryFavourite};

class AthkarApiController extends ApiController
{

    private function resolveTenantId(Request $request)
    {
        $apiUser = $request->user('api') ?? Auth::guard('api')->user() ?? Auth::user();

        return $request->query('tenant_id')
            ?? $request->header('X-Tenant-ID')
            ?? $request->header('tenant_id')
            ?? ($apiUser->tenant_id ?? null)
            ?? optional($request->attributes->get('tenant'))->id;
    }

    public function __construct()
    {
        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    /**
     * Get all Athkar categories
     *
     * @OA\Post(
     *     path="/api/athkar-category",
     *     tags={"Athkar"},
     *     summary="Get all Athkar categories",
     *     description="Retrieve paginated list of Athkar categories with favorites and subcategory counts",
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="for_kids", type="integer", example=0, description="Filter for kids content (0 or 1)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Athkar categories retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getAthkarCategory(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        if ($this->validate(Validator::make($input, []))) {
            try {
                $for_kids = $input['for_kids'] ?? 0;
                $page     = (int) ($input['page'] ?? 1);
                $locale   = App::getLocale();
                $fallback = config('app.fallback_locale', 'en');
                $apiUser  = $request->user('api') ?? Auth::guard('api')->user() ?? Auth::user();
                $userId   = (int) ($apiUser->id ?? 0);
                $tenantId = $this->resolveTenantId($request);
                $cacheKey = "athkar_categories:{$locale}:{$for_kids}:{$page}:tenant:" . ($tenantId ?? 'all') . ":{$userId}";

                $athkars = Cache::remember($cacheKey, now()->addHours(4), function () use ($for_kids, $locale, $fallback, $page, $tenantId, $userId) {
                    $subQ = DB::table('athkar_subcategories')
                        ->selectRaw('athkar_category_id, COUNT(*) as subcategory_count')
                        ->where('status', 1);

                    if ($tenantId) {
                        $subQ->where('tenant_id', $tenantId);
                    }

                    $subQ->groupBy('athkar_category_id');

                    $query = DB::table('athkar_categories')
                        ->leftJoin('athkar_category_translations as act_locale', function ($j) use ($locale) {
                            $j->on('act_locale.athkar_category_id', '=', 'athkar_categories.id')
                                ->where('act_locale.locale', '=', $locale);
                        })
                        ->leftJoin('athkar_category_translations as act_fallback', function ($j) use ($fallback) {
                            $j->on('act_fallback.athkar_category_id', '=', 'athkar_categories.id')
                                ->where('act_fallback.locale', '=', $fallback);
                        })
                        ->leftJoinSub($subQ, 'sc', fn($j) => $j->on('sc.athkar_category_id', '=', 'athkar_categories.id'))
                        ->select([
                            'athkar_categories.id',
                            'athkar_categories.image',
                            DB::raw('COALESCE(act_locale.title, act_fallback.title) as title'),
                            DB::raw('COALESCE(sc.subcategory_count, 0) as subcategory_count'),
                        ])
                        ->where('athkar_categories.status', 1)
                        ->where('athkar_categories.for_kids', $for_kids);

                    if ($tenantId) {
                        $query->where('athkar_categories.tenant_id', $tenantId);
                    }

                    // Pre-aggregated favorite count (only for authenticated users)
                    if ($userId > 0) {
                        $favQ = DB::table('athkar_subcategory_favourites')
                            ->selectRaw('athkar_category_id, COUNT(*) as favorite_count')
                            ->where('user_id', $userId)
                            ->groupBy('athkar_category_id');

                        $query->leftJoinSub($favQ, 'afc', fn($j) => $j->on('afc.athkar_category_id', '=', 'athkar_categories.id'))
                            ->addSelect(DB::raw('COALESCE(afc.favorite_count, 0) as favorite_count'));
                    } else {
                        $query->addSelect(DB::raw('0 as favorite_count'));
                    }

                    $results = $query->orderBy('athkar_categories.id', 'asc')
                        ->simplePaginate(20, ['*'], 'page', $page);

                    // Apply image accessor (replaces Eloquent getImageAttribute)
                    $results->getCollection()->transform(function ($row) {
                        $row->image = file_checker($row->image, 'avatar');
                        return $row;
                    });

                    return $results;
                });

                if (isset($athkars[0])) {
                    $this->status  = "true";
                    $this->message = trans('api_common.athkar.success');
                    $this->data    = $athkars;
                } else {
                    $this->status  = "true";
                    $this->message = trans('api_common.athkar.not_found');
                    $this->data    = [];
                }
            } catch (\Exception $ex) {
                $this->status  = "false";
                $this->message = trans('api_common.somewrong');
                $this->data    = [];
            }
        }
        $this->response();
    }

    /**
     * Get Athkar subcategories
     *
     * @OA\Post(
     *     path="/api/athkar-sub-category",
     *     tags={"Athkar"},
     *     summary="Get Athkar subcategories",
     *     description="Retrieve Athkar subcategories by category ID or keyword search",
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="athkar_category_id", type="integer", example=1),
     *             @OA\Property(property="keyword", type="string", example="morning"),
     *             @OA\Property(property="reciter_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Athkar subcategories retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getAthkarSubCategory(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        if ($this->validate(Validator::make($input, []))) {
            try {
                $locale      = App::getLocale();
                $fallback    = config('app.fallback_locale', 'en');
                $reciter_id  = $request->reciter_id ?? 0;
                $category_id = $request->athkar_category_id ?? 0;
                $keyword     = $request->keyword ?? '';
                $page        = (int) ($request->page ?? 1);
                $apiUser     = $request->user('api') ?? Auth::guard('api')->user() ?? Auth::user();
                $userId      = (int) ($apiUser->id ?? 0);
                $tenantId    = $this->resolveTenantId($request);

                $query = DB::table('athkar_subcategories')
                    ->leftJoin('athkar_subcategory_translations as ast_locale', function ($j) use ($locale) {
                        $j->on('ast_locale.athkar_subcategory_id', '=', 'athkar_subcategories.id')
                            ->where('ast_locale.locale', '=', $locale);
                    })
                    ->leftJoin('athkar_subcategory_translations as ast_ar', function ($j) {
                        $j->on('ast_ar.athkar_subcategory_id', '=', 'athkar_subcategories.id')
                            ->where('ast_ar.locale', '=', 'ar');
                    })
                    ->leftJoin('athkar_subcategory_translations as ast_fallback', function ($j) use ($fallback) {
                        $j->on('ast_fallback.athkar_subcategory_id', '=', 'athkar_subcategories.id')
                            ->where('ast_fallback.locale', '=', $fallback);
                    })
                    ->select([
                        'athkar_subcategories.id',
                        'athkar_subcategories.type',
                        'athkar_subcategories.audio',
                        'athkar_subcategories.reciter_id',
                        'athkar_subcategories.athkar_category_id',
                        DB::raw('COALESCE(ast_ar.description, ast_fallback.description) as ar_description'),
                        DB::raw('COALESCE(ast_locale.title, ast_fallback.title) as title'),
                        DB::raw('COALESCE(ast_locale.description, ast_fallback.description) as description'),
                    ])
                    ->where('athkar_subcategories.status', 1);

                if ($tenantId) {
                    $query->where('athkar_subcategories.tenant_id', $tenantId);
                }

                // is_favourite via LEFT JOIN — replaces N+1 getIsFavouriteAttribute() accessor in $appends
                if ($userId > 0) {
                    $favQ = DB::table('athkar_subcategory_favourites')
                        ->selectRaw('athkar_subcategory_id, 1 as is_favourite')
                        ->where('user_id', $userId)
                        ->groupBy('athkar_subcategory_id');

                    $query->leftJoinSub($favQ, 'asf', fn($j) => $j->on('asf.athkar_subcategory_id', '=', 'athkar_subcategories.id'))
                        ->addSelect(DB::raw('COALESCE(asf.is_favourite, 0) as is_favourite'));
                } else {
                    $query->addSelect(DB::raw('0 as is_favourite'));
                }

                if ($category_id) {
                    $query->where('athkar_subcategories.athkar_category_id', $category_id);
                } elseif ($keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->whereRaw('LOWER(COALESCE(ast_locale.title, ast_fallback.title)) LIKE ?', ['%' . strtolower($keyword) . '%'])
                            ->orWhereRaw('LOWER(COALESCE(ast_locale.description, ast_fallback.description)) LIKE ?', ['%' . strtolower($keyword) . '%']);
                    });
                }

                if ($reciter_id) {
                    $query->where('athkar_subcategories.reciter_id', $reciter_id);
                } else {
                    $query->where('athkar_subcategories.reciter_id', 0);
                }

                $athkars = $query->orderBy('athkar_subcategories.id', 'asc')
                    ->paginate(10, ['*'], 'page', $page);

                // Apply audio accessor manually (replaces Eloquent getAudioAttribute)
                $athkars->getCollection()->transform(function ($row) {
                    $row->audio = file_checker($row->audio, '');
                    return $row;
                });

                if (isset($athkars[0])) {
                    $this->status  = "true";
                    $this->message = trans('api_common.subathkar.success');
                    $this->data    = $athkars;
                } else {
                    $this->status  = "true";
                    $this->message = trans('api_common.subathkar.not_found');
                    $this->data    = [];
                }
            } catch (\Exception $ex) {
                $this->status  = "false";
                $this->message = trans('api_common.somewrong');
                $this->data    = [];
            }
        }
        $this->response();
    }


    /**
     * Mark/unmark Athkar subcategory as favourite
     *
     * @OA\Post(
     *     path="/api/athkar-subcategory-favourite",
     *     tags={"Athkar"},
     *     summary="Toggle Athkar subcategory favourite",
     *     description="Mark or unmark an Athkar subcategory as favourite",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="integer", example=1, description="1 to favorite, 0 to unfavorite"),
     *             @OA\Property(property="athkar_id", type="integer", example=1, description="Category ID to favorite all subcategories"),
     *             @OA\Property(property="sub_athkar_id", type="integer", example=5, description="Specific subcategory ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Marked as favourite")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function athkar_subcategory_favourite(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;

        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if (isset($request->athkar_id) && $request->athkar_id != "") {
                    if ($request->status == 1) {
                        $categories = AthkarSubcategory::select('id')->where('athkar_category_id', $request->athkar_id)->get();
                        if (count($categories) > 0) {
                            foreach ($categories as $category) {
                                $athkars = AthkarSubcategoryFavourite::where(['user_id' => $user_id, 'athkar_subcategory_id' => $category->id])->first();
                                if (empty($athkars)) {
                                    $athkars = new AthkarSubcategoryFavourite;
                                    $athkars->user_id = $user_id;
                                    $athkars->athkar_category_id = $request->athkar_id;
                                    $athkars->athkar_subcategory_id = $category->id;
                                    $athkars->save();
                                }
                            }
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.favourite');
                        $this->data = [];
                    } else {
                        AthkarSubcategoryFavourite::where(['user_id' => $user_id, 'athkar_category_id' => $request->athkar_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.unfavourite');
                        $this->data = [];
                    }
                } else {
                    if ($request->status == 1) {
                        $athkars = AthkarSubcategoryFavourite::where(['user_id' => $user_id, 'athkar_subcategory_id' => $request->sub_athkar_id])->first();
                        if (empty($athkars)) {
                            $categories = AthkarSubcategory::where('id', $request->sub_athkar_id)->first();
                            $athkars = new AthkarSubcategoryFavourite;
                            $athkars->user_id = $user_id;
                            $athkars->athkar_category_id = $categories->athkar_category_id;
                            $athkars->athkar_subcategory_id = $request->sub_athkar_id;
                            $athkars->save();
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.favourite');
                        $this->data = [];
                    } else {
                        $athkars = AthkarSubcategoryFavourite::where(['user_id' => $user_id, 'athkar_subcategory_id' => $request->sub_athkar_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.unfavourite');
                        $this->data = [];
                    }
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
     * Get user's favourite Athkar list
     *
     * @OA\Get(
     *     path="/api/athkar-subcategory-favourite-list",
     *     tags={"Athkar"},
     *     summary="Get favourite Athkar list",
     *     description="Retrieve user's favourite Athkar categories with subcategories",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Favourite list retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function athkar_subcategory_favourite_list(Request $request)
    {
        $user_id  = Auth::user()->id;
        $this->forceEmptyDataAsObject();
        $locale   = App::getLocale();
        $fallback = config('app.fallback_locale', 'en');
        $tenantId = $this->resolveTenantId($request);
        try {
            // Step 1: Get all category IDs the user has favourited (distinct)
            $allCatIdsQuery = DB::table('athkar_subcategory_favourites')
                ->where('user_id', $user_id)
                ->distinct();

            if ($tenantId) {
                $allCatIdsQuery->whereIn('athkar_category_id', function ($query) use ($tenantId) {
                    $query->select('id')
                        ->from('athkar_categories')
                        ->where('tenant_id', $tenantId);
                });
            }

            $allCatIds = $allCatIdsQuery->pluck('athkar_category_id');

            if ($allCatIds->isEmpty()) {
                $this->forceEmptyDataAsObject();
                $this->message = trans('api_common.subathkar.favourite_list_fail');
                $this->data    = [];
                $this->response();
                return;
            }

            // Paginate category IDs manually
            $page    = (int) (request('page', 1));
            $perPage = 10;
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                $allCatIds->forPage($page, $perPage)->values(),
                $allCatIds->count(),
                $perPage,
                $page,
                ['path' => request()->url()]
            );
            $pageIds = $paginator->getCollection();

            if ($pageIds->isEmpty()) {
                $this->status  = "true";
                $this->message = trans('api_common.subathkar.favourite_list_fail');
                $this->data    = [];
                $this->response();
                return;
            }

            // Step 2: Batch-load category info with translations (1 query)
            $categories = DB::table('athkar_categories')
                ->leftJoin('athkar_category_translations as act_locale', function ($j) use ($locale) {
                    $j->on('act_locale.athkar_category_id', '=', 'athkar_categories.id')
                        ->where('act_locale.locale', '=', $locale);
                })
                ->leftJoin('athkar_category_translations as act_fallback', function ($j) use ($fallback) {
                    $j->on('act_fallback.athkar_category_id', '=', 'athkar_categories.id')
                        ->where('act_fallback.locale', '=', $fallback);
                })
                ->whereIn('athkar_categories.id', $pageIds)
                ->select([
                    'athkar_categories.id',
                    'athkar_categories.image',
                    DB::raw('COALESCE(act_locale.title, act_fallback.title) as title'),
                ]);

            if ($tenantId) {
                $categories->where('athkar_categories.tenant_id', $tenantId);
            }

            $categories = $categories->get()
                ->keyBy('id');

            // Step 3: Batch-load all favourite subcategory IDs for these categories (1 query)
            $favourites = DB::table('athkar_subcategory_favourites')
                ->where('user_id', $user_id)
                ->whereIn('athkar_category_id', $pageIds)
                ->select(['athkar_category_id', 'athkar_subcategory_id'])
                ->get()
                ->groupBy('athkar_category_id');

            $allSubIds = $favourites->flatten()->pluck('athkar_subcategory_id')->unique();

            // Step 4: Batch-load all subcategory data with translations (1 query)
            $subcategories = collect();
            if ($allSubIds->isNotEmpty()) {
                $subcategories = DB::table('athkar_subcategories')
                    ->leftJoin('athkar_subcategory_translations as ast_locale', function ($j) use ($locale) {
                        $j->on('ast_locale.athkar_subcategory_id', '=', 'athkar_subcategories.id')
                            ->where('ast_locale.locale', '=', $locale);
                    })
                    ->leftJoin('athkar_subcategory_translations as ast_ar', function ($j) {
                        $j->on('ast_ar.athkar_subcategory_id', '=', 'athkar_subcategories.id')
                            ->where('ast_ar.locale', '=', 'ar');
                    })
                    ->leftJoin('athkar_subcategory_translations as ast_fallback', function ($j) use ($fallback) {
                        $j->on('ast_fallback.athkar_subcategory_id', '=', 'athkar_subcategories.id')
                            ->where('ast_fallback.locale', '=', $fallback);
                    })
                    ->whereIn('athkar_subcategories.id', $allSubIds)
                    ->select([
                        'athkar_subcategories.id',
                        'athkar_subcategories.audio',
                        'athkar_subcategories.duration',
                        DB::raw('COALESCE(ast_ar.description, ast_fallback.description) as ar_description'),
                        DB::raw('COALESCE(ast_locale.title, ast_fallback.title) as title'),
                        DB::raw('COALESCE(ast_locale.description, ast_fallback.description) as description'),
                    ]);

                if ($tenantId) {
                    $subcategories->where('athkar_subcategories.tenant_id', $tenantId);
                }

                $subcategories = $subcategories->get()
                    ->each(fn($sub) => $sub->audio = file_checker($sub->audio, ''))
                    ->keyBy('id');
            }

            // Step 5: Assemble response in PHP (0 extra queries)
            $result = $pageIds->map(function ($catId) use ($categories, $favourites, $subcategories) {
                $cat = $categories->get($catId);
                if (!$cat) {
                    return null;
                }
                $cat->image      = file_checker($cat->image, 'avatar');
                $subIds          = $favourites->get($catId, collect())->pluck('athkar_subcategory_id');
                $cat->sub_athkar = $subIds->map(fn($sid) => $subcategories->get($sid))->filter()->values();
                return $cat;
            })->filter()->values();

            $paginator->setCollection($result);

            $this->status  = "true";
            $this->message = trans('api_common.subathkar.favourite_list_success');
            $this->data    = $paginator;
        } catch (\Exception $ex) {
            $this->status  = "false";
            $this->message = trans('api_common.somewrong');
            $this->data    = [];
        }
        $this->response();
    }
}
