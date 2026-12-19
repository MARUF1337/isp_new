<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Reseller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ResellerController extends Controller
{
    public function index(Request $request)
    {
        $query = Reseller::with('zone')->withCount('customers');

        if ($term = $request->get('search')) {
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('reseller_id', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        $resellers = $query->orderBy('name')->paginate(20)->withQueryString();

        $stats = [
            'total' => Reseller::count(),
            'active' => Reseller::where('is_active', true)->count(),
            'sales_month' => (float) Payment::whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)
                ->where('status', 'completed')->whereNotNull('reseller_id')->sum('amount'),
            'commission_month' => (float) Payment::whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)
                ->where('status', 'completed')->whereNotNull('reseller_id')->sum('reseller_commission'),
        ];

        return view('admin.resellers.index', compact('resellers', 'stats'));
    }

    public function create()
    {
        return view('admin.resellers.create', [
            'zones' => \App\Models\Zone::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $data['reseller_id'] = 'RES-' . strtoupper(Str::random(3)) . str_pad((string) (Reseller::withTrashed()->max('id') + 1), 4, '0', STR_PAD_LEFT);
        $data['balance'] = $data['balance'] ?? 0;

        if ($request->filled('portal_password')) {
            $data['portal_password'] = Hash::make($request->input('portal_password'));
        }

        Reseller::create($data);

        return redirect()->route('admin.resellers.index')->with('success', 'Reseller created.');
    }

    public function show(Reseller $reseller)
    {
        $sales = Payment::where('reseller_id', $reseller->id)->where('status', 'completed')
            ->selectRaw('DATE(payment_date) as day, SUM(amount) as total')
            ->whereMonth('payment_date', now()->month)->groupBy('day')->orderBy('day')->get();

        return view('admin.resellers.show', [
            'reseller' => $reseller->load('zone')->loadCount('customers'),
            'customers' => $reseller->customers()->with('package')->latest()->paginate(15),
            'recentPayments' => Payment::with('customer')->where('reseller_id', $reseller->id)->latest('payment_date')->limit(20)->get(),
            'sales' => $sales,
        ]);
    }

    public function edit(Reseller $reseller)
    {
        return view('admin.resellers.edit', [
            'reseller' => $reseller,
            'zones' => \App\Models\Zone::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Reseller $reseller)
    {
        $data = $this->validated($request, $reseller->id);

        if ($request->filled('portal_password')) {
            $data['portal_password'] = Hash::make($request->input('portal_password'));
        } else {
            unset($data['portal_password']);
        }

        $reseller->update($data);

        return redirect()->route('admin.resellers.index')->with('success', 'Reseller updated.');
    }

    public function destroy(Reseller $reseller)
    {
        if ($reseller->customers()->exists()) {
            return back()->withErrors(['delete' => 'Reseller has customers. Reassign them first.']);
        }

        $reseller->delete();

        return redirect()->route('admin.resellers.index')->with('success', 'Reseller deleted.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'zone_id' => 'nullable|exists:zones,id',
            'commission_percentage' => 'required|numeric|min:0|max:100',
            'balance' => 'nullable|numeric',
            'is_active' => 'nullable|boolean',
            'portal_password' => 'nullable|string|min:6|max:64',
            'notes' => 'nullable|string|max:1000',
        ]);
    }
}
