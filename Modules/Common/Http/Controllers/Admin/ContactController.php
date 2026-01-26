<?php

namespace Modules\Common\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Common\Entities\Contact;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ContactController extends Controller
{

    public $pageUrl = "contact";
    public $pageTitle = 'Admin | Report Issue Manage';
    public $langPath = "contact";
    public Contact $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->Models = new Contact();
        $this->sortable_columns = [
            0 => 'id',
            1 => 'name',
            2 => 'email',
            3 => 'subject',
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $role_id = $request->input('role_id');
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
            foreach ($data as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['name'] = $value->name;
                $u['email'] = $value->email;
                $u['subject'] = $value->subject;
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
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
        return view('common::' . $this->pageUrl . '.index', $data);
    }

    public function destroy($id)
    {
        $id = decrypt($id);
        try {
            $data = Contact::findOrFail($id);
            $data->delete();
            return response(['label' => 'Record Delete', 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.something_went_wrong"), 'status' => 'failed']);
        }
    }

    public function show($id)
    {
        $id = decrypt($id);
        $contact = Contact::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | View  ' . ucwords($this->pageUrl),
            'pagePath' => $this->pageUrl,
            'contact' => $contact,
            //'langPath' => $request->type,
        ];
        return view('common::' . $this->pageUrl . '.view', $data);
    }
}
