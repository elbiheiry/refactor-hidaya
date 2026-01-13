<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\{Role, Permission, Module};
use Illuminate\Support\Facades\{Validator, Auth};
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RoleController extends Controller
{

    public $pageUrl = "role";
    public $langPath = "role";
    public Role $Models;
    public array $sortable_columns = [];

    function __construct()
    {
        $this->Models = new Role();
        $this->sortable_columns = [
            0 => 'id',
            1 => 'title',
        ];
    }
    public function index(Request $request)
    {
        checkRolePermission($this->pageUrl . '-list');
        if ($request->ajax()) {

            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];

            $totaldata = $this->Models->getModel($limit, $start, $search, $this->sortable_columns[$orderby], $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $this->sortable_columns[$orderby], $order)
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
            $break = 60;
            foreach ($data as $value) {
                $u['DT_RowId'] = $value->id;
                if (strlen($value->title) > 60) {
                    $pos = strpos($value->title, ' ', 60);
                    if ($pos !== false) {
                        $u['title'] = ucfirst(substr(implode(PHP_EOL, str_split(ucfirst($value->display_name), $break)), 0, $pos)) . '...';
                    } else {
                        $u['title'] = ucfirst(substr(implode(PHP_EOL, str_split(ucfirst($value->display_name), $break)), 0, 60)) . '...';
                    }
                } else {
                    $u['title'] = ucfirst(implode(PHP_EOL, str_split(ucfirst($value->display_name), $break)));
                }

                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id == 1) {
                    if (checkRolePermission($this->pageUrl . '-view', 1) == true) {
                        $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    }
                    if (checkRolePermission($this->pageUrl . '-edit', 1) == true) {
                        $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    }
                    if (checkRolePermission($this->pageUrl . '-delete', 1) == true) {
                        //$u['actions'] .= createDeleteAction($this->pageUrl . '.delete', ['id' => encrypt($value->id)], $this->pageUrl . '.index');
                        $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
                    }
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
            'pagePath' => $this->pageUrl,
            'langPath' => $this->langPath,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request)
    {
        checkRolePermission($this->pageUrl . '-add');
        $modules = Module::orderBy('name', 'asc')->get();

        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'modules' => $modules,
            'rolePermissions' => []
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }
    public function store(Request $request)
    {
        checkRolePermission($this->pageUrl . '-add');
        $input = $request->all();
        $message = ['permission=>' => 'Minimum one permission is required.'];
        $validator = Validator::make($input, [
            'name' => 'required|unique:roles,name|max:50|regex:/^[a-zA-Z ]+$/',
            'permission' => 'required',
        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $role = new Role;
                $role->name = $input['name'];
                $role->display_name  = ucfirst($input['name']);
                $role->description = ucfirst($input['name']);
                $role->save();
                $role_id = $role->id;
                foreach ($request->input('permission') as $value) {
                    $role = new Permission;
                    $role->method_id = $value;
                    $role->role_id = $role_id;
                    $role->save();
                }
                $request->session()->flash('alert-success', trans("admin_lang.record_add_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        checkRolePermission($this->pageUrl . '-view');
        $id = decrypt($id);
        $datas  = Role::find($id);
        $modules = Module::orderBy('name', 'asc')->get();
        $rolePermissions = Permission::where("role_id", $id)
            ->pluck('method_id', 'method_id')
            ->all();
        $data = [
            'page_title' => 'Admin | view  ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            "langPath" => $this->langPath,
            'modules' => $modules,
            'rolePermissions' => $rolePermissions
        ];
        return view('admin.' . $this->pageUrl . '.show', $data);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        checkRolePermission($this->pageUrl . '-edit');
        $id = decrypt($id);
        $datas  = Role::find($id);
        $modules = Module::orderBy('name', 'asc')->get();
        $rolePermissions = Permission::where("role_id", $id)
            ->pluck('method_id', 'method_id')
            ->all();
        $data = [
            'page_title' => 'Admin | Update  ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            "langPath" => $this->langPath,
            'modules' => $modules,
            'rolePermissions' => $rolePermissions
        ];
        return view('admin.' . $this->pageUrl . '.edit', $data);
    }

    public function update(Request $request, $id)
    {
        checkRolePermission($this->pageUrl . '-edit');
        $id = decrypt($id);
        $input = $request->all();
        $message = ['permission=>' => 'Minimum one permission is required.'];
        $validator = Validator::make($input, [
            'name' => 'required|max:50|regex:/^[a-zA-Z ]+$/',
            'permission' => 'required',
        ], $message);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $role = Role::find($id);
                $role->name = $request->input('name');
                $role->display_name = $request->input('name');
                $role->description = $request->input('name');
                $role->save();
                $role_id = $role->id;
                $rolepermission = Permission::where('role_id', $role_id)->whereNotIn('method_id', $request->input('permission'))->delete();
                foreach ($request->input('permission') as $value) {
                    $rolepermission = Permission::where('role_id', $role_id)->where('method_id', $value)->first();
                    if (!isset($rolepermission)) {
                        $role = new Permission;
                        $role->method_id = $value;
                        $role->role_id = $role_id;
                        $role->save();
                    }
                }
                $request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $message = trans("admin_lang.record_update_failed");
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        checkRolePermission($this->pageUrl . '-delete');
        $id = decrypt($id);
        try {
            $data = Role::findOrFail($id);
            $data->delete();
            Permission::where('role_id', $id)->delete();
            return response(['label' => 'Record Delete', 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.something_went_wrong"), 'status' => 'failed']);
        }
    }
}
