<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['customer', 'invoice', 'payment', 'creator']);

        if ($term = $request->get('search')) {
            $query->where(function ($q) use ($term) {
                $q->where('transaction_number', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$term}%")
                        ->orWhere('customer_id', 'like', "%{$term}%"));
            });
        }

        foreach (['type' => null, 'category' => null] as $filter => $_) {
            if ($value = $request->get($filter)) {
                $query->where($filter, $value);
            }
        }

        if ($from = $request->get('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->get('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $transactions = $query->latest()->paginate(30)->withQueryString();

        $stats = [
            'credit_month' => (float) Transaction::where('type', 'credit')->whereMonth('created_at', now()->month)->sum('amount'),
            'debit_month' => (float) Transaction::where('type', 'debit')->whereMonth('created_at', now()->month)->sum('amount'),
            'count' => Transaction::count(),
        ];

        return view('admin.transactions.index', compact('transactions', 'stats'));
    }
}
