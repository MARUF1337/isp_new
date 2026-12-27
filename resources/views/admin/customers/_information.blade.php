@php
    $status = \App\Support\BillingAccounts::displayStatus($customer, \App\Models\Package::calendarNow()->toDateString());
    $pending = $status === 'pending_activation';
    $edit = route('admin.customers.edit', $customer);
    $phone = preg_replace('/\D/', '', $customer->phone_primary);
    $whatsapp = str_starts_with($phone, '01') ? '88'.$phone : $phone;
    $location = $customer->gps_latitude !== null && $customer->gps_longitude !== null
        ? $customer->gps_latitude.','.$customer->gps_longitude : null;
    $plan = $customer->package;
    $online = $status !== 'suspended' && ($activeSession || $status === 'online');
    $pon = collect([$onu?->pon_port ?? $customer->pon_port, $onu?->onu_id])->filter(fn ($v) => $v !== null)->join('/');
@endphp
<style>
.client-title{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;flex-wrap:wrap}
.client-title h1{font-size:22px;font-weight:700}
.client-title a{font-size:13px;opacity:.8}
.client-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;color:#b8c7d6;font-size:14px}
.client-grid article{display:flex;flex-direction:column;min-width:0;padding:11px;background:#35404b;border-radius:5px}
.client-grid h2{text-align:center;font-size:17px;font-weight:600;color:#c4d4e7;margin-bottom:10px}
.client-grid table{width:100%;table-layout:fixed;border-collapse:collapse;flex:1}
.client-grid th,.client-grid td{padding:8px;border:1px solid #46525e;text-align:left;overflow-wrap:anywhere;line-height:1.45}
.client-grid th{background:#3b4651;font-weight:400;width:35%}
.client-grid td{font-variant-numeric:tabular-nums}
.client-grid .good{color:#57e0ad}.client-grid .warn{color:#ff9699}
.client-grid td a,.client-grid td button{color:#63c4ff}
.client-grid svg{display:inline-block;width:18px;height:18px;vertical-align:middle}
.client-grid footer{display:flex;justify-content:center;flex-wrap:wrap;margin-top:13px;gap:2px;font-size:13px}
.client-grid footer :is(a,button){display:inline-block;padding:5px 8px;color:#77d7ff;background:#295169;border-radius:3px}
.client-grid footer .red{background:#5b414a;color:#ff999c}
.client-grid footer .gold{background:#594f36;color:#ffce68}
.client-grid footer .green{background:#2d554d;color:#6ce7b8}
.client-grid footer .gray{background:#485563;color:#e0e7ee}
.server-card td {font-variant-numeric:tabular-nums}
.server-card #live-ip,.server-card td :is(button,a) {color:#549bff}
.server-card #live-status {font-size:12px}
.server-card footer #mac-lock {background:#303f5c;color:#72abff}
.server-card .credential {white-space:pre-wrap;user-select:all}
@media print {.server-card .credential {display:none}}
.client-grid .onu{grid-column:span 2}
.client-grid .onu dl{display:grid;grid-template-columns:1.25fr 1fr 1fr}
.client-grid .onu dl div{display:grid;grid-template-columns:36% 1fr;border:1px solid #46525e}
.client-grid .onu :is(dt,dd){padding:8px;overflow-wrap:anywhere}
.client-grid .onu dt{background:#3b4651}
.client-photo{float:right;width:58px;height:66px;object-fit:cover;background:#46525e;margin-left:6px;display:grid;place-items:center;border-radius:3px}
@media(max-width:1250px){.client-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.client-grid .onu{grid-column:span 1}.client-grid .onu dl{grid-template-columns:1fr}}
@media(max-width:850px){.client-grid{grid-template-columns:1fr}}
.log-menu{position:relative}
.log-menu nav{position:absolute;bottom:100%;left:clamp(-145px,calc(100vw - 480px),0px);z-index:30;width:200px;background:#3b4651;box-shadow:0 6px 24px #17202b55;padding:7px;border-radius:5px}
.client-grid footer .log-menu a{display:block;background:none;color:#c4d4e7;font-size:15px;padding:10px}
.client-grid footer .log-menu a:hover{background:#46525e}
</style>
<div class="client-title">
    <h1>Client Information</h1>
    <a href="{{ route('admin.customers.index', $pending ? ['status'=>'pending'] : []) }}">Accounts &nbsp; › &nbsp; {{ $customer->pppoe_username ?: $customer->customer_id }}</a>
</div>
<div class="client-grid">
    <article>
        <h2>Account Information</h2>
        <table>
            <tr><th>Client ID:</th><td colspan="2"><strong>{{ $customer->customer_id }}</strong></td>
                <td rowspan="2" style="width:76px">
                    @if($customer->photo_path)
                        <img class="client-photo" alt="Client" src="{{ asset('storage/'.$customer->photo_path) }}">
                    @else
                        <span class="client-photo" title="No photo"><i data-lucide="image-off"></i></span>
                    @endif
                </td>
            </tr>
            <tr><th>Name:</th><td colspan="2">{{ $customer->full_name }}</td></tr>
            <tr><th>Address:</th><td colspan="3">{{ $customer->address ?: '—' }}</td></tr>
            <tr><th>Mobile No:</th><td colspan="3">{{ $customer->phone_primary }}
                <a href="tel:{{ $customer->phone_primary }}" aria-label="Call"><i data-lucide="phone-call"></i></a>
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" aria-label="WhatsApp" class="good"><i data-lucide="message-circle"></i></a>
            </td></tr>
            <tr><th>Email:</th><td colspan="3">{{ $customer->email ?: '—' }}</td></tr>
            <tr><th>NID No:</th><td>{{ data_get($customer->documents,'nid','—') }}</td><td colspan="2">DOB: {{ data_get($customer->documents,'dob','—') }}</td></tr>
            <tr><th>Zone:</th><td colspan="3">{{ $customer->zone?->name ?? '—' }}</td></tr>
            <tr><th>Sub Zone:</th><td colspan="3">{{ $customer->subZone?->name ?? '—' }}</td></tr>
            <tr><th>Notes:</th><td colspan="3">{{ $customer->notes ?: '—' }}</td></tr>
            <tr><th>Update:</th><td>{{ $customer->updated_at?->format('d/m/y') }}</td><td colspan="2">Join: {{ $customer->registration_date?->format('d/m/y') }}</td></tr>
        </table>
        <footer>
            <a href="{{ $edit }}">Edit Info</a>
            <a class="green" href="{{ route('admin.customers.sms',['ids'=>[$customer->id]]) }}">Send SMS</a>
            <a class="gray" href="{{ route('admin.customers.logs',$customer) }}"><i data-lucide="list"></i> Logs</a>
            <div class="log-menu" x-data="{open:false}" @click.outside="open=false" @keydown.escape="open=false">
                <button class="gray" @click="open=!open" :aria-expanded="open" aria-label="Log options"><i data-lucide="chevron-up"></i></button>
                <nav x-cloak x-show="open">
                    @foreach(\App\Http\Controllers\Admin\ClientHistoryController::TABS as $key=>[$title,$icon,$color])
                        <a href="{{ route('admin.customers.logs',[$customer,$key]) }}"><i style="color:{{ $color }}" data-lucide="{{ $icon }}"></i> {{ $title }}</a>
                    @endforeach
                </nav>
            </div>
            <a href="{{ route('admin.customers.agreement',$customer) }}" target="_blank" rel="noopener"><i data-lucide="file-text"></i> Agreement</a>
            <a href="{{ route('admin.customers.print',$customer) }}">Print</a>
        </footer>
    </article>
    <article>
        <h2>Billing Information</h2>
        <table>
            <tr><th>Protocol Type:</th><td colspan="2"><b>{{ strtoupper($customer->connection_type) }}</b></td></tr>
            <tr><th>Package Plan:</th><td colspan="2"><b>{{ $plan?->name ?? '—' }}</b></td></tr>
            <tr><th>Balance:</th><td>{{ number_format($customer->advance_balance, 2) }}</td>
                <td><button onclick="openHistory('wallet')" title="Recharge History"><i data-lucide="wallet"></i></button>
                @unless($pending)<button onclick="openModal('rechargeModal')" title="Recharge"><i data-lucide="wallet-cards"></i></button>@endunless</td></tr>
            <tr><th>Plan Price:</th><td>{{ $plan?->monthly_price ?? '—' }}</td><td>Add/Less: {{ number_format($customer->monthly_bill - $customer->discount_amount - $plan?->monthly_price, 2) }}</td></tr>
            <tr><th>Billing Cycle:</th><td>{{ $plan?->validity_display ?? '—' }}</td><td>Bill: {{ number_format($customer->monthly_bill - $customer->discount_amount, 2) }}</td></tr>
            <tr><th>Billing Type:</th><td colspan="2">{{ ucfirst($customer->billing_type ?? '—') }}</td></tr>
            <tr><th>Billing Status:</th><td class="{{ in_array($status,['active','online','offline']) ? 'good' : 'warn' }}"><b>{{ $pending ? 'Pending' : ($status === 'suspended' ? 'Expired (Suspended)' : ucfirst(in_array($status,['online','offline']) ? 'active' : $status)) }}</b></td><td>● {{ ucfirst($customer->provisioning_status ?? '—') }}</td></tr>
            <tr><th>Expiry Date:</th><td colspan="2"><b class="{{ in_array($status,['expired','suspended']) ? 'warn' : 'good' }}">{{ $pending ? 'Awaiting renewal' : $customer->formattedExpiry('d-m-Y H:i:s') }}</b></td></tr>
            <tr><th>Connected By:</th><td colspan="2">{{ $owner ?? '—' }}</td></tr>
            <tr><th>Location:</th><td colspan="2">@if($location)<a href="https://maps.google.com/?q={{ $location }}" target="_blank" rel="noopener">{{ $location }}</a>@else — @endif</td></tr>
        </table>
        <footer>
            @if($pending)
                <a href="{{ route('admin.customers.index',['status'=>'pending','search'=>$customer->customer_id]) }}">Bulk Renew</a>
            @else
                <button onclick="openModal('renewModal')">Renew</button>
                @include('admin.customers._renew-menu')
                <button class="gold" onclick="openModal('packageModal')">Migration</button>
            @endif
            <button class="green" onclick="openHistory('invoices')">Invoices</button>
            <button type="button" class="gray" onclick="document.getElementById('client-location').showModal()"><i data-lucide="locate-fixed"></i> Location</button>
            @unless($pending)
                @foreach(['suspend'=>'Suspend','unsuspend'=>'Restore'] as $action=>$label)
                    @continue($status === 'left' || ($action === 'suspend' && in_array($status,['suspended','disabled'])) || ($action === 'unsuspend' && $status !== 'suspended'))
                    <form method="post" action="{{ route('admin.customers.'.$action,$customer) }}" onsubmit="return confirm('{{ $label }} this client?')">@csrf<button class="{{ $action === 'unsuspend' ? 'green' : 'red' }}">{{ $label }}</button></form>
                @endforeach
            @endunless
        </footer>
    </article>
    <article class="server-card">
        <h2>Server Information</h2>
        <table>
            <tr><th>Server:</th><td colspan="2">{{ $customer->router?->name ?? '—' }}</td></tr>
            <tr><th>Username:</th><td colspan="2"><b>{{ $customer->pppoe_username ?: '—' }}</b></td></tr>
            <tr><th>Password:</th><td colspan="2">
                @if(filled($customer->pppoe_password))
                    <b class="credential">{{ $customer->pppoe_password }}</b>
                @else — @endif
                @unless($pending)
                    <button type="button" style="float:right" title="Change password" onclick="openModal('passwordModal')"><i data-lucide="key-round"></i></button>
                @endunless
            </td></tr>
            @php
                $savedMac = $lastCaller ?: $customer->mac_address;
                $liveIp = $activeSession?->ip_address ?: $customer->static_ip;
            @endphp
            <tr><th>Saved MAC:</th><td colspan="2"><b id="saved-mac">{{ $savedMac ?: '—' }}</b>
                <a style="float:right" href="{{ $edit }}#mac-address" title="Edit MAC"><i data-lucide="list"></i></a>
            </td></tr>
            <tr><th>Device/Vendor:</th><td colspan="2" id="vendor">{{ \App\Models\CustomerSession::vendor($savedMac) }}</td></tr>
            <tr><th>Active MAC:</th><td colspan="2"><span id="live-mac">{{ $activeSession?->caller_id ?: $activeSession?->mac_address ?: '—' }}</span>
                <a href="{{ route('admin.customers.show', [$customer, 'mac_page'=>1]) }}#client-history" title="MAC History"><i data-lucide="list"></i></a></td></tr>
            <tr><th>IP Address:</th><td><a id="live-ip" target="_blank" rel="noopener noreferrer"
                @if(filter_var($liveIp, FILTER_VALIDATE_IP)) href="http://{{ str_contains($liveIp, ':') ? '['.$liveIp.']' : $liveIp }}/" @endif>{{ $liveIp ?: '—' }}</a></td><td>
                <button type="button" id="ping-client" title="MikroTik Ping"><i data-lucide="signal"></i></button>
                <button type="button" title="Traffic Graph" onclick="document.getElementById('show-traffic').click()"><i data-lucide="chart-line"></i></button>
            </td></tr>
            <tr><th>Uptime:</th><td id="live-uptime" style="font-weight:600">{{ $activeSession?->formatted_uptime ?? '—' }}</td><td id="live-status" class="{{ $online ? 'good' : '' }}">● {{ $online ? 'Online' : 'Offline' }}</td></tr>
            <tr><th>Last Logout:</th><td id="live-logout" style="font-weight:600" colspan="2">{{ $lastLogout?->format('d-m-y h:i A') ?? '—' }}</td></tr>
            <tr><th>Data Used:</th><td id="live-data" style="font-weight:600" colspan="2">{{ $activeSession ? number_format(($activeSession->bytes_in + $activeSession->bytes_out)/1048576, 2).' MB' : '—' }}</td></tr>
        </table>
        <footer>
            <button type="button" id="show-traffic">User Traffic</button>
            @if($customer->connection_type === 'pppoe')
                <button type="button" id="mac-lock" disabled>Checking MAC…</button>
            @endif
            @unless($pending)
                <form method="post" action="{{ route('admin.customers.disconnect',$customer) }}" onsubmit="return confirm('Disconnect this session? PPPoE can reconnect automatically.')">@csrf<button class="red">Disconnect</button></form>
            @endunless
        </footer>
    </article>
    <article class="onu">
        <h2>ONU Information</h2>
        <dl>
            <div><dt>OLT:</dt><dd>{{ $onu?->olt?->name ?? $customer->olt?->name ?? '—' }}</dd></div>
            <div><dt>MAC:</dt><dd>{{ $onu?->mac_address ?? '—' }}</dd></div>
            <div><dt>PON ID, VLAN:</dt><dd>{{ $pon ?: '—' }}, {{ data_get($onu?->status_data,'vlan','—') }}</dd></div>
            <div><dt>Update:</dt><dd>{{ $onu?->updated_at?->format('d-m-y h:i A') ?? '—' }}</dd></div>
            <div><dt>Power:</dt><dd class="good">{{ $onu?->rx_power !== null ? $onu->rx_power.' dBm' : '—' }}</dd></div>
            <div><dt>Distance:</dt><dd>{{ $onu?->distance !== null ? $onu->distance.' m' : '—' }}</dd></div>
        </dl>
    </article>
</div>
@include('admin.customers._connection')
