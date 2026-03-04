<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Admin\Entities\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    public $pageUrl = "admin-user";
    public $viewPath = "admin::admins";
    public $langPath = "admin";
    public Admin $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->middleware('permission:view-admin', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-admin', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-admin', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-admin', ['only' => ['destroy']]);

        $this->Models = new Admin();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'name',
            2 => 'email',
            3 => 'created_at'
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

            $query = $this->Models->with('roles')
                ->where('id', '>', 0);

            if ($search && !empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', '%' . $search . '%')
                        ->orWhere('email', 'LIKE', '%' . $search . '%')
                        ->orWhere('username', 'LIKE', '%' . $search . '%');
                });
            }

            $totaldata = $query->count();

            $response = $query->orderBy($sortable_columns[$orderby], $order)
                ->offset($start)
                ->limit($limit)
                ->get();

            $datas = array();
            $i = 1;
            foreach ($response as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['name'] = $value->name;
                $u['email'] = $value->email;
                $u['username'] = $value->username ?? '-';
                $u['role'] = $value->roles->pluck('name')->implode(', ') ?: '-';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->is_active, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();

                $u['actions'] = '<div class="btn-group" role="group">';
                if (Auth::guard('admin')->user()->can('edit-admin')) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                }
                if (Auth::guard('admin')->user()->can('view-admin')) {
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                }
                if (Auth::guard('admin')->user()->can('delete-admin')) {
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
            'page_title' => 'Admin | Manage Admins',
        ];
        return view($this->viewPath . '.index', $data);
    }

    public function create(Request $request)
    {
        $roles = Role::where('guard_name', 'admin')->get();
        $data = [
            "page_title" => "Admin | Create Admin",
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'roles' => $roles,
        ];
        return view($this->viewPath . '.create', $data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email',
            'username' => 'nullable|string|unique:admins,username|max:255',
            'password' => 'required|string|min:6|confirmed',
            'roles' => 'nullable|array',
        ]);

        try {
            $admin = $this->Models->create([
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'is_active' => $request->has('is_active') ? 1 : 0,
                'is_super_admin' => $request->has('is_super_admin') ? 1 : 0,
            ]);

            if ($request->has('roles')) {
                $admin->syncRoles($request->roles);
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
        $admin = $this->Models::with('roles')->findOrFail($id);

        $data = [
            'page_title' => 'Admin | View Admin',
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'admin' => $admin,
            'id' => encrypt($id),
        ];
        return view($this->viewPath . '.view', $data);
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $admin = $this->Models::with('roles')->findOrFail($id);
        $roles = Role::where('guard_name', 'admin')->get();

        $data = [
            'page_title' => 'Admin | Update Admin',
            'sdata' => $admin,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'roles' => $roles,
            'adminRoles' => $admin->roles->pluck('id')->toArray(),
        ];
        return view($this->viewPath . '.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $id = decrypt($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,' . $id,
            'username' => 'nullable|string|unique:admins,username,' . $id . '|max:255',
            'password' => 'nullable|string|min:6|confirmed',
            'roles' => 'nullable|array',
        ]);

        try {
            $admin = $this->Models::findOrFail($id);

            $updateData = [
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'is_active' => $request->has('is_active') ? 1 : 0,
                'is_super_admin' => $request->has('is_super_admin') ? 1 : 0,
            ];

            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            $admin->update($updateData);

            if ($request->has('roles')) {
                $admin->syncRoles($request->roles);
            } else {
                $admin->syncRoles([]);
            }

            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (\Exception $e) {
            session()->flash('alert-danger', trans("admin_lang.something_went_wrong"));
            return redirect()->back()->withInput();
        }
    }

    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $admin = $this->Models::findOrFail($id);
            $admin->is_active = $request->status;
            $admin->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (\Exception $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy(Request $request)
    {
        $id = decrypt($request->id);
        try {
            // Prevent deleting self
            if ($id == Auth::guard('admin')->id()) {
                return response(['label' => trans('admin_lang.error'), 'msg' => 'Cannot delete your own account', 'status' => 'failed']);
            }

            $admin = $this->Models::findOrFail($id);
            $admin->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (\Exception $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
