<?php

namespace App\Http\Controllers;

use App\Models\CustomField;
use App\Models\LoginDetail;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Utility;
use App\Models\PlanInvoice;
use App\Models\CompanyStatusLog;
use Auth;
use File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Lab404\Impersonate\Impersonate;
use Spatie\Permission\Models\Role;
use App\Models\ReferralTransaction;
use App\Models\ReferralSetting;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Devrabiul\ToastMagic\Facades\ToastMagic;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;

class UserController extends Controller
{
    /**
     * Display users/companies listing
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->type == 'super admin') {
            // Super admin sees ALL companies regardless of who created them
            $users = User::where('type', 'company')
                ->with(['currentPlan'])
                ->orderBy('created_at', 'desc')
                ->paginate(9);

            // Get statistics
            $stats = [
                'total' => User::where('type', 'company')->count(),
                'active' => User::where('type', 'company')->where('company_status', 'active')->count(),
                'trial' => User::where('type', 'company')->where('company_status', 'trial')->count(),
                'suspended' => User::where('type', 'company')->where('company_status', 'suspended')->count(),
                'deactivated' => User::where('type', 'company')->where('company_status', 'deactivated')->count(),
            ];
        } else {
            // Regular users see only users they created
            $users = User::where('created_by', $user->creatorId())
                ->where('type', '!=', 'client')
                ->with(['currentPlan'])
                ->paginate(9);

            $stats = null;
        }

        $plans = Plan::get();
        $admin_payment_setting = Utility::getAdminPaymentSetting();
        $roles = Role::where('created_by', $user->creatorId())
            ->where('name', '!=', 'client')
            ->get()
            ->pluck('name', 'id');

        return view('user.index', compact('users', 'plans', 'admin_payment_setting', 'roles', 'stats'));
    }

    /**
     * Show create user form
     */
    public function create()
    {
        $user = Auth::user();
        $roles = Role::where('created_by', '=', $user->creatorId())
            ->where('name', '!=', 'client')
            ->get();

        if (Auth::user()->can('create user')) {
            return view('user.create', compact('roles'));
        } else {
            ToastMagic::error('Permission Denied');
            return redirect()->back();
        }
    }

