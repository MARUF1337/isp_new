<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use App\Models\Zone;
use App\Support\UserLoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class UserAccessController extends Controller
{
    public function edit(User $user, string $section)
    {
        return view('admin.users.access', ['user' => $user, 'section' => $section, 'plans' => Package::with('router')->orderBy('name')->get(), 'zones' => Zone::orderBy('name')->get(), 'prices' => DB::table('package_user')->where('user_id', $user->id)->pluck('sell_price', 'package_id'), 'assigned' => DB::table('user_zone')->where('user_id', $user->id)->pluck('zone_id'), 'groups' => $this->groups()]);
    }

    private function groups(): array
    {
        $groups = [];
        foreach (['pppoe' => 'PPPoE', 'hotspot' => 'Hotspot'] as $key => $label) {
            foreach (['users' => 'View assigned clients', 'enable' => 'Enable client', 'disable' => 'Disable client', 'disconnect' => 'Disconnect session', 'log' => 'Session history'] as $action => $name) {
                $groups[$label][$key.'.'.$action] = $name;
            }
        }
        $groups['Client management'] = ['client.info' => 'Show phone number', 'client.expiry' => 'Show expiration date', 'client.update' => 'Edit contact details', 'client.print' => 'Print client information'];
        $groups['Account'] = ['account.balance' => 'View balance', 'account.plans' => 'View assigned plan prices'];

        return $groups;
    }

    public function update(Request $r, User $user, string $section)
    {
        abort_if($user->hasAnyRole(['admin', 'super-admin']), 403);
        DB::transaction(function () use ($r, $user, $section) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            if ($section === 'permissions') {
                $keys = array_keys(array_merge(...array_values($this->groups())));
                $data = $r->validate(['selected' => 'array', 'selected.*' => ['string', Rule::in($keys)]]);
                $user->syncPermissions(array_map(fn ($key) => Permission::findOrCreate($key, 'web'), $data['selected'] ?? []));
            } else {
                $plans = $section === 'plans';
                $table = $plans ? 'package_user' : 'user_zone';
                $key = $plans ? 'package_id' : 'zone_id';
                $data = $r->validate(['selected' => 'array', 'selected.*' => ['integer', 'distinct', Rule::exists($plans ? 'packages' : 'zones', 'id')->whereNull('deleted_at')], 'prices' => 'array', 'prices.*' => 'nullable|numeric|between:0,9999999999.99|decimal:0,2']);
                DB::table($table)->where('user_id', $user->id)->delete();
                foreach ($data['selected'] ?? [] as $id) {
                    $row = ['user_id' => $user->id, $key => $id];
                    if ($plans) {
                        $plan = Package::findOrFail($id);
                        $row['sell_price'] = $data['prices'][$id] ?? $plan->monthly_price;
                    }
                    DB::table($table)->insert($row);
                }
            }
            $user->forceFill(['managed_access' => true])->save();
        });

        return back()->with('success', 'Access saved.');
    }

    public function login(Request $r, User $user)
    {
        abort_unless($user->is_active && $user->managed_access && ! $user->hasAnyRole(['admin', 'super-admin']), 403);
        $actor = $r->user()->id;
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        Auth::login($user);
        $r->session()->put('operator_actor', $actor);
        UserLoginLog::record($user, $r, 'administrator', $actor);

        return redirect()->route('admin.operator');
    }

    public function restore(Request $r)
    {
        $actor = User::findOrFail($r->session()->pull('operator_actor'));
        abort_unless($actor->is_active && $actor->hasAnyRole(['admin', 'super-admin']), 403);
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        Auth::login($actor);

        return redirect()->route('admin.users.index');
    }

    public function home(Request $r)
    {
        $u = $r->user();
        $plans = DB::table('package_user')->where('user_id', $u->id);
        $zones = DB::table('user_zone')->where('user_id', $u->id);
        $types = array_filter(['pppoe', 'hotspot'], fn ($type) => $u->can($type.'.users'));
        $clients = Customer::whereIn('connection_type', $types)->whereIn('package_id', (clone $plans)->select('package_id'))->whereIn('zone_id', $zones->select('zone_id'))->orderBy('full_name')->paginate(20);

        return view('admin.users.home', ['user' => $u, 'clients' => $clients, 'plans' => $plans->join('packages', 'packages.id', '=', 'package_user.package_id')->whereNull('packages.deleted_at')->get(['packages.name', 'sell_price'])]);
    }

    public function client(Request $r, Customer $customer, string $action)
    {
        $u = $r->user();
        abort_unless($u->can($customer->connection_type.'.users') && DB::table('package_user')->where(['user_id' => $u->id, 'package_id' => $customer->package_id])->exists() && DB::table('user_zone')->where(['user_id' => $u->id, 'zone_id' => $customer->zone_id])->exists(), 403);
        $key = in_array($action, ['update', 'print'], true) ? 'client.'.$action : $customer->connection_type.'.'.$action;
        abort_unless($u->can($key), 403);
        if ($action === 'log') {
            return view('admin.users.sessions', ['customer' => $customer, 'sessions' => $customer->sessions()->latest()->paginate(20)]);
        }
        if ($action === 'print') {
            return view('admin.customers.print', compact('customer'));
        }
        if ($action === 'update') {
            $customer->update($r->validate(['full_name' => 'required|string|max:255', 'phone_primary' => 'required|string|max:20']));

            return back()->with('success', 'Contact details saved.');
        }
        $controller = app(CustomerController::class);

        return match ($action) {
            'enable' => $controller->unsuspend($customer),
            'disable' => $controller->disable($customer),
            'disconnect' => $controller->disconnect($customer),
        };
    }
}
