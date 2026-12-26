@if(in_array($customer->status, \App\Services\Billing\FullMonth::PORTAL_STATUSES, true))
<button type="button" style="anchor-name:--renew-{{ $customer->id }}" aria-label="Renew options" popovertarget="renew-{{ $customer->id }}">{{ isset($operatorMenu) ? 'Renew' : '' }} ▴</button>
<style>
@supports (position-area: top) {
    #renew-{{ $customer->id }} {
        position-anchor:--renew-{{ $customer->id }};
        position-area:top span-right;
        position-try-fallbacks:flip-block,flip-inline,flip-block flip-inline;
        margin:4px !important;
    }
}
</style>
<div popover id="renew-{{ $customer->id }}" style="margin:auto;padding:12px;border-radius:6px;box-shadow:0 5px 25px #0004">
    @foreach(['online'=>'Online Renew','special'=>'Special Renew'] as $mode=>$label)
        <a style="display:block;padding:10px 18px;margin:3px" href="{{ route('admin.customers.renew-form',[$customer,$mode]) }}">{{ $label }}</a>
    @endforeach
</div>
@endif