    /**
     * Store new user/company
     */
    public function store(Request $request)
    {
        if (!Auth::user()->can('create user')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $creator = Auth::user()->creatorId();

        // Normalize phone number
        if (preg_match('/^(07|01)(\d{8})$/', $request->phone, $matches)) {
            $request->merge([
                'phone' => '254' . substr($matches[0], 1),
            ]);
        }

        if (Auth::user()->type == 'super admin') {
            return $this->storeCompany($request, $creator);
        } else {
            return $this->storeUser($request, $creator);
        }
    }

    /**
     * Store new company (super admin only)
     */
    protected function storeCompany(Request $request, $creator)
    {
        $validator = \Validator::make($request->all(), [
            'name' => 'required|max:120',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8',
            'phone' => ['required', 'regex:/^254[17][0-9]{8}$/'],
            'location' => 'nullable',
            'owner' => 'nullable',
            'plan' => 'nullable|exists:plans,id',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back()->withInput();
        }

        try {
            DB::beginTransaction();

            $settings = Utility::settings();

            // Generate unique codes
            do {
                $code = rand(100000, 999999);
            } while (User::where('referral_code', $code)->exists());

            do {
                $cid = 'NXP' . str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            } while (User::where('company_id', $cid)->exists());

            // Get selected plan or default plan
            $selectedPlanId = $request->plan ?? Plan::where('is_disable', 1)->first()->id ?? 1;
            $plan = Plan::find($selectedPlanId);
            $trialDays = $plan ? ($plan->trial_days ?? 7) : 7;

            $user = new User();
            $user->name = $request->name;
            $user->company_id = $cid;
            $user->email = $request->email;
            $user->owner = $request->owner;
            $user->phone_number = $request->phone;
            $user->location = $request->location;
            $user->password = Hash::make($request->password);
            $user->type = 'company';
            $user->plan = $selectedPlanId;
            $user->referral_code = $code;
            $user->created_by = $creator;
            $user->is_enable_login = 1;

            // Set company status to trial
            $user->company_status = 'trial';
            $user->trial_ends_at = now()->addDays($trialDays);
            $user->current_billing_start = now();
            $user->current_billing_end = now()->addDays($trialDays);

            if (isset($settings['email_verification']) && $settings['email_verification'] == 'on') {
                $user->email_verified_at = null;
            } else {
                $user->email_verified_at = date('Y-m-d H:i:s');
            }

            $user->save();

            // Assign company role
            $role_r = Role::findByName('company');
            if (!$role_r) {
                throw new \Exception('Company role not found');
            }
            $user->assignRole($role_r);

            try {
                $user->syncPermissions($role_r->permissions);
            } catch (\Exception $e) {
                Log::error('Permission sync failed: ' . $e->getMessage());
            }

            // Initialize default data
            $user->userDefaultDataRegister($user->id);

            // Log status change
            $this->logStatusChange($user, null, 'trial', 'New company registered - trial started', Auth::id());

            DB::commit();

            ToastMagic::success("Company successfully created with {$trialDays}-day trial period.");
            return redirect()->route('users.index');
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Company creation Failed: ' . $e->getMessage());
            ToastMagic::error('Company creation failed: ' . $e->getMessage());
            return redirect()->route('users.index');
        }
    }

    /**
     * Store new user (for company admins)
     */
    protected function storeUser(Request $request, $creator)
    {
        $validator = \Validator::make($request->all(), [
            'name' => 'required|max:120',
            'email' => 'required|email|unique:users',
            'phone' => 'nullable|min:10',
            'role' => 'required',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        try {
            DB::beginTransaction();

            $enableLogin = 0;
            if (!empty($request->password_switch) && $request->password_switch == 'on') {
                $enableLogin = 1;
                $validator = \Validator::make($request->all(), ['password' => 'required|min:6']);

                if ($validator->fails()) {
                    ToastMagic::error($validator->errors()->first());
                    return redirect()->back();
                }
            }

            $role_r = Role::findById($request->role);
            if (!$role_r) {
                throw new \Exception('Role not found');
            }

            $userData = [
                'name' => $request->name,
                'email' => $request->email,
                'password' => !empty($request->password) ? Hash::make($request->password) : null,
                'type' => $role_r->name,
                'phone_number' => $request->phone,
                'created_by' => $creator,
                'email_verified_at' => date('Y-m-d H:i:s'),
                'is_enable_login' => $enableLogin
            ];

            $user = User::create($userData);
            $user->assignRole($role_r);

            try {
                $user->syncPermissions($role_r->permissions);
            } catch (\Exception $e) {
                Log::error('Permission sync failed: ' . $e->getMessage());
            }

            if ($enableLogin && !empty($request->password)) {
                $user->userDefaultDataRegister($user->id);
            }

            DB::commit();
            ToastMagic::success('User successfully created.');
            return redirect()->route('users.index');
        } catch (\Exception $e) {
            DB::rollback();
            ToastMagic::error($e->getMessage());
            return redirect()->route('users.index');
        }
    }

    /**
     * Show user (redirect to index)
     */
    public function show()
    {
        return redirect()->route('users.index');
    }

    /**
     * Edit user form
     */
    public function edit($id)
    {
        $user = Auth::user();
        $roles = Role::where('created_by', '=', $user->creatorId())
            ->where('name', '!=', 'client')
            ->get()
            ->pluck('name', 'id');

        if (Auth::user()->can('edit user')) {
            $user = User::findOrFail($id);
            $user->customField = CustomField::getData($user, 'user');
            $customFields = CustomField::where('created_by', '=', Auth::user()->creatorId())
                ->where('module', '=', 'user')
                ->get();
            $plans = Plan::where('is_disable', 1)->get();

            return view('user.edit', compact('user', 'roles', 'customFields', 'plans'));
        } else {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }
    }

    /**
     * Update user
     */
    public function update(Request $request, $id)
    {
        if (!Auth::user()->can('edit user')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        if (Auth::user()->type == 'super admin') {
            return $this->updateCompany($request, $id);
        } else {
            return $this->updateUser($request, $id);
        }
    }

    /**
     * Update company (super admin)
     */
    protected function updateCompany(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = \Validator::make($request->all(), [
            'name' => 'required|max:120',
            'email' => 'required|email|unique:users,email,' . $id,
            'owner' => 'nullable|max:120',
            'phone_number' => 'nullable',
            'location' => 'nullable',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        $role = Role::findByName('company');
        $input = $request->only(['name', 'email', 'owner', 'phone_number', 'location']);
        $input['type'] = $role->name;

        $user->fill($input)->save();
        CustomField::saveData($user, $request->customField);

        $roles[] = $role->id;
        $user->roles()->sync($roles);

        ToastMagic::success('Company successfully updated.');
        return redirect()->route('users.index');
    }

    /**
     * Update user (company admin)
     */
    protected function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = \Validator::make($request->all(), [
            'name' => 'required|max:120',
            'email' => 'required|email|unique:users,email,' . $id,
            'role' => 'required',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        $role = Role::findById($request->role);
        $input = $request->all();
        $input['type'] = $role->name;

        $user->fill($input)->save();
        CustomField::saveData($user, $request->customField);

        $roles[] = $request->role;
        $user->roles()->sync($roles);

        ToastMagic::success('User successfully updated.');
        return redirect()->route('users.index');
    }

    /**
     * Delete user/company
     */
    public function destroy($id)
    {
        if (!Auth::user()->can('delete user')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        if ($id == 2) {
            ToastMagic::error('You cannot delete the default company.');
            return redirect()->back();
        }

        $user = User::find($id);
        if (!$user) {
            ToastMagic::error('User not found.');
            return redirect()->back();
        }

        if (Auth::user()->type == 'super admin') {
            // Delete related data
            ReferralTransaction::where('company_id', $id)->delete();
            User::where('created_by', $id)->delete();
            PlanInvoice::where('company_id', $id)->delete();
            CompanyStatusLog::where('company_id', $id)->delete();

            $user->delete();
            ToastMagic::success('Company successfully deleted.');
            return redirect()->back();
        }

        if (Auth::user()->type == 'company') {
            $user->delete();
            ToastMagic::success('User successfully deleted.');
            return redirect()->route('users.index');
        }

        ToastMagic::error('Something went wrong.');
        return redirect()->back();
    }

    /**
     * Show user profile
     */
    public function profile()
    {
        $userDetail = Auth::user();
        return view('user.profile', compact('userDetail'));
    }

    /**
     * Update user profile
     */
    public function editprofile(Request $request)
    {
        $userDetail = Auth::user();
        $user = User::findOrFail($userDetail['id']);

        $validator = \Validator::make($request->all(), [
            'name' => 'required|max:120',
            'phone_number' => 'required|max:120',
            'location' => 'required|max:120',
            'email' => 'required|email|unique:users,email,' . $userDetail['id'],
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        if ($request->hasFile('profile')) {
            $filenameWithExt = $request->file('profile')->getClientOriginalName();
            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $extension = $request->file('profile')->getClientOriginalExtension();
            $fileNameToStore = $filename . '_' . time() . '.' . $extension;

            $settings = Utility::getStorageSetting();
            $dir = $settings['storage_setting'] == 'local' ? 'uploads/avatar/' : 'uploads/avatar';

            $image_path = $dir . $userDetail['avatar'];
            if (File::exists($image_path)) {
                File::delete($image_path);
            }

            $path = Utility::upload_file($request, 'profile', $fileNameToStore, $dir, []);
            if ($path['flag'] != 1) {
                return redirect()->route('profile', Auth::user()->id)->with('error', __($path['msg']));
            }

            $user['avatar'] = $fileNameToStore;
        }

        $user['name'] = $request['name'];
        $user['email'] = $request['email'];
        $user['phone_number'] = $request['phone_number'];
        $user['location'] = $request['location'];
        $user->save();

        ToastMagic::success('Profile successfully updated.');
        return redirect()->route('profile', $user);
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        if (!Auth::Check()) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $validator = \Validator::make($request->all(), [
            'old_password' => 'required',
            'password' => 'required|min:6',
            'password_confirmation' => 'required|same:password',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        $objUser = Auth::user();

        if (Hash::check($request->old_password, $objUser->password)) {
            $obj_user = User::find($objUser->id);
            $obj_user->password = Hash::make($request->password);
            $obj_user->save();

            ToastMagic::success('Password successfully updated.');
            return redirect()->route('profile', $objUser->id);
        } else {
            ToastMagic::error('Please enter correct current password.');
            return redirect()->route('profile', $objUser->id);
        }
    }

    /**
     * Toggle dark/light mode
     */
    public function changeMode()
    {
        $usr = Auth::user();
        $usr->mode = $usr->mode === 'light' ? 'dark' : 'light';
        $usr->dark_mode = $usr->mode === 'dark' ? 1 : 0;
        $usr->save();

        return response()->json(['success' => true]);
    }

    /**
     * Show upgrade plan page
     */
    public function upgradePlan($user_id)
    {
        $user = User::find($user_id);
        $plans = Plan::where('is_disable', 1)->get();
        $admin_payment_setting = Utility::getAdminPaymentSetting();

        return view('user.plan', compact('user', 'plans', 'admin_payment_setting'));
    }

    /**
     * Activate plan for user
     */
    public function activePlan($user_id, $plan_id)
    {
        $plan = Plan::find($plan_id);
        $user = User::find($user_id);

        $assignPlan = $user->assignPlan($plan_id, $user_id);

        if ($assignPlan['is_success'] == true && !empty($plan)) {
            $orderID = 'NP' . strtoupper(substr(str_replace('.', '', uniqid('', true)), -8));

            Order::create([
                'order_id' => $orderID,
                'name' => null,
                'checkout' => null,
                'plan_name' => $plan->name,
                'plan_id' => $plan->id,
                'price' => $plan->price,
                'price_currency' => Auth::user()->planPrice()['currency'] ?? 'KES',
                'txn_id' => '',
                'payment_status' => 'success',
                'receipt' => null,
                'user_id' => $user->id,
            ]);

            // Update company status if needed
            if ($user->company_status === 'suspended' || $user->company_status === 'trial') {
                $previousStatus = $user->company_status;
                $user->company_status = 'active';
                $user->activated_at = now();
                $user->current_billing_start = now();
                $user->current_billing_end = now()->addDays(30);
                $user->next_invoice_date = now()->addDays(30);
                $user->save();

                $this->logStatusChange($user, $previousStatus, 'active', 'Plan activated by admin', Auth::id());
            }

            ToastMagic::success('Plan successfully upgraded.');
            return redirect()->route('users.index');
        } else {
            ToastMagic::error('Plan failed to upgrade.');
            return redirect()->route('users.index');
        }
    }

    /**
     * Show password reset form
     */
    public function userPassword($id)
    {
        $eId = \Crypt::decrypt($id);
        $user = User::find($eId);

        return view('user.reset', compact('user'));
    }

    /**
     * Reset user password
     */
    public function userPasswordReset(Request $request, $id)
    {
        $validator = \Validator::make($request->all(), [
            'password' => 'required|confirmed|same:password_confirmation',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        $user = User::where('id', $id)->first();
        $user->forceFill([
            'password' => Hash::make($request->password),
            'is_enable_login' => 1,
        ])->save();

        if (Auth::user()->type == 'super admin') {
            ToastMagic::success('Company password successfully updated.');
        } else {
            ToastMagic::success('User password successfully updated.');
        }

        return redirect()->route('users.index');
    }

    /**
     * Show user login logs
     */
    public function userLog(Request $request)
    {
        $filteruser = User::where('created_by', Auth::user()->creatorId())
            ->get()
            ->pluck('name', 'id');
        $filteruser->prepend('Select User', '');

        $query = DB::table('login_details')
            ->join('users', 'login_details.user_id', '=', 'users.id')
            ->select(DB::raw('login_details.*, users.id as user_id, users.name as user_name, users.email as user_email, users.type as user_type'))
            ->where(['login_details.created_by' => Auth::user()->id]);

        if (!empty($request->month)) {
            $query->whereMonth('date', date('m', strtotime($request->month)));
            $query->whereYear('date', date('Y', strtotime($request->month)));
        } else {
            $query->whereMonth('date', date('m'));
            $query->whereYear('date', date('Y'));
        }

        if (!empty($request->users)) {
            $query->where('user_id', '=', $request->users);
        }

        $userdetails = $query->get();
        $last_login_details = LoginDetail::where('created_by', Auth::user()->creatorId())->get();

        return view('user.userlog', compact('userdetails', 'last_login_details', 'filteruser'));
    }

/**
 * Start trial period for a company
 */
public function startTrial(Request $request, $id)
{
    if (Auth::user()->type !== 'super admin') {
        ToastMagic::error('Permission denied.');
        return redirect()->back();
    }

    $validator = \Validator::make($request->all(), [
        'days' => 'required|integer|min:1|max:90',
    ]);

    if ($validator->fails()) {
        ToastMagic::error($validator->errors()->first());
        return redirect()->back();
    }

    try {
        $company = User::findOrFail($id);
        $days = (int) $request->days;
        $previousStatus = $company->company_status;

        $company->company_status = 'trial';
        $company->trial_ends_at = now()->addDays($days);
        $company->current_billing_start = now();
        $company->current_billing_end = now()->addDays($days);
        $company->is_enable_login = 1;
        $company->deactivation_reason = null;
        $company->deactivated_at = null;
        $company->save();

        $this->logStatusChange($company, $previousStatus, 'trial', "Trial started for {$days} days", Auth::id());

        ToastMagic::success("Trial period started! Ends on " . now()->addDays($days)->format('M d, Y'));
        return redirect()->back();
    } catch (\Exception $e) {
        Log::error('Start trial failed: ' . $e->getMessage());
        ToastMagic::error('Failed to start trial: ' . $e->getMessage());
        return redirect()->back();
    }
}

    /**
     * View single login log
     */
    public function userLogView($id)
    {
        $users = LoginDetail::find($id);
        return view('user.userlogview', compact('users'));
    }

    /**
     * Delete user login logs
     */
    public function userLogDestroy($id)
    {
        LoginDetail::where('user_id', $id)->delete();
        ToastMagic::success('User logs successfully deleted.');
        return redirect()->back();
    }

    /**
     * Login as company (impersonation)
     */
    public function LoginWithCompany(Request $request, User $user, $id)
    {
        $user = User::find($id);

        if ($user && auth()->check()) {
            Impersonate::take($request->user(), $user);
            ToastMagic::success('You have entered impersonation mode for: ' . $user->name);
            return redirect('/home');
        }

        ToastMagic::error('Unable to impersonate user.');
        return redirect()->back();
    }

    /**
     * Exit impersonation mode
     */
    public function ExitCompany(Request $request)
    {
        Auth::user()->leaveImpersonation($request->user());

        if (!auth()->check()) {
            return redirect()->route('login');
        }

        session()->forget('url.intended');
        ToastMagic::success('You have exited impersonation mode.');

        return redirect()->route(\App\Providers\RouteServiceProvider::DASHBOARD);
    }

    /**
     * Show company info modal
     */
    public function companyInfo(Request $request, $id)
    {
        $user = User::find($request->id);
        $status = $user->delete_status ?? 0;

        $userData = User::where('created_by', $id)
            ->where('type', '!=', 'client')
            ->selectRaw('COUNT(*) as total_users, SUM(CASE WHEN is_disable = 0 THEN 1 ELSE 0 END) as disable_users, SUM(CASE WHEN is_disable = 1 THEN 1 ELSE 0 END) as active_users')
            ->first();

        // Get invoice stats
        $invoiceStats = [
            'total' => PlanInvoice::where('company_id', $id)->count(),
            'pending' => PlanInvoice::where('company_id', $id)->where('status', 'pending')->count(),
            'overdue' => PlanInvoice::where('company_id', $id)->where('status', 'overdue')->count(),
            'paid' => PlanInvoice::where('company_id', $id)->where('status', 'paid')->count(),
            'outstanding' => PlanInvoice::where('company_id', $id)->whereIn('status', ['pending', 'overdue'])->sum('balance'),
        ];

        return view('user.company_info', compact('userData', 'id', 'status', 'user', 'invoiceStats'));
    }

    /**
     * Enable/disable user
     */
    public function userUnable(Request $request)
    {
        User::where('id', $request->id)->update(['is_disable' => $request->is_disable]);

        $userData = User::where('created_by', $request->company_id)
            ->where('type', '!=', 'client')
            ->selectRaw('COUNT(*) as total_users, SUM(CASE WHEN is_disable = 0 THEN 1 ELSE 0 END) as disable_users, SUM(CASE WHEN is_disable = 1 THEN 1 ELSE 0 END) as active_users')
            ->first();

        if ($request->is_disable == 1) {
            ToastMagic::success('User successfully enabled.');
            return response()->json(['success' => __('User successfully enabled.'), 'userData' => $userData]);
        } else {
            ToastMagic::success('User successfully disabled.');
            return response()->json(['success' => __('User successfully disabled.'), 'userData' => $userData]);
        }
    }

    /**
     * Toggle login access
     */
    public function LoginManage($id)
    {
        $eId = \Crypt::decrypt($id);
        $user = User::find($eId);
        $authUser = Auth::user();

        if ($user->is_enable_login == 1) {
            $user->is_enable_login = 0;
            $user->save();

            $message = $authUser->type == 'super admin' ? 'Company login disabled successfully.' : 'User login disabled successfully.';
        } else {
            $user->is_enable_login = 1;
            $user->save();

            $message = $authUser->type == 'super admin' ? 'Company login enabled successfully.' : 'User login enabled successfully.';
        }

        ToastMagic::success($message);
        return redirect()->back();
    }

    /*
    |--------------------------------------------------------------------------
    | Company Status Management Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Activate a company
     */
    public function activateCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            DB::beginTransaction();

            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;
            $plan = Plan::find($company->plan);

            if (!$plan) {
                throw new \Exception('Company has no assigned plan');
            }

            // Generate initial invoice if not done yet and trial has ended
            if (!$company->initial_invoice_generated && $company->company_status !== 'trial') {
                $this->generateInitialInvoice($company, $plan);
            }

            // Set up billing cycle
            $company->company_status = 'active';
            $company->activated_at = now();
            $company->deactivated_at = null;
            $company->deactivation_reason = null;
            $company->is_enable_login = 1;
            $company->current_billing_start = now();
            $company->current_billing_end = now()->addDays(30);
            $company->next_invoice_date = now()->addDays(30);
            $company->save();

            $this->logStatusChange($company, $previousStatus, 'active', 'Company activated by admin', Auth::id());

            DB::commit();

            ToastMagic::success('Company activated successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Company activation failed: ' . $e->getMessage());
            ToastMagic::error('Activation failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Suspend a company
     */
    public function suspendCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;
            $reason = $request->input('reason', 'Manual suspension by admin');

            $company->company_status = 'suspended';
            $company->deactivation_reason = $reason;
            $company->save();

            $this->logStatusChange($company, $previousStatus, 'suspended', $reason, Auth::id());

            ToastMagic::success('Company suspended successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Company suspension failed: ' . $e->getMessage());
            ToastMagic::error('Suspension failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Deactivate a company (permanent)
     */
    public function deactivateCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;
            $reason = $request->input('reason', 'Manual deactivation by admin');

            $company->company_status = 'deactivated';
            $company->deactivated_at = now();
            $company->deactivation_reason = $reason;
            $company->is_enable_login = 0;
            $company->save();

            $this->logStatusChange($company, $previousStatus, 'deactivated', $reason, Auth::id());

            ToastMagic::success('Company deactivated successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Company deactivation failed: ' . $e->getMessage());
            ToastMagic::error('Deactivation failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Reactivate a suspended/deactivated company
     */
    public function reactivateCompany(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $previousStatus = $company->company_status;

            $company->company_status = 'active';
            $company->deactivated_at = null;
            $company->deactivation_reason = null;
            $company->is_enable_login = 1;
            $company->activated_at = now();
            $company->save();

            $this->logStatusChange($company, $previousStatus, 'active', 'Company reactivated by admin', Auth::id());

            ToastMagic::success('Company reactivated successfully.');
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Company reactivation failed: ' . $e->getMessage());
            ToastMagic::error('Reactivation failed: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Extend trial period
     */
    public function extendTrial(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $validator = \Validator::make($request->all(), [
            'days' => 'required|integer|min:1|max:90',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $days = (int) $request->days;

            // Extend from current trial end or from now if expired
            $currentEnd = $company->trial_ends_at ? Carbon::parse($company->trial_ends_at) : now();
            $newEnd = $currentEnd->isPast() ? now()->addDays($days) : $currentEnd->addDays($days);

            $company->trial_ends_at = $newEnd;
            $company->company_status = 'trial';
            $company->current_billing_end = $newEnd;
            $company->is_enable_login = 1;
            $company->deactivation_reason = null;
            $company->save();

            $this->logStatusChange($company, $company->company_status, 'trial', "Trial extended by {$days} days", Auth::id());

            ToastMagic::success("Trial extended by {$days} days. New end date: " . $newEnd->format('M d, Y'));
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Trial extension failed: ' . $e->getMessage());
            ToastMagic::error('Failed to extend trial: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * View company status history
     */
    public function companyStatusHistory($id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $company = User::with(['statusLogs' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }, 'statusLogs.changedByUser', 'currentPlan'])->findOrFail($id);

        $invoices = PlanInvoice::where('company_id', $id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('user.status_history', compact('company', 'invoices'));
    }

    /**
     * Update company plan
     */
    public function updateCompanyPlan(Request $request, $id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $validator = \Validator::make($request->all(), [
            'plan_id' => 'required|exists:plans,id',
        ]);

        if ($validator->fails()) {
            ToastMagic::error($validator->errors()->first());
            return redirect()->back();
        }

        try {
            $company = User::findOrFail($id);
            $oldPlan = Plan::find($company->plan);
            $newPlan = Plan::findOrFail($request->plan_id);

            $company->plan = $newPlan->id;
            $company->save();

            $this->logStatusChange(
                $company,
                $company->company_status,
                $company->company_status,
                "Plan changed from " . ($oldPlan ? $oldPlan->name : 'None') . " to " . $newPlan->name,
                Auth::id()
            );

            ToastMagic::success('Company plan updated to: ' . $newPlan->name);
            return redirect()->back();
        } catch (\Exception $e) {
            Log::error('Plan update failed: ' . $e->getMessage());
            ToastMagic::error('Failed to update plan: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Management Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Generate initial invoice for a company
     */
    protected function generateInitialInvoice(User $company, Plan $plan)
    {
        $invoiceNumber = $this->generateInvoiceNumber();

        $items = [];
        $subtotal = 0;

        // Add initial setup fee if exists
        if (($plan->initial_fee ?? 0) > 0) {
            $items[] = [
                'description' => 'Initial Setup Fee',
                'quantity' => 1,
                'unit_price' => $plan->initial_fee,
                'amount' => $plan->initial_fee,
                'type' => 'setup',
            ];
            $subtotal += $plan->initial_fee;
        }

        // Add first month fee
        if ($plan->isFixed()) {
            $items[] = [
                'description' => 'First Month Subscription - ' . $plan->name,
                'quantity' => 1,
                'unit_price' => $plan->price,
                'amount' => $plan->price,
                'type' => 'subscription',
            ];
            $subtotal += $plan->price;
        } else {
            // For hybrid plans, add minimum first month
            $minFee = $plan->getMinimumMonthlyFee();
            $items[] = [
                'description' => 'First Month Minimum Fee - ' . $plan->name,
                'quantity' => 1,
                'unit_price' => $minFee,
                'amount' => $minFee,
                'type' => 'subscription',
            ];
            $subtotal += $minFee;
        }

        $invoice = PlanInvoice::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'invoice_number' => $invoiceNumber,
            'invoice_type' => 'initial',
            'billing_period_start' => now(),
            'billing_period_end' => now()->addDays(30),
            'subtotal' => $subtotal,
            'tax_amount' => 0,
            'total_amount' => $subtotal,
            'amount_paid' => 0,
            'balance' => $subtotal,
            'status' => 'pending',
            'due_date' => now()->addDays($plan->grace_period_days ?? 7),
            'breakdown' => $items,
            'notes' => 'Initial setup invoice - Welcome to ' . config('app.name'),
        ]);

        $company->initial_invoice_generated = true;
        $company->initial_setup_fee = $subtotal;
        $company->total_invoices_generated = ($company->total_invoices_generated ?? 0) + 1;
        $company->unpaid_invoices_count = ($company->unpaid_invoices_count ?? 0) + 1;
        $company->total_outstanding_balance = ($company->total_outstanding_balance ?? 0) + $subtotal;
        $company->save();

        return $invoice;
    }

    /**
     * Generate unique invoice number
     */
    protected function generateInvoiceNumber()
    {
        $prefix = 'INV';
        $year = date('Y');
        $month = date('m');

        $lastInvoice = PlanInvoice::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $lastInvoice ? (intval(substr($lastInvoice->invoice_number, -5)) + 1) : 1;

        return $prefix . $year . $month . str_pad($sequence, 5, '0', STR_PAD_LEFT);
    }

  /**
 * Create custom invoice for company
 */
public function createCustomInvoice(Request $request, $id)
{
    if (Auth::user()->type !== 'super admin') {
        return response()->json(['success' => false, 'message' => 'Permission denied']);
    }

    $validator = \Validator::make($request->all(), [
        'items' => 'required|array|min:1',
        'items.*.description' => 'required|string',
        'items.*.quantity' => 'required|numeric|min:1',
        'items.*.unit_price' => 'required|numeric|min:0',
        'description' => 'nullable|string',
        'due_days' => 'nullable|integer|min:1',
    ]);

    if ($validator->fails()) {
        return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
    }

    try {
        $company = User::findOrFail($id);

        $items = [];
        $subtotal = 0;

        foreach ($request->items as $item) {
            $quantity = (int) ($item['quantity'] ?? 1);
            $unitPrice = (float) ($item['unit_price'] ?? 0);
            $amount = $quantity * $unitPrice;
            
            $items[] = [
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'amount' => $amount,
                'type' => 'custom',
            ];
            $subtotal += $amount;
        }

        $invoiceNumber = $this->generateInvoiceNumber();
        $dueDays = (int) ($request->due_days ?? 7);  // Cast to integer!

        $invoice = PlanInvoice::create([
            'company_id' => $company->id,
            'plan_id' => $company->plan,
            'invoice_number' => $invoiceNumber,
            'invoice_type' => 'custom',
            'is_custom' => true,
            'custom_description' => $request->description,
            'custom_items' => $items,
            'billing_period_start' => now(),
            'billing_period_end' => now(),
            'subtotal' => $subtotal,
            'tax_amount' => 0,
            'total_amount' => $subtotal,
            'amount_paid' => 0,
            'balance' => $subtotal,
            'status' => 'pending',
            'due_date' => now()->addDays($dueDays),  // Now receives integer
            'breakdown' => $items,
            'notes' => $request->description,
        ]);

        // Update company stats
        $company->total_invoices_generated = (int) ($company->total_invoices_generated ?? 0) + 1;
        $company->unpaid_invoices_count = (int) ($company->unpaid_invoices_count ?? 0) + 1;
        $company->total_outstanding_balance = (float) ($company->total_outstanding_balance ?? 0) + $subtotal;
        $company->save();

        return response()->json([ 
            'success' => true,
            'message' => 'Custom invoice created successfully',
            'invoice' => $invoice
        ]);
    } catch (\Exception $e) {
        \Log::error('Custom invoice creation failed: ' . $e->getMessage());
        return response()->json(['success' => false, 'message' => $e->getMessage()]);
    }
}

    /**
     * View company invoices
     */
    public function companyInvoices($id)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $company = User::with('currentPlan')->findOrFail($id);
        $invoices = PlanInvoice::where('company_id', $id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $stats = [
            'total' => PlanInvoice::where('company_id', $id)->count(),
            'pending' => PlanInvoice::where('company_id', $id)->where('status', 'pending')->count(),
            'overdue' => PlanInvoice::where('company_id', $id)->where('status', 'overdue')->count(),
            'paid' => PlanInvoice::where('company_id', $id)->where('status', 'paid')->count(),
            'total_billed' => PlanInvoice::where('company_id', $id)->sum('total_amount'),
            'total_paid' => PlanInvoice::where('company_id', $id)->sum('amount_paid'),
            'outstanding' => PlanInvoice::where('company_id', $id)->whereIn('status', ['pending', 'overdue'])->sum('balance'),
        ];

        return view('user.invoices', compact('company', 'invoices', 'stats'));
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Log company status change
     */
    protected function logStatusChange(User $company, ?string $from, string $to, string $reason, int $changedBy = null)
    {
        CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by' => $changedBy ?? Auth::id(),
        ]);
    }

    /**
     * Update company invoice statistics
     */
    protected function updateCompanyInvoiceStats(User $company)
    {
        $company->unpaid_invoices_count = PlanInvoice::where('company_id', $company->id)
            ->whereIn('status', ['pending', 'overdue'])
            ->count();

        $company->total_outstanding_balance = PlanInvoice::where('company_id', $company->id)
            ->whereIn('status', ['pending', 'overdue'])
            ->sum('balance');

        $company->total_invoices_generated = PlanInvoice::where('company_id', $company->id)->count();

        $company->save();
    }

    /*
    |--------------------------------------------------------------------------
    | API Methods for AJAX calls
    |--------------------------------------------------------------------------
    */

    /**
     * Get company details via AJAX
     */
    public function getCompanyDetails($id)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied']);
        }

        try {
            $company = User::with('currentPlan')->findOrFail($id);

            $data = [
                'id' => $company->id,
                'name' => $company->name,
                'email' => $company->email,
                'company_id' => $company->company_id,
                'status' => $company->company_status,
                'plan' => $company->currentPlan ? $company->currentPlan->name : 'None',
                'trial_ends_at' => $company->trial_ends_at ? Carbon::parse($company->trial_ends_at)->format('M d, Y') : null,
                'trial_days_left' => $company->trial_ends_at ? max(0, now()->diffInDays(Carbon::parse($company->trial_ends_at), false)) : 0,
                'total_invoices' => $company->total_invoices_generated ?? 0,
                'unpaid_invoices' => $company->unpaid_invoices_count ?? 0,
                'outstanding_balance' => $company->total_outstanding_balance ?? 0,
                'created_at' => $company->created_at->format('M d, Y'),
            ];

            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Bulk action on companies
     */
    public function bulkAction(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            return response()->json(['success' => false, 'message' => 'Permission denied']);
        }

        $validator = \Validator::make($request->all(), [
            'action' => 'required|in:activate,suspend,deactivate',
            'company_ids' => 'required|array|min:1',
            'company_ids.*' => 'exists:users,id',
            'reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        $action = $request->action;
        $companyIds = $request->company_ids;
        $reason = $request->reason ?? "Bulk {$action} by admin";

        $success = 0;
        $failed = 0;

        foreach ($companyIds as $id) {
            try {
                $company = User::find($id);
                if (!$company || $company->type !== 'company') {
                    $failed++;
                    continue;
                }

                $previousStatus = $company->company_status;

                switch ($action) {
                    case 'activate':
                        $company->company_status = 'active';
                        $company->is_enable_login = 1;
                        $company->deactivation_reason = null;
                        break;
                    case 'suspend':
                        $company->company_status = 'suspended';
                        $company->deactivation_reason = $reason;
                        break;
                    case 'deactivate':
                        $company->company_status = 'deactivated';
                        $company->deactivated_at = now();
                        $company->is_enable_login = 0;
                        $company->deactivation_reason = $reason;
                        break;
                }

                $company->save();
                $this->logStatusChange($company, $previousStatus, $company->company_status, $reason, Auth::id());
                $success++;
            } catch (\Exception $e) {
                Log::error("Bulk action failed for company {$id}: " . $e->getMessage());
                $failed++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "{$success} companies updated, {$failed} failed",
            'updated' => $success,
            'failed' => $failed
        ]);
    }


/*
|--------------------------------------------------------------------------
| Account Settings - Email Change with OTP
|--------------------------------------------------------------------------
*/

/**
 * Send OTP for email change
 */
public function sendEmailChangeOtp(Request $request)
{
    $validator = \Validator::make($request->all(), [
        'new_email' => 'required|email|unique:users,email',
        'password' => 'required',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $user = Auth::user();

    // Verify current password
    if (!Hash::check($request->password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'Current password is incorrect'
        ], 422);
    }

    // Check cooldown
    $cooldownKey = "email_change_cooldown:{$user->id}";
    if (Cache::has($cooldownKey)) {
        $remainingSeconds = Cache::get($cooldownKey) - time();
        if ($remainingSeconds > 0) {
            return response()->json([
                'success' => false,
                'message' => "Please wait {$remainingSeconds} seconds before requesting another code"
            ], 429);
        }
    }

    // Generate 6-digit OTP
    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Store OTP in cache (15 minutes)
    $otpKey = "email_change_otp:{$user->id}";
    Cache::put($otpKey, [
        'otp' => $otp,
        'new_email' => $request->new_email,
        'attempts' => 0,
        'created_at' => now()->toISOString(),
    ], 900);

    // Set cooldown (60 seconds)
    Cache::put($cooldownKey, time() + 60, 60);

    // Send OTP to NEW email
    try {
        $this->sendEmailChangeOtpMail($request->new_email, $user->name, $otp);
    } catch (\Exception $e) {
        Log::error('Failed to send email change OTP', [
            'user_id' => $user->id,
            'error' => $e->getMessage()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Failed to send verification code. Please try again.'
        ], 500);
    }

    Log::info('Email change OTP sent', ['user_id' => $user->id, 'new_email' => $request->new_email]);

    return response()->json([
        'success' => true,
        'message' => 'Verification code sent to your new email address'
    ]);
}

/**
 * Verify OTP and change email
 */
public function verifyEmailChangeOtp(Request $request)
{
    $validator = \Validator::make($request->all(), [
        'new_email' => 'required|email',
        'otp' => 'required|digits:6',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $user = Auth::user();
    $otpKey = "email_change_otp:{$user->id}";
    $otpData = Cache::get($otpKey);

    if (!$otpData) {
        return response()->json([
            'success' => false,
            'message' => 'Verification code expired. Please request a new one.'
        ], 422);
    }

    // Check if email matches
    if ($otpData['new_email'] !== $request->new_email) {
        return response()->json([
            'success' => false,
            'message' => 'Email mismatch. Please start again.'
        ], 422);
    }

    // Check attempts
    if ($otpData['attempts'] >= 3) {
        Cache::forget($otpKey);
        return response()->json([
            'success' => false,
            'message' => 'Too many failed attempts. Please request a new code.'
        ], 422);
    }

    // Verify OTP
    $inputOtp = preg_replace('/\D/', '', trim($request->otp));
    if (!hash_equals($otpData['otp'], $inputOtp)) {
        $otpData['attempts']++;
        Cache::put($otpKey, $otpData, 900);
        
        $remaining = 3 - $otpData['attempts'];
        return response()->json([
            'success' => false,
            'message' => "Invalid code. {$remaining} attempt(s) remaining."
        ], 422);
    }

    // Check if email is still available
    if (User::where('email', $request->new_email)->where('id', '!=', $user->id)->exists()) {
        Cache::forget($otpKey);
        return response()->json([
            'success' => false,
            'message' => 'This email is already taken by another account.'
        ], 422);
    }

    // Update email
    $oldEmail = $user->email;
    $user->email = $request->new_email;
    $user->email_verified_at = now(); // Mark as verified immediately
    $user->save();

    // Clear OTP cache
    Cache::forget($otpKey);

    // Send confirmation to old email
    try {
        $this->sendEmailChangedNotification($oldEmail, $user->name, $request->new_email);
    } catch (\Exception $e) {
        Log::warning('Failed to send email change notification', ['error' => $e->getMessage()]);
    }

    Log::info('Email changed successfully', [
        'user_id' => $user->id,
        'old_email' => $oldEmail,
        'new_email' => $request->new_email
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Email changed successfully!'
    ]);
}

/**
 * Resend email change OTP
 */
public function resendEmailChangeOtp(Request $request)
{
    $validator = \Validator::make($request->all(), [
        'new_email' => 'required|email',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $user = Auth::user();

    // Check cooldown
    $cooldownKey = "email_change_cooldown:{$user->id}";
    if (Cache::has($cooldownKey)) {
        $remainingSeconds = Cache::get($cooldownKey) - time();
        if ($remainingSeconds > 0) {
            return response()->json([
                'success' => false,
                'message' => "Please wait {$remainingSeconds} seconds",
                'retry_after' => $remainingSeconds
            ], 429);
        }
    }

    // Generate new OTP
    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Store new OTP
    $otpKey = "email_change_otp:{$user->id}";
    Cache::put($otpKey, [
        'otp' => $otp,
        'new_email' => $request->new_email,
        'attempts' => 0,
        'created_at' => now()->toISOString(),
    ], 900);

    // Set cooldown
    Cache::put($cooldownKey, time() + 60, 60);

    // Send OTP
    try {
        $this->sendEmailChangeOtpMail($request->new_email, $user->name, $otp);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to send verification code'
        ], 500);
    }

    return response()->json([
        'success' => true,
        'message' => 'Verification code resent'
    ]);
}

/**
 * Send email change OTP mail
 */
private function sendEmailChangeOtpMail(string $email, string $name, string $otp): void
{
    $appName = config('app.name', 'RadiAX ISP');
    $settings = Utility::settingsById(1);

    config([
        'mail.default' => $settings['mail_driver'] ?? 'smtp',
        'mail.mailers.smtp.host' => $settings['mail_host'] ?? env('MAIL_HOST'),
        'mail.mailers.smtp.port' => $settings['mail_port'] ?? env('MAIL_PORT'),
        'mail.mailers.smtp.username' => $settings['mail_username'] ?? env('MAIL_USERNAME'),
        'mail.mailers.smtp.password' => $settings['mail_password'] ?? env('MAIL_PASSWORD'),
        'mail.mailers.smtp.encryption' => $settings['mail_encryption'] ?? env('MAIL_ENCRYPTION'),
        'mail.from.address' => $settings['mail_from_address'] ?? env('MAIL_FROM_ADDRESS'),
        'mail.from.name' => $settings['mail_from_name'] ?? env('MAIL_FROM_NAME', $appName),
    ]);

    $subject = "Email Change Verification - {$appName}";
    
    $htmlContent = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <title>Email Verification</title>
    </head>
    <body style='margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f5;'>
        <table role='presentation' style='width: 100%; border-collapse: collapse;'>
            <tr>
                <td align='center' style='padding: 40px 0;'>
                    <table style='width: 100%; max-width: 600px; background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);'>
                        <tr>
                            <td style='padding: 40px 40px 20px; text-align: center; border-bottom: 1px solid #e4e4e7;'>
                                <h1 style='margin: 0; font-size: 24px; color: #18181b;'>{$appName}</h1>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding: 40px;'>
                                <h2 style='margin: 0 0 16px; font-size: 20px; color: #18181b;'>Email Change Verification</h2>
                                <p style='margin: 0 0 24px; color: #52525b;'>Hi {$name},</p>
                                <p style='margin: 0 0 24px; color: #52525b;'>You requested to change your email address. Use this verification code to confirm:</p>
                                <div style='background-color: #f4f4f5; border-radius: 8px; padding: 24px; text-align: center; margin: 0 0 24px;'>
                                    <p style='margin: 0 0 8px; font-size: 13px; color: #71717a;'>VERIFICATION CODE</p>
                                    <p style='margin: 0; font-size: 36px; font-weight: 700; color: #18181b; letter-spacing: 8px; font-family: monospace;'>{$otp}</p>
                                </div>
                                <p style='margin: 0 0 24px; font-size: 14px; color: #71717a;'>This code expires in <strong>15 minutes</strong>.</p>
                                <div style='background-color: #fef3c7; border-left: 4px solid #f59e0b; padding: 16px; border-radius: 0 8px 8px 0;'>
                                    <p style='margin: 0; font-size: 14px; color: #92400e;'><strong>Security Notice:</strong> If you didn't request this change, please ignore this email.</p>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td style='padding: 24px 40px; background-color: #f9fafb; border-top: 1px solid #e4e4e7; border-radius: 0 0 12px 12px;'>
                                <p style='margin: 0; font-size: 13px; color: #71717a; text-align: center;'>This is an automated message from {$appName}.</p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    Mail::send([], [], function ($message) use ($email, $name, $subject, $htmlContent) {
        $message->to($email, $name)
            ->subject($subject)
            ->html($htmlContent);
    });
}

/**
 * Send email changed notification to old email
 */
private function sendEmailChangedNotification(string $oldEmail, string $name, string $newEmail): void
{
    $appName = config('app.name', 'RadiAX ISP');
    $settings = Utility::settingsById(1);

    config([
        'mail.default' => $settings['mail_driver'] ?? 'smtp',
        'mail.mailers.smtp.host' => $settings['mail_host'] ?? env('MAIL_HOST'),
        'mail.mailers.smtp.port' => $settings['mail_port'] ?? env('MAIL_PORT'),
        'mail.mailers.smtp.username' => $settings['mail_username'] ?? env('MAIL_USERNAME'),
        'mail.mailers.smtp.password' => $settings['mail_password'] ?? env('MAIL_PASSWORD'),
        'mail.mailers.smtp.encryption' => $settings['mail_encryption'] ?? env('MAIL_ENCRYPTION'),
        'mail.from.address' => $settings['mail_from_address'] ?? env('MAIL_FROM_ADDRESS'),
        'mail.from.name' => $settings['mail_from_name'] ?? env('MAIL_FROM_NAME', $appName),
    ]);

    $subject = "Email Address Changed - {$appName}";
    
    $htmlContent = "
    <!DOCTYPE html>
    <html>
    <body style='font-family: Arial, sans-serif; background-color: #f4f4f5; padding: 40px 0;'>
        <table style='width: 100%; max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px;'>
            <tr>
                <td style='padding: 40px;'>
                    <h2 style='color: #18181b;'>Email Address Changed</h2>
                    <p style='color: #52525b;'>Hi {$name},</p>
                    <p style='color: #52525b;'>Your email address has been changed from <strong>{$oldEmail}</strong> to <strong>{$newEmail}</strong>.</p>
                    <p style='color: #52525b;'>Time: " . now()->format('Y-m-d H:i:s') . "</p>
                    <div style='background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 16px; margin: 20px 0;'>
                        <p style='margin: 0; color: #991b1b;'><strong>Didn't make this change?</strong><br>Contact support immediately as your account may have been compromised.</p>
                    </div>
                    <p style='color: #71717a; font-size: 13px;'>- {$appName}</p>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    Mail::send([], [], function ($message) use ($oldEmail, $name, $subject, $htmlContent) {
        $message->to($oldEmail, $name)
            ->subject($subject)
            ->html($htmlContent);
    });
}

/*
|--------------------------------------------------------------------------
| Account Settings - Password Change (AJAX)
|--------------------------------------------------------------------------
*/

/**
 * Change password via AJAX
 */
public function changePasswordAjax(Request $request)
{
    $validator = \Validator::make($request->all(), [
        'current_password' => 'required',
        'password' => [
            'required',
            'string',
            'min:8',
            'confirmed',
            'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]/',
        ],
    ], [
        'password.regex' => 'Password must contain uppercase, lowercase, number, and special character',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => $validator->errors()->first()
        ], 422);
    }

    $user = Auth::user();

    // Verify current password
    if (!Hash::check($request->current_password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'Current password is incorrect'
        ], 422);
    }

    // Check if new password is same as old
    if (Hash::check($request->password, $user->password)) {
        return response()->json([
            'success' => false,
            'message' => 'New password must be different from current password'
        ], 422);
    }

    // Update password
    $user->password = Hash::make($request->password);
    $user->password_changed_at = now();
    $user->save();

    // Send notification email
    try {
        $this->sendPasswordChangedNotification($user);
    } catch (\Exception $e) {
        Log::warning('Failed to send password change notification', ['error' => $e->getMessage()]);
    }

    Log::info('Password changed successfully', ['user_id' => $user->id]);

    return response()->json([
        'success' => true,
        'message' => 'Password changed successfully!'
    ]);
}

/**
 * Send password changed notification
 */
private function sendPasswordChangedNotification(User $user): void
{
    $appName = config('app.name', 'RadiAX ISP');
    $settings = Utility::settingsById(1);

    config([
        'mail.default' => $settings['mail_driver'] ?? 'smtp',
        'mail.mailers.smtp.host' => $settings['mail_host'] ?? env('MAIL_HOST'),
        'mail.mailers.smtp.port' => $settings['mail_port'] ?? env('MAIL_PORT'),
        'mail.mailers.smtp.username' => $settings['mail_username'] ?? env('MAIL_USERNAME'),
        'mail.mailers.smtp.password' => $settings['mail_password'] ?? env('MAIL_PASSWORD'),
        'mail.mailers.smtp.encryption' => $settings['mail_encryption'] ?? env('MAIL_ENCRYPTION'),
        'mail.from.address' => $settings['mail_from_address'] ?? env('MAIL_FROM_ADDRESS'),
        'mail.from.name' => $settings['mail_from_name'] ?? env('MAIL_FROM_NAME', $appName),
    ]);

    $subject = "Password Changed - {$appName}";
    
    $htmlContent = "
    <!DOCTYPE html>
    <html>
    <body style='font-family: Arial, sans-serif; background-color: #f4f4f5; padding: 40px 0;'>
        <table style='width: 100%; max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px;'>
            <tr>
                <td style='padding: 40px; text-align: center;'>
                    <div style='width: 64px; height: 64px; margin: 0 auto 20px; background-color: #dcfce7; border-radius: 50%; line-height: 64px;'>
                        <span style='font-size: 32px;'>?</span>
                    </div>
                    <h2 style='color: #18181b;'>Password Changed Successfully</h2>
                    <p style='color: #52525b;'>Hi {$user->name},</p>
                    <p style='color: #52525b;'>Your password was changed on " . now()->format('Y-m-d H:i:s') . "</p>
                    <div style='background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 16px; margin: 20px 0; text-align: left;'>
                        <p style='margin: 0; color: #991b1b;'><strong>Didn't change your password?</strong><br>Contact support immediately as your account may have been compromised.</p>
                    </div>
                    <p style='color: #71717a; font-size: 13px;'>- {$appName}</p>
                </td>
            </tr>
        </table>
    </body>
    </html>";

    Mail::send([], [], function ($message) use ($user, $subject, $htmlContent) {
        $message->to($user->email, $user->name)
            ->subject($subject)
            ->html($htmlContent);
    });
}
    /**
     * Export companies list
     */
    public function export(Request $request)
    {
        if (Auth::user()->type !== 'super admin') {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        $companies = User::where('type', 'company')
            ->with('currentPlan')
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'companies_export_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () use ($companies) {
            $file = fopen('php://output', 'w');

            // Header row
            fputcsv($file, [
                'Company ID',
                'Name',
                'Email',
                'Phone',
                'Owner',
                'Location',
                'Plan',
                'Status',
                'Trial Ends',
                'Total Invoices',
                'Unpaid Invoices',
                'Outstanding Balance',
                'Created At'
            ]);

            // Data rows
            foreach ($companies as $company) {
                fputcsv($file, [
                    $company->company_id,
                    $company->name,
                    $company->email,
                    $company->phone_number,
                    $company->owner,
                    $company->location,
                    $company->currentPlan ? $company->currentPlan->name : 'None',
                    ucfirst($company->company_status ?? 'active'),
                    $company->trial_ends_at ? Carbon::parse($company->trial_ends_at)->format('Y-m-d') : '',
                    $company->total_invoices_generated ?? 0,
                    $company->unpaid_invoices_count ?? 0,
                    $company->total_outstanding_balance ?? 0,
                    $company->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}