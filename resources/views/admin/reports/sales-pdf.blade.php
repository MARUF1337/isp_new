<!doctype html><html><head><meta charset="utf-8"><style>
body{font:11px DejaVu Sans;color:#26374a}table{border-collapse:collapse;width:100%}td,th{padding:6px;border-bottom:1px solid #dde4eb;text-align:left}th{background:#334559;color:white}
</style></head><body>
<h2>{{ $title }}</h2>
<table><thead><tr><th>SL</th>@foreach($columns as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
<tbody>@foreach($rows as $row)<tr><td>{{ $loop->iteration }}</td>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
</table></body></html>