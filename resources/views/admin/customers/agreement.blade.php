@php
    $c = $customer;
    $company = \App\Models\Setting::get('company_name','Minju Online');
    $phone = \App\Models\Setting::get('support_no','01812390601');
    $now = \App\Models\Package::calendarNow();
    $money = fn($n) => 'Tk '.number_format($n,2);
    $bill = $money($c->monthly_bill - $c->discount_amount);
    $status = \App\Support\BillingAccounts::displayStatus($c,$now->toDateString());
    $fields = [
        'Personal Information'=>[
            ['Client ID',$c->customer_id,'Client Name',$c->full_name],
            ["Father's Name",data_get($c->documents,'father_name'),"Mother's Name",data_get($c->documents,'mother_name')],
            ['Mobile No',$c->phone_primary,'Alt. Mobile',$c->phone_secondary],
            ['Email',$c->email,'NID No',data_get($c->documents,'nid')],
            ['Address',$c->address],
            ['Zone',$c->zone?->name,'Sub Zone',$c->subZone?->name],
        ],
        'Connection & Billing Information'=>[
            ['Username',$c->pppoe_username,'Password',$c->pppoe_password],
            ['Protocol',strtoupper($c->connection_type),'Server',$c->router?->name],
            ['Package Plan',$c->package?->name,'Plan Price',$money($c->package?->monthly_price)],
            ['Monthly Bill',$bill,'Discount',$money($c->discount_amount)],
            ['Billing Cycle',$c->package?->validity_display,'Status',ucfirst(str_replace('_',' ',$status))],
            ['Connection Date',($c->activation_date ?? $c->registration_date)?->format('d-M-Y'),'Expire Date',$status==='pending_activation' ? '' : $c->expiration_date?->format('d-M-Y')],
            ['Connected By',$c->reseller?->name,'MAC Address',$c->mac_address],
            ['Balance',$money($c->advance_balance - $c->previous_due)],
        ],
        'Connection Link Information'=>[
            ['Conn. Type',null,'ONU/Device',$onu?->model],
            ['Serial No',$onu?->serial_number ?? $c->onu_serial],
            ['Ownership',null],
            ['VLAN/Box',data_get($onu?->status_data,'vlan'),'SW Port',$onu?->pon_port ?? $c->pon_port],
            ['Distance',$onu?->distance !== null ? $onu->distance.' m' : null,'Cable/Color',null],
            ['Router',null,'Router User',null],
            ['Installed By',null,'Remarks',null],
        ],
    ];
