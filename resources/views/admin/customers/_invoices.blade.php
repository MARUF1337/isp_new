<section class="p-4 text-sm client-invoices">
<style>
.client-invoices :is(td,th){padding:10px;border-bottom:1px solid #94a3b844;text-align:left;white-space:nowrap}
.client-invoices th{background:#94a3b811}
.client-invoices :is(select,input){border:1px solid #94a3b866;border-radius:4px;padding:6px;background:transparent}
.client-invoices option{color:#334155}
.client-invoices .print-link{background:#247ace;color:white;padding:5px 8px;border-radius:4px}
</style>
<h2 class="font-semibold text-lg mb-4">Client Invoices: {{ $customer->customer_id }}</h2>
<form method="get" action="{{ route('admin.customers.show',$customer) }}#client-history" class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <label>Show <select name="entries" onchange="this.form.submit()">
        @foreach([10,25,50,100] as $size)
            <option @selected($size === $invoices->perPage())>{{ $size }}</option>
        @endforeach
    </select> entries</label>
    <label>Search <input type="search" name="invoice_search" value="{{ request()->string('invoice_search') }}">
        <button class="text-sky-600">Search</button>
    </label>
</form>
<div class="overflow-x-auto mb-4">
<table class="w-full">
<thead><tr>
@foreach(['Inv ID','Inv Time','Expire Time','Method','Bill (Tk)','Done By','Description','Remarks','Due','Status','Actions'] as $heading)
<th>{{ $heading }}</th>
@endforeach
</tr></thead>
<tbody>
@forelse($invoices as $invoice)
    @php $paid = $invoice->payments->where('status','completed'); @endphp
    <tr>
        <td><a class="text-sky-600" href="{{ route('admin.invoices.show',$invoice) }}">{{ $invoice->invoice_number }}</a></td>
        <td>{{ $invoice->created_at?->format('Y-m-d H:i:s') }}</td>
        <td>{{ $invoice->service_expires_at?->format('Y-m-d H:i:s') ?? $invoice->billing_period_end?->toDateString() }}</td>
        <td>{{ $paid->pluck('payment_method')->unique()->map(fn($method)=>ucfirst(str_replace('_',' ',$method)))->join(', ') ?: '—' }}</td>
        <td>{{ number_format($invoice->total_amount,2) }}</td>
        <td>{{ $paid->pluck('collector.name')->filter()->unique()->join(', ') ?: '—' }}</td>
        <td>{{ $invoice->notes ?: 'Service Bill' }}</td>
        <td>{{ $paid->pluck('notes')->filter()->join(', ') ?: '—' }}</td>
        <td>{{ number_format($invoice->due_amount,2) }}</td>
        <td>{{ ucfirst($invoice->status) }}</td>
        <td>
            @if($invoice->status === 'unpaid' && !$paid->count() && $invoice->paid_amount == 0)
                <form style="display:inline" method="post" action="{{ route('admin.invoices.cancel',$invoice) }}" onsubmit="return confirm('Cancel this unpaid invoice?')">
                    @csrf<button class="text-red-600">Cancel</button>
                </form>
            @endif
            <a class="print-link" target="_blank" rel="noopener" href="{{ route('admin.invoices.print',$invoice) }}">Print</a>
            <a class="print-link" style="background:#138998" target="_blank" rel="noopener" href="{{ route('admin.invoices.thermal',$invoice) }}">Thermal</a>
        </td>
    </tr>
@empty
<tr><td colspan="11">No matching invoices</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $invoices->links() }}
</section>
