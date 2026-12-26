@extends('layouts.app')
@section('title',$title)
@section('content')
<style>
.br{--base:#303942;--card:#35404b;--field:#3c4752;--line:#fff1;--ink:#edf3f8;--muted:#b5c3d0;--accent:#3986f7;background:var(--base);padding:clamp(12px,1.5vw,26px);color:var(--muted);font-size:13px;line-height:1.5;border-radius:6px;min-height:72vh}
.br h1,.br h2,.br th,.br strong,.br button,.br a{color:var(--ink);font-weight:600}
.br h1{font-size:19px}.br h2{font-size:15px;padding-bottom:16px;border-bottom:1px solid var(--line);margin-bottom:20px}
.br .bar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
.br .panel,.br .stat{background:var(--card);padding:16px;margin-top:20px;border-radius:5px;min-width:0}
.br .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(170px,100%),1fr));gap:12px}
.br .stat strong{display:block;font-size:20px;margin-top:7px}
.br .stat i,.br .stat svg{float:right;color:#51cbdc;width:26px;height:26px}
.br .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(195px,100%),1fr));gap:18px;align-items:end}
.br input,.br select,.br button,.br .reset{background:var(--field);border:1px solid var(--line);border-radius:3px;padding:6px 10px;font:inherit;color:inherit;min-height:32px;color-scheme:dark;max-width:100%}
.br select{padding-right:28px}.br .fields :is(input:not([type=checkbox]),select){width:100%;display:block;margin-top:7px}
.br button,.br .reset{color:var(--ink);cursor:pointer}.br button:hover,.br .primary,.br .pages .current{background:var(--accent);color:white}
.br .scroll{overflow:auto;margin:12px 0}.br table{width:100%;border-collapse:collapse;white-space:nowrap;text-align:left}
.br td,.br th{padding:7px 9px;border-bottom:1px solid var(--line)}
.br th,.br tfoot,.br tbody tr:nth-child(even){background:#fff1}.br tbody tr:hover{background:#ffffff0e}
.br th{cursor:pointer}.br th span{float:right;opacity:.5;margin-left:12px}
.br .pages button{border-radius:50%;min-width:32px;margin:2px;padding:4px}.br button:disabled{opacity:.45;cursor:default}
.br .tabs{display:flex;gap:8px;overflow:auto;border-bottom:1px solid var(--line);margin-bottom:24px}
.br .tabs a{padding:11px 16px;white-space:nowrap}.br .tabs .on{background:#fff1;border-bottom:2px solid var(--accent)}
.br .summary{max-width:480px;border:1px solid var(--line);padding:20px;margin-top:24px}
.br .badge{border:1px solid currentColor;border-radius:4px;padding:1px 5px;font-size:12px;font-weight:600}
.br .scroll a{color:#59dcff}.br progress{accent-color:#48c9e4;display:block;width:100%;height:10px}
@media print{
@page{size:landscape;margin:10mm}
body:has(.br) :is(aside,nav,header,footer,.no-print){display:none!important}
body:has(.br) *{background:white!important;color:#111!important;overflow:visible!important;box-shadow:none!important;max-height:none!important}
body:has(.br) main,.br{padding:0!important;margin:0!important}
.br table{white-space:normal;font-size:9px;overflow-wrap:anywhere;table-layout:fixed}
.br td,.br th{padding:3px;border-bottom:1px solid #ddd}.br tr{break-inside:avoid}
}
</style>
<section class="br">
<div class="bar"><h1>{{ $title }}</h1><span class="no-print">Reports　›　{{ $title }}</span></div>
@if($cards)
<div class="stats">
@foreach($cards as $label=>$value)
<div class="stat"><i data-lucide="{{ ['activity','users','wallet','receipt','calculator'][$loop->index] }}"></i>{{ $label }}<strong>{{ $value }}</strong></div>
@endforeach
</div>
@endif
@if($filters)
<div class="panel no-print">
@if($tabs)
<div class="tabs">
@foreach($tabs as $key=>$text)
<a href="{{ request()->fullUrlWithQuery(['tab'=>$key,'page'=>1,'sort'=>0]) }}" class="{{ request('tab','login')===$key?'on':'' }}">{{ $text }}</a>
@endforeach
</div>
@endif
@if(in_array($page,['active-users','invoices']))
<h2>{{ $page==='active-users'?'Search Filters':'Search Information' }}</h2>
@endif
<form id="billing-filter" class="fields" method="get">
@if($tabs)<input type="hidden" name="tab" value="{{ request('tab','login') }}">@endif
@foreach($filters as $key=>$field)
<label>
@if($field['options']==='checkbox')
<input type="checkbox" name="{{ $key }}" value="1" @checked($field['value'])> {{ $field['label'] }}
@else
{{ $field['label'] }}
@if(is_array($field['options']))
<select name="{{ $key }}">
@unless($key==='by')<option value="">All</option>@endunless
@foreach($field['options'] as $id=>$name)
<option value="{{ $id }}" @selected((string)$id===$field['value'])>{{ $name }}</option>
@endforeach
</select>
@else
<input type="{{ $field['options'] }}" name="{{ $key }}" value="{{ $field['value'] }}" @required($field['options']==='month')>
@endif
@endif
</label>
@endforeach
<div><button class="primary">{{ match($page){'active-users'=>'Generate Report','pop-sales'=>'Filter','invoices'=>'Submit',default=>'Search'} }}</button>
<a class="reset" href="{{ request()->url() }}">Reset</a></div>
</form>
</div>
@endif
<div class="panel">
@if($tabs)
<div class="bar">
<label>Show <select form="billing-filter" name="entries" onchange="this.form.submit()">
@foreach([10,20,25,50,100] as $n)
<option @selected($n===$rows->perPage())>{{ $n }}</option>
@endforeach
</select> entries</label>
<label>Search <input type="search" form="billing-filter" name="search" value="{{ request()->string('search') }}" onchange="this.form.submit()"></label>
</div>
<div class="scroll"><table>
<thead><tr><th>#</th>
@foreach($columns as $i=>$col)
<th><a href="{{ request()->fullUrlWithQuery(['page'=>1,'sort'=>$i,'dir'=>request()->integer('sort')===$i && request('dir')!=='asc'?'asc':'desc']) }}">{{ $col }} ⇅</a></th>
@endforeach
</tr></thead>
<tbody>
@forelse($rows as $row)
<tr><td>{{ $rows->firstItem()+$loop->index }}</td>
@foreach($row as $cell)<td style="white-space:normal;overflow-wrap:anywhere">{{ $cell }}</td>@endforeach</tr>
@empty
<tr><td colspan="7">No matching records</td></tr>
@endforelse
</tbody></table></div>
<div class="bar"><span>Showing {{ $rows->firstItem() ?? 0 }} to {{ $rows->lastItem() ?? 0 }} of {{ $rows->total() }} entries</span>
<div class="pages">
@foreach($rows->onEachSide(2)->linkCollection() as $link)
@if($link['url'])<a style="padding:7px 11px;border-radius:50%" class="{{ $link['active']?'primary':'' }}" href="{{ $link['url'] }}">{{ $loop->first?'‹':($loop->last?'›':$link['label']) }}</a>
@elseif(!$loop->first && !$loop->last) … @endif
@endforeach
</div></div>
@else
<div class="bar no-print">
<div>
@if($page==='server-online')
<button id="reload-all">↻ Reload All</button>
@endif
<label>Show <select id="report-size">
@foreach([10,25,50,100] as $size)
<option @selected($size===(in_array($page,['online-transactions','recharge-history'])?25:10))>{{ $size }}</option>
@endforeach
</select> entries</label>
<button id="copy-data">Copy</button>
<button onclick="window.print()">Print</button>
@if(in_array($page,['month-sales','server-wise-sales','pop-sales']))<button id="report-pdf">PDF</button>@endif
<button id="export-data">Export CSV</button>
</div>
<div>
@if($page==='server-online')<input id="report-pop" type="search" placeholder="Search POP / reseller" aria-label="Search POP">@endif
<label>Search <input id="report-search" type="search" placeholder="{{ $page==='server-online'?'Search server':'' }}"></label>
</div>
</div>
@if($page==='server-online')
<div class="no-print" style="margin-top:15px"><span id="load-status"></span><progress id="load-meter"></progress></div>
@endif
<div class="scroll">
<table id="billing-grid">
<thead><tr><th data-key="-1">SL</th>
@foreach($columns as $col)
<th tabindex="0" data-key="{{ $loop->index }}">{{ $col }}<span class="no-print">⇅</span></th>
@endforeach
</tr></thead>
<tbody></tbody><tfoot></tfoot>
</table>
</div>
<div class="bar no-print"><span id="report-count"></span><div class="pages"></div></div>
@if($summary)
<div class="summary"><h2>Summary</h2><table>
@foreach($summary as $label=>$total)
<tr><td>{{ $label }}</td><td>{{ $total }}</td></tr>
@endforeach
</table></div>
@endif
@endif
</div>
</section>
@unless($tabs)
@include('admin.reports._grid')
@endunless
@endsection