@endphp
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Agreement AGR-{{ $c->customer_id }}</title>
<style>
@page{size:A4;margin:10mm 12mm}
*{box-sizing:border-box}
body{margin:0;font:10px/1.25 "DejaVu Sans",Arial,sans-serif;color:#222}
nav{text-align:center;margin:16px}
nav button,nav a{display:inline-block;font:bold 15px Arial;padding:12px 28px;color:white;background:#1b5273;border:0;border-radius:4px;cursor:pointer;text-decoration:none;margin:0 6px}
nav a{background:#ba3b2c}
table{border-collapse:collapse;width:100%;table-layout:fixed}
td,th{border:1px solid #b8bfc4;padding:4px 6px;word-wrap:break-word;text-align:left}
th{width:17%;background:#f1f5f8}
h1{font-size:19px;color:#1b5273;margin:0}
h2{background:#1b5273;color:white;font-size:11px;padding:3px 8px;text-transform:uppercase;margin:6px 0 3px}
.brand td,.sign td{border:0;text-align:center}
.brand{border-bottom:3px solid #1b5273}
.brand img{max-width:64px;max-height:76px}
.photo{padding:20px 0;background:#eee;color:#777;font-size:9px;border:1px solid #ccc}
.box{display:inline-block;border:1px solid #333;width:8px;height:8px}
ol{padding-left:18px;margin:5px 0;line-height:1.55}
.sign{margin-top:38px;page-break-inside:avoid}
.sign div{border-top:1px solid #333;padding-top:5px;font-weight:bold}
footer{text-align:center;color:#777;border-top:1px solid #ddd;padding-top:5px;font-size:8px;margin-top:6px}
@if($pdf)
body{font-size:8.6px}td,th{padding:3px 5px}h2{font-size:9.5px}h1{font-size:16px}
@else
@media screen{body{background:#e9ecef;font-size:11px}main{background:white;width:890px;max-width:100%;margin:0 auto 26px;padding:40px 5%;box-shadow:0 1px 10px #0002} }
@media screen and (min-width:900px){main{padding:40px 50px}}
@media print{nav{display:none}body{print-color-adjust:exact;-webkit-print-color-adjust:exact;font-size:9px}}
@endif
</style></head><body>
@if(!$pdf)
<nav><button onclick="window.print()">Print</button>
<a href="{{ route('admin.customers.agreement',[$c,'pdf'=>1]) }}">Download PDF</a></nav>
@endif
<main>
<div style="text-align:right">Agreement No: AGR-{{ $c->customer_id }} &nbsp; | &nbsp; Date: {{ $now->format('d-M-Y') }}</div>
<table class="brand"><tr>
<td style="width:13%">@if($logo)<img src="{{ $logo }}" alt="Logo">@endif</td>
<td><h1>CLIENT AGREEMENT FORM</h1><strong style="font-size:13px">{{ $company }}</strong><br>
<small>{{ \App\Models\Setting::get('address','Mawna Chowrasta, Sreepur, Gazipur') }} | {{ $phone }} | {{ \App\Models\Setting::get('company_email','maruf@minjuonline.com') }}</small></td>
<td style="width:12%">@if($photo)<img src="{{ $photo }}" alt="Client">@else<div class="photo">NO IMAGE<br>AVAILABLE</div>@endif</td>
</tr></table>
@foreach($fields as $heading=>$rows)
<h2>{{ $heading }}</h2>
<table>
@foreach($rows as $row)
<tr>
    <th>{{ $row[0] }}</th>
    @if($row[0]==='Ownership')
        <td colspan="3">@foreach(['ONU','Router','Cable'] as $device)
            <b>{{ $device }}:</b> <span class="box"></span> Company <span class="box"></span> Customer &nbsp;
        @endforeach</td>
    @elseif(count($row)===2)
        <td colspan="3">{{ $row[1] }}</td>
    @else
        <td>{{ $row[1] }}</td><th>{{ $row[2] }}</th><td>{{ $row[3] }}</td>
    @endif
</tr>
@endforeach
</table>
@endforeach
<h2>Terms &amp; Conditions</h2>
<ol>
<li>The subscriber agrees to pay the monthly bill of <b>{{ $bill }}</b> on or before the due date. Failure to pay may result in service disconnection.</li>
<li>The ISP reserves the right to suspend or terminate the connection if the subscriber violates any terms or engages in any unlawful activity.</li>
<li>The subscriber shall not share, resell, or redistribute the internet connection to any third party without prior written consent from the ISP.</li>
<li>The subscriber is responsible for the security and proper use of their credentials. Any misuse will be the subscriber's liability.</li>
<li>Any equipment provided by the ISP remains the property of the ISP and must be returned in good condition upon termination of the service.</li>
<li>The subscriber must provide at least <b>30 days</b> written notice or call before discontinuing the service. For support, contact: {{ $phone }}</li>
</ol>
<p><b>Declaration:</b> I, <b>{{ $c->full_name }}</b>, hereby confirm that the information provided above is true and correct. I have read and agree to all the terms and conditions outlined in this agreement.</p>
<table class="sign"><tr>
<td><div>Subscriber's Signature</div></td><td><div>Authorized By</div></td>
<td><div>{{ $company }}</div><small>Official Seal &amp; Signature</small></td>
</tr></table>
<footer>This is a computer-generated document | Generated on: {{ $now->format('d-M-Y h:i A') }} | {{ $company }}</footer>
</main></body></html>
