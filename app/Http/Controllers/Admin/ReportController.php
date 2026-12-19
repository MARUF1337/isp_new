<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Reseller;
use App\Models\Package;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        return view('admin.reports.index');
    }

    /** Daily / date-range collection report. */
    public function collection(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        $payments = Payment::with(['customer', 'collector', 'reseller'])
            ->whereBetween('payment_date', [$from, $to])
            ->where('status', 'completed')
            ->orderByDesc('payment_date')
            ->paginate(30)->withQueryString();

        $daily = Payment::whereBetween('payment_date', [$from, $to])
            ->where('status', 'completed')
            ->selectRaw('DATE(payment_date) as day, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('day')->orderBy('day')->get();

        $byMethod = Payment::whereBetween('payment_date', [$from, $to])
            ->where('status', 'completed')
            ->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')->pluck('total', 'payment_method');

        return view('admin.reports.collection', compact('payments', 'daily', 'byMethod', 'from', 'to'));
    }

    /** Revenue vs expenses, profit/loss. */
    public function revenue(Request $request)
    {
        $year = (int) $request->get('year', now()->year);

        $revenue = Payment::whereYear('payment_date', $year)->where('status', 'completed')
            ->selectRaw('MONTH(payment_date) as m, SUM(amount) as total')
            ->groupBy('m')->pluck('total', 'm');

        $expenses = Expense::whereYear('expense_date', $year)
            ->selectRaw('MONTH(expense_date) as m, SUM(amount) as total')
            ->groupBy('m')->pluck('total', 'm');

        $months = collect(range(1, 12))->map(fn ($m) => [
            'month' => \Carbon\Carbon::create($year, $m)->format('M'),
            'revenue' => (float) ($revenue[$m] ?? 0),
            'expenses' => (float) ($expenses[$m] ?? 0),
            'profit' => (float) ($revenue[$m] ?? 0) - (float) ($expenses[$m] ?? 0),
        ]);

        $byCategory = Expense::whereYear('expense_date', $year)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')->pluck('total', 'category');

        return view('admin.reports.revenue', compact('months', 'byCategory', 'year'));
    }

    /** Due / outstanding customers and invoices. */
    public function due(Request $request)
    {
        $customers = Customer::with(['package', 'router', 'zone'])
            ->where('previous_due', '>', 0)
            ->whereNotIn('status', ['left'])
            ->orderByDesc('previous_due')
            ->paginate(25)->withQueryString();

        $invoices = Invoice::with(['customer', 'package'])
            ->whereIn('status', ['unpaid', 'partially_paid', 'overdue'])
            ->orderByDesc('due_amount')
            ->limit(50)->get();

        $totalDue = (float) Customer::where('previous_due', '>', 0)->whereNotIn('status', ['left'])->sum('previous_due');
        $invoiceDue = (float) Invoice::whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->sum('due_amount');

        return view('admin.reports.due', compact('customers', 'invoices', 'totalDue', 'invoiceDue'));
    }

    /** Package-wise sales + reseller commission. */
    public function packageSales(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        $sales = Payment::whereBetween('payment_date', [$from, $to])
            ->where('status', 'completed')
            ->join('customers', 'customers.id', '=', 'payments.customer_id')
            ->join('packages', 'packages.id', '=', 'customers.package_id')
            ->selectRaw('packages.id as package_id, packages.name, COUNT(*) as count, SUM(payments.amount) as total')
            ->groupBy('packages.id', 'packages.name')
            ->orderByDesc('total')
            ->get();

        $resellers = Reseller::withCount('customers')->with('zone')->orderByDesc('customers_count')->get()
            ->map(function ($r) use ($from, $to) {
                $r->sales_total = (float) Payment::where('reseller_id', $r->id)
                    ->whereBetween('payment_date', [$from, $to])
                    ->where('status', 'completed')->sum('amount');
                $r->commission_total = (float) Payment::where('reseller_id', $r->id)
                    ->whereBetween('payment_date', [$from, $to])
                    ->where('status', 'completed')->sum('reseller_commission');

                return $r;
            });

        $packages = Package::withCount('customers')->orderByDesc('customers_count')->limit(10)->get();

        return view('admin.reports.package-sales', compact('sales', 'resellers', 'packages', 'from', 'to'));
    }
}
