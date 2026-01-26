<?php

namespace Modules\Reel\Http\Controllers;

use App\Http\Controllers\Controller;

use Modules\Reel\Entities\{Reel, ReelComment};
use Modules\Notification\Entities\Notification;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;

class ReelController extends Controller
{
    public $pageUrl = "reel";
    public $langPath = "reel";
    public $pageTitle = 'Admin | Manage';
    public Reel $Models;
    public array $sortable_columns = [];
    public array $sortable_comment_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-reel', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-reel', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-reel', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-reel', ['only' => ['destroy']]);

        $this->Models = new Reel();

        $this->sortable_columns = [
            0 => 'reels.id',
            3 => 'reels.created_at'
        ];
        $this->sortable_comment_columns = [
            0 => 'reel_comments.id',
            3 => 'reel_comments.created_at'
        ];
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
                ->offset($start)
                ->limit($limit)
                ->get();
            if (!$response) {
                $data = [];
                $paging = [];
            } else {
                $data = $response;
                $paging = $response;
            }

            $datas = array();
            $i = 1;
            // echo "<pre>";
            // print_r($data);exit;
            foreach ($data as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['image'] = '<img src="' . $value->image . '" width="80">';
                $u['user_name'] = $value->name;
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['0' => 'Pending', '1' => 'Approved', '2' => 'Rejected'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    //$u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    /*$u['actions'] .= '<a href="javascript:void(0)" 
                    class="btn btn-xs btn-danger delete-cat" 
                    title="' . __('admin_lang.delete') . 
                    '" data-msg="' . __('admin_lang.delete_msg') . 
                    '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . 
                    '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';*/
                }
                $u['actions'] .= '</div>';
                $datas[] = $u;
                $i++;
                unset($u);
            }
            $return = [
                "draw" => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal" => intval($totaldata),
                "data" => $datas
            ];
            return $return;
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('reel::index', $data);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Banner  $banner
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $id = decrypt($id);
        $category = $this->Models::with('user')->findOrFail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id' => encrypt($id),
        ];
        return view('reel::view', $sdata);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Banner  $banner
     * @return \Illuminate\Http\Response
     */
    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $data = $this->Models::findOrFail($id);
            $data->status = $request->status;
            if ($data->watermark_added == 0) {
                $source = $data->video;
                $destination_path = 'reels/';
                $video = addWaterMarkToVideo($source, $destination_path);
                if (isset($video['video']) && $video['video'] != "") {
                    $data->original_video = $source;
                    $data->video = $video['video'];
                    $data->watermark_added = 1;
                }
            }
            $data->save();
            if ($request->status == 1) {
                Notification::sendNotification($data->user_id, 1, 'REEL_APPROVED', 'Reel Approval', 'Your reel approved by Administrator');
            } elseif ($request->status == 2) {
                Notification::sendNotification($data->user_id, 1, 'REEL_REJECTED', 'Reel Rejection', 'Your reel rejected by Administrator');
            }

            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => $e->getMessage() . $e->getLine(), 'status' => 'failed']);
        }
    }

    public function comments(Request $request)
    {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $input = $request->all();
            $sortable_columns = $this->sortable_comment_columns;
            $totaldata = ReelComment::getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $input)->count();
            $response = ReelComment::getModel($limit, $start, $search, $sortable_columns[$orderby], $order, $input)
                ->offset($start)
                ->limit($limit)
                ->get();
            if (!$response) {
                $data = [];
                $paging = [];
            } else {
                $data = $response;
                $paging = $response;
            }

            $datas = array();
            $i = 1;
            // echo "<pre>";
            // print_r($data);exit;
            foreach ($data as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['user_name'] = $value->name;
                $u['comment'] = $value->comment;
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    //$u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    //$u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" 
                    class="btn btn-xs btn-danger delete-cat" 
                    title="' . __('admin_lang.delete') .
                        '" data-msg="' . __('admin_lang.delete_msg') .
                        '" data-route="' . routeUser($this->pageUrl . '.destroy_comment', [encrypt($value->id)]) .
                        '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
                }
                $u['actions'] .= '</div>';
                $datas[] = $u;
                $i++;
                unset($u);
            }
            $return = [
                "draw" => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal" => intval($totaldata),
                "data" => $datas
            ];
            return $return;
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('reel::index', $data);
    }

    public function destroy_comment($id)
    {
        $id = decrypt($id);
        try {
            $data = ReelComment::findOrFail($id);
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
