<!doctype html>
<meta charset="utf-8">
<style>body{font:10px DejaVu Sans}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:4px;overflow-wrap:anywhere}</style>
<h2>Accounts ? Page {{ request()->integer('page', 1) }}</h2>
<table>
<thead><tr>@foreach($export->headings() as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
<tbody>
@foreach($export->collection() as $account)
<tr>@foreach($export->map($account) as $value)<td>{{ $value }}</td>@endforeach</tr>
@endforeach
</tbody></table>
