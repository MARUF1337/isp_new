<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\OltDevice;
use App\Models\OnuDevice;
use App\Models\Payment;
use App\Models\Router;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index()
    {
        $data = $this->collectData();
        $widgets = Setting::get('dashboard.widgets', $this->defaultWidgets());

        return view('admin.dashboard', array_merge($data, ['widgets' => $widgets]));
    }

    /** AJAX polling endpoint (live updates without full page refresh). */
    public function poll()
    {
        $data = Cache::remember('dashboard.poll', 60, fn () => $this->collectData());

        return response()->json([
            'customers' => $data['customerStats'],
            'billing' => $data['billingStats'],
            'network' => $data['networkStats'],
            'collected_at' => now()->format('h:i:s A'),
        ]);
    }

    protected function collectData(): array
    {
        return [
            'customerStats' => $this->customerStats(),
            'billingStats' => $this->billingStats(),
            'networkStats' => $this->networkStats(),
            'charts' => $this->chartData(),
            'upcomingExpires' => Customer::whereIn('status', ['active', 'online', 'offline'])
                ->where('expiration_date', '>', now())
                ->orderBy('expiration_date', 'asc')
                ->limit(5)
                ->get(),
            'latestExpired' => Customer::where('status', 'expired')
                ->orderBy('expiration_date', 'desc')
                ->limit(5)
                ->get(),
            'topDue' => Customer::where('previous_due', '>', 0)
                ->orderBy('previous_due', 'desc')
                ->limit(5)
                ->get(),
        ];
    }

    protected function customerStats(): array
    {
        return [
            'total' => Customer::count(),
            'active' => Customer::where('status', 'active')->count(),
            'online' => Customer::where('status', 'online')->count(),
            'offline' => Customer::whereIn('status', ['active', 'offline'])->count(),
            'expired' => Customer::where('status', 'expired')->count(),
            'suspended' => Customer::where('status', 'suspended')->count(),
            'disabled' => Customer::where('status', 'disabled')->count(),
            'left' => Customer::where('status', 'left')->count(),
            'new_today' => Customer::whereDate('created_at', today())->count(),
            'new_month' => Customer::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'pppoe' => Customer::where('connection_type', 'pppoe')->count(),
            'hotspot' => Customer::where('connection_type', 'hotspot')->count(),
            'upcoming_expiry' => Customer::whereIn('status', ['active', 'online', 'offline'])
                ->whereBetween('expiration_date', [today(), today()->addDays(7)])->count(),
            'due_customers' => Customer::where('previous_due', '>', 0)
                ->whereNotIn('status', ['left'])->count(),
        ];
    }

    protected function billingStats(): array
    {
        $today = Payment::whereDate('payment_date', today())->where('status', 'completed');
        $month = Payment::whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)->where('status', 'completed');

        return [
            'today_collection' => (clone $today)->sum('amount'),
            'monthly_collection' => (clone $month)->sum('amount'),
            'total_sales' => Payment::where('status', 'completed')->sum('amount'),
            'total_due' => Invoice::whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->sum('due_amount'),
            'advance_total' => Customer::sum('advance_balance'),
            'today_expenses' => Expense::whereDate('expense_date', today())->sum('amount'),
            'monthly_expenses' => Expense::whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)->sum('amount'),
            'monthly_profit' => (clone $month)->sum('amount') - Expense::whereMonth('expense_date', now()->month)->sum('amount'),
            'cash_collection' => (clone $month)->where('payment_method', 'cash')->sum('amount'),
            'online_collection' => (clone $month)->whereNot('payment_method', 'cash')->sum('amount'),
            'collection_target' => (float) Setting::get('billing.monthly_target', 0),
        ];
    }

    protected function networkStats(): array
    {
        return [
            'routers_total' => Router::count(),
            'routers_online' => Router::where('is_online', true)->count(),
            'routers_offline' => Router::where('is_online', false)->where('is_enabled', true)->count(),
            'olt_total' => OltDevice::count(),
            'olt_online' => OltDevice::where('is_online', true)->count(),
            'olt_offline' => OltDevice::where('is_online', false)->count(),
            'onu_total' => OnuDevice::count(),
            'onu_online' => OnuDevice::where('is_online', true)->count(),
            'onu_offline' => OnuDevice::where('is_online', false)->count(),
        ];
    }

    protected function chartData(): array
    {
        $days = collect(range(0, 13))->map(fn ($i) => today()->subDays(13 - $i));

        return [
            'daily_collection' => [
                'labels' => $days->map(fn ($d) => $d->format('d M'))->all(),
                'data' => $days->map(fn ($d) => (float) Payment::whereDate('payment_date', $d)->where('status', 'completed')->sum('amount'))->all(),
            ],
            'monthly_revenue' => [
                'labels' => collect(range(1, 12))->map(fn ($m) => \Carbon\Carbon::create(null, $m)->format('M'))->all(),
                'data' => collect(range(1, 12))->map(fn ($m) => (float) Payment::whereMonth('payment_date', $m)->whereYear('payment_date', now()->year)->where('status', 'completed')->sum('amount'))->all(),
            ],
            'customer_growth' => [
                'labels' => $days->map(fn ($d) => $d->format('d M'))->all(),
                'data' => $days->map(fn ($d) => Customer::whereDate('created_at', $d)->count())->all(),
            ],
            'package_distribution' => [
                'labels' => \App\Models\Package::withCount('customers')->orderByDesc('customers_count')->limit(6)->pluck('name')->all(),
                'data' => \App\Models\Package::withCount('customers')->orderByDesc('customers_count')->limit(6)->pluck('customers_count')->all(),
            ],
        ];
    }

    public function defaultWidgets(): array
    {
        return [
            'customers' => true, 'billing' => true, 'network' => true, 'charts' => true,
        ];
    }
}