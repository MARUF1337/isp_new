@php
    $actions = [
        'status' => ['Suspend/Restore', 'user', '#4898ff'],
        'extend' => ['Bulk Extend', 'calendar-plus', '#f181b2'],
        'owner' => ['Change Owner', 'repeat', '#4ed6aa'],
        'zone' => ['Change Zone', 'repeat', '#4ed6aa'],
        'billing' => ['Change Billing Type', 'repeat', '#ff7979'],
        'category' => ['Change Billing Category', 'repeat', '#ff7979'],
        'server' => ['Change Server', 'repeat', '#55c7e8'],
        'plan' => ['Change Plan', 'repeat', '#55c7e8'],
        'advance' => ['Adv Renew', 'calendar', '#55c7e8'],
        'date' => ['Change Date', 'calendar', '#4ed6aa'],
        'btrc' => ['BTRC Report', 'download', '#f181b2'],
        'btrc_new' => ['BTRC Report New', 'download', '#f181b2'],
        'export' => ['Export', 'cloud-download', '#4ed6aa'],
        'activate' => ['Activate Client', 'user', '#4898ff'],
        'mark_left' => ['Left Client', 'user-minus', '#ffc542'],
        'delete' => ['Delete Client', 'trash-2', '#ff7979'],
    ];
    if (request('status') !== 'left') unset($actions['delete']);
    if ($pending) $actions = array_intersect_key($actions, array_flip(['owner', 'zone', 'billing', 'category']));
    $plans = $packages->where('is_active', true)->mapWithKeys(fn($plan) => [
        $plan->id => ($routers->firstWhere('id', $plan->router_id)?->name ?? 'Unknown').' / '.$plan->name
    ]);
@endphp
<style>
#moreActions {position:fixed;inset:0;margin:auto;width:min(330px,94vw);height:fit-content;max-height:90dvh;overflow-y:auto;padding:0;background:#35404b;color:#bdcbda;font-size:14px}
#moreActions::backdrop {background:#10192366}
#moreActions button {display:flex;align-items:center;gap:4px;padding:5px 12px;width:100%;text-align:left}
#moreActions button:hover {background:#ffffff12}
#moreActions :is(input,select) {width:100%;margin:10px 0;padding:8px;background:#424f5c;color:white;border:1px solid #8091a3;border-radius:4px}
</style>
<dialog id="moreActions" aria-labelledby="moreTitle" x-data="{panel:''}" @close="panel=''" @click.self="
    const rect = $el.getBoundingClientRect();
    if ($event.clientX < rect.left || $event.clientX > rect.right ||
        $event.clientY < rect.top || $event.clientY > rect.bottom) $el.close()
">
    <header class="flex items-center justify-between bg-[#424f5c] p-3">
        <h2 id="moreTitle" class="text-xl font-semibold">More Actions</h2>
        <div><button type="button" aria-label="Close" @click="$el.closest('dialog').close()"><i data-lucide="x" class="w-5 h-5"></i></button></div>
    </header>
    <div class="p-2.5" x-show="!panel">
        @foreach($actions as $key => [$label, $icon, $color])
            <button type="button" style="color:{{ $color }}" @click="
                if ('{{ $key }}' === 'export') { window.location.assign($el.dataset.url); return }
                if (!count) { alert('Must select more than 1'); return }
                if ('{{ $key }}' === 'advance') { $el.closest('dialog').close(); document.getElementById('openRenew').click(); return }
                panel='{{ $key }}'"
                @if($key === 'export') data-url="{{ route('admin.customers.export', request()->query()) }}" @endif>
                <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5"></i>{{ $label }}
            </button>
        @endforeach
    </div>
    <div x-show="panel" x-cloak class="p-4">
        <button type="button" @click="panel=''">← Back</button>
        @foreach($actions as $key => [$label])
            @continue(in_array($key, ['advance','export']))
            <fieldset x-show="panel==='{{ $key }}'" disabled :disabled="panel!=='{{ $key }}'" class="mt-3">
                <legend class="font-semibold mb-3">{{ $label }}</legend>
                @if($key === 'status')
                    @foreach(['suspend'=>'Suspend','unsuspend'=>'Restore','disable'=>'Disable'] as $value=>$caption)
                        <button name="action" value="{{ $value }}">{{ $caption }}</button>
                    @endforeach
                @elseif(str_starts_with($key,'btrc'))
                    <p>This report format is not configured.</p>
                @else
                    @if($key === 'extend')
                        <label>Days to add to current expiry<input type="number" name="days" min="1" max="365" required></label>
                    @elseif($key === 'date')
                        <label>Expiration date<input type="date" name="expiry" required></label>
                    @elseif(in_array($key, ['owner','category','zone','billing','server','plan']))
                        @php
                            [$field,$options] = match ($key) {
                                'zone' => ['zone_id',$zones->pluck('name','id')],
                                'billing' => ['billing_type',['prepaid'=>'Prepaid','postpaid'=>'Postpaid']],
                                'server','plan' => ['package_id',$plans],
                                default => ['owner_id',['direct'=>'Direct'] + $resellers->where('is_active',true)->pluck('name','id')->all()],
                            };
                        @endphp
                        @if(in_array($key,['server','plan']))
                            <p>Select server / plan. This updates the monthly bill and provisions the plan.</p>
                        @endif
                        <select name="{{ $field }}" required aria-label="{{ $label }}">
                            <option value="">-- Select --</option>
                            @foreach($options as $id=>$caption)
                                <option value="{{ $id }}">{{ $caption }}</option>
                            @endforeach
                        </select>
                    @elseif($key === 'delete')
                        <p>Only clients already marked Left can be soft deleted.</p>
                    @endif
                    <button class="mt-3 bg-sky-700 rounded text-white" name="action" value="{{ $key }}">{{ $label }}</button>
                @endif
            </fieldset>
        @endforeach
    </div>
</dialog>
