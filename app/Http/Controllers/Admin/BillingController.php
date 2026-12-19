<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\Billing\BillingEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BillingController extends Controller
{
    public function __construct(protected BillingEngine $billing) {}

    public function index(Request $request)
    {
        $query = Invoice::with(['customer', 'package']);

        if ($term = $request->get('search')) {
            $query->where(function ($q) use ($term) {
                $q->where('invoice_number', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$term}%")
                        ->orWhere('customer_id', 'like', "%{$term}%"));
            });
        }

        foreach (['status' => null, 'customer_id' => null] as $filter => $_) {
            if ($value = $request->get($filter)) {
                $query->where($filter, $value);
            }
        }

        $invoices = $query->latest()->paginate(25)->withQueryString();

        $stats = [
            'total' => Invoice::count(),
            'unpaid' => Invoice::where('status', 'unpaid')->count(),
            'partial' => Invoice::where('status', 'partially_paid')->count(),
            'paid' => Invoice::where('status', 'paid')->count(),
            'overdue' => Invoice::where('status', 'overdue')->count(),
            'total_due' => Invoice::whereIn('status', ['unpaid', 'partially_paid', 'overdue'])->sum('due_amount'),
        ];

        return view('admin.invoices.index', compact('invoices', 'stats'));
    }

    public function create()
    {
        return view('admin.invoices.create', [
            'customers' => Customer::with('package')->whereNotIn('status', ['left'])->orderBy('full_name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'billing_period_start' => 'nullable|date',
            'billing_period_end' => 'nullable|date|after_or_equal:billing_period_start',
            'notes' => 'nullable|string|max:1000',
        ]);

        $customer = Customer::with('package')->findOrFail($data['customer_id']);

        if (!$customer->package) {
            return back()->withErrors(['customer_id' => 'Customer has no package assigned.']);
        }

        $invoice = $this->billing->generateInvoice(
            $customer,
            $data['billing_period_start'] ?? null,
            $data['billing_period_end'] ?? null
        );

        if ($data['notes'] ?? false) {
            $invoice->update(['notes' => $data['notes']]);
        }

        return redirect()->route('admin.invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} generated.");
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['customer.router', 'customer.package', 'package', 'payments']);

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'transactions' => $invoice->transactions()->latest()->get(),
        ]);
    }

    /** Record a payment against an invoice. */
    public function pay(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:cash,bkash,nagad,rocket,bank,online',
            'transaction_reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $res = $this->billing->payInvoice($invoice, $data);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error',
            ($res['ok'] ?? false)
                ? "Payment recorded against {$invoice->invoice_number}."
                : ($res['message'] ?? 'Payment failed.'));
    }

    public function cancel(Invoice $invoice)
    {
        if ($invoice->paid_amount > 0) {
            return back()->withErrors(['cancel' => 'Cannot cancel an invoice that has payments. Reverse payments first.']);
        }

        $invoice->update(['status' => 'cancelled']);

        return back()->with('success', "Invoice {$invoice->invoice_number} cancelled.");
    }

    public function pdf(Invoice $invoice)
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.invoices.pdf', [
            'invoice' => $invoice->load(['customer.router', 'package']),
        ]);

        return $pdf->download("{$invoice->invoice_number}.pdf");
    }

    public function printInvoice(Invoice $invoice)
    {
        return view('admin.invoices.print', ['invoice' => $invoice->load(['customer.router', 'package'])]);
    }

    public function thermal(Invoice $invoice)
    {
        return view('admin.invoices.thermal', ['invoice' => $invoice->load(['customer.router', 'package'])]);
    }

    public function payments(Request $request)
    {
        $query = Payment::with(['customer', 'invoice', 'collector']);

        if ($term = $request->get('search')) {
            $query->where(function ($q) use ($term) {
                $q->where('payment_number', 'like', "%{$term}%")
                    ->orWhere('transaction_reference', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('full_name', 'like', "%{$term}%")
                        ->orWhere('customer_id', 'like', "%{$term}%"));
            });
        }

        if ($method = $request->get('payment_method')) {
            $query->where('payment_method', $method);
        }

        if ($request->get('today')) {
            $query->whereDate('payment_date', today());
        }

        $payments = $query->latest('payment_date')->paginate(25)->withQueryString();

        $stats = [
            'today_total' => Payment::whereDate('payment_date', today())->where('status', 'completed')->sum('amount'),
            'month_total' => Payment::whereMonth('payment_date', now()->month)->whereYear('payment_date', now()->year)
                ->where('status', 'completed')->sum('amount'),
            'count_today' => Payment::whereDate('payment_date', today())->where('status', 'completed')->count(),
        ];

        return view('admin.payments.index', compact('payments', 'stats'));
    }

    /** Reverse a payment (financial records preserved, reversed entry added). */
    public function reversePayment(Request $request, Payment $payment)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);

        if ($payment->status === 'reversed') {
            return back()->withErrors(['reverse' => 'Payment already reversed.']);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $data) {
            $payment->update(['status' => 'reversed', 'notes' => ($payment->notes ?? '') . ' | Reversed: ' . $data['reason']]);

            if ($payment->invoice_id) {
                $invoice = $payment->invoice;
                $paid = max(0, (float) $invoice->paid_amount - (float) $payment->amount);
                $due = (float) $invoice->total_amount - $paid;
                $invoice->update([
                    'paid_amount' => $paid,
                    'due_amount' => $due,
                    'status' => $paid <= 0 ? 'unpaid' : ($due <= 0 ? 'paid' : 'partially_paid'),
                ]);
            }

            \App\Models\Transaction::create([
                'transaction_number' => 'TXN-' . now()->format('Y') . '-' . str_pad((string) (\App\Models\Transaction::withTrashed()->count() + 1), 5, '0', STR_PAD_LEFT),
                'customer_id' => $payment->customer_id,
                'payment_id' => $payment->id,
                'type' => 'debit',
                'category' => 'payment_reversal',
                'amount' => $payment->amount,
                'description' => 'Payment reversal: ' . $data['reason'],
                'created_by' => Auth::id(),
            ]);
        });

        return back()->with('success', 'Payment reversed.');
    }
}
