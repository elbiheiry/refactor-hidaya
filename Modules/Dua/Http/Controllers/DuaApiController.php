<?php

namespace Modules\Dua\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, App, Validator};
use Modules\Dua\Entities\{DuaCategory, DuaSubcategory, DuaSubcategoryFavourite};


class DuaApiController extends ApiController
{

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
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_title as title,image";
                $for_kids = isset($input['for_kids']) ? $input['for_kids'] : 0;
                $duas = DuaCategory::selectRaw($select_fields)->where(['status' => 1])->where('for_kids', $for_kids)->withCount('favorite', 'subcategory')->orderBy('id', 'asc')->paginate(20);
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
                $this->message = trans('api_common.somewrong');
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
        $validator = Validator::make($request->all(), [
            //'dua_category_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->reciter_id) {
                    $reciter_id = $request->reciter_id;
                } else {
                    $reciter_id = 0;
                }

                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_title as title,ar_description," . $locale . "_description as description,type,audio,reciter_id";
                $duas = DuaSubcategory::selectRaw($select_fields)->where('status', 1);
                if ($request->dua_category_id) {
                    $duas = $duas->where('dua_category_id', $request->dua_category_id);
                } elseif ($request->keyword) {
                    $search = $request->keyword;
                    $duas->where(function ($query) use ($search) {
                        $query->where('en_title', 'LIKE', '%' . $search . '%');
                        $query->orWhere('ar_title', 'LIKE', '%' . $search . '%');
                        $query->orWhere('en_description', 'LIKE', '%' . $search . '%');
                        $query->orWhere('ar_description', 'LIKE', '%' . $search . '%');
                    });
                }

                $duas = $duas->when($reciter_id, function ($q) use ($reciter_id) {
                    return $q->where('reciter_id', $reciter_id);
                }, function ($q) {
                    return $q->where('reciter_id', 0);
                })
                    ->orderBy('id', 'asc')->paginate(10);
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
                        $duas = DuaSubcategoryFavourite::where(['user_id' => $user_id])->where('dua_subcategory_id', $request->sub_athkar_id)->first();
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
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $locale = App::getLocale();
            $dua_fields = "dua_categories.id,dua_categories." . $locale . "_title as title";
            $duas = DuaSubcategoryFavourite::selectRaw($dua_fields)->leftjoin('dua_categories', 'dua_category_id', 'dua_categories.id')->where('user_id', $user_id)->groupBy('dua_category_id')->paginate(10);

            if (isset($duas[0])) {
                foreach ($duas as $dua) {
                    // Get the actual DuaSubcategory models to utilize the getAudioAttribute accessor
                    $sub_dua_ids = DuaSubcategoryFavourite::where('user_id', $user_id)
                        ->where('dua_category_id', $dua->id)
                        ->pluck('dua_subcategory_id');

                    $sub_duas = DuaSubcategory::whereIn('id', $sub_dua_ids)
                        ->select(['id', $locale . '_title as title', 'ar_description', $locale . '_description as description', 'audio', 'duration'])
                        ->get();

                    $dua->sub_dua = $sub_duas;
                }
                $this->status = "true";
                $this->message = trans('api_common.subdua.favourite_list_success');
                $this->data = $duas;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.subdua.favourite_list_fail');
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
