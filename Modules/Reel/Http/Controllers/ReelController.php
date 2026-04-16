<?php

namespace Modules\Reel\Http\Controllers;

use App\Http\Controllers\Controller;

use Modules\Reel\Entities\ReelComment;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Modules\Reel\Services\ReelService;

class ReelController extends Controller
{
    public $pageUrl = "reel";
    public $langPath = "reel";
    public $pageTitle = 'Admin | Manage';
    public array $sortable_columns = [];
    public array $sortable_comment_columns = [];

    public function __construct(private readonly ReelService $service)
    {
        $this->middleware('permission:view-reel', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-reel', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-reel', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-reel', ['only' => ['destroy']]);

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
            $totaldata = $this->service->getPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->service->getPaginated($limit, $start, $search, $sortable_columns[$orderby], $order)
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
        $decryptedId = decrypt($id);
        $category = $this->service->findById($decryptedId);
        $sdata = [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id' => $id,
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
        try {
            $this->service->updateStatus($request->id, $request->status);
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
            $totaldata = $this->service->getCommentsPaginated($limit, $start, $search, $sortable_columns[$orderby], $order, $input)->count();
            $response = $this->service->getCommentsPaginated($limit, $start, $search, $sortable_columns[$orderby], $order, $input)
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
        try {
            $this->service->deleteComment(decrypt($id));
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
