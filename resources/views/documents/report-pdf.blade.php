<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Laporan {{ $title }}</title>
<style>
@page { margin: 35px 34px 42px; }
body { font: 10px/1.55 'DejaVu Sans', sans-serif; color: #182a34; }
header { border-bottom: 2px solid #1a6964; padding-bottom: 14px; margin-bottom: 17px; }
.brand { font-weight:bold; color: #19635e; font-size: 18px; }
h1 { font-size: 21px; margin: 8px 0 3px; }
p { margin: 0; color: #536775; }
table { width:100%; border-collapse: collapse; }
thead { display: table-header-group; }
th, td { text-align:left; padding: 8px 6px; border-bottom: 1px solid #d6e2e6; vertical-align: top; }
th { background: #e9f1f1; font-size: 9px; }
tr { page-break-inside: avoid; } .money { text-align: right; white-space: nowrap; }
footer { position: fixed; bottom: -24px; color: #647480; font-size: 8px; }
</style></head><body>
<header><span class="brand">GadaiKuy</span><h1>Laporan {{ mb_strtolower($title) }}</h1>
<p>{{ $periodLabel }} &nbsp;|&nbsp; {{ date('d/m/Y', strtotime($from)) }} – {{ date('d/m/Y', strtotime($to)) }} &nbsp;|&nbsp; {{ $rows->count() }} catatan</p></header>
<footer>GadaiKuy · Dicetak {{ now()->format('d/m/Y H:i T') }}</footer>
<table><thead><tr>@foreach($columns as $field)<th class="{{ in_array($field, $monetary) ? 'money' : '' }}">{{ $headings[$field] }}</th>@endforeach</tr></thead>
<tbody>@forelse($rows as $row)<tr>@foreach($columns as $field)<td class="{{ in_array($field, $monetary) ? 'money' : '' }}">{{ $row[$field] }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($columns) }}">Belum ada catatan untuk periode ini.</td></tr>@endforelse</tbody></table>
</body></html>
