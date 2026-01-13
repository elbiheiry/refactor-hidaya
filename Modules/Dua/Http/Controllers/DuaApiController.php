<?php

namespace Modules\Dua\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, App, Validator};
use Modules\Dua\Entities\{DuaCategory, DuaSubcategory, DuaSubcategoryFavourite};
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;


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
     * Get all dua categories from database
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Dua categories fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Morning Duas","image":"dua.png","favorite_count":5,"subcategory_count":10}],"total":20}}'])]
    #[QueryParameter(name: 'for_kids', type: 'int', required: false, description: '1 for kids duas, 0 for general duas')]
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
     * Get dua sub categories
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Dua subcategories fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Dua for guidance","ar_description":"...","description":"...","type":"text","audio":"dua.mp3"}],"total":10}}'])]
    #[QueryParameter(name: 'dua_category_id', type: 'int', required: false), QueryParameter(name: 'keyword', type: 'string', required: false), QueryParameter(name: 'reciter_id', type: 'int', required: false)]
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
     * Mark or unmark dua subcategory as favourite
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Dua marked as favourite.","data":[]}'])]
    #[QueryParameter(name: 'status', type: 'int', required: true, description: '1 for favourite, 0 for unfavourite'), QueryParameter(name: 'dua_id', type: 'int', required: false), QueryParameter(name: 'sub_dua_id', type: 'int', required: false)]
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
     * Get list of favourite dua subcategories
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Favourite duas list fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Morning Duas","sub_dua":[{"id":1,"title":"Dua for guidance","ar_description":"...","description":"...","audio":"dua.mp3","duration":"00:02:00"}]}]}}'])]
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
