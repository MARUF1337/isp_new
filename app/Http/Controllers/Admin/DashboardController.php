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
        // Skip DB-based cache for widgets on initial test to avoid connection issues during boot
        $widgets = $this->defaultWidgets();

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
            'statCards' => $this->statCards(),
            'dueExpiry' => $this->dueExpiryList(),
            'totalRecharge' => $this->totalRecharge(),
            'latestRecharge' => $this->latestRecharge(),
            'customerActivity' => $this->customerActivity(),
            'topDueClients' => $this->topDueClients(),
            'expireSoonClients' => $this->expireSoonClients(),
            'monthlySales' => $this->monthlySales(),
            'monthlySalesWithDue' => $this->monthlySalesWithDue(),
            'collectionSummary' => $this->collectionSummary(),
            'salesUserGrowth' => $this->salesUserGrowth(),
        ];
    }

    protected function statCards(): array
    {
        $now = now();
        $thisMonth = ['month' => $now->month, 'year' => $now->year];
        $lastMonthDt = $now->copy()->subMonth();
        $lastMonth = ['month' => $lastMonthDt->month, 'year' => $lastMonthDt->year];
        $yesterday = today()->subDay();

        $activeStatuses = ['active', 'online'];

        $completed = fn ($date = null, $dateCol = 'payment_date') => Payment::where('status', 'completed')
            ->when($date, fn ($q) => $q->whereDate($dateCol, $date));

        $home = fn ($q) => $q->where('connection_type', 'pppoe');
        $hotspot = fn ($q) => $q->where('connection_type', 'hotspot');

        // Sales helpers
        $salesTodayHome = (float) $completed(today())->whereHas('customer', $home)->sum('amount');
        $salesTodayHotspot = (float) $completed(today())->whereHas('customer', $hotspot)->sum('amount');
        $salesYestHome = (float) $completed($yesterday)->whereHas('customer', $home)->sum('amount');
        $salesYestHotspot = (float) $completed($yesterday)->whereHas('customer', $hotspot)->sum('amount');

        $salesThisMonth = (float) Payment::where('status', 'completed')
            ->whereMonth('payment_date', $thisMonth['month'])->whereYear('payment_date', $thisMonth['year'])->sum('amount');
        $salesLastMonth = (float) Payment::where('status', 'completed')
            ->whereMonth('payment_date', $lastMonth['month'])->whereYear('payment_date', $lastMonth['year'])->sum('amount');

        $expThisMonth = (float) Expense::whereMonth('expense_date', $thisMonth['month'])->whereYear('expense_date', $thisMonth['year'])->sum('amount');
        $expLastMonth = (float) Expense::whereMonth('expense_date', $lastMonth['month'])->whereYear('expense_date', $lastMonth['year'])->sum('amount');

        $onlineThisMonth = (float) Payment::where('status', 'completed')
            ->whereMonth('payment_date', $thisMonth['month'])->whereYear('payment_date', $thisMonth['year'])
            ->whereNot('payment_method', 'cash')->sum('amount');

        return [
            // Row 1
            ['label' => 'Total Client', 'value' => Customer::count(), 'icon' => 'users', 'color' => 'rose'],
            ['label' => 'This Month Join', 'value' => Customer::whereMonth('created_at', $thisMonth['month'])->whereYear('created_at', $thisMonth['year'])->count(), 'icon' => 'user-plus', 'color' => 'cyan'],
            ['label' => 'Last Month Join', 'value' => Customer::whereMonth('created_at', $lastMonth['month'])->whereYear('created_at', $lastMonth['year'])->count(), 'icon' => 'users', 'color' => 'rose'],
            ['label' => 'This Month Active', 'value' => Customer::whereIn('status', $activeStatuses)->whereMonth('updated_at', $thisMonth['month'])->whereYear('updated_at', $thisMonth['year'])->count(), 'icon' => 'user-check', 'color' => 'emerald'],
            ['label' => 'Last Month Active', 'value' => Customer::whereIn('status', $activeStatuses)->whereMonth('updated_at', $lastMonth['month'])->whereYear('updated_at', $lastMonth['year'])->count(), 'icon' => 'users', 'color' => 'rose'],

            // Row 2
            ['label' => 'Home Client', 'value' => Customer::where('connection_type', 'pppoe')->count(), 'icon' => 'home', 'color' => 'blue'],
            ['label' => 'Hotspot Client', 'value' => Customer::where('connection_type', 'hotspot')->count(), 'icon' => 'wifi', 'color' => 'cyan'],
            ['label' => 'Total Active Now', 'value' => Customer::whereIn('status', $activeStatuses)->count(), 'icon' => 'user-check', 'color' => 'rose'],
            ['label' => 'Home Active Now', 'value' => Customer::where('connection_type', 'pppoe')->whereIn('status', $activeStatuses)->count(), 'icon' => 'home', 'color' => 'emerald'],
            ['label' => 'Hotspot Active Now', 'value' => Customer::where('connection_type', 'hotspot')->whereIn('status', $activeStatuses)->count(), 'icon' => 'wifi', 'color' => 'emerald'],

            // Row 3
            ['label' => 'Total Expired', 'value' => Customer::where('status', 'expired')->count(), 'icon' => 'user-x', 'color' => 'amber'],
            ['label' => 'Home Expired', 'value' => Customer::where('connection_type', 'pppoe')->where('status', 'expired')->count(), 'icon' => 'home', 'color' => 'amber'],
            ['label' => 'Hotspot Expired', 'value' => Customer::where('connection_type', 'hotspot')->where('status', 'expired')->count(), 'icon' => 'wifi', 'color' => 'amber'],
            ['label' => 'Pending Client', 'value' => Customer::where('status', 'pending')->count(), 'icon' => 'user-plus', 'color' => 'blue'],
            ['label' => 'Left Client', 'value' => Customer::where('status', 'left')->count(), 'icon' => 'user-minus', 'color' => 'red'],

            // Row 4
            ['label' => 'Valid Card', 'value' => 0, 'icon' => 'credit-card', 'color' => 'emerald'],
            ['label' => 'Sold Card', 'value' => 0, 'icon' => 'credit-card', 'color' => 'red'],
            ['label' => 'Extended Client', 'value' => Customer::where('status', 'extended')->count(), 'icon' => 'users', 'color' => 'amber'],
            ['label' => 'Grace Client', 'value' => Customer::where('status', 'grace')->count(), 'icon' => 'users', 'color' => 'cyan'],
            ['label' => 'Due Client', 'value' => Customer::where('previous_due', '>', 0)->whereNotIn('status', ['left'])->count(), 'icon' => 'users', 'color' => 'amber'],

            // Row 5
            ['label' => 'Suspend Client', 'value' => Customer::where('status', 'suspended')->count(), 'icon' => 'user-x', 'color' => 'red'],
            ['label' => 'Today Hotspot Sales', 'value' => $salesTodayHotspot, 'icon' => 'dollar-sign', 'color' => 'emerald', 'isMoney' => true],
            ['label' => 'Yesterday Hotspot Sales', 'value' => $salesYestHotspot, 'icon' => 'dollar-sign', 'color' => 'rose', 'isMoney' => true],
            ['label' => 'Today Home Sales', 'value' => $salesTodayHome, 'icon' => 'dollar-sign', 'color' => 'emerald', 'isMoney' => true],
            ['label' => 'Yesterday Home Sales', 'value' => $salesYestHome, 'icon' => 'dollar-sign', 'color' => 'rose', 'isMoney' => true],

            // Row 6
            ['label' => 'This Month Sales', 'value' => $salesThisMonth, 'icon' => 'dollar-sign', 'color' => 'emerald', 'isMoney' => true],
            ['label' => 'This Month Profit', 'value' => $salesThisMonth - $expThisMonth, 'icon' => 'pie-chart', 'color' => 'rose', 'isMoney' => true],
            ['label' => 'Last Month Profit', 'value' => $salesLastMonth - $expLastMonth, 'icon' => 'pie-chart', 'color' => 'rose', 'isMoney' => true],
            ['label' => 'Merchant In This Month', 'value' => 0, 'icon' => 'book', 'color' => 'rose', 'isMoney' => true],
            ['label' => 'Online In This Month', 'value' => $onlineThisMonth, 'icon' => 'book', 'color' => 'rose', 'isMoney' => true],

            // Row 7
            ['label' => 'Total POP', 'value' => \App\Models\Zone::count(), 'icon' => 'users', 'color' => 'rose'],
            ['label' => 'Last Month Sales', 'value' => $salesLastMonth, 'icon' => 'dollar-sign', 'color' => 'rose', 'isMoney' => true],
        ];
    }

    protected function dueExpiryList()
    {
        return Customer::whereIn('status', ['active', 'online', 'offline'])
            ->where('expiration_date', '>=', today())
            ->orderBy('expiration_date', 'asc')
            ->with('package')
            ->get(['id', 'customer_id', 'full_name', 'pppoe_username', 'package_id', 'expiration_date', 'monthly_bill', 'previous_due', 'status']);
    }

    protected function totalRecharge()
    {
        return Payment::where('status', 'completed')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->with('customer')
            ->limit(50)
            ->get(['id', 'customer_id', 'amount', 'payment_method', 'payment_date']);
    }

    protected function latestRecharge()
    {
        return Payment::where('status', 'completed')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->with('customer')
            ->limit(20)
            ->get(['id', 'customer_id', 'amount', 'payment_method', 'payment_date']);
    }

    protected function customerActivity()
    {
        return \DB::table('customer_sessions')
            ->join('customers', 'customers.id', '=', 'customer_sessions.customer_id')
            ->orderByDesc('customer_sessions.connected_at')
            ->limit(20)
            ->select(
                'customers.customer_id',
                'customers.full_name',
                'customer_sessions.connected_at',
                'customer_sessions.disconnected_at',
                'customer_sessions.uptime_seconds',
                'customer_sessions.status'
            )
            ->get();
    }

    protected function topDueClients()
    {
        return Customer::where('previous_due', '>', 0)
            ->orderByDesc('previous_due')
            ->with('package')
            ->limit(50)
            ->get(['id', 'customer_id', 'full_name', 'pppoe_username', 'package_id', 'previous_due', 'phone_primary', 'expiration_date']);
    }

    protected function expireSoonClients()
    {
        return Customer::whereIn('status', ['active', 'online', 'offline'])
            ->where('expiration_date', '>=', today())
            ->where('expiration_date', '<=', today()->addDays(30))
            ->orderBy('expiration_date', 'asc')
            ->with('package')
            ->limit(50)
            ->get(['id', 'customer_id', 'full_name', 'pppoe_username', 'package_id', 'previous_due', 'phone_primary', 'expiration_date']);
    }

    protected function monthlySales()
    {
        $days = collect(range(0, 29))->map(fn ($i) => today()->subDays(29 - $i));

        return $days->map(function ($day) {
            $payments = Payment::whereDate('payment_date', $day)->where('status', 'completed');
            return [
                'date' => $day->format('d/m/Y'),
                'amount' => (float) (clone $payments)->sum('amount'),
                'new_user' => Customer::whereDate('created_at', $day)->count(),
                'expiry' => Customer::whereDate('expiration_date', $day)->count(),
                'due' => (float) Customer::whereDate('expiration_date', $day)->sum('previous_due'),
                'recharge' => (clone $payments)->count(),
            ];
        })->values();
    }

    protected function monthlySalesWithDue()
    {
        $days = collect(range(0, 29))->map(fn ($i) => today()->subDays(29 - $i));

        return $days->map(function ($day) {
            $payments = Payment::whereDate('payment_date', $day)->where('status', 'completed');
            return [
                'date' => $day->format('d/m/Y'),
                'amount' => (float) (clone $payments)->sum('amount'),
                'new_user' => Customer::whereDate('created_at', $day)->count(),
                'expiry' => Customer::whereDate('expiration_date', $day)->count(),
                'due' => (float) Invoice::whereDate('due_date', $day)->where('status', '!=', 'paid')->sum('due_amount'),
                'recharge' => (clone $payments)->count(),
            ];
        })->values();
    }

    protected function collectionSummary()
    {
        $today = (float) Payment::whereDate('payment_date', today())->where('status', 'completed')->sum('amount');
        $month = (float) Payment::whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)->where('status', 'completed')->sum('amount');
        $year = (float) Payment::whereYear('payment_date', now()->year)->where('status', 'completed')->sum('amount');

        // Target from settings or defaults
        $todayTarget = max($today, 1);
        $monthTarget = max($month, 1);
        $yearTarget = max($year, 1);

        return [
            ['label' => 'Today', 'value' => $today, 'target' => $todayTarget, 'color' => '#0ea5e9'],
            ['label' => 'Month', 'value' => $month, 'target' => $monthTarget, 'color' => '#0ea5e9'],
            ['label' => 'Year', 'value' => $year, 'target' => $yearTarget, 'color' => '#22c55e'],
        ];
    }

    protected function salesUserGrowth()
    {
        $days = collect(range(0, 29))->map(fn ($i) => today()->subDays(29 - $i));

        return [
            'labels' => $days->map(fn ($d) => $d->format('d M'))->all(),
            'sales' => $days->map(fn ($d) => (float) Payment::whereDate('payment_date', $d)->where('status', 'completed')->sum('amount'))->all(),
            'users' => $days->map(fn ($d) => Customer::whereDate('created_at', $d)->count())->all(),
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