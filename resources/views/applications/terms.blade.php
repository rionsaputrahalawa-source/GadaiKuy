<dl class="row mt-3 mb-2">
@foreach(['Pokok pinjaman'=>$money($snapshot['principal']), 'Tenor'=>$snapshot['tenor_days'].' hari', 'Bunga ('.$pct($snapshot['interest_rate_bp']).')'=>$money($snapshot['interest_amount']), 'Biaya admin sekali'=>$money($snapshot['admin_fee']), 'Pencairan bersih'=>$money($snapshot['net_disbursed']), 'Total pelunasan tanpa denda'=>$money($snapshot['settlement_total'])] as $label=>$value)
    <dt class="col-7 text-secondary">{{ $label }}</dt><dd class="col-5 text-end">{{ $value }}</dd>
@endforeach
</dl>
<p class="small text-secondary">Bunga tenor dikenakan penuh saat pelunasan lebih awal. Denda keterlambatan {{ $pct($snapshot['daily_fine_bp']) }} dari pokok per hari, maksimal {{ $snapshot['fine_cap_days'] }} hari.</p>
