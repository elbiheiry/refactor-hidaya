<?php

namespace Modules\Common\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileScreen\MobileScreenRequest;
use Modules\Common\Entities\MobileScreen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MobileScreenController extends Controller
{
    public string $pageUrl = "mobile-screens";
    public string $langPath = "mobile-screen";
    public string $pageTitle = 'Admin | Manage';
    public array $sortable_columns = [];
    public MobileScreen $Models;

    public function __construct()
    {
        $this->Models = new MobileScreen();

        $this->sortable_columns = [
            0 => 'mobile_screens.id',
            1 => 'mobile_screens.title',
            2 => 'mobile_screens.created_at'
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = (int)($request->input('order.0.column', 0));
            $order = strtolower((string)$request->input('order.0.dir', 'desc'));
            $order = in_array($order, ['asc', 'desc'], true) ? $order : 'desc';
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $sortColumn = $sortable_columns[$orderby] ?? 'mobile_screens.created_at';
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortColumn, $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortColumn, $order)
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
                $u['title'] = $value->title;
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" 
                    class="btn btn-xs btn-danger delete-cat" 
                    title="' . __('admin_lang.delete') .
                        '" data-msg="' . __('admin_lang.delete_msg') .
                        '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) .
                        '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
                }
                $u['actions'] .= '</div>';
                $datas[] = $u;
                $i++;
                unset($u);
            }
            return [
                "draw" => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal" => intval($totaldata),
                "data" => $datas
            ];
        }

        return view("admin.{$this->pageUrl}.index", [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ]);
    }

    public function create(): View
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ]);
    }

    public function store(MobileScreenRequest $request): RedirectResponse
    {
        $this->Models->create($request->all());

        session()->flash('alert-success', trans("admin_lang.record_add_success"));

        return redirect()->back();
    }

    public function edit($screen): View
    {
        return view("admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $this->Models->findOrFail(decrypt($screen)),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
        ]);
    }

    public function update(MobileScreenRequest $request, $screen): RedirectResponse
    {
        MobileScreen::findOrFail(decrypt($screen))->update($request->all());

        return redirect()
            ->route("admin.{$this->pageUrl}.index")
            ->with('alert-success', __("admin_lang.record_update_success"));
    }

    public function destroy($screen): RedirectResponse
    {
        MobileScreen::findOrFail(decrypt($screen))->delete();

        return redirect()
            ->route("admin.{$this->pageUrl}.index")
            ->with('alert-success', __("admin_lang.record_delete_success"));
    }
}
