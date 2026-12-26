<?php

namespace App\Http\Controllers\Admin;

use App\Support\ReportSchema;
use App\Http\Controllers\Controller;
use App\Models\{Customer, Package, Reseller, Router, Setting, SubZone, User, Zone};
use App\Services\MikroTik\{MikroTikException, ProvisioningService, RouterOsApi};
use App\Support\BillingAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingReportController extends Controller
{
    private array $filters = [];
    private array $cards = [];
    private array $summary = [];
    private array $tabs = [];
    private string $page;
    private string $today;
    private string $zone;
    private array $pops;
    private array $users;

    public function show(Request $request)
    {
        ReportSchema::ensure();
        $this->page = $page = str($request->route()->getName())->afterLast('.')->toString();
        $now = Package::calendarNow();
        $this->today = $now->toDateString();
        $this->zone = $now->timezoneName;
        $this->users = User::withTrashed()->orderBy('name')->pluck('name','id')->all();
        $this->pops = ['direct'=>Setting::get('company_name','Minju Online')];
        foreach (Reseller::withTrashed()->pluck('name','id') as $id=>$name) {
            $this->pops['r'.$id] = $name;
        }
        foreach (Customer::whereNotNull('pop_user_id')->distinct()->pluck('pop_user_id') as $id) {
            $this->pops['u'.$id] = $this->users[$id] ?? "POP #$id";
        }
        $request->validate([
            'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d',
            'month'=>'nullable|date_format:Y-m','tab'=>'nullable|in:login,activity,task,plan,all',
            'unique'=>'nullable|boolean',
        ]);
        [$title,$columns,$rows] = match ($page) {
            'pop-clients','subzone-clients' => $this->clients(),
            'server-online' => ['Server Wise Online Client (v2)', ['Server','Total','Active','Online','Offline','Expired','POP Wise'],
                Router::orderBy('name')->get()->map(fn($r)=>[$r->name,null,null,null,null,null,route('admin.reports.server-live',$r)])],
            'month-sales','server-wise-sales','pop-sales','active-users' => $this->sales(),
            'online-transactions' => $this->online(),
            'recharge-history' => $this->history(),
            'invoices' => $this->invoices(),
            'activity' => $this->activity(),
        };
        if ($request->boolean('pdf') && in_array($page,['month-sales','server-wise-sales','pop-sales'],true)) {
            $search = trim((string)$request->string('search'));
            if ($search !== '') {
                $rows = $rows->filter(fn($row)=>str_contains(mb_strtolower(implode(' ',$row)),mb_strtolower($search)));
            }
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.reports.sales-pdf',compact('title','columns','rows'))
                ->setPaper('a4','landscape')->download($page.'.pdf');
        }
        return view('admin.reports.billing', compact('page','title','columns','rows') + [
            'filters'=>$this->filters,'cards'=>$this->cards,'summary'=>$this->summary,'tabs'=>$this->tabs,
        ]);
    }

    private function filter($key, $label, $options, $default = '')
    {
        $value = request()->input($key, $default) ?? '';
        abort_unless(is_string($value) && (!is_array($options) || $value === '' || isset($options[$value])), 422);
        $this->filters[$key] = compact('label','options','value');
        return $value;
    }

    private function dates($query, $field, $optional = false)
    {
        $today = Package::calendarNow()->toImmutable();
        $start = $this->page === 'recharge-history' ? $today->subDays(7) : $today->startOfMonth();
        $from = $this->filter('from','Date From','date',$optional ? '' : $start->toDateString());
        $to = $this->filter('to','Date To','date',$optional ? '' : $this->today);
        if ($from && $to && $from > $to) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to'=>'End date must follow start date.']);
        }
        $payment = $field === 'p.payment_date';
        if ($from) {
            $query->where($field,'>=',$payment ? $from : $this->boundary($from));
        }
        if ($to) {
            $query->where($field,'<',$payment ? date('Y-m-d',strtotime($to.' +1 day')) : $this->boundary($to,1));
        }
    }

    private function boundary($date, $days = 0)
    {
        return \Carbon\CarbonImmutable::parse($date,$this->zone)->addDays($days)->setTimezone(config('app.timezone'))->toDateTimeString();
    }

    private function local($date)
    {
        return $date ? \Carbon\CarbonImmutable::parse($date,config('app.timezone'))->setTimezone($this->zone)->toDateTimeString() : '—';
    }

    private function pop($row): string
    {
        return $row->reseller_id ? 'r'.$row->reseller_id : ($row->pop_user_id ? 'u'.$row->pop_user_id : 'direct');
    }

    private function byPop($query, $label = 'POP In-Charge', $owner = 'c.reseller_id')
    {
        $key = $this->filter('pop',$label,$this->pops);
        if ($key === 'direct') {
            $query->whereNull($owner)->whereNull('c.pop_user_id');
        } elseif ($key && $key[0] === 'u') {
            $query->whereNull($owner)->where('c.pop_user_id',substr($key,1));
        } elseif ($key) {
            $query->where($owner,substr($key,1));
        }
    }

    private function clients()
    {
        $sub = $this->page === 'subzone-clients';
        $names = $sub ? [0=>'None'] + SubZone::pluck('name','id')->all() : $this->pops;
        $groups = [];
        foreach ($names as $key=>$name) {
            $groups[$key] = [$name,0,0,0,0,0,0,0,0,0];
        }
        $now = Package::calendarNow();
        foreach (Customer::select('reseller_id','pop_user_id','sub_zone_id','status','expiration_date','expiration_time',
            'connection_type','monthly_bill','discount_amount','is_vip')->cursor() as $client) {
            $key = $sub ? ($client->sub_zone_id ?? 0) : $this->pop($client);
            $groups[$key] ??= ["#$key",0,0,0,0,0,0,0,0,0];
            $row = &$groups[$key];
            $row[1]++;
            $index = match (BillingAccounts::displayStatus($client,$this->today,$now)) {
                'active','online','offline'=>2, 'expired'=>3, 'left'=>4, 'pending_activation'=>5, default=>null
            };
            if ($index) $row[$index]++;
            if ($client->connection_type === 'pppoe') $row[6]++;
            if ($client->connection_type === 'hotspot') $row[7]++;
            if ($client->monthly_bill !== null && $client->monthly_bill <= $client->discount_amount) $row[8]++;
            if ($client->is_vip) $row[9]++;
            unset($row);
        }
        return [$sub ? 'Sub Zone Wise Clients' : 'POP Wise Clients',
            [$sub ? 'SubZone' : 'Reseller','Total','Active','Expired','Left','Pending','PPPOE','Hotspot','Free','VIP'],array_values($groups)];
    }

    public function server(Router $router, ProvisioningService $service)
    {
        $this->today = Package::calendarNow()->toDateString();
        $this->users = User::withTrashed()->pluck('name','id')->all();
        $names = Reseller::withTrashed()->pluck('name','id');
        $company = Setting::get('company_name','Minju Online');
        $live = [];
        try {
            $sessions = $service->activeSessions($router);
            foreach (['pppoe'=>'name','hotspot'=>'user'] as $protocol=>$key) {
                if (!$sessions[$protocol] || RouterOsApi::isTrap($sessions[$protocol])) continue;
                $live[$protocol] = array_fill_keys(array_column($sessions[$protocol],$key), true);
            }
        } catch (MikroTikException) {
            // Keep billing totals available even when the router cannot be reached.
        }
        $groups = [];
        $available = true;
        $now = Package::calendarNow();
        foreach (Customer::where('router_id',$router->id)->cursor() as $client) {
            $key = $this->pop($client);
            $name = $client->reseller_id ? $names->get($client->reseller_id) : ($this->users[$client->pop_user_id] ?? $company);
            $groups[$key] ??= [$name ?? $key,0,0,0,0,0];
            $groups[$key][1]++;
            $status = BillingAccounts::displayStatus($client,$this->today,$now);
            if ($status === 'expired') $groups[$key][5]++;
            if (!in_array($status,['active','online','offline'],true)) continue;
            $groups[$key][2]++;
            if (!isset($live[$client->connection_type])) $available = false;
            $groups[$key][isset($live[$client->connection_type][$client->pppoe_username]) ? 3 : 4]++;
        }
        return response()->json(['available'=>$available && (bool)$live,'groups'=>array_values($groups)])->header('Cache-Control','no-store');
    }

    private function sales()
    {
        $active = $this->page === 'active-users';
        $pop = $this->page === 'pop-sales';
        $server = $this->page === 'server-wise-sales';
        $q = DB::table('payments as p')->join('customers as c','c.id','p.customer_id')
            ->whereNull('p.deleted_at')->where('p.status','completed')
            ->whereIn('p.payment_type',['renewal','recharge','full','partial','due']);
        if ($active) {
            $month = $this->filter('month','Month','month',substr($this->today,0,7));
            abort_unless($month,422);
            $q->where('p.payment_date','like',$month.'%');
            $type = $this->filter('type','Recharge Type',['renewal'=>'Renewal','recharge'=>'Recharge','full'=>'Full','partial'=>'Partial','due'=>'Due']);
            if ($type) $q->where('p.payment_type',$type);
            $by = $this->filter('by','Count By',['invoice'=>'Invoice Owner','client'=>'Client Owner'],'invoice');
            $this->byPop($q,'POP In-Charge',$by === 'client' ? 'c.reseller_id' : 'p.reseller_id');
            $protocol = $this->filter('protocol','Protocol',['pppoe'=>'PPPOE','hotspot'=>'Hotspot']);
            if ($protocol) $q->where('c.connection_type',$protocol);
            $unique = $this->filter('unique','Unique User Only','checkbox');
            $owner = $by === 'client' ? 'c.reseller_id' : 'p.reseller_id';
            $list = $q->orderByDesc('p.id')->get(["$owner as reseller_id",'c.pop_user_id','c.customer_id','c.full_name','c.connection_type','p.payment_type','p.payment_date','p.amount']);
            $this->cards = ['Unique clients'=>$list->unique('customer_id')->count(),'Transactions'=>$list->count()];
            if ($unique) $list = $list->unique('customer_id');
            return ['Monthly Active User Report',['POP In-Charge','Client ID','Name','Protocol','Recharge Type','Date','Amount'],
                $list->map(fn($r)=>[$this->pops[$this->pop($r)] ?? '—',$r->customer_id,$r->full_name,$r->connection_type,$r->payment_type,substr($r->payment_date,0,10),$r->amount])->values()];
        }
        $columns = ['Year','Month'];
        if ($pop) {
            $this->byPop($q,'Reseller','p.reseller_id');
            $this->dates($q,'p.payment_date');
            $columns[] = 'Reseller';
        }
        if ($server) $columns[] = 'Server';
        $period = 'substr(p.payment_date,1,7)';
        $q->selectRaw("$period as period, count(*) as sales, count(distinct p.customer_id) as clients, sum(p.amount) as amount,
            sum(coalesce(p.pop_debit,p.net_amount-coalesce(p.reseller_commission,0))) as received")
            ->groupByRaw($period)->orderByDesc('period');
        if ($server) {
            $q->leftJoin('routers as r','r.id','c.router_id')->addSelect('r.name')->groupBy('r.id','r.name')->orderBy('r.name');
        }
        if ($pop) {
            $this->cards['Total Clients'] = (clone $q)->cloneWithout(['columns','groups','orders'])->distinct()->count('p.customer_id');
            $q->addSelect('p.reseller_id','c.pop_user_id')->groupBy('p.reseller_id','c.pop_user_id');
        }
        $list = $q->get();
        if ($pop) {
            $this->cards = ['Total Sales'=>$list->sum('sales')] + $this->cards +
                ['Total Amount'=>$this->money($list->sum('amount')),'Received Amount'=>$this->money($list->sum('received'))];
        }
        return [$pop ? 'Reseller Wise Sales' : ($server ? 'Server Wise Sales' : 'Monthly Sales'),
            [...$columns,'Sales',...($pop ? ['Clients','Total Amount','R.Amount'] : ['Amount'])],
            $list->map(function ($r) use ($server,$pop) {
                $month = \Carbon\CarbonImmutable::parse($r->period.'-01');
                $row = [$month->year,$month->format('F')];
                if ($server) $row[] = $r->name ?? 'Unassigned';
                if ($pop) $row[] = $this->pops[$this->pop($r)] ?? '—';
                $row[] = $r->sales;
                if ($pop) $row[] = $r->clients;
                $row[] = $this->money($r->amount);
                if ($pop) $row[] = $this->money($r->received);
                return $row;
            })];
    }

    private function money($amount)
    {
        return number_format($amount,2,'.','');
    }

    private function online()
    {
        $q = DB::table('merchant_renewals as m')->join('customers as c','c.id','m.customer_id')
            ->leftJoin('payments as p','p.id','m.payment_id')->leftJoin('invoices as i','i.id','p.invoice_id');
        $this->byPop($q);
        $status = $this->filter('status','Status',['paid'=>'Success','pending'=>'Pending','checkout'=>'Checkout','rejected'=>'Rejected'],'paid');
        $type = $this->filter('type','Type',['manual'=>'Merchant verification','hosted'=>'Hosted checkout']);
        if ($type) $q->where('m.method',$type === 'hosted' ? '=' : '!=','sslcommerz');
        $gateway = $this->filter('gateway','Gateway',DB::table('payment_gateways')->pluck('display_name','name')->all());
        if ($gateway) $q->where('m.method',$gateway);
        $today = Package::calendarNow()->toImmutable()->startOfDay();
        foreach (['Today'=>[$today,$today->addDay()], 'Yesterday'=>[$today->subDay(),$today],
            'This Month'=>[$today->startOfMonth(),$today->addDay()],
            'Last Month'=>[$today->startOfMonth()->subMonth(),$today->startOfMonth()]] as $label=>[$a,$b]) {
            $total = (clone $q)->where('m.status','paid')->where('m.updated_at','>=',$this->boundary($a->toDateString()))
                ->where('m.updated_at','<',$this->boundary($b->toDateString()))->sum('m.bill');
            $this->cards[$label] = $this->money($total/100);
        }
        if ($status) $q->where('m.status',$status);
        $this->dates($q,$status === 'paid' ? 'm.updated_at' : 'm.created_at');
        $list = $q->latest('m.created_at')->get(['m.*','i.id as invoice_id','i.invoice_number','c.full_name','c.phone_primary']);
        $this->cards['Filtered Total'] = $this->money($list->sum('bill')/100);
        return ['Online Transactions',['Invoice ID','Txn ID','Payee Name','Payee Mobile','Pay Type','Req. Time','Pay Time',
            'Status','Processed','Total','Bank Txn','Gateway','Actions'],
            $list->map(fn($r)=>[$r->invoice_number ?? '—',$r->id,$r->full_name,$r->phone_primary,
                $r->method === 'sslcommerz' ? 'Hosted' : 'Merchant',$this->local($r->created_at),
                $r->status==='paid' ? $this->local($r->updated_at) : '—',ucfirst($r->status),$r->payment_id ? 'Done' : '—',
                $this->money($r->bill/100),$r->reference ?? '—',$r->method,
                $r->status==='pending' && auth()->user()->hasAnyRole(['admin','super-admin']) ? route('admin.gateways.index')
                    : ($r->invoice_number ? route('admin.invoices.show',$r->invoice_id) : route('admin.customers.show',$r->customer_id))])];
    }

    private function history()
    {
        $q = DB::table('user_balance_entries');
        foreach (['actor_id'=>'Initiator','user_id'=>'POP In-Charge','method'=>'Method'] as $key=>$label) {
            $choices = $key === 'method' ? DB::table('user_balance_entries')->distinct()->pluck('method','method')->all() : $this->users;
            $value = $this->filter($key,$label,$choices);
            if ($value) $q->where($key,$value);
        }
        $this->dates($q,'created_at');
        $list = $q->latest('id')->get();
        foreach (['credit','debit'] as $action) {
            $entries = $list->where('action',$action);
            foreach ($entries->groupBy('method') as $method=>$items) {
                $this->summary[ucfirst($action).' · '.ucfirst($method)] = $this->money($items->sum('amount'));
            }
            $this->summary['Total '.ucfirst($action)] = $this->money($entries->sum('amount'));
        }
        return ['Recharge History',['Ref','Initiator','POP In-Charge','Debit','Credit','Balance','Time','Method','Description'],
            $list->map(fn($r)=>[$r->reference,$this->users[$r->actor_id] ?? '—',$this->users[$r->user_id] ?? '—',
                $r->action==='debit' ? $this->money($r->amount) : '—',$r->action==='credit' ? $this->money($r->amount) : '—',
                $this->money($r->balance_after),$this->local($r->created_at),$r->method,$r->remarks])];
    }

    private function invoices()
    {
        $q = DB::table('invoices as i')->join('customers as c','c.id','i.customer_id')->whereNull('i.deleted_at')
            ->leftJoin('payments as p',function ($join) {
                $join->on('p.invoice_id','=','i.id')->whereNull('p.deleted_at')->where('p.status','completed');
            });
        $by = request('by','invoice');
        $owner = $by === 'client' ? 'c.reseller_id' : DB::raw('case when p.id is null then c.reseller_id else p.reseller_id end');
        $this->byPop($q,'POP In-Charge',$owner);
        foreach ([
            'i.created_by'=>['Staff',$this->users],
            'c.router_id'=>['Server',Router::pluck('name','id')->all()],
            'c.zone_id'=>['Zone',Zone::pluck('name','id')->all()],
            'c.sub_zone_id'=>['Sub Zone',SubZone::pluck('name','id')->all()],
            'c.connection_type'=>['Protocol',['pppoe'=>'PPPOE','hotspot'=>'Hotspot']],
            'i.status'=>['Status',['paid'=>'Success','unpaid'=>'Unpaid','partially_paid'=>'Partially paid','cancelled'=>'Cancelled','overdue'=>'Overdue']],
            'p.payment_method'=>['Pay Method',DB::table('payments')->distinct()->pluck('payment_method','payment_method')->all()],
        ] as $field=>[$label,$choices]) {
            $value = $this->filter(substr($field,2),$label,$choices,$field==='i.status'?'paid':'');
            if ($value) $q->where($field,$value);
        }
        $this->filter('by','Search By',['invoice'=>'Invoice Owner','client'=>'Client Owner'],'invoice');
        $this->dates($q,'i.created_at');
        $rows = $q->latest('i.id')->get(['i.id','i.invoice_number','i.created_at','i.total_amount','i.paid_amount','i.due_amount',
            'i.status','c.customer_id','c.full_name','p.payment_method'])->groupBy('id');
        return ['Invoice Report',['Invoice ID','Time','Client ID','Name','Method','Amount','Paid','Due','Status','Actions'],
            $rows->map(function ($group) {
                $i=$group->first();
                return [$i->invoice_number,$this->local($i->created_at),$i->customer_id,$i->full_name,
                    $group->pluck('payment_method')->filter()->unique()->join(', '),$this->money($i->total_amount),
                    $this->money($i->paid_amount),$this->money($i->due_amount),$i->status,route('admin.invoices.show',$i->id)];
            })->values()];
    }

    private function activity()
    {
        $this->tabs = ['login'=>'Login Logs','activity'=>'Activity Log','task'=>'Client Task Logs','plan'=>'Plan Update Logs','all'=>'All Logs'];
        $tab = request('tab','login');
        $user = $this->filter('user','User',$this->users);
        $queries = [
            'activity'=>DB::table('report_events as e')->where('kind','activity'),
            'login'=>DB::table('user_login_logs as e'),
            'task'=>DB::table('client_events as e')->where('kind','task'),
            'plan'=>DB::table('report_events as e')->where('kind','plan'),
        ];
        $union = null;
        foreach ($queries as $key=>$query) {
            $this->cards[$this->tabs[$key].' (Today)'] = (clone $query)->where('created_at','>=',$this->boundary($this->today))->count()
                .' / '.$query->count().' total';
            if ($tab !== 'all' && $tab !== $key) continue;
            if ($user) {
                $key === 'task' ? $query->where('actor',$this->users[$user]) : $query->where('user_id',$user);
            }
            $this->dates($query,'e.created_at',true);
            $query->select('e.id','e.created_at','e.ip')->selectRaw('? as event_type',[$this->tabs[$key]]);
            if ($key === 'task') {
                $query->addSelect('e.actor as operator_name','e.message as description');
            } else {
                $query->leftJoin('users as u','u.id','e.user_id')->addSelect('u.name as operator_name',
                    $key === 'login' ? 'e.method as description' : 'e.description');
            }
            $query->selectRaw($key === 'login' ? 'e.browser, e.os, e.actor_id' : 'null as browser, null as os, null as actor_id');
            $union = $union ? $union->unionAll($query) : $query;
        }
        $list = DB::query()->fromSub($union,'events');
        $columns = $tab==='login' ? ['Date & Time','User','Browser','Platform','Login By','IP']
            : ['Date & Time','User','Type','Description','IP'];
        $fields = $tab==='login' ? ['created_at','operator_name','browser','os','description','ip']
            : ['created_at','operator_name','event_type','description','ip'];
        $term = trim((string)request()->string('search'));
        if ($term !== '') {
            $list->where(function ($q) use ($fields,$term) {
                foreach ($fields as $field) $q->orWhere($field,'like',"%$term%");
            });
        }
        $size = request()->integer('entries',20);
        $sort = $fields[request()->integer('sort')] ?? 'created_at';
        $logs = $list->orderBy($sort,request('dir')==='asc'?'asc':'desc')->orderByDesc('id')->orderBy('event_type')
            ->paginate(in_array($size,[10,20,25,50,100],true) ? $size : 20)->withQueryString();
        $logs->through(function ($event) use ($tab) {
            $description = $event->description;
            if ($event->actor_id) $description .= ' · '.($this->users[$event->actor_id] ?? $event->actor_id);
            $name = $event->operator_name ?? 'System';
            $time = $this->local($event->created_at);
            return $tab === 'login' ? [$time,$name,$event->browser,$event->os,$description,$event->ip]
                : [$time,$name,$event->event_type,$description,$event->ip];
        });
        return ['Activity Logs',$columns,$logs];
    }
}
