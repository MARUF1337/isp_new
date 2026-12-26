<?php

namespace App\Http\Controllers\Admin;

use App\Support\ReportSchema;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Services\Billing\BillingEngine;
use App\Services\Billing\FullMonth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BulkRenewController extends Controller
{
    public function preview(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:499',
            'ids.*' => 'required|integer|distinct',
            'pending' => 'required|boolean',
            'full_month' => 'required_without_all:days,until|in:1|prohibits:days,until',
            'source' => 'prohibited',
            'special' => 'sometimes|in:1|prohibits:days,full_month',
            'months' => 'nullable|integer|min:1|max:12',
            'remark' => 'nullable|string|max:200',
            'send_sms' => 'sometimes|boolean',
            'days' => 'required_without_all:until,full_month|prohibits:until|integer|min:1|max:36500',
            'until' => 'required_without_all:days,full_month|date_format:Y-m-d',
        ]);
        $data['operator'] = $request->user()->isAccountReseller();
        if (isset($data['special'])) {
            abort_unless(count($data['ids']) === 1 && !$data['pending'] && isset($data['until']), 422);
        } elseif ($data['operator'] && !isset($data['full_month'])) {
            abort(403);
        }
        $rows = $this->quote($data);
        $batch = (string) Str::uuid();
        Cache::put('renew-preview:'.auth()->id().':'.$batch, compact('data', 'rows'), now()->addMinutes(15));

        return view('admin.customers.renew-preview', compact('rows', 'batch', 'data'));
    }

    public function confirm(Request $request, BillingEngine $billing)
    {
        ReportSchema::ensure();
        $request->validate(['batch' => 'required|uuid']);
        $key = 'renew-preview:'.auth()->id().':'.$request->batch;
        $preview = Cache::get($key);
        $redirect = redirect()->route($request->user()->isAccountReseller() ? 'admin.operator' : 'admin.customers.index');
        if (!$preview || !Cache::add($key.':submitted', true, now()->addDay())) {
            return $redirect->with('error', 'Preview expired or already submitted. Check the accounts before retrying.');
        }

        try {
            DB::transaction(function () use ($preview, $billing) {
                $data = $preview['data'];
                abort_unless($data['operator'] === auth()->user()->isAccountReseller(), 403);
                $operator = $data['operator'] ? \App\Models\User::lockForUpdate()->findOrFail(auth()->id()) : null;
                $accounts = Customer::with('package')->whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get();
                if ($this->quote($data, $accounts) !== $preview['rows']) {
                    throw ValidationException::withMessages(['ids' => 'Account details changed. Review again.']);
                }
                if ($operator) {
                    $balance = (int) round($operator->balance * 100);
                    $total = array_sum(array_column($preview['rows'], 'debit'));
                    if ($balance - $total < (int) round($operator->credit_limit * 100)) {
                        throw ValidationException::withMessages(['balance' => 'Insufficient balance for the selected plans.']);
                    }
                    foreach ($accounts as $account) {
                        $debit = $preview['rows'][$account->id]['debit'];
                        $balance -= $debit;
                        DB::table('user_balance_entries')->insert([
                            'user_id' => $operator->id, 'actor_id' => $operator->id, 'reference' => (string) Str::uuid(),
                            'action' => 'debit', 'method' => 'renewal', 'amount' => $debit / 100, 'balance_after' => $balance / 100,
                            'remarks' => (isset($data['special']) ? 'Special Renew ' : 'Full Month ').$account->customer_id, 'created_at' => now(),
                        ]);
                    }
                    $operator->forceFill(['balance' => $balance / 100])->save();
                }
                foreach ($accounts as $account) {
                    if (isset($data['full_month'])) {
                        $sale = FullMonth::renew($account, $billing, 'cash');
                        if ($operator) {
                            $sale['payment']->forceFill(['pop_debit'=>$preview['rows'][$account->id]['debit']/100])->save();
                        }
                        continue;
                    }
                    $row = $preview['rows'][$account->id];
                    $sale = $billing->renewCustomer($account, [
                        'amount' => $row['bill'] / 100,
                        'notes' => isset($data['special']) ? ($data['remark'] ?? 'Special Renew') : 'Bulk Renew',
                    ], (bool) $data['pending'], $row['next']);
                    if ($operator) {
                        $sale['payment']->forceFill(['pop_debit'=>$row['debit']/100])->save();
                    }
                }
            });
        } catch (ValidationException $e) {
            return $redirect->with('error', $e->getMessage());
        }
        $data = $preview['data'];
        if (isset($data['special']) && !empty($data['send_sms'])) {
            try {
                app(CustomerController::class)->notifyRenewal($request, Customer::findOrFail($data['ids'][0]));
            } catch (\Throwable $error) {
                report($error);
                session()->flash('error', 'SMS delivery could not be confirmed.');
            }
            if (session()->has('error')) {
                return $redirect->with('error', 'Renewed successfully. '.session('error'));
            }
            return $redirect->with('success', 'Renewed successfully. '.session('success'));
        }
        return $redirect->with('success', count($preview['rows']).' accounts renewed.');
    }

    private function quote(array $data, $accounts = null): array
    {
        $accounts ??= Customer::with('package')->whereKey($data['ids'])->orderBy('id')->get();
        if ($accounts->count() !== count($data['ids'])) {
            throw ValidationException::withMessages(['ids' => 'Selection changed. Select the accounts again.']);
        }
        $today = Package::calendarNow()->startOfDay()->toImmutable();
        $rows = [];
        foreach ($accounts as $account) {
            if (isset($data['full_month'])) {
                $row = FullMonth::quote($account);
                if (!$account->package || $row['bill'] <= 0 || ($row['status'] === 'pending') !== (bool) $data['pending']) {
                    throw ValidationException::withMessages(['ids' => "Check status, plan and bill for {$account->customer_id}."]);
                }
                if ($data['operator']) {
                    $price = DB::table('package_user')->where(['user_id' => auth()->id(), 'package_id' => $account->package_id])->value('sell_price');
                    abort_unless($price !== null && auth()->user()->can($account->connection_type.'.users')
                        && DB::table('user_zone')->where(['user_id' => auth()->id(), 'zone_id' => $account->zone_id])->exists(), 403);
                    $row['debit'] = (int) round($price * 100);
                    unset($row['balance']);
                }
                $rows[$account->id] = $row + [
                    'id' => $account->pppoe_username ?: $account->customer_id,
                    'name' => $account->full_name, 'plan' => $account->package->name,
                ];
                continue;
            }
            $previous = $account->expiration_date?->toDateString();
            $start = !$data['pending'] && $previous > $today->toDateString() ? $today->setDateFrom($account->expiration_date) : $today;
            $end = isset($data['days']) ? $start->addDays((int) $data['days']) : $today->setDateFrom($data['until']);
            if ($end <= $start || $end->year > 9999) {
                throw ValidationException::withMessages(['until' => "Select a date after {$start->toDateString()} for {$account->customer_id}."]);
            }
            $monthly = (float) $account->monthly_bill ?: (float) $account->package?->monthly_price;
            // Count each partial month at its own daily rate, then round once per account.
            $special = isset($data['special']);
            $price = $special ? ClientRenewController::price($account) : null;
            if ($special && $end > $start->addYearNoOverflow()) {
                throw ValidationException::withMessages(['until'=>'Choose a date within one year.']);
            }
            $factor = 0;
            for ($day = $start; $day < $end; $day = $stop) {
                $stop = $day->addMonthNoOverflow()->startOfMonth()->min($end);
                $factor += $day->diffInDays($stop) / $day->daysInMonth;
            }
            if ($special && isset($data['months'])) {
                $months = (int) $data['months'];
                if (!$start->addMonthsNoOverflow($months)->equalTo($end)) {
                    throw ValidationException::withMessages(['until'=>'Review the new expiry date.']);
                }
                $factor = $months;
            }
            $bill = (int) round($monthly * $factor * 100);
            if (!$account->package || $bill <= 0 || ($account->status === 'pending_activation') !== (bool) $data['pending']) {
                throw ValidationException::withMessages(['ids' => "Check status, plan and bill for {$account->customer_id}."]);
            }
            $rows[$account->id] = [
                'id' => $account->pppoe_username ?: $account->customer_id,
                'name' => $account->full_name, 'plan' => $account->package->name,
                ...($special ? ['package_id'=>$account->package_id] : []),
                ...($price !== null ? ['debit'=>(int) round($price * $factor * 100)] : []),
                'previous' => $previous, 'next' => $end->toDateString(),
                'days' => (int) $start->diffInDays($end), 'bill' => $bill,
                'balance' => (int) round($account->advance_balance * 100),
            ];
        }
        return $rows;
    }
}
