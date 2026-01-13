<?php

namespace Modules\Athkar\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\{Validator, Auth, App};
use Illuminate\Http\Request;
use Modules\Athkar\Entities\{AthkarCategory, AthkarSubcategory, AthkarSubcategoryFavourite};
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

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
     * get all athkar from database
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object',  'json', ['{"status":"true","message":"Athkar categories fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Morning Athkar","image":"morning.png","favorite_count":10,"subcategory_count":5}],"first_page_url":"http://example.com/api/athkar/categories?page=1","from":1,"last_page":1,"last_page_url":"http://example.com/api/athkar/categories?page=1","links":[{"url":null,"label":"&laquo; Previous","active":false},{"url":"http://example.com/api/athkar/categories?page=1","label":"1","active":true},{"url":null,"label":"Next &raquo;","active":false}],"next_page_url":null,"path":"http://example.com/api/athkar/categories","per_page":20,"prev_page_url":null,"to":1,"total":1}}'])]
    #[QueryParameter(name: 'for_kids', type: 'int', required: false, description: '1 for kids athkar, 0 for general athkar')]
    public function getAthkarCategory(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_title as title,image";
                $for_kids = isset($input['for_kids']) ? $input['for_kids'] : 0;
                $athkars = AthkarCategory::selectRaw($select_fields)->where(['status' => 1, 'for_kids' => $for_kids])->orderBy('id', 'asc')->withCount('favorite', 'subcategory')->paginate(20);
                if (isset($athkars[0])) {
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
     * get athkar sub categories
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object',  'json', ['{"status":"true","message":"Athkar subcategories fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Subcategory 1","ar_description":"...","description":"...","type":"text","audio":null,"reciter_id":0}],"first_page_url":"http://example.com/api/athkar/subcategories?page=1","from":1,"last_page":1,"last_page_url":"http://example.com/api/athkar/subcategories?page=1","links":[{"url":null,"label":"&laquo; Previous","active":false},{"url":"http://example.com/api/athkar/subcategories?page=1","label":"1","active":true},{"url":null,"label":"Next &raquo;","active":false}],"next_page_url":null,"path":"http://example.com/api/athkar/subcategories","per_page":10,"prev_page_url":null,"to":1,"total":1}}'])]
    #[QueryParameter(name: 'athkar_category_id', type: 'int', required: false), QueryParameter(name: 'keyword', type: 'string', required: false)]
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

                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_title as title,ar_description," . $locale . "_description as description,type,audio,reciter_id";
                $athkars = AthkarSubcategory::selectRaw($select_fields)->where('status', 1);
                if ($request->athkar_category_id) {
                    $athkars = $athkars->where('athkar_category_id', $request->athkar_category_id);
                } elseif ($request->keyword) {
                    $search = $request->keyword;
                    $athkars->where(function ($query) use ($search) {
                        $query->where('en_title', 'LIKE', '%' . $search . '%')
                            ->orWhere('ar_title', 'LIKE', '%' . $search . '%')
                            ->orWhere('en_description', 'LIKE', '%' . $search . '%')
                            ->orWhere('ar_description', 'LIKE', '%' . $search . '%');
                    });
                }

                $athkars = $athkars->when($reciter_id, function ($q) use ($reciter_id) {
                    return $q->where('reciter_id', $reciter_id);
                }, function ($q) {
                    return $q->where('reciter_id', 0);
                })
                    ->orderBy('id', 'asc')->paginate(10);
                if (isset($athkars[0])) {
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
     *athkar subcategory favourite 
     * @param Request $request
     * 
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object',  'json', ['{"status":"true","message":"Subcategory favourited successfully.","data":{}}'])]
    #[QueryParameter(name: 'athkar_id', type: 'int', required: true), QueryParameter(name: 'sub_athkar_id', type: 'int', required: false), QueryParameter(name: 'status', type: 'int', required: true, description: '1 for favourite, 0 for unfavourite')]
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
     *athkar subcategory favourite list
     * @param Request $request
     * 
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Favourite subcategories fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Morning Athkar","sub_athkar":[{"id":1,"title":"Subcategory 1","ar_description":"...","description":"...","audio":null,"duration":"00:05:00"}]}],"first_page_url":"http://example.com/api/athkar/favourite-subcategories?page=1","from":1,"last_page":1,"last_page_url":"http://example.com/api/athkar/favourite-subcategories?page=1","links":[{"url":null,"label":"&laquo; Previous","active":false},{"url":"http://example.com/api/athkar/favourite-subcategories?page=1","label":"1","active":true},{"url":null,"label":"Next &raquo;","active":false}],"next_page_url":null,"path":"http://example.com/api/athkar/favourite-subcategories","per_page":10,"prev_page_url":null,"to":1,"total":1}}'])]
    #[QueryParameter(name: 'keyword', type: 'string', required: false)]
    public function athkar_subcategory_favourite_list(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $locale = App::getLocale();
            $athkar_fields = "athkar_categories.id,athkar_categories." . $locale . "_title as title";
            $athkars = AthkarSubcategoryFavourite::selectRaw($athkar_fields)->leftjoin('athkar_categories', 'athkar_category_id', 'athkar_categories.id')->where('user_id', $user_id)->groupBy('athkar_category_id')->paginate(10);

            if (isset($athkars[0])) {
                foreach ($athkars as $athkar) {
                    // Get the actual AthkarSubcategory models to utilize the getAudioAttribute accessor
                    $sub_athkar_ids = AthkarSubcategoryFavourite::where('user_id', $user_id)
                        ->where('athkar_category_id', $athkar->id)
                        ->pluck('athkar_subcategory_id');

                    $sub_athkars = AthkarSubcategory::whereIn('id', $sub_athkar_ids)
                        ->select(['id', $locale . '_title as title', 'ar_description', $locale . '_description as description', 'audio', 'duration'])
                        ->get();

                    $athkar->sub_athkar = $sub_athkars;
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
