<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserManagerController extends Controller
{
    private function listing(Request $r)
    {
        $q = User::with('roles')->orderBy('id');
        if ($s = $r->string('search')->trim()->toString()) {
            $q->where(fn ($q) => $q->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        }
        foreach (['is_active', 'owner_id'] as $key) {
            if ($r->filled($key)) {
                $q->where($key, $r->input($key));
            }
        }
        if ($r->filled('role')) {
            $q->whereHas('roles', fn ($q) => $q->where('name', $r->input('role')));
        }
        if (in_array($r->balance, ['positive', 'negative', 'zero'], true)) {
            $q->where('balance', ['positive' => '>', 'negative' => '<', 'zero' => '='][$r->balance], 0);
        }

        return $q;
    }

    public function index(Request $r)
    {
        return view('admin.users.index', ['users' => $this->listing($r)->paginate(in_array($r->integer('rows'), [10, 20, 50, 100]) ? $r->integer('rows') : 20)->withQueryString(), 'roles' => Role::orderBy('name')->pluck('name'), 'owners' => User::whereIn('id', User::select('owner_id'))->pluck('name', 'id')]);
    }

    public function export(Request $r)
    {
        return response()->streamDownload(function () use ($r) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'User', 'Username', 'Role', 'Balance', 'Limit', 'Phone', 'Status']);
            foreach ($this->listing($r)->lazy(200) as $u) {
                $row = [$u->id, $u->name, $u->email, $u->getRoleNames()->implode(', '), $u->balance, $u->credit_limit, $u->phone, $u->is_active ? 'Active' : 'Inactive'];
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+@\\-\\s]/', (string) $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, 'users.csv');
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User]);
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function store(Request $request)
    {
        return $this->save($request, new User);
    }

    public function update(Request $request, User $user)
    {
        return $this->save($request, $user);
    }

    private function save(Request $r, User $user)
    {
        $roles = ['manager', 'reseller', 'support', 'pop-in-charge'];
        if ($r->user()->hasRole('super-admin')) {
            $roles[] = 'admin';
        }
        $data = $r->validate(['name' => 'required|string|max:255', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)], 'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:72'], 'phone' => 'nullable|string|max:32', 'support_number' => 'nullable|string|max:32', 'brand_name' => 'nullable|string|max:255', 'custom_id_prefix' => 'nullable|string|max:32', 'upazila' => 'nullable|string|max:255', 'credit_limit' => 'required|numeric|between:-999999999999,0', 'sms_limit' => 'nullable|integer|min:0', 'role' => ['required', Rule::in($roles)], 'is_active' => 'required|boolean']);
        DB::transaction(function () use ($data, $user, $r) {
            $role = $data['role'];
            unset($data['role']);
            if (empty($data['password'])) {
                unset($data['password']);
            }
            if (! $user->exists) {
                $user->owner_id = $r->user()->id;
            }
            $user->forceFill($data + ['managed_access' => true])->save();
            $user->syncRoles([Role::findOrCreate($role, 'web')]);
        });

        return redirect()->route('admin.users.show', $user)->with('success', 'User saved.');
    }

    public function show(User $user)
    {
        return view('admin.users.show', ['user' => $user, 'logs' => DB::table('user_login_logs')->where('user_id', $user->id)->latest('id')->paginate(10), 'owner' => User::find($user->owner_id)]);
    }

    public function recharge(Request $r, User $user)
    {
        $d = $r->validate(['action' => 'required|in:credit,debit', 'amount' => 'required|numeric|decimal:0,2|between:0.01,99999999999', 'method' => 'required|in:cash,bank,bkash,nagad', 'remarks' => 'required|string|max:500', 'reference' => 'required|uuid']);
        DB::transaction(function () use ($d, $user, $r) {
            $account = User::lockForUpdate()->findOrFail($user->id);
            if (DB::table('user_balance_entries')->where('reference', $d['reference'])->exists()) {
                return;
            }
            $balance = round($account->balance + ($d['action'] === 'credit' ? 1 : -1) * $d['amount'], 2);
            if ($balance < $account->credit_limit) {
                throw ValidationException::withMessages(['amount' => 'Debit exceeds the credit limit.']);
            }
            $account->balance = $balance;
            $account->save();
            DB::table('user_balance_entries')->insert($d + ['actor_id' => $r->user()->id, 'user_id' => $user->id, 'balance_after' => $balance, 'created_at' => now()]);
        });

        return back()->with('success', 'Balance updated.');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('admin.users.index')->with('success','User deleted.');
    }
}
