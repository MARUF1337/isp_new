<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Package;
use App\Services\Billing\BillingEngine;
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
            'days' => 'required_without:until|prohibits:until|integer|min:1|max:36500',
            'until' => 'required_without:days|date_format:Y-m-d',
        ]);
        $rows = $this->quote($data);
        $batch = (string) Str::uuid();
        Cache::put('renew-preview:'.auth()->id().':'.$batch, compact('data', 'rows'), now()->addMinutes(15));

        return view('admin.customers.renew-preview', compact('rows', 'batch', 'data'));
    }

    public function confirm(Request $request, BillingEngine $billing)
    {
        $request->validate(['batch' => 'required|uuid']);
        $key = 'renew-preview:'.auth()->id().':'.$request->batch;
        $preview = Cache::get($key);
        $redirect = redirect()->route('admin.customers.index');
        if (!$preview || !Cache::add($key.':submitted', true, now()->addDay())) {
            return $redirect->with('error', 'Preview expired or already submitted. Check the accounts before retrying.');
        }

        try {
            DB::transaction(function () use ($preview, $billing) {
                $data = $preview['data'];
                $accounts = Customer::with('package')->whereKey($data['ids'])->orderBy('id')->lockForUpdate()->get();
                if ($this->quote($data, $accounts) !== $preview['rows']) {
                    throw ValidationException::withMessages(['ids' => 'Account details changed. Review again.']);
                }
                foreach ($accounts as $account) {
                    $row = $preview['rows'][$account->id];
                    $billing->renewCustomer($account, ['amount' => $row['bill'] / 100], (bool) $data['pending'], $row['next']);
                }
            });
        } catch (ValidationException $e) {
            return $redirect->with('error', $e->getMessage());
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
            $previous = $account->expiration_date?->toDateString();
            $start = !$data['pending'] && $previous > $today->toDateString() ? $today->setDateFrom($account->expiration_date) : $today;
            $end = isset($data['days']) ? $start->addDays((int) $data['days']) : $today->setDateFrom($data['until']);
            if ($end <= $start || $end->year > 9999) {
                throw ValidationException::withMessages(['until' => "Select a date after {$start->toDateString()} for {$account->customer_id}."]);
            }
            $monthly = (float) $account->monthly_bill ?: (float) $account->package?->monthly_price;
            // Count each partial month at its own daily rate, then round once per account.
            $amount = 0;
            for ($day = $start; $day < $end; $day = $stop) {
                $stop = $day->addMonthNoOverflow()->startOfMonth()->min($end);
                $amount += $monthly * $day->diffInDays($stop) / $day->daysInMonth;
            }
            $bill = (int) round($amount * 100);
            if (!$account->package || $bill <= 0 || ($account->status === 'pending_activation') !== (bool) $data['pending']) {
                throw ValidationException::withMessages(['ids' => "Check status, plan and bill for {$account->customer_id}."]);
            }
            $rows[$account->id] = [
                'id' => $account->pppoe_username ?: $account->customer_id,
                'name' => $account->full_name, 'plan' => $account->package->name,
                'previous' => $previous, 'next' => $end->toDateString(),
                'days' => (int) $start->diffInDays($end), 'bill' => $bill,
                'balance' => (int) round($account->advance_balance * 100),
            ];
        }
        return $rows;
    }
}
