<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OnuDevice;
use App\Models\Package;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

class ClientHistoryController extends Controller
{
    public const TABS = [
        'mac' => ['MAC Logs', 'network', '#4898ff'],
        'sms' => ['SMS Logs', 'message-square-text', '#45c6e9'],
        'task' => ['Task Logs', 'clipboard-list', '#f9bc29'],
        'sessions' => ['Sessions', 'chart-bar', '#cad7e6'],
        'recharge' => ['Recharge History', 'wallet', '#ef719e'],
    ];

    public function logs(Customer $customer, string $tab = 'mac')
    {
        abort_unless(isset(self::TABS[$tab]), 404);
        $active = $customer->sessions()->active()->whereNull('disconnected_at')->latest('connected_at')->first();
        $mac = strtoupper($active?->mac_address ?: $active?->caller_id ?: $customer->mac_address ?: '');
        $events = DB::table('client_events')->where('customer_id', $customer->id)->orderByDesc('id');
        $stats = [];
        switch ($tab) {
            case 'mac':
                $title = 'MAC Address History';
                $columns = ['MAC Address','Device / Vendor','IP','First Seen','Last Seen','Status'];
                $seen = $customer->sessions()->get()->map(fn ($s) => [
                    strtoupper($s->mac_address ?: $s->caller_id ?: ''), $s->ip_address,
                    (string) $s->connected_at, (string) ($s->disconnected_at ?? $s->updated_at),
                ]);
                foreach ($events->whereNotNull('mac')->get() as $event) {
                    $seen->push([strtoupper($event->mac), null, $event->created_at, $event->created_at]);
                }
                $saved = strtoupper($customer->mac_address ?: '');
                if ($saved && !$seen->contains(fn ($row) => $row[0] === $saved)) {
                    $seen->push([$saved, $customer->static_ip, null, null]);
                }
                $seen = $seen->filter(fn ($row) => $row[0] !== '');
                $rows = $seen->groupBy(0)->map(fn ($group, $address) => [
                    $address, null, $group->sortByDesc(3)->pluck(1)->filter()->first(),
                    $group->min(2), $group->max(3), $address === $mac ? 'Current' : 'Previous',
                ])->sortByDesc(4);
                $stats = ['Total Log Entries'=>$seen->count(), 'Unique Devices'=>$rows->count()];
                break;
            case 'sms':
                $title = 'SMS History';
                $columns = ['Date & Time','Message','Gateway','Status','Count','By'];
                $messages = $events->where('kind','sms')->get();
                $stats = ['Total SMS'=>$messages->count(), 'Pending'=>$messages->where('policy','pending')->count(),
                    'Failed'=>$messages->where('policy','failed')->count()];
                $rows = $messages->map(fn ($e) => [$e->created_at,$e->message,'SMS Gateway',ucfirst($e->policy),1,$e->actor]);
                break;
            case 'task':
                $title = 'Task / Policy Log';
                $columns = ['Date & Time','Policy','IP','By','Action / Log'];
                $rows = $events->where('kind','task')->get()->map(fn ($e) => [$e->created_at,$e->policy,$e->ip,$e->actor,$e->message]);
                break;
            case 'sessions':
                $title = 'Session History';
                $columns = ['Start','End','Duration','Upload','Download','Total','IP','MAC'];
                $sessions = $customer->sessions()->latest('connected_at')->get();
                $now = Package::calendarNow()->toImmutable();
                $month = $now->startOfMonth();
                foreach (['Today'=>$now->startOfDay(), 'This Week'=>$now->startOfWeek(), 'This Month'=>$month,
                    'Last Month'=>$month->subMonth()] as $label=>$start) {
                    $end = $label === 'Last Month' ? $month : $now->addSecond();
                    $stats[$label] = Number::fileSize($sessions->filter(fn ($s) => $s->connected_at >= $start && $s->connected_at < $end)
                        ->sum(fn ($s) => $s->bytes_in + $s->bytes_out), 2);
                }
                $rows = $sessions->map(fn ($s) => [(string)$s->connected_at,$s->disconnected_at?->toDateTimeString(),
                    $s->formatted_uptime,Number::fileSize($s->bytes_in,2),Number::fileSize($s->bytes_out,2),
                    Number::fileSize($s->bytes_in+$s->bytes_out,2),$s->ip_address,$s->mac_address ?: $s->caller_id]);
                break;
            case 'recharge':
                $title = 'Recharge / Balance History';
                $columns = ['Ref #','Debit','Credit','Balance','Date & Time','By','Description'];
                $rows = $customer->transactions()->with('creator')->latest('id')->get()->map(fn ($t) => [
                    $t->transaction_number,$t->type === 'debit' ? $t->amount : null,$t->type === 'credit' ? $t->amount : null,
                    $t->balance_after,$t->created_at?->toDateTimeString(),$t->creator?->name,$t->description,
                ]);
        }

        return view('admin.customers.logs', compact('customer','tab','mac','stats','title','columns','rows') + ['tabs'=>self::TABS]);
    }

    private function image(?string $path): ?string
    {
        if (!$path) return null;
        $file = realpath(public_path(ltrim((string)parse_url($path, PHP_URL_PATH), '/')));
        if (!$file || !is_file($file)) return null;
        $roots = [realpath(public_path()), realpath(storage_path('app/public'))];
        if (!collect($roots)->contains(fn ($root) => $root && str_starts_with($file, $root.DIRECTORY_SEPARATOR))) return null;
        $mime = mime_content_type($file);
        return in_array($mime, ['image/png','image/jpeg'], true) ? 'data:'.$mime.';base64,'.base64_encode(file_get_contents($file)) : null;
    }

    public function agreement(Customer $customer)
    {
        $customer->load('router','package','zone','subZone','reseller');
        $onu = OnuDevice::where('customer_id',$customer->id)->latest('updated_at')->first();
        if (!$onu && $customer->onu_serial) {
            $onu = OnuDevice::whereNull('customer_id')->where('serial_number',$customer->onu_serial)
                ->when($customer->olt_id, fn ($q,$id) => $q->where('olt_id',$id))->first();
        }
        $logo = $this->image(Setting::get('company_logo','images/logo.png'));
        $photo = $customer->photo_path ? $this->image('storage/'.$customer->photo_path) : null;
        $pdf = request()->boolean('pdf');
        $data = compact('customer','onu','logo','photo','pdf');
        $view = 'admin.customers.agreement';
        $response = $pdf ? Pdf::loadView($view,$data)->setPaper('a4')->download("agreement-{$customer->id}.pdf")
            : response()->view($view,$data);
        return $response->header('Cache-Control','private, no-store');
    }
}
