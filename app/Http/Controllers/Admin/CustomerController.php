<?php

namespace App\Http\Controllers\Admin;

use App\Support\ReportSchema;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\Package;
use App\Services\MikroTik\ClientConnection;
use App\Services\MikroTik\MikroTikException;
use App\Models\Router;
use App\Models\Zone;
use App\Models\Reseller;
use App\Models\Branch;
use App\Models\SubZone;
use App\Models\OltDevice;
use App\Services\Billing\BillingEngine;
use App\Services\MikroTik\ProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class CustomerController extends Controller
{
    public function __construct(
        protected ProvisioningService $mikrotik,
        protected BillingEngine $billing
    ) {}

    public function index(Request $request)
    {
        $pending = in_array($request->status, ['pending', 'pending_activation'], true);
        $customers = \App\Support\BillingAccounts::page($request);

        return view('admin.customers.index', [
            'pending' => $pending,
            'olts' => OltDevice::orderBy('name')->get(),
            'ports' => Customer::whereNotNull('pon_port')->where('pon_port', '!=', '')->distinct()->orderBy('pon_port')->pluck('pon_port'),
            'subZones' => SubZone::orderBy('name')->get(),
            'customers' => $customers,
            'routers' => Router::orderBy('name')->get(),
            'packages' => Package::orderBy('name')->get(),
            'zones' => Zone::orderBy('name')->get(),
            'resellers' => Reseller::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        $user = auth()->user();
        $packages = Package::where('is_active', true)->with('routerProfile');
        $zones = Zone::with('branches.subZones');
        $routers = Router::where('is_enabled', true);
        $prices = collect();
        if ($user->isAccountReseller()) {
            $prices = DB::table('package_user')->where('user_id', $user->id)->pluck('sell_price', 'package_id');
            $packages->whereKey($prices->keys()->all());
            $routers->whereIn('id', (clone $packages)->select('router_id'));
            $zones->whereIn('id', DB::table('user_zone')->where('user_id', $user->id)->select('zone_id'));
        }

        return view('admin.customers.create', [
            'prices' => $prices,
            'routers' => $routers->orderBy('name')->get(),
            'packages' => $packages->orderBy('name')->get(),
            'zones' => $zones->orderBy('name')->get(),
            'resellers' => $user->isAccountReseller() ? collect() : Reseller::where('is_active', true)->orderBy('name')->get(),
            'olts' => OltDevice::where('is_enabled', true)->orderBy('name')->get(),
        ]);
    }

    private function ensureReusablePppoeUsername(): void
    {
        // FTP upgrades may skip Artisan. Keep MySQL DDL outside the billing transaction.
        if (Schema::hasIndex('customers', 'customers_pppoe_username_unique', 'unique')) {
            Cache::store('file')->lock('upgrade-customer-pppoe-index', 120)->block(30, function (): void {
                (require database_path('migrations/2026_12_26_062000_allow_repeated_pppoe_usernames.php'))->up();
            });
        }
    }

    public function store(Request $request)
    {
        ReportSchema::ensure();
        $data = $this->validated($request);
        $request->validate(['mode'=>'required|in:new,only','portal_password'=>'nullable|string|max:72']);
        $only = $request->input('mode') === 'only';
        $plan = Package::whereKey($data['package_id'])->where('router_id',$data['router_id'])->where('is_active',true)->first();
        if (!$plan) {
            return back()->withInput()->withErrors(['package_id'=>'Choose an active package on the selected router.']);
        }
        $data['connection_type'] = $plan->connection_type;
        $data['monthly_bill'] ??= $plan->monthly_price;

        $data['customer_id'] = 'CUST-' . strtoupper(\Illuminate\Support\Str::random(3)) . str_pad((string) (Customer::withTrashed()->max('id') + 1), 5, '0', STR_PAD_LEFT);
        $data['portal_password'] = Hash::make($request->input('portal_password') ?: \Illuminate\Support\Str::random(32));
        $data['status'] = 'pending_activation';
        $data['provisioning_status'] = 'pending';
        $data['expiration_date'] = Package::calendarNow()->toDateString();
        $data['registration_date'] = $data['registration_date'] ?? now()->toDateString();

        $this->ensureReusablePppoeUsername();
        $customer = DB::transaction(function () use ($data, $only) {
            $user = auth()->user();
            if ($user->isAccountReseller()) {
                $user = \App\Models\User::lockForUpdate()->findOrFail($user->id);
                $price = DB::table('package_user')->where(['user_id' => $user->id, 'package_id' => $data['package_id']])
                    ->lockForUpdate()->value('sell_price');
                abort_if($price === null, 403);
                if (!DB::table('user_zone')->where(['user_id' => $user->id, 'zone_id' => $data['zone_id'] ?? null])->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['zone_id' => 'Choose an assigned zone.']);
                }
                $data['reseller_id'] = null;
                $data['pop_user_id'] = $user->id;
                if (!$only) {
                    $balance = round($user->balance - $price, 2);
                    if ($balance < $user->credit_limit) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['package_id' => 'Insufficient balance for this package.']);
                    }
                    $user->forceFill(['balance' => $balance])->save();
                    DB::table('user_balance_entries')->insert([
                        'user_id' => $user->id, 'actor_id' => $user->id, 'reference' => (string) \Illuminate\Support\Str::uuid(),
                        'action' => 'debit', 'method' => 'activation', 'amount' => $price, 'balance_after' => $balance,
                        'remarks' => 'Create New '.$data['customer_id'].' / '.$data['pppoe_username'], 'created_at' => now(),
                    ]);
                }
            }
            $customer = Customer::create($data);
            if (!$only) {
                $sale = $this->billing->renewCustomer($customer, ['amount'=>$customer->monthly_bill], true);
                if (isset($price)) {
                    $sale['payment']->forceFill(['pop_debit'=>$price])->save();
                }
            }
            return $customer;
        });

        if ($only && \App\Models\RouterProfile::expiredFor($customer)) {
            try {
                $result = $this->mikrotik->provisionCustomer($customer);
                $customer->update(['provisioning_status' => $result['ok'] ? 'provisioned' : 'failed']);
            } catch (\Throwable $e) {
                report($e);
                $customer->update(['provisioning_status' => 'failed']);
            }
            if ($customer->provisioning_status === 'failed') {
                session()->flash('error', 'Pending account saved. MikroTik provisioning failed and will be retried.');
            }
        }
        return redirect()->route($request->user()->managed_access && $request->user()->isAccountReseller() ? 'admin.operator' : 'admin.customers.index', $only ? ['status'=>'pending_activation'] : [])
            ->with('success', $only ? 'Client added to Pending Accounts.' : 'Client created and recharged for one month.');
    }

    public function renewPending(Request $request)
    {
        $data = $request->validate(['ids'=>'required|array|min:1|max:100','ids.*'=>'required|integer|distinct|exists:customers,id']);
        $count = DB::transaction(function () use ($data) {
            $customers = Customer::whereKey($data['ids'])->where('status','pending_activation')->orderBy('id')->lockForUpdate()->get();
            foreach ($customers as $customer) {
                $this->billing->renewCustomer($customer, ['amount'=>(float) $customer->monthly_bill ?: $customer->package->monthly_price], true);
            }
            return $customers->count();
        });
        return redirect()->route('admin.customers.index')->with('success', "Renewed {$count} pending accounts.");
    }

    public function show(Customer $customer)
    {
        $customer->load(['router', 'package.routerProfile', 'zone', 'branch', 'subZone', 'reseller', 'olt']);

        $onu = \App\Models\OnuDevice::with('olt')->where('customer_id', $customer->id)->latest('updated_at')->first();
        if (!$onu && $customer->onu_serial) {
            $onu = \App\Models\OnuDevice::with('olt')->whereNull('customer_id')
                ->where('serial_number', $customer->onu_serial)
                ->when($customer->olt_id, fn ($q, $id) => $q->where('olt_id', $id))->first();
        }

        return view('admin.customers.show', [
            'onu' => $onu,
            'owner' => ($customer->pop_user_id ? \App\Models\User::find($customer->pop_user_id)?->name : null)
                ?? $customer->reseller?->name
                ?? \App\Models\User::whereHas('roles', fn ($q) => $q->where('name','super-admin'))->oldest('id')->value('name'),
            'wallet' => $customer->transactions()->with('payment')->where(function ($query) {
                $query->where('category','recharge')->orWhere(fn ($q) => $q->where('category','renewal')->where('type','debit'));
            })->latest('id')->paginate(20, ['*'], 'wallet_page')->withQueryString()->fragment('client-history'),
            'lastCaller' => $customer->sessions()->whereNotNull('mac_address')->latest('id')->value('mac_address'),
            'macHistory' => $customer->sessions()->whereNotNull('mac_address')->latest('id')
                ->paginate(20, ['*'], 'mac_page')->withQueryString()->fragment('client-history'),
            'activeSession' => $customer->sessions()->active()->whereNull('disconnected_at')->latest('connected_at')->first(),
            'lastLogout' => $customer->sessions()->whereNotNull('disconnected_at')->latest('disconnected_at')->first()?->disconnected_at,
            'customer' => $customer,
            'invoices' => $customer->invoices()->with('payments.collector')
                ->when(request()->filled('invoice_search'), function ($query) {
                    $term = '%'.request()->string('invoice_search')->trim().'%';
                    $query->where(function ($filter) use ($term) {
                        $filter->where('invoice_number', 'like', $term)
                            ->orWhere('notes', 'like', $term)
                            ->orWhere('status', 'like', $term)
                            ->orWhere('total_amount', 'like', $term)
                            ->orWhere('created_at', 'like', $term)
                            ->orWhere('service_expires_at', 'like', $term)
                            ->orWhereHas('payments', fn ($p) => $p->where('payment_method', 'like', $term)
                                ->orWhere('notes', 'like', $term)
                                ->orWhereHas('collector', fn ($u) => $u->where('name', 'like', $term)));
                    });
                })->latest('id')->paginate(in_array(request()->integer('entries'), [10,25,50,100], true)
                    ? request()->integer('entries') : 10, ['*'], 'invoice_page')->withQueryString()->fragment('client-history'),
            'payments' => $customer->payments()->latest()->limit(20)->get(),
            'transactions' => $customer->transactions()->latest()->limit(20)->get(),
            'sessions' => $customer->sessions()->latest('connected_at')->limit(20)->get(),
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', array_merge($this->create()->getData(), ['customer' => $customer]));
    }

    public function update(Request $request, Customer $customer)
    {
        ReportSchema::ensure();
        $data = $this->validated($request);
        if ($request->filled('portal_password')) {
            abort_unless($request->user()->hasAnyRole(['admin', 'super-admin']), 403);
            $request->validate(['portal_password' => 'string|min:8|max:72']);
            $data['portal_password'] = Hash::make($request->input('portal_password'));
        }
        $this->ensureReusablePppoeUsername();
        if (!$request->filled('pppoe_password')) {
            unset($data['pppoe_password']);
        }
        try {
            $this->saveAccount($customer, $data, $request->boolean('sync_credentials'));
        } catch (MikroTikException $error) {
            return back()->with('error', $error->getMessage());
        }

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer updated.');
    }

    private function saveAccount(Customer $customer, array $data, bool $forcePassword = false): void
    {
        DB::transaction(function () use ($customer, $data, $forcePassword) {
            $account = Customer::lockForUpdate()->findOrFail($customer->id);
            $account->fill($data);
            $sync = $account->connection_type === 'pppoe'
                && ($forcePassword || $account->isDirty(['pppoe_username', 'pppoe_password']));
            if ($sync && $account->isDirty('router_id')) {
                throw new MikroTikException('Change the router separately from PPPoE credentials.');
            }
            $account->saveOrFail();
            if ($sync) {
                app(ClientConnection::class)->updateCredentials($account, $forcePassword || $account->wasChanged('pppoe_password'));
            }
        });
    }

    // ---- Router-facing actions ----

    public function activate(Customer $customer)
    {
        abort_if($customer->status === 'pending_activation', 409, 'Use Bulk Renew to activate a pending account.');
        $res = $this->mikrotik->provisionCustomer($customer);

        $customer->update([
            'status' => ($res['ok'] ?? false) ? 'active' : $customer->status,
            'provisioning_status' => ($res['ok'] ?? false) ? 'provisioned' : (($res['queued'] ?? false) ? 'queued' : 'failed'),
            'activation_date' => $customer->activation_date ?? now()->toDateString(),
        ]);

        return back()->with(
            ($res['ok'] ?? false) ? 'success' : 'error',
            $res['message'] ?? 'Provisioning attempted.'
        );
    }

    public function suspend(Customer $customer)
    {
        $result = DB::transaction(function () use ($customer) {
            $account = Customer::lockForUpdate()->findOrFail($customer->id);
            abort_unless(in_array($account->status, ['active', 'online', 'offline', 'expired'], true), 409);
            if (!\App\Models\RouterProfile::expiredFor($account)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['profile' => 'Configure an expired profile for this router first.']);
            }
            $account->status_before_suspension = $account->status;
            $account->suspended_at = Package::calendarNow()->toDateTimeString();
            $account->status = 'suspended';
            $account->save();

            return $account;
        });

        if (!$this->applyProfile($result)) {
            return back()->with('error', 'Suspended in billing. Router profile or disconnect pending retry.');
        }

        return back()->with('success', 'Account suspended.');
    }

    public function unsuspend(Customer $customer)
    {
        $account = DB::transaction(function () use ($customer) {
            $account = Customer::lockForUpdate()->findOrFail($customer->id);
            abort_unless($account->status === 'suspended', 409);
            $account->status = $account->status_before_suspension ?? 'active';
            if ($account->hasExpiredAt(Package::calendarNow())) {
                $account->status = 'expired';
            }
            $account->suspended_at = null;
            $account->status_before_suspension = null;
            $account->save();

            return $account;
        });

        if ($account->status === 'expired') {
            return back()->with('success', 'Suspension removed. The original subscription has expired.');
        }
        return $this->applyProfile($account)
            ? back()->with('success', 'Account restored.')
            : back()->with('error', 'Suspension removed. Router activation could not be confirmed.');
    }

    private function applyProfile(Customer $account): bool
    {
        $result = $this->mikrotik->provisionCustomer($account);
        if ($result['ok'] ?? false) {
            $result = $this->mikrotik->disconnectSession($account);
        }
        $ok = $result['ok'] ?? false;
        $account->update(['provisioning_status'=>$ok ? 'provisioned' : 'queued']);
        return $ok;
    }

    public function disable(Customer $customer)
    {
        abort_if($customer->status === 'pending_activation', 409, 'Use Bulk Renew to activate a pending account.');
        $customer->update(['status' => 'disabled']);
        $res = $this->mikrotik->disableCustomer($customer);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Customer disabled.');
    }

    public function updateLocation(Request $request, Customer $customer)
    {
        $data = $request->validate(['coordinates' => ['required', 'string', 'max:50']]);
        $parts = array_map('trim', explode(',', $data['coordinates']));
        foreach ([90, 180] as $index => $limit) {
            if (count($parts) !== 2 || strlen($parts[$index]) > 20
                || !preg_match('/^[+-]?\d+(?:\.\d+)?$/D', $parts[$index])
                || abs((float) $parts[$index]) > $limit) {
                return back()->withInput()->withErrors(['coordinates' =>
                    'Enter latitude (-90 to 90), longitude (-180 to 180).']);
            }
        }

        $customer->update(['gps_latitude' => $parts[0], 'gps_longitude' => $parts[1]]);

        return to_route('admin.customers.show', $customer)->with('success', 'Location updated.');
    }

    public function renew(Request $request, Customer $customer)
    {
        abort_if($customer->status === 'pending_activation', 409, 'Use Bulk Renew to activate a pending account.');
        $data = $request->validate([
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string',
            'discount' => 'nullable|numeric|min:0',
            'transaction_reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $res = $this->billing->renewCustomer($customer, $data);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error',
            ($res['ok'] ?? false) ? "Renewed until {$res['new_expiry']}." : 'Renewal failed.');
    }

    public function recharge(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'action'=>'sometimes|in:credit,debit',
            'amount'=>'required|numeric|decimal:0,2|min:0.01|max:99999999',
            'payment_method'=>'required|in:cash,bkash,nagad,rocket,bank_transfer,other',
            'notes'=>'required_with:action|nullable|string|max:500',
            'renew_now'=>'sometimes|boolean|prohibited_if:action,debit',
            'send_sms'=>'sometimes|boolean',
        ]);
        $this->billing->adjustWallet($customer, $data);
        if ($request->boolean('send_sms')) {
            $customer->refresh();
            $request->merge(['message'=>"Balance updated. Current balance BDT {$customer->advance_balance}."]);
            return $this->sendBulkSms($request, new \Illuminate\Database\Eloquent\Collection([$customer]));
        }
        return back()->with('success', 'Balance updated.');
    }

    public function ping(Customer $customer, ClientConnection $connection)
    {
        try {
            return response()->json($connection->ping($customer));
        } catch (MikroTikException $error) {
            return response()->json(['message'=>$error->getMessage()], 503);
        }
    }

    public function traffic(Customer $customer, ClientConnection $connection)
    {
        abort_unless($customer->router && $customer->pppoe_username, 422);
        try {
            $info = $customer->connection_type === 'pppoe' && request()->boolean('info')
                ? $connection->liveInfo($customer) : $connection->traffic($customer);
            return response()->json($info)->header('Cache-Control', 'no-store');
        } catch (MikroTikException) {
            return response()->json(['message'=>'Live counters unavailable. Retrying…'], 503);
        }
    }

    public function mac(Customer $customer, ClientConnection $connection, string $action = 'status')
    {
        abort_unless($customer->connection_type === 'pppoe' && $customer->router && $customer->pppoe_username, 422);
        try {
            $mac = $connection->mac($customer, $action);
            if ($action === 'bind' && $mac !== '') {
                $customer->update(['mac_address'=>$mac]);
            }
            return response()->json(['mac'=>$mac])->header('Cache-Control', 'no-store');
        } catch (MikroTikException $error) {
            return response()->json(['message'=>$error->getMessage()], 503);
        }
    }

    public function disconnect(Customer $customer)
    {
        $res = $this->mikrotik->disconnectSession($customer);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Session disconnect attempted.');
    }

    public function changePackage(Request $request, Customer $customer)
    {
        abort_if($customer->status === 'pending_activation', 409, 'Use Bulk Renew to activate a pending account.');
        $data = $request->validate(['package_id' => 'required|exists:packages,id']);

        $package = Package::with('routerProfile')->findOrFail($data['package_id']);

        if (!$package->routerProfile) {
            return back()->withErrors(['package_id' => 'Selected package has no valid MikroTik profile mapping (profile may have been deleted).']);
        }

        $customer->update([
            'package_id' => $package->id,
            'router_id' => $package->router_id,
            'connection_type' => $package->connection_type,
            'monthly_bill' => $package->monthly_price,
        ]);

        // Reprovision with new profile
        $res = $this->mikrotik->provisionCustomer($customer->fresh());

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Package changed.');
    }

    public function changePassword(Request $request, Customer $customer)
    {
        $data = $request->validate(['pppoe_password' => 'required|string|min:4|max:64']);

        if ($customer->connection_type === 'pppoe') {
            try {
                $this->saveAccount($customer, $data, true);
                return back()->with('success', 'PPPoE password updated on MikroTik.');
            } catch (MikroTikException $error) {
                return back()->with('error', $error->getMessage());
            }
        }
        $customer->update(['pppoe_password' => $data['pppoe_password']]);
        $res = $this->mikrotik->provisionCustomer($customer->fresh());

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Password changed.');
    }

    public function markLeft(Customer $customer)
    {
        abort_if($customer->status === 'pending_activation', 409, 'Use Bulk Renew to activate a pending account.');
        $customer->update(['status' => 'left']);
        $res = $this->mikrotik->disableCustomer($customer);
        $this->mikrotik->disconnectSession($customer);

        return back()->with('success', 'Customer marked as left. Financial records preserved.');
    }

    public function restore($id)
    {
        $customer = Customer::withTrashed()->findOrFail($id);
        $customer->restore();

        return back()->with('success', 'Customer restored.');
    }

    public function print(Customer $customer)
    {
        return view('admin.customers.print', ['customer' => $customer->load('router', 'package', 'zone')]);
    }

    public function export(Request $request)
    {
        $export = new \App\Exports\CustomersExport($request);
        if ($request->format === 'pdf') {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.customers.page-pdf', compact('export'))
                ->setPaper('a3', 'landscape')->download('accounts.pdf');
        }
        return Excel::download($export, $request->format === 'csv' ? 'accounts.csv' : 'accounts.xlsx');
    }

    public function composeSms(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:25',
            'ids.*' => 'required|integer|distinct',
        ]);
        $customers = Customer::whereIn('id', $data['ids'])->orderBy('id')->get();
        if ($customers->count() !== count($data['ids'])) {
            return redirect()->route('admin.customers.index')->with('error', 'Refresh and select existing accounts.');
        }

        $activation = "Dear {ClientName},\nYour connection has been activated. Thanks for being with us.\nExpire: {ClientExpireDate}\n- {ISPFullName}";
        $expiry = "Dear {ClientName},\nYour Internet validity will be expired on {ClientExpireDate}. Please renew it to stay connected.\nThanks\n{ISPFullName}";
        $templates = [
            'Create (PPP)' => Setting::get('sms_ppp_create_enabled_text', "Dear {ClientName},\nWelcome to {ISPNickName} Wi-Fi Your username: {ClientUsername} and password: {ClientPassword}\nExpire: {ClientExpireDate}"),
            'Renew (PPP)' => Setting::get('sms_ppp_renew_enabled_text', $activation),
            'Extend (PPP)' => Setting::get('sms_ppp_extend_enabled_text', $activation),
            'Expire Alert-1' => Setting::get('sms_alert_expire1_enabled_text', $expiry),
            'Expire Alert-2' => Setting::get('sms_alert_expire2_enabled_text', $expiry),
        ];

        return view('admin.customers.bulk-sms', compact('customers', 'templates'));
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:renew,sms,suspend,unsuspend,disable,activate,mark_left,extend,date,owner,category,billing,zone,server,plan,delete',
            'days' => 'required_if:action,extend|integer|min:1|max:365',
            'expiry' => 'required_if:action,date|date_format:Y-m-d',
            'zone_id' => 'required_if:action,zone|integer|exists:zones,id',
            'billing_type' => 'required_if:action,billing|in:prepaid,postpaid',
            'owner_id' => ['required_if:action,owner,category', 'string', Rule::in([
                'direct', ...Reseller::where('is_active', true)->pluck('id')->all(),
            ])],
            'package_id' => ['required_if:action,server,plan', 'integer', Rule::exists('packages', 'id')->where('is_active', true)],
            'ids' => 'required|array|min:1|max:25',
            'ids.*' => 'integer|distinct|exists:customers,id',
            'message' => 'required_if:action,sms|nullable|string|max:500',
            'batch' => 'required_if:action,renew,sms,extend|uuid',
        ]);

        $customers = Customer::whereIn('id', $data['ids'])->orderBy('id')->get();
        if ($customers->count() !== count($data['ids'])
            || ($customers->contains('status', 'pending_activation') && !in_array($data['action'], ['sms', 'zone', 'owner', 'category', 'billing'], true))) {
            return back()->with('error', 'Selection changed. Refresh and select active or existing accounts.');
        }

        if ($data['action'] === 'delete' && $customers->contains(fn ($account) => $account->status !== 'left')) {
            return back()->with('error', 'Mark clients Left before deleting them.');
        }
        if ($data['action'] === 'extend' && $customers->contains(fn ($account) => ! $account->expiration_date)) {
            return back()->with('error', 'Every selected client must have an expiration date.');
        }
        if (in_array($data['action'], ['plan', 'server'], true)) {
            $plan = Package::with('routerProfile')->findOrFail($data['package_id']);
            if (! $plan->routerProfile || ($data['action'] === 'plan' && $customers->contains(fn ($account) => $account->router_id != $plan->router_id))) {
                return back()->with('error', 'Select a mapped plan on the current server or use Change Server.');
            }
        }

        if (in_array($data['action'], ['renew', 'sms', 'extend'], true)) {
            $key = 'billing:'.$request->user()->id.':'.$data['batch'];
            if (! \Illuminate\Support\Facades\Cache::add($key, true, now()->addDay())) {
                return back()->with('error', 'Batch already submitted. Refresh to check the result.');
            }
        }
        if ($data['action'] === 'sms') {
            return $this->sendBulkSms($request, $customers);
        }

        $failed = [];
        foreach ($customers as $customer) {
            try {
                match ($data['action']) {
                    'renew' => DB::transaction(function () use ($customer) {
                        $account = Customer::lockForUpdate()->findOrFail($customer->id);
                        $amount = (float) $account->monthly_bill ?: $account->package?->monthly_price;
                        if (! $account->package || $account->status === 'pending_activation' || $amount <= 0) {
                            throw new \DomainException('Invalid renewal account or bill');
                        }
                        $this->billing->renewCustomer($account, ['amount' => $amount, 'payment_method' => 'cash']);
                    }),
                    'extend' => $customer->update(['expiration_date' => $customer->expiration_date->addDays($data['days'])]),
                    'date' => $customer->update(['expiration_date' => $data['expiry']]),
                    'zone' => $customer->update(['zone_id' => $data['zone_id'], 'sub_zone_id' => null]),
                    'owner', 'category' => $customer->update(['reseller_id' => $data['owner_id'] === 'direct' ? null : $data['owner_id']]),
                    'billing' => $customer->update(['billing_type' => $data['billing_type']]),
                    'server', 'plan' => $this->changePackage($request, $customer),
                    'delete' => Customer::whereKey($customer->id)->where('status', 'left')->delete(),
                    'suspend' => $this->suspend($customer),
                    'unsuspend' => $this->unsuspend($customer),
                    'disable' => $this->disable($customer),
                    'activate' => $this->activate($customer),
                    'mark_left' => $this->markLeft($customer),
                };
            } catch (\Throwable $exception) {
                report($exception);
                $failed[] = $customer->customer_id;
            }
        }

        if ($failed) {
            return back()->with('error', 'Check these accounts before retrying: '.implode(', ', $failed));
        }
        return back()->with('success', $customers->count().' accounts processed.');
    }

    public function notifyRenewal(Request $request, Customer $customer)
    {
        $request->merge(['message' => Setting::get('sms_ppp_renew_enabled_text', 'Dear {ClientName}, your account has been renewed until {ClientExpireDate}.')]);
        return $this->sendBulkSms($request, new \Illuminate\Database\Eloquent\Collection([$customer]));
    }

    private function sendBulkSms(Request $request, $customers)
    {
        $gateway = config('services.sms');
        if (! $gateway['url'] || ! $gateway['token']) {
            return back()->with('error', 'Configure SMS_GATEWAY_URL and SMS_GATEWAY_TOKEN before sending SMS.');
        }
        $company = Setting::get('company_name', 'Minju Online');
        $support = Setting::get('support_no', '01812390601');
        $groups = [];
        $customers->load('package');
        foreach ($customers as $customer) {
            $phone = trim((string) $customer->phone_primary);
            if ($phone === '') {
                return back()->withInput()->with('error', 'Every selected account needs a mobile number.');
            }
            $expiry = $customer->expiration_date;
            $message = strtr($request->input('message'), [
                '{ClientName}' => $customer->full_name,
                '{ClientUsername}' => $customer->pppoe_username,
                '{ClientPassword}' => $customer->pppoe_password,
                '{MobileNumber}' => $phone,
                '{ClientExpireDate}' => $expiry?->format('d/m/Y'),
                '{BillAmount}' => $customer->monthly_bill,
                '{MonthlyBillAmount}' => $customer->monthly_bill,
                '{PlanPrice}' => $customer->package?->monthly_price,
                '{PlanName}' => $customer->package?->name,
                '{RemainDays}' => $expiry ? max(0, (int) today()->diffInDays($expiry, false)) : 0,
                '{ACNumber}' => $customer->customer_id,
                '{ISPNickName}' => $company,
                '{ISPFullName}' => $company,
                '{ISPSupportNumber}' => $support,
            ]);
            $groups[$message][$phone] = $phone;
            $recipients[$message][] = $customer;
        }

        $user = $request->user();
        $credits = array_sum(array_map('count', $groups));
        if (! $user->newQuery()->whereKey($user->id)->where('sms_limit', '>=', $credits)->decrement('sms_limit', $credits)) {
            return back()->withInput()->with('error', 'Check available SMS credits.');
        }

        $accepted = 0;
        foreach ($groups as $message => $phones) {
            $events = [];
            foreach ($recipients[$message] as $recipient) {
                $body = $recipient->pppoe_password
                    ? str_replace($recipient->pppoe_password, '[hidden]', (string) $message) : (string) $message;
                $events[] = \App\Support\ClientEvents::record($recipient, 'pending', $body, 'sms');
            }
            try {
                $response = \Illuminate\Support\Facades\Http::withToken($gateway['token'])
                    ->timeout(15)->withoutRedirecting()->post($gateway['url'], [
                        'recipients' => array_values($phones),
                        'message' => (string) $message,
                    ]);
                $confirmed = $response->successful() && $response->json('success') === true;
            } catch (\Illuminate\Http\Client\ConnectionException $exception) {
                $confirmed = false;
            }
            DB::table('client_events')->whereIn('id', $events)->update(['policy' => $confirmed ? 'accepted' : 'failed']);
            if (! $confirmed) {
                $user->increment('sms_limit', $credits - $accepted);
                return redirect()->route('admin.customers.index')->with('error', "Gateway confirmed $accepted of $credits SMS. Verify delivery before retrying.");
            }
            $accepted += count($phones);
        }

        return redirect()->route('admin.customers.index')->with('success', "Gateway accepted $credits SMS.");
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'full_name' => 'required|string|max:255',
            'full_name_bn' => 'nullable|string|max:255',
            'pppoe_username' => ['required', 'string', 'max:64'],
            'pppoe_password' => 'nullable|string|max:64',
            'phone_primary' => 'required|string|max:20',
            'phone_secondary' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'district' => 'nullable|string|max:100',
            'upazila' => 'nullable|string|max:100',
            'branch_id' => 'nullable|exists:branches,id',
            'zone_id' => 'nullable|exists:zones,id',
            'sub_zone_id' => 'nullable|exists:sub_zones,id',
            'reseller_id' => 'nullable|exists:resellers,id',
            'is_vip' => 'sometimes|boolean',
            'router_id' => 'required|exists:routers,id',
            'package_id' => 'required|exists:packages,id',
            'registration_date' => 'nullable|date',
            'expiration_date' => 'nullable|date',
            'monthly_bill' => 'nullable|numeric|min:0',
            'installation_charge' => 'nullable|numeric|min:0',
            'previous_due' => 'nullable|numeric',
            'mac_address' => 'nullable|string|max:32',
            'static_ip' => 'nullable|string|max:45',
            'onu_serial' => 'nullable|string|max:100',
            'olt_id' => 'nullable|exists:olt_devices,id',
            'pon_port' => 'nullable|string|max:20',
            'gps_latitude' => 'nullable|string|max:20',
            'gps_longitude' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
