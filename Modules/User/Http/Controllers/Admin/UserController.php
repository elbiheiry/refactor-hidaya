<?php

namespace Modules\User\Http\Controllers\Admin;

use App\Models\Tenant;
use Modules\User\Entities\{User, UserDevices};
use Modules\Common\Entities\Role;
use Modules\Subscription\Entities\PlanPurchase;
use Illuminate\Support\Facades\{Mail, Storage};
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\User\Http\Requests\UserRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class UserController extends Controller
{

    public $pageUrl = "user";
    public $pageTitle = 'Admin | Manage';
    public $modelInstance;
    public $sortable_columns = [];

    public function __construct()
    {
        $this->modelInstance = new User();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'name',
            5 => 'created_at',
        ];
    }

    public function index(Request $request)
    {
        $type = $request->type;
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $sortColumn = $sortable_columns[$orderby] ?? 'id';
            $sortDirection = in_array($order, ['asc', 'desc'], true) ? $order : 'desc';

            $totaldata = $this->modelInstance->getModel($limit, $start, $search, $sortColumn, $sortDirection, $type)->count();
            $response = $this->modelInstance->getModel($limit, $start, $search, $sortColumn, $sortDirection, $type)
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
                $is_plan_purchase = PlanPurchase::where('user_id', $value->id)->where('start_date', '<=', date('Y-m-d'))->where('end_date', '>=', date('Y-m-d'))->where('payment_status', 'SUCCESS')->count();
                $u['DT_RowId'] = $start + $i;
                $u['name'] = isset($value->name) ? ucfirst($value->name) : '-';
                $u['email'] = $value->email;
                $u['phone_number'] = $value->phone_number != NULL ? "(+" . str_replace('+', '', $value->phone_code) . ") " . $value->phone_number : '-';
                $u['type'] = $is_plan_purchase > 0 ? "Premium" : "Free";
                $u['created_at'] = $value->created_at->format('M d, Y');

                $u['status'] = createStatus($value->status, $value->id, ['0' => 'Pending', '1' => 'Active', '2' => 'Inactive', '3' => 'Blocked'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id), 'type' => $type]);
                $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id), 'type' => $type]);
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
            'typePath' => 'user',
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('user::' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request)
    {
        // $country = Country::all()->pluck('name', 'sortname')->toArray();
        $roles = Role::where('status', 1)->orderBy('display_name')->pluck('display_name', 'id')->toArray();
        $tenants = Tenant::query()->where('status', 1)->pluck('name', 'id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            'pagePath' => $this->pageUrl,
            // 'country' => $country,
            'roles' => $roles,
            'tenants' => $tenants
        ];
        return view('user::' . $this->pageUrl . '.create', $data);
    }

    public function store(UserRequest $request)
    {
        // dd($request);
        $input = $request->all();
        try {
            // dd('hi');
            $ren_passord = generateRandomString(8);
            $password = bcrypt($ren_passord);

            $data = new User();

            $input['email'] = !empty($request->email) ? $request->email : '';
            $input['password'] = $password;

            if (!empty($request->file('album_profile'))) {
                $extension = $request->file('album_profile')->getClientOriginalExtension();
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'users';
                    $s = Storage::put($imagePath, $request->file('album_profile'));
                    $inputs['profile_picture'] = $s;
                }
            }
            $data->save();

            if (isset($input['email']) && $input['email'] != '') {
                $data = ['email' => $data->email, 'preferred_name' => $data->name, 'password' => $ren_passord, 'profile_pic' => $data->profile_picture];
                $email_subject = __('api_common.welcome_to_the_app');
                Mail::send('emails.register_user', $data, function ($message) use ($email_subject, $data) {
                    $message->to($data['email'], env('APP_NAME', 'Fixit'))->subject($email_subject);
                });
            }
            session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index', ['type' => $request->type]);
        } catch (ModelNotFoundException $e) {
            $message = trans("admin_lang.record_update_failed");
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function edit(Request $request, $id)
    {
        $id = decrypt($id);

        $datas = User::withoutGlobalScopes()->where('id', $id)->first();
        $tenants = Tenant::query()->where('status', 1)->pluck('name', 'id')->toArray();
        $data = [
            'page_title' => 'Admin | Update  ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            'typePath' => $request->type,
            'tenants' => $tenants,
        ];
        return view('user::' . $this->pageUrl . '.edit', $data);
    }

    public function update(UserRequest $request, $id)
    {
        $id = decrypt($id);

        $data = User::where('id', $id)->first();
        $input = $request->all();

        try {
            // $dob = date('Y-m-d', strtotime($input['dob']));
            // $data->dob = $dob;
            $data->name = $input['name'];
            $data->phone_code = str_replace('+', '', $input['phone_code']);
            $data->phone_number = $input['phone_number'];
            $data->email = $input['email'];

            if (!empty($request->file('profile_picture'))) {
                $extension = $request->file('profile_picture')->getClientOriginalExtension();
                if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                    $fileNameExt = time();
                    $fileName = $fileNameExt . '.' . $extension;
                    $imagePath = 'users';
                    $s = Storage::put($imagePath, $request->file('profile_picture'));
                    $data->profile_picture = $s;
                }
            }

            $data->save();

            session()->flash('alert-success', trans("admin_lang.record_update_success"));
            return redirectRoute($this->pageUrl . '.index', ['type' => $request->type]);
        } catch (ModelNotFoundException $e) {
            $message = trans("admin_lang.record_update_failed");
            session()->flash('alert-danger', $message);
            return redirect()->back();
        }
    }

    public function show(Request $request, $id)
    {
        $id = decrypt($id);
        $datas = User::with(['paymentCallbacks' => function ($query) {
            $query->latest()->limit(50);
        }])->where('id', $id)->first();
        $is_plan_purchase = PlanPurchase::where('user_id', $datas->id)->where('start_date', '<=', date('Y-m-d'))->where('end_date', '>=', date('Y-m-d'))->where('payment_status', 'SUCCESS')->count();
        $datas->is_plan_purchase = $is_plan_purchase;
        $data = [
            'page_title' => 'Admin | View  ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            'langPath' => $request->type,
        ];
        return view('user::' . $this->pageUrl . '.view', $data);
    }

    public function callbackHistory($id)
    {
        $id = decrypt($id);

        $user = User::with([
            'paymentCallbacks' => function ($query) {
                $query->latest();
            },
            'dcbT3Callbacks' => function ($query) {
                $query->latest();
            },
            'syriatelCallbacks' => function ($query) {
                $query->latest();
            },
            'transactions' => function ($query) {
                $query->latest();
            },
        ])->findOrFail($id);

        $history = collect();

        foreach ($user->paymentCallbacks as $item) {
            $history->push([
                'source' => 'normalized',
                'operator' => $item->operator,
                'status' => $item->status,
                'reference' => $item->merchant_reference,
                'transaction_id' => $item->operator_transaction_id,
                'amount' => $item->amount,
                'currency' => $item->currency,
                'msisdn' => $item->msisdn,
                'created_at' => $item->created_at,
            ]);
        }

        foreach ($user->transactions as $item) {
            $history->push([
                'source' => 'ksa_raw',
                'operator' => 'ksa',
                'status' => $item->status,
                'reference' => $item->RequestID,
                'transaction_id' => $item->ClickID,
                'amount' => $item->Price,
                'currency' => 'SAR',
                'msisdn' => null,
                'created_at' => $item->created_at,
            ]);
        }

        foreach ($user->dcbT3Callbacks as $item) {
            $history->push([
                'source' => 'dcb_t3_raw',
                'operator' => 'dcb_t3',
                'status' => $item->status,
                'reference' => $item->sourceTransactionId,
                'transaction_id' => $item->apiGatewayTransactionId,
                'amount' => null,
                'currency' => null,
                'msisdn' => null,
                'created_at' => $item->created_at,
            ]);
        }

        foreach ($user->syriatelCallbacks as $item) {
            $history->push([
                'source' => 'syriatel_raw',
                'operator' => 'syria',
                'status' => $item->status ?: $item->res,
                'reference' => $item->transactionId,
                'transaction_id' => $item->transactionId,
                'amount' => null,
                'currency' => null,
                'msisdn' => $item->msisdn ?: $item->gsm,
                'created_at' => $item->created_at,
            ]);
        }

        $history = $history->sortByDesc('created_at')->values();

        return view('user::user.callback_history', [
            'page_title' => 'Admin | User Callback History',
            'user' => $user,
            'history' => $history,
        ]);
    }

    public function updateStatus(Request $request)
    {
        $id = $request->id;
        try {
            $data = User::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            if ($data->status != 1) {
                UserDevices::where('user_id', $id)->delete();
                $data->AauthAcessToken()->delete();
            }
            return response(['label' => 'Status Change', 'msg' => trans("admin_lang.status_update_success"), 'status' => 'success']);
            return "success";
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.status_update_failed"), 'status' => 'failed']);
        }
    }
}
