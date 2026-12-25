@extends('layouts.app')
@section('title','Client Logs')
@section('content')
<style>
.cl{font-size:14px;color:#b7c7d7;background:#2e3842;padding:20px;min-height:78vh}
.cl :is(header,nav,section,.bar,.cards){display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.cl header,.cl section,.cl .bar{justify-content:space-between}
.cl h1{font-size:22px;font-weight:700;color:white}
.cl h2{font-size:16px;font-weight:600;margin-bottom:15px}
.cl section,.cl article{background:#36414c;border-radius:5px;padding:18px;margin-top:22px}
.cl dl{display:grid;grid-template-columns:auto auto;gap:10px 55px}
.cl mark{background:#38b98e;color:white;font:bold 14px monospace;padding:3px 6px;border-radius:4px}
.cl :is(button,select,input){background:#414e5b;padding:7px 11px;color:white;border:1px solid #4c5966;border-radius:3px}
.cl button:disabled{opacity:.45}
.cl nav a{padding:12px;border-radius:5px}
.cl nav a:hover,.cl [aria-current],.cl button:hover:not(:disabled){background:#546de5;color:white}
.cl svg{display:inline;width:16px;height:16px;vertical-align:middle;margin-right:5px}
.cl .cards{margin:48px 0 30px;gap:2%}
.cl .cards div{flex:0 1 23%;min-width:155px;background:white;padding:10px 18px;color:#667686;border-radius:5px;border-left:3px solid var(--accent);margin-bottom:8px}
.cl .cards strong{display:block;font-size:24px;color:var(--accent)}
.cl table{width:100%;text-align:left;border-collapse:collapse;margin:15px 0}
.cl th,.cl td{padding:9px;border-bottom:1px solid #46525e;max-width:480px;overflow-wrap:anywhere}
.cl th{background:#404c58;color:#e1ecfa;white-space:nowrap;cursor:pointer}
.cl th:after{content:' ↕';opacity:.45}
.cl .current{background:#344950}
.cl .credit{color:#54daa9}.cl .debit{color:#ff8383}
.cl .scroll{overflow:auto}
.cl .bar{margin-top:15px}
@media print{body *{visibility:hidden}.cl,.cl *{visibility:visible;color:black!important;background:white!important}.cl{position:absolute;inset:0;padding:0;font-size:10px}.cl :is(nav,.bar,button,.cards,header a){display:none}.cl .scroll{overflow:visible}.cl table{table-layout:fixed}.cl th{white-space:normal}}
</style>
<div class="cl" id="client-logs">
    <header>
        <h1><i data-lucide="list"></i> Client Logs · {{ $customer->pppoe_username }}</h1>
        <a href="{{ route('admin.customers.show',$customer) }}">Clients › {{ $customer->full_name }} › Logs</a>
    </header>
    <section>
        <dl>
            <dt>Subscription</dt><dd><a href="{{ route('admin.customers.show',$customer) }}"><b>{{ $customer->pppoe_username }}</b> ←</a></dd>
            <dt>Current MAC</dt><dd><mark>{{ $mac ?: '—' }}</mark>
                @if($mac)<button id="copy-mac" aria-label="Copy MAC"><i data-lucide="copy"></i></button>@endif
            </dd>
            <dt>Mobile</dt><dd>{{ $customer->phone_primary }}</dd>
        </dl>
        <nav>
            @foreach($tabs as $key=>[$label,$icon])
                <a href="{{ route('admin.customers.logs',[$customer,$key]) }}" @if($key === $tab) aria-current="page" @endif><i data-lucide="{{ $icon }}"></i>{{ $key==='recharge' ? 'Recharge' : $label }}</a>
            @endforeach
        </nav>
    </section>
    <div class="cards">
        @foreach($stats as $name=>$value)
            <div style="--accent:{{ ['#3884ed','#24ac9a','#ef6868','#eca70e'][$loop->index] }}"><strong>{{ $value }}</strong>{{ $name }}</div>
        @endforeach
    </div>
    <article>
        <h2><i data-lucide="{{ $tabs[$tab][1] }}"></i>{{ $title }}</h2>
        @if($tab==='sessions')<small>Usage grouped by session start date.</small>@endif
        <div class="bar">
            <div>Show <select aria-label="Entries per page">@foreach([10,25,50,100] as $n)<option @selected($n===25)>{{ $n }}</option>@endforeach</select> entries
                <button id="copy-logs">Copy</button> <button id="csv-logs">CSV</button> <button onclick="window.print()">Print</button>
            </div>
            <label>Search <input type="search"></label>
        </div>
        <div class="scroll">
            <table>
                <thead><tr><th>#</th>@foreach($columns as $column)<th tabindex="0">{{ $column }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr class="{{ $tab==='mac' && end($row)==='Current' ? 'current' : '' }}">
                            <td>{{ $loop->iteration }}</td>
                            @foreach($row as $index=>$value)
                                <td class="{{ $tab==='recharge' && $value !== null ? ([1=>'debit',2=>'credit'][$index] ?? '') : '' }}">{{ $value ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="text-center" id="no-logs" hidden>No {{ strtolower($tabs[$tab][0]) }} found.</p>
        </div>
        <div class="bar">
            <span id="result-count" aria-live="polite"></span>
            <div><button id="prev">Previous</button> <span id="page"></span> <button id="next">Next</button></div>
        </div>
    </article>
</div>
<script>
(() => {
    const root = document.getElementById('client-logs');
    const get = selector => root.querySelector(selector);
    const body = get('tbody'), rows = [...body.rows];
    const values = row => [...row.cells].map(cell => cell.textContent.trim());
    let page = 0, filtered = rows, sort = -1, direction = 1;
    function render() {
        const term = get('input').value.toLowerCase();
        filtered = rows.filter(row => values(row).join(' ').toLowerCase().includes(term));
        const size = Number(get('select').value), start = size * page;
        body.replaceChildren(...filtered.slice(start,start+size));
        get('#no-logs').hidden = !!filtered.length;
        get('#result-count').textContent = 'Showing '+(filtered.length ? start+1 : 0)+' to '+Math.min(start+size,filtered.length)+' of '+filtered.length+' entries';
        get('#prev').disabled = page === 0;
        get('#next').disabled = start+size >= filtered.length;
        get('#page').textContent = filtered.length ? page+1 : '';
    }
    get('input').oninput = get('select').onchange = () => { page=0; render(); };
    get('#prev').onclick = () => { page--; render(); };
    get('#next').onclick = () => { page++; render(); };
    [...get('thead').rows[0].cells].forEach((th,i) => {
        th.onclick = () => {
            direction = sort===i ? -direction : 1;
            sort=i;
            rows.sort((a,b) => direction*a.cells[i].textContent.localeCompare(b.cells[i].textContent,undefined,{numeric:true}));
            page=0; render();
        };
        th.onkeydown = e => { if (e.key==='Enter') th.click(); };
    });
    async function copy(text) {
        try { await navigator.clipboard.writeText(text); get('#result-count').textContent='Copied'; }
        catch { window.prompt('Copy text',text); }
    }
    if (get('#copy-mac')) get('#copy-mac').onclick = () => copy(get('mark').textContent);
    const data = () => [get('thead').rows[0],...filtered].map(row => values(row).map(v => /^[=+@-]/.test(v) ? "'"+v : v));
    get('#copy-logs').onclick = () => copy(data().map(row => row.map(v=>v.replace(/[\t\r\n]/g,' ')).join('\t')).join('\n'));
    get('#csv-logs').onclick = () => {
        const csv = data().map(row => row.map(v=>'"'+v.replaceAll('"','""')+'"').join(',')).join('\r\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\ufeff',csv],{type:'text/csv;charset=utf-8'}));
        link.download = 'client-{{ $customer->id }}-{{ $tab }}.csv';
        link.click();
        setTimeout(()=>URL.revokeObjectURL(link.href),1000);
    };
    window.addEventListener('beforeprint',()=>body.replaceChildren(...filtered));
    window.addEventListener('afterprint',render);
    render();
})();
</script>
@endsection
