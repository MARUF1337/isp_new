<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\Zone;
use App\Models\Reseller;
use App\Models\Branch;
use App\Models\SubZone;
use App\Models\OltDevice;
use App\Services\Billing\BillingEngine;
use App\Services\MikroTik\ProvisioningService;
use Illuminate\Http\Request;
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
        $query = \App\Support\BillingAccounts::query($request);
        $customers = $query->latest()->paginate(25)->withQueryString();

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
        return view('admin.customers.create', [
            'routers' => Router::where('is_enabled', true)->orderBy('name')->get(),
            'packages' => Package::where('is_active', true)->with('routerProfile')->orderBy('name')->get(),
            'zones' => Zone::with('branches.subZones')->orderBy('name')->get(),
            'resellers' => Reseller::where('is_active', true)->orderBy('name')->get(),
            'olts' => OltDevice::where('is_enabled', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $request->validate(['mode'=>'sometimes|required|in:new,only','portal_password'=>'nullable|string|max:72']);
        $only = $request->input('mode') === 'only';
        $plan = Package::whereKey($data['package_id'])->where('router_id',$data['router_id'])->where('is_active',true)->first();
        if (!$plan) {
            return back()->withInput()->withErrors(['package_id'=>'Choose an active package on the selected router.']);
        }
        $data['connection_type'] = $plan->connection_type;
        $data['monthly_bill'] ??= $plan->monthly_price;

        // Duplicate PPPoE username check (DB + router)
        if (Customer::where('pppoe_username', $data['pppoe_username'] ?? '')->exists()) {
            return back()->withErrors(['pppoe_username' => 'This PPPoE username already exists.'])->withInput();
        }

        $data['customer_id'] = 'CUST-' . strtoupper(\Illuminate\Support\Str::random(3)) . str_pad((string) (Customer::withTrashed()->max('id') + 1), 5, '0', STR_PAD_LEFT);
        $data['portal_password'] = Hash::make($request->input('portal_password') ?: \Illuminate\Support\Str::random(32));
        $data['status'] = 'pending_activation';
        $data['provisioning_status'] = 'pending';
        $data['expiration_date'] = $data['expiration_date'] ?? now()->toDateString();
        $data['registration_date'] = $data['registration_date'] ?? now()->toDateString();

        DB::transaction(function () use ($data, $only) {
            $customer = Customer::create($data);
            if (!$only) {
                $this->billing->renewCustomer($customer, ['amount'=>$customer->monthly_bill], true);
            }
        });
        return redirect()->route('admin.customers.index', $only ? ['status'=>'pending_activation'] : [])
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

        return view('admin.customers.show', [
            'customer' => $customer,
            'invoices' => $customer->invoices()->latest()->limit(20)->get(),
            'payments' => $customer->payments()->latest()->limit(20)->get(),
            'transactions' => $customer->transactions()->latest()->limit(20)->get(),
            'sessions' => $customer->sessions()->latest()->limit(20)->get(),
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', array_merge($this->create()->getData(), ['customer' => $customer]));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validated($request, $customer->id);
        $customer->update($data);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer updated.');
    }

    // ---- Router-facing actions ----

    public function activate(Customer $customer)
    {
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
        $customer->update(['status' => 'suspended']);
        $res = $this->mikrotik->disableCustomer($customer);
        $this->mikrotik->disconnectSession($customer);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Customer suspended.');
    }

    public function unsuspend(Customer $customer)
    {
        $customer->update(['status' => 'active']);
        $res = $this->mikrotik->enableCustomer($customer);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Customer unsuspended.');
    }

    public function disable(Customer $customer)
    {
        $customer->update(['status' => 'disabled']);
        $res = $this->mikrotik->disableCustomer($customer);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Customer disabled.');
    }

    public function renew(Request $request, Customer $customer)
    {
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
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
        ]);

        // Recharge = advance payment, no expiry change
        $res = $this->billing->renewCustomer($customer, array_merge($data, ['payment_type' => 'advance']));

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error',
            ($res['ok'] ?? false) ? 'Recharge recorded.' : 'Recharge failed.');
    }

    public function disconnect(Customer $customer)
    {
        $res = $this->mikrotik->disconnectSession($customer);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Session disconnect attempted.');
    }

    public function changePackage(Request $request, Customer $customer)
    {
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

        $customer->update(['pppoe_password' => $data['pppoe_password']]);
        $res = $this->mikrotik->provisionCustomer($customer->fresh());

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Password changed.');
    }

    public function markLeft(Customer $customer)
    {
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
        return Excel::download(new \App\Exports\CustomersExport($request), 'customers.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,csv']);

        Excel::import(new \App\Imports\CustomersImport, $request->file('file'));

        return back()->with('success', 'Customers imported.');
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:renew,sms,suspend,unsuspend,disable,activate,mark_left',
            'ids' => 'required|array|min:1|max:25',
            'ids.*' => 'integer|distinct|exists:customers,id',
            'message' => 'required_if:action,sms|nullable|string|max:500',
            'batch' => 'required_if:action,renew,sms|uuid',
        ]);

        $customers = Customer::whereIn('id', $data['ids'])->orderBy('id')->get();
        if ($customers->count() !== count($data['ids']) || $customers->contains('status', 'pending_activation')) {
            return back()->with('error', 'Selection changed. Refresh and select active or existing accounts.');
        }

        if (in_array($data['action'], ['renew', 'sms'], true)) {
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

    private function sendBulkSms(Request $request, $customers)
    {
        $gateway = config('services.sms');
        if (! $gateway['url'] || ! $gateway['token']) {
            return back()->with('error', 'Configure SMS_GATEWAY_URL and SMS_GATEWAY_TOKEN before sending SMS.');
        }
        $phones = $customers->pluck('phone_primary')->filter()->unique()->values();
        $user = $request->user();
        $credits = $phones->count();
        if (! $credits || ! $user->newQuery()->whereKey($user->id)->where('sms_limit', '>=', $credits)->decrement('sms_limit', $credits)) {
            return back()->with('error', 'Check recipient numbers and available SMS credits.');
        }

        try {
            $response = \Illuminate\Support\Facades\Http::withToken($gateway['token'])
                ->timeout(15)->withoutRedirecting()->post($gateway['url'], [
                    'recipients' => $phones->all(),
                    'message' => $request->input('message'),
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            $user->increment('sms_limit', $credits);
            return back()->with('error', 'Gateway unavailable. Verify delivery before retrying.');
        }
        if (! $response->successful() || $response->json('success') !== true) {
            $user->increment('sms_limit', $credits);
            return back()->with('error', 'SMS gateway did not confirm the batch.');
        }
        return back()->with('success', "Gateway accepted $credits SMS.");
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        $unique = $ignoreId ? Rule::unique('customers', 'pppoe_username')->ignore($ignoreId) : 'unique:customers,pppoe_username';

        return $request->validate([
            'full_name' => 'required|string|max:255',
            'full_name_bn' => 'nullable|string|max:255',
            'pppoe_username' => ['required', 'string', 'max:64', $unique],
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
