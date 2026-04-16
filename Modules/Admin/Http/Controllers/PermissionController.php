<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Admin\Services\AdminService;

class PermissionController extends Controller
{
    public $pageUrl = "permission";
    public $viewPath = "admin::permissions";
    public $langPath = "permission";
    public array $sortable_columns = [];

    public function __construct(private readonly AdminService $service)
    {
        $this->middleware('permission:view-permission', ['only' => ['index', 'show']]);
        $this->middleware('permission:create-permission', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-permission', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-permission', ['only' => ['destroy']]);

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

            $query = $this->service->getAdminPermissionsQuery();

            if ($search && !empty($search)) {
                $query->where('name', 'LIKE', '%' . $search . '%');
            }

            $totaldata = $query->count();

            $response = $query->orderBy($sortable_columns[$orderby], $order)
                ->offset($start)
                ->limit($limit)
                ->withCount('roles')
                ->get();

            $datas = array();
            $i = 1;
            foreach ($response as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['name'] = $value->name;
                $u['roles_count'] = $value->roles_count . ' roles';
                $u['created_at'] = $value->created_at->format('M d, Y');

                $u['actions'] = '<div class="btn-group" role="group">';
                if (Auth::guard('admin')->user()->can('edit-permission')) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                }
                if (Auth::guard('admin')->user()->can('view-permission')) {
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                }
                if (Auth::guard('admin')->user()->can('delete-permission')) {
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
            'page_title' => 'Admin | Manage Permissions',
        ];
        return view($this->viewPath . '.index', $data);
    }

    public function create()
    {
        $roles = $this->service->getAdminRoles();
        $data = [
            "page_title" => "Admin | Create Permission",
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'roles' => $roles
        ];
        return view($this->viewPath . '.create', $data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:permissions,name|max:255',
            'roles' => 'nullable|array',
        ]);

        try {
            $this->service->createPermission([
                'name' => $request->name,
                'roles' => $request->roles ?? [],
            ]);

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
        $permission = $this->service->findPermissionById($id);
        $permission->load('roles');

        $data = [
            'page_title' => 'Admin | View Permission',
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'permission' => $permission,
            'id' => encrypt($id),
        ];
        return view($this->viewPath . '.show', $data);
    }

    public function edit($id)
    {
        $id = decrypt($id);
        $permission = $this->service->findPermissionById($id);
        $roles = $this->service->getAdminRoles();
        $permissionRoles = $permission->roles->pluck('id')->toArray();

        $data = [
            'page_title' => 'Admin | Update Permission',
            'sdata' => $permission,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'roles' => $roles,
            'permissionRoles' => $permissionRoles
        ];
        return view($this->viewPath . '.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $id = decrypt($id);
        $permission = $this->service->findPermissionById($id);

        $request->validate([
            'name' => 'required|max:255|unique:permissions,name,' . $permission->id,
            'roles' => 'nullable|array',
        ]);

        try {
            $this->service->updatePermission($id, [
                'name' => $request->name,
                'roles' => $request->roles ?? [],
            ]);

            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index');
        } catch (\Exception $e) {
            session()->flash('alert-danger', trans("admin_lang.something_went_wrong"));
            return redirect()->back()->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        $this->service->deletePermission(decrypt($id));

        return redirect()->route('admin.permissions.index')
            ->with('success', 'Permission deleted successfully.');
    }
}
