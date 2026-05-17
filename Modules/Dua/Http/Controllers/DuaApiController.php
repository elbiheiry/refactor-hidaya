<?php

namespace Modules\Dua\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, App, Cache, DB, Validator};
use Modules\Dua\Entities\{DuaSubcategory, DuaSubcategoryFavourite};


class DuaApiController extends ApiController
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
     * Get all Dua categories
     *
     * @OA\Post(
     *     path="/api/dua-category",
     *     tags={"Dua"},
     *     summary="Get all Dua categories",
     *     description="Retrieve paginated list of Dua categories with favorites and subcategory counts",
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
     *             @OA\Property(property="message", type="string", example="Dua categories retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getDuaCategory(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $for_kids = isset($input['for_kids']) ? $input['for_kids'] : 0;
                $page = (int) ($input['page'] ?? 1);
                $locale = App::getLocale();
                $fallbackLocale = config('app.fallback_locale', 'en');
                $apiUser = $request->user('api') ?? Auth::guard('api')->user() ?? Auth::user();
                $userId = (int) ($apiUser->id ?? 0);
                $tenantId = $this->resolveTenantId($request);
                $includeSubcategoryCount = filter_var($input['include_subcategory_count'] ?? true, FILTER_VALIDATE_BOOLEAN);
                $cacheKey = "dua_categories:{$locale}:{$for_kids}:{$page}:tenant:" . ($tenantId ?? 'all') . ":{$userId}:subcount:" . (int) $includeSubcategoryCount;

                $duas = Cache::remember($cacheKey, now()->addHours(4), function () use ($for_kids, $locale, $fallbackLocale, $page, $includeSubcategoryCount, $tenantId, $userId) {
                    $query = DB::table('dua_categories')
                        ->leftJoin('dua_category_translations as dct_locale', function ($join) use ($locale) {
                            $join->on('dct_locale.dua_category_id', '=', 'dua_categories.id')
                                ->where('dct_locale.locale', '=', $locale);
                        })
                        ->leftJoin('dua_category_translations as dct_fallback', function ($join) use ($fallbackLocale) {
                            $join->on('dct_fallback.dua_category_id', '=', 'dua_categories.id')
                                ->where('dct_fallback.locale', '=', $fallbackLocale);
                        })
                        ->select([
                            'dua_categories.id',
                            DB::raw('COALESCE(dct_locale.title, dct_fallback.title) as title')
                        ])
                        ->where(['dua_categories.status' => 1])
                        ->where('dua_categories.for_kids', $for_kids);

                    if ($tenantId) {
                        $query->where('dua_categories.tenant_id', $tenantId);
                    }

                    $cdnUrl = rtrim((string) config('filesystems.disks.s3.url', ''), '/');
                    if ($cdnUrl !== '') {
                        $query->selectRaw("CASE WHEN dua_categories.image IS NULL OR dua_categories.image = '' THEN '' ELSE CONCAT(?, '/', dua_categories.image) END as image", [$cdnUrl]);
                    } else {
                        $query->addSelect('dua_categories.image');
                    }

                    // Add subcategory count using pre-aggregated join subquery
                    if ($includeSubcategoryCount) {
                        $subcategoryCountQuery = DB::table('dua_subcategories')
                            ->selectRaw('dua_category_id, COUNT(*) as subcategory_count')
                            ->where('status', 1);

                        if ($tenantId) {
                            $subcategoryCountQuery->where('tenant_id', $tenantId);
                        }

                        $subcategoryCountQuery->groupBy('dua_category_id');

                        $query->leftJoinSub($subcategoryCountQuery, 'dsc', function ($join) {
                            $join->on('dsc.dua_category_id', '=', 'dua_categories.id');
                        });

                        $query->selectRaw('COALESCE(dsc.subcategory_count, 0) as subcategory_count');
                    } else {
                        $query->selectRaw('0 as subcategory_count');
                    }

                    // Add favorite count using pre-aggregated join subquery
                    if ($userId > 0) {
                        $favoriteCountQuery = DB::table('dua_subcategory_favourites')
                            ->selectRaw('dua_category_id, COUNT(*) as favorite_count')
                            ->where('user_id', $userId)
                            ->groupBy('dua_category_id');

                        $query->leftJoinSub($favoriteCountQuery, 'dfc', function ($join) {
                            $join->on('dfc.dua_category_id', '=', 'dua_categories.id');
                        });

                        $query->selectRaw('COALESCE(dfc.favorite_count, 0) as favorite_count');
                    } else {
                        $query->selectRaw('0 as favorite_count');
                    }

                    $result = $query->orderBy('dua_categories.id', 'asc')->simplePaginate(20, ['*'], 'page', $page);
                    return $result;
                });

                if (isset($duas[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.dua.success');
                    $this->data = $duas;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.dua.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = $ex->getMessage();
                $this->data = [];
            }
        }
        $this->response();
    }
    /**
     * Get Dua subcategories
     *
     * @OA\Post(
     *     path="/api/dua-sub-category",
     *     tags={"Dua"},
     *     summary="Get Dua subcategories",
     *     description="Retrieve Dua subcategories by category ID or keyword search",
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="dua_category_id", type="integer", example=1),
     *             @OA\Property(property="keyword", type="string", example="travel"),
     *             @OA\Property(property="reciter_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Dua subcategories retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getDuaSubCategory(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $locale       = App::getLocale();
                $fallback     = config('app.fallback_locale', 'en');
                $reciter_id   = $request->reciter_id ?? 0;
                $keyword      = $request->keyword ?? '';
                $category_id  = $request->dua_category_id ?? 0;
                $page         = (int) ($request->page ?? 1);
                $apiUser      = $request->user('api') ?? Auth::guard('api')->user() ?? Auth::user();
                $userId       = (int) ($apiUser->id ?? 0);
                $tenantId     = $this->resolveTenantId($request);

                // Use DB::table() instead of Eloquent to bypass the N+1 $appends ['is_favourite'] accessor
                $duas = DB::table('dua_subcategories')
                    ->leftJoin('dua_subcategory_translations as dst_locale', function ($join) use ($locale) {
                        $join->on('dst_locale.dua_subcategory_id', '=', 'dua_subcategories.id')
                            ->where('dst_locale.locale', '=', $locale);
                    })
                    ->leftJoin('dua_subcategory_translations as dst_fallback', function ($join) use ($fallback) {
                        $join->on('dst_fallback.dua_subcategory_id', '=', 'dua_subcategories.id')
                            ->where('dst_fallback.locale', '=', $fallback);
                    })
                    ->select([
                        'dua_subcategories.id',
                        'dua_subcategories.type',
                        'dua_subcategories.audio',
                        'dua_subcategories.reciter_id',
                        'dua_subcategories.dua_category_id',
                        DB::raw('COALESCE(dst_locale.title, dst_fallback.title) as title'),
                        DB::raw('COALESCE(dst_locale.description, dst_fallback.description) as description'),
                    ])
                    ->where('dua_subcategories.status', 1);

                if ($tenantId) {
                    $duas->where('dua_subcategories.tenant_id', $tenantId);
                }

                // is_favourite via LEFT JOIN — replaces N+1 getIsFavouriteAttribute() accessor in $appends
                if ($userId > 0) {
                    $favQ = DB::table('dua_subcategory_favourites')
                        ->selectRaw('dua_subcategory_id, 1 as is_favourite')
                        ->where('user_id', $userId)
                        ->groupBy('dua_subcategory_id');

                    $duas->leftJoinSub($favQ, 'dsf', fn($j) => $j->on('dsf.dua_subcategory_id', '=', 'dua_subcategories.id'))
                        ->addSelect(DB::raw('COALESCE(dsf.is_favourite, 0) as is_favourite'));
                } else {
                    $duas->addSelect(DB::raw('0 as is_favourite'));
                }

                if ($category_id) {
                    $duas->where('dua_subcategories.dua_category_id', $category_id);
                } elseif ($keyword) {
                    $duas->where(function ($q) use ($keyword) {
                        $q->whereRaw("LOWER(COALESCE(`dst_locale`.`title`, `dst_fallback`.`title`)) LIKE ?", ['%' . strtolower($keyword) . '%'])
                            ->orWhereRaw("LOWER(COALESCE(`dst_locale`.`description`, `dst_fallback`.`description`)) LIKE ?", ['%' . strtolower($keyword) . '%']);
                    });
                }

                $duas->when($reciter_id, function ($q) use ($reciter_id) {
                    return $q->where('dua_subcategories.reciter_id', $reciter_id);
                }, function ($q) {
                    return $q->where('dua_subcategories.reciter_id', 0);
                });

                $duas = $duas->orderBy('dua_subcategories.id', 'asc')
                    ->paginate(10, ['*'], 'page', $page);

                // Apply audio accessor manually (replaces Eloquent getAudioAttribute on stdClass rows)
                $duas->getCollection()->transform(function ($row) {
                    $row->audio = file_checker($row->audio, '');
                    return $row;
                });

                if (isset($duas[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.subdua.success');
                    $this->data = $duas;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.subdua.not_found');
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
     * Mark/unmark Dua subcategory as favourite
     *
     * @OA\Post(
     *     path="/api/dua-subcategory-favourite",
     *     tags={"Dua"},
     *     summary="Toggle Dua subcategory favourite",
     *     description="Mark or unmark a Dua subcategory as favourite",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="integer", example=1, description="1 to favorite, 0 to unfavorite"),
     *             @OA\Property(property="dua_id", type="integer", example=1, description="Category ID to favorite all subcategories"),
     *             @OA\Property(property="sub_dua_id", type="integer", example=5, description="Specific subcategory ID")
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
    public function dua_subcategory_favourite(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;

        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if (isset($request->dua_id) && $request->dua_id != "") {
                    if ($request->status == 1) {
                        $categories = DuaSubcategory::select('id')->where('dua_category_id', $request->dua_id)->get();
                        if (count($categories) > 0) {
                            foreach ($categories as $category) {
                                $duas = DuaSubcategoryFavourite::where(['user_id' => $user_id])->where('dua_subcategory_id', $category->id)->first();
                                if (empty($duas)) {
                                    $duas = new DuaSubcategoryFavourite;
                                    $duas->user_id = $user_id;
                                    $duas->dua_category_id = $request->dua_id;
                                    $duas->dua_subcategory_id = $category->id;
                                    $duas->save();
                                }
                            }
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.subdua.favourite');
                        $this->data = [];
                    } else {
                        DuaSubcategoryFavourite::where(['user_id' => $user_id])->where('dua_category_id', $request->dua_id)->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.subdua.unfavourite');
                        $this->data = [];
                    }
                } else {
                    if ($request->status == 1) {
                        $duas = DuaSubcategoryFavourite::where(['user_id' => $user_id])->where('dua_subcategory_id', $request->sub_dua_id)->first();
                        if (empty($duas)) {
                            $categories = DuaSubcategory::where('id', $request->sub_dua_id)->first();
                            $duas = new DuaSubcategoryFavourite;
                            $duas->user_id = $user_id;
                            $duas->dua_category_id = $categories->dua_category_id;
                            $duas->dua_subcategory_id = $request->sub_dua_id;
                            $duas->save();
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.subdua.favourite');
                        $this->data = [];
                    } else {
                        $duas = DuaSubcategoryFavourite::where(['user_id' => $user_id, 'dua_subcategory_id' => $request->sub_dua_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.subdua.unfavourite');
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
     * Get user's favourite Dua list
     *
     * @OA\Get(
     *     path="/api/dua-subcategory-favourite-list",
     *     tags={"Dua"},
     *     summary="Get favourite Dua list",
     *     description="Retrieve user's favourite Dua categories with subcategories",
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
    public function dua_subcategory_favourite_list(Request $request)
    {
        $user_id  = Auth::user()->id;
        $this->forceEmptyDataAsObject();
        $locale   = App::getLocale();
        $fallback = config('app.fallback_locale', 'en');
        $tenantId = $this->resolveTenantId($request);
        try {
            // Step 1: Get all distinct category IDs this user favourited
            $allCatIdsQuery = DB::table('dua_subcategory_favourites')
                ->where('user_id', $user_id)
                ->distinct();

            if ($tenantId) {
                $allCatIdsQuery->whereIn('dua_category_id', function ($query) use ($tenantId) {
                    $query->select('id')
                        ->from('dua_categories')
                        ->where('tenant_id', $tenantId);
                });
            }

            $allCatIds = $allCatIdsQuery->pluck('dua_category_id');

            if ($allCatIds->isEmpty()) {
                $this->forceEmptyDataAsObject();
                $this->message = trans('api_common.subdua.favourite_list_fail');
                $this->data    = [];
                $this->response();
                return;
            }

            // Manual pagination over category IDs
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
                $this->message = trans('api_common.subdua.favourite_list_fail');
                $this->data    = [];
                $this->response();
                return;
            }

            // Step 2: Batch-load category data with translations (1 query)
            $categories = DB::table('dua_categories')
                ->leftJoin('dua_category_translations as dct_locale', function ($j) use ($locale) {
                    $j->on('dct_locale.dua_category_id', '=', 'dua_categories.id')
                        ->where('dct_locale.locale', '=', $locale);
                })
                ->leftJoin('dua_category_translations as dct_fallback', function ($j) use ($fallback) {
                    $j->on('dct_fallback.dua_category_id', '=', 'dua_categories.id')
                        ->where('dct_fallback.locale', '=', $fallback);
                })
                ->whereIn('dua_categories.id', $pageIds)
                ->select([
                    'dua_categories.id',
                    'dua_categories.image',
                    DB::raw('COALESCE(dct_locale.title, dct_fallback.title) as title'),
                ]);

            if ($tenantId) {
                $categories->where('dua_categories.tenant_id', $tenantId);
            }

            $categories = $categories->get()
                ->keyBy('id');

            // Step 3: Batch-load all favourite subcategory IDs for these categories (1 query)
            $favourites = DB::table('dua_subcategory_favourites')
                ->where('user_id', $user_id)
                ->whereIn('dua_category_id', $pageIds)
                ->select(['dua_category_id', 'dua_subcategory_id'])
                ->get()
                ->groupBy('dua_category_id');

            $allSubIds = $favourites->flatten()->pluck('dua_subcategory_id')->unique();

            // Step 4: Batch-load all subcategory data with translations (1 query)
            $subcategories = collect();
            if ($allSubIds->isNotEmpty()) {
                $subcategories = DB::table('dua_subcategories')
                    ->leftJoin('dua_subcategory_translations as dst_locale', function ($j) use ($locale) {
                        $j->on('dst_locale.dua_subcategory_id', '=', 'dua_subcategories.id')
                            ->where('dst_locale.locale', '=', $locale);
                    })
                    ->leftJoin('dua_subcategory_translations as dst_fallback', function ($j) use ($fallback) {
                        $j->on('dst_fallback.dua_subcategory_id', '=', 'dua_subcategories.id')
                            ->where('dst_fallback.locale', '=', $fallback);
                    })
                    ->whereIn('dua_subcategories.id', $allSubIds)
                    ->select([
                        'dua_subcategories.id',
                        'dua_subcategories.audio',
                        'dua_subcategories.duration',
                        DB::raw('COALESCE(dst_locale.title, dst_fallback.title) as title'),
                        DB::raw('COALESCE(dst_locale.description, dst_fallback.description) as description'),
                    ]);

                if ($tenantId) {
                    $subcategories->where('dua_subcategories.tenant_id', $tenantId);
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
                $cat->image   = file_checker($cat->image, 'avatar');
                $subIds       = $favourites->get($catId, collect())->pluck('dua_subcategory_id');
                $cat->sub_dua = $subIds->map(fn($sid) => $subcategories->get($sid))->filter()->values();
                return $cat;
            })->filter()->values();

            $paginator->setCollection($result);

            $this->status  = "true";
            $this->message = trans('api_common.subdua.favourite_list_success');
            $this->data    = $paginator;
        } catch (\Exception $ex) {
            $this->status  = "false";
            $this->message = trans('api_common.somewrong');
            $this->data    = [];
        }
        $this->response();
    }
}
