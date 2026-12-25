@extends('admin.users.layout')
@section('title','User permissions')
@section('manager')
<a href="{{ route('admin.users.show',$user) }}">← {{ $user->name }}</a><h1>{{ ucfirst($section) }} access</h1>
<form id="access" method="post" action="{{ route('admin.users.access.save',[$user,$section]) }}">@csrf @method('PUT')
<div class="bar"><button type="button" data-mark="1">Select all</button><button type="button" data-mark="0">Deselect all</button><output id="count"></output></div>
@if($section==='plans')
<section><div class="bar"><label>Commission %<input id="commission" type="number" min="0" max="100" step=".01"></label><button type="button" id="calculate">Calculate selected</button></div>
<div class="scroll"><table><tr>@foreach(['Allow','Server','Protocol','Plan','Price','Sell price','POP profit','Profit %'] as $h)<th>{{ $h }}</th>@endforeach</tr>
@foreach($plans as $plan)<tr data-price="{{ $plan->monthly_price }}"><td><input aria-label="Allow {{ $plan->name }}" type="checkbox" name="selected[]" value="{{ $plan->id }}" @checked($prices->has($plan->id))></td><td>{{ $plan->router?->name }}</td><td>{{ $plan->connection_type }}</td><td>{{ $plan->name }}</td><td>{{ $plan->monthly_price }}</td><td><input aria-label="Sell price for {{ $plan->name }}" type="number" min="0" step=".01" name="prices[{{ $plan->id }}]" value="{{ $prices[$plan->id]??$plan->monthly_price }}"></td><td class="profit"></td><td class="rate"></td></tr>@endforeach</table></div></section>
@elseif($section==='zones')<section class="grid-fields">@forelse($zones as $zone)<label><input type="checkbox" name="selected[]" value="{{ $zone->id }}" @checked($assigned->contains($zone->id))> {{ $zone->name }}</label>@empty No zones configured. @endforelse</section>
@else<div class="grid-fields">@foreach($groups as $label=>$options)<section><h2>{{ $label }}</h2><div class="bar"><button type="button" data-group="1">Select all</button><button type="button" data-group="0">Clear</button></div>@foreach($options as $key=>$caption)<label><input type="checkbox" name="selected[]" value="{{ $key }}" @checked($user->can($key))> {{ $caption }}</label>@endforeach</section>@endforeach</div>@endif
<button class="primary">Save access</button></form>
<script>
const form=document.getElementById('access');
function refresh(){const boxes=form.querySelectorAll('[type=checkbox]');document.getElementById('count').textContent=form.querySelectorAll(':checked').length+' / '+boxes.length+' selected';for(const row of form.querySelectorAll('[data-price]')){const price=Number(row.dataset.price), profit=price-Number(row.querySelector('[type=number]').value);row.querySelector('.profit').textContent=profit.toFixed(2);row.querySelector('.rate').textContent=(price?profit/price*100:0).toFixed(2)+'%';}}
form.addEventListener('input',refresh);form.addEventListener('click',e=>{const b=e.target;if(b.hasAttribute('data-mark')||b.hasAttribute('data-group')){const group=b.hasAttribute('data-group');for(const box of (group?b.closest('section'):form).querySelectorAll('[type=checkbox]'))box.checked=(group?b.dataset.group:b.dataset.mark)==='1';}if(b.id==='calculate'){const c=document.getElementById('commission');if(!c.value||!c.reportValidity())return;for(const row of form.querySelectorAll('[data-price]'))if(row.querySelector(':checked'))row.querySelector('[type=number]').value=(row.dataset.price*(1-c.value/100)).toFixed(2);}refresh();});refresh();
</script>
@endsection
