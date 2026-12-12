@php
$loanId = $row->loan_id ?? $row->id;
$status = $kind === 'auction' ? ($row->stage ?? 'auction_review') : $row->status;
$rp = fn($n) => 'Rp'.number_format($n, 0, ',', '.');
$date = fn($n) => \Carbon\Carbon::parse($n)->locale('id')->translatedFormat('d M Y');
@endphp
<tr>
<td><a class="fw-semibold" href="{{ route('loans.show',$loanId) }}">{{ $row->number }}</a><div class="small text-secondary">{{ $row->name }}</div></td>
<td>{{ $row->item_name }}</td>
@if($kind === 'loan')<td>{{ $rp($row->principal) }}</td><td>{{ $date($row->due_on) }}</td>
@elseif($kind === 'payment')<td>{{ \App\Domain\Pawn::label($row->type) }}</td><td>{{ $rp($row->total) }}</td><td>{{ $date($row->created_at) }}</td>
@elseif($kind === 'inventory')<td>{{ $row->location }} · {{ $row->shelf }}</td><td>{{ $date($row->stored_at) }}</td>
@else<td>{{ $date($row->due_on) }}</td><td>{{ $row->sale_amount !== null ? $rp($row->sale_amount) : '—' }}</td>@endif
<td><span class="badge rounded-pill text-bg-light">{{ $kind === 'auction' && $status === 'pending' ? 'Menunggu persetujuan admin' : \App\Domain\Pawn::label($status) }}</span></td>
</tr>
