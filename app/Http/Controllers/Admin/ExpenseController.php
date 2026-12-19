<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::with(['creator', 'approver']);

        if ($term = $request->get('search')) {
            $query->where(function ($q) use ($term) {
                $q->where('expense_number', 'like', "%{$term}%")
                    ->orWhere('vendor_name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        foreach (['category' => null] as $filter => $_) {
            if ($value = $request->get($filter)) {
                $query->where($filter, $value);
            }
        }

        if ($from = $request->get('from')) {
            $query->whereDate('expense_date', '>=', $from);
        }
        if ($to = $request->get('to')) {
            $query->whereDate('expense_date', '<=', $to);
        }

        $expenses = $query->latest('expense_date')->paginate(25)->withQueryString();

        $stats = [
            'today' => (float) Expense::whereDate('expense_date', today())->sum('amount'),
            'month' => (float) Expense::whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)->sum('amount'),
            'year' => (float) Expense::whereYear('expense_date', now()->year)->sum('amount'),
            'count_month' => Expense::whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)->count(),
        ];

        return view('admin.expenses.index', compact('expenses', 'stats'));
    }

    public function create()
    {
        return view('admin.expenses.create', ['categories' => $this->categories()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['expense_number'] = 'EXP-' . now()->format('Y') . '-' . str_pad((string) (Expense::withTrashed()->count() + 1), 5, '0', STR_PAD_LEFT);
        $data['created_by'] = auth()->id();

        Expense::create($data);

        return redirect()->route('admin.expenses.index')->with('success', 'Expense recorded.');
    }

    public function show(Expense $expense)
    {
        return view('admin.expenses.show', ['expense' => $expense->load('creator', 'approver')]);
    }

    public function edit(Expense $expense)
    {
        return view('admin.expenses.edit', ['expense' => $expense, 'categories' => $this->categories()]);
    }

    public function update(Request $request, Expense $expense)
    {
        $expense->update($this->validated($request));

        return redirect()->route('admin.expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return redirect()->route('admin.expenses.index')->with('success', 'Expense deleted.');
    }

    public function approve(Expense $expense)
    {
        $expense->update(['approved_by' => auth()->id()]);

        return back()->with('success', 'Expense approved.');
    }

    protected function categories(): array
    {
        return ['salary', 'office_rent', 'electricity', 'internet_bandwidth', 'equipment', 'transport', 'marketing', 'maintenance', 'other'];
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'vendor_name' => 'nullable|string|max:255',
            'receipt_number' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
        ]);
    }
}
