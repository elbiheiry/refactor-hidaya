<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public $pageUrl = "role";
    public $viewPath = "admin::roles";
    public $langPath = "role";
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-role', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-role', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-role', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-role', ['only' => ['destroy']]);

        $this->sortable_columns = [
            0 => 'id',
            1 => 'name',
            2 => 'created_at'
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
            $sortable_columns = $this->sortable_columns;

            $query = Role::where('guard_name', 'admin');

            if ($search && !empty($search)) {
                $query->where('name', 'LIKE', '%' . $search . '%');
            }

            $totaldata = $query->count();

            $response = $query->orderBy($sortable_columns[$orderby], $order)
                ->offset($start)
                ->limit($limit)
                ->withCount('permissions')
                ->get();

            $datas = array();
            $i = 1;
            foreach ($response as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['name'] = $value->name;
                $u['permissions_count'] = $value->permissions_count . ' permissions';
                $u['created_at'] = $value->created_at->format('M d, Y');

                $u['actions'] = '<div class="btn-group" role="group">';
                if (Auth::guard('admin')->user()->can('edit-role')) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                }
                if (Auth::guard('admin')->user()->can('view-role')) {
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                }
                if (Auth::guard('admin')->user()->can('delete-role')) {
                    $u['actions'] .= createDeleteAction($this->pageUrl . '.destroy', [encrypt($value->id)], $this->pageUrl . '.index');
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
            'page_title' => 'Admin | Manage Roles',
        ];
        return view($this->viewPath . '.index', $data);
    }

    public function create()
    {
        $permissions = Permission::where('guard_name', 'admin')->get();
        $data = [
            "page_title" => "Admin | Create Role",
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'permissions' => $permissions
        ];
        return view($this->viewPath . '.create', $data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name|max:255',
            'permissions' => 'nullable|array',
        ]);

        try {
            $role = Role::create([
                'name' => $request->name,
                'guard_name' => 'admin',
            ]);

            if ($request->has('permissions')) {
                $role->syncPermissions($request->permissions);
            }

            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (\Exception $e) {
            session()->flash('alert-danger', trans("admin_lang.something_went_wrong"));
            return redirect()->back()->withInput();
        }
    }

    public function show($id)
    {
        $id = decrypt($id);
        $role = Role::with('permissions')->findOrFail($id);

        $data = [
            'page_title' => 'Admin | View Role',
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'role' => $role,
            'id' => encrypt($id),
        ];
        return view($this->viewPath . '.show', $data);
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $role = Role::findOrFail($id);
        $permissions = Permission::where('guard_name', 'admin')->get();
        $rolePermissions = $role->permissions->pluck('id')->toArray();

        $data = [
            'page_title' => 'Admin | Update Role',
            'sdata' => $role,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'permissions' => $permissions,
            'rolePermissions' => $rolePermissions
        ];
        return view($this->viewPath . '.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $id = decrypt($id);
        $role = Role::findOrFail($id);

        $request->validate([
            'name' => 'required|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
        ]);

        try {
            $role->update([
                'name' => $request->name,
            ]);

            if ($request->has('permissions')) {
                $role->syncPermissions($request->permissions);
            } else {
                $role->syncPermissions([]);
            }

            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (\Exception $e) {
            session()->flash('alert-danger', trans("admin_lang.something_went_wrong"));
            return redirect()->back()->withInput();
        }
    }

    public function destroy(Request $request)
    {
        $id = decrypt($request->id);
        try {
            $role = Role::findOrFail($id);
            $role->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (\Exception $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
