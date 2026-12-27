<style>
.account-search details{position:relative}
.account-search summary{cursor:pointer;list-style:none;border-radius:6px;padding:9px 15px;background:#3985ed24;color:#3985ed;font-weight:600}
.account-search .export-menu summary{background:#9072ff24;color:#9072ff}
.account-search nav{position:absolute;top:100%;z-index:30;min-width:80px;background:#374151;color:white;border-radius:4px;padding:4px;box-shadow:0 6px 16px #0003}
.account-search nav :is(a,button){display:block;width:100%;text-align:left;padding:6px 10px;border:none;color:inherit;background:transparent}
.account-search nav :is(a,button):hover,.account-search nav [aria-current]{background:#ffffff20}
</style>
<details @click.outside="$el.open=false" @keydown.escape="$el.open=false">
    <summary>Show {{ $customers->perPage() }} rows</summary>
    <nav>
        @foreach(\App\Support\BillingAccounts::ROWS as $size)
            <a href="{{ request()->fullUrlWithQuery(['rows'=>$size,'page'=>1]) }}" @if($size === $customers->perPage()) aria-current="true" @endif>{{ $size }}</a>
        @endforeach
    </nav>
</details>
<details class="export-menu" @click.outside="$el.open=false" @keydown.escape="$el.open=false">
    <summary>Export (current page)</summary>
    <nav @click="$el.closest('details').open=false">
        <button type="button" onclick="exportVisibleAccounts(false)">Copy</button>
        @foreach(['xlsx'=>'Excel','csv'=>'CSV','pdf'=>'PDF'] as $format=>$label)
            <a href="{{ route('admin.customers.export', array_merge(request()->query(), compact('format'))) }}">{{ $label }}</a>
        @endforeach
        <button type="button" onclick="exportVisibleAccounts(true)">Print</button>
    </nav>
</details>
<script>
async function exportVisibleAccounts(printPage) {
    const table = document.getElementById('accounts-page');
    if (!table) return alert('No accounts to export.');
    const rows = Array.from(table.rows, row => Array.from(row.cells).slice(1,-1)
        .filter(cell => !cell.hasAttribute('data-private'))
        .map(cell => cell.innerText.replace(/\s+/g,' ').trim()));
    if (!printPage) {
        const data = rows.map(row => row.join('\t')).join('\n');
        try { await navigator.clipboard.writeText(data); alert('Accounts copied.'); }
        catch { window.prompt('Copy these accounts', data); }
        return;
    }
    const win = window.open('', '_blank');
    if (!win) return alert('Allow pop-ups to print accounts.');
    win.document.title = 'Accounts';
    const output = win.document.body.appendChild(win.document.createElement('table'));
    output.style.cssText = 'font:11px sans-serif;border-spacing:6px';
    rows.forEach(values => {
        const row = output.insertRow();
        values.forEach(value => row.insertCell().textContent = value);
    });
    win.print();
}
</script>
