<?php

namespace Modules\Athkar\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\Transformers\AthkarTransformer;
use Illuminate\Support\Facades\{Validator, Auth, App};
use Illuminate\Http\Request;
use Modules\Athkar\Entities\{AthkarCategory, AthkarSubcategory, AthkarSubcategoryFavourite};

class AthkarApiController extends ApiController
{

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
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $for_kids = isset($input['for_kids']) ? $input['for_kids'] : 0;
                $athkars = AthkarCategory::select(['id', 'image'])->with('translations')->where(['status' => 1, 'for_kids' => $for_kids])->orderBy('id', 'asc')->withCount('favorite', 'subcategory')->paginate(20);

                $transformer = new AthkarTransformer();

                if (isset($athkars[0])) {
                    // Transform the collection
                    $athkars->getCollection()->transform(function ($category) use ($transformer) {
                        return $transformer->transformCategory($category);
                    });

                    $this->status = "true";
                    $this->message = trans('api_common.athkar.success');
                    $this->data = $athkars;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.athkar.not_found');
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
        $validator = Validator::make($request->all(), [
            //'athkar_category_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->reciter_id) {
                    $reciter_id = $request->reciter_id;
                } else {
                    $reciter_id = 0;
                }

                $athkars = AthkarSubcategory::select(['id', 'type', 'audio', 'reciter_id', 'ar_description', 'athkar_category_id'])->with('translations')->where('status', 1);
                if ($request->athkar_category_id) {
                    $athkars = $athkars->where('athkar_category_id', $request->athkar_category_id);
                } elseif ($request->keyword) {
                    $search = $request->keyword;
                    $athkars->whereTranslationLike('title', '%' . $search . '%')
                        ->orWhereTranslationLike('description', '%' . $search . '%');
                }

                $athkars = $athkars->when($reciter_id, function ($q) use ($reciter_id) {
                    return $q->where('reciter_id', $reciter_id);
                }, function ($q) {
                    return $q->where('reciter_id', 0);
                })
                    ->orderBy('id', 'asc')->paginate(10);

                $transformer = new AthkarTransformer();

                if (isset($athkars[0])) {
                    // Transform the collection
                    $athkars->getCollection()->transform(function ($subcategory) use ($transformer) {
                        return $transformer->transformSubcategory($subcategory);
                    });

                    $this->status = "true";
                    $this->message = trans('api_common.subathkar.success');
                    $this->data = $athkars;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.subathkar.not_found');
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
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $athkars = AthkarSubcategoryFavourite::select('athkar_categories.id')
                ->with('category.translations')
                ->leftjoin('athkar_categories', 'athkar_category_id', 'athkar_categories.id')
                ->where('user_id', $user_id)
                ->groupBy('athkar_category_id')
                ->paginate(10);

            $transformer = new AthkarTransformer();

            if (isset($athkars[0])) {
                foreach ($athkars as $athkar) {
                    // Transform category
                    $athkar->title = $transformer->transformRelation($athkar, 'category', ['id', 'image'], ['title'])['title'] ?? null;
                    $athkar->image = $athkar->category->image ?? null;

                    // Get the actual AthkarSubcategory models to utilize the getAudioAttribute accessor
                    $sub_athkar_ids = AthkarSubcategoryFavourite::where('user_id', $user_id)
                        ->where('athkar_category_id', $athkar->id)
                        ->pluck('athkar_subcategory_id');

                    $sub_athkars = AthkarSubcategory::whereIn('id', $sub_athkar_ids)
                        ->select(['id', 'ar_description', 'audio', 'duration'])
                        ->with('translations')
                        ->get();

                    // Transform subcategories
                    $athkar->sub_athkar = $sub_athkars->map(function ($sub) use ($transformer) {
                        return $transformer->transformSubcategory($sub);
                    });
                }
                $this->status = "true";
                $this->message = trans('api_common.subathkar.favourite_list_success');
                $this->data = $athkars;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.subathkar.favourite_list_fail');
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
