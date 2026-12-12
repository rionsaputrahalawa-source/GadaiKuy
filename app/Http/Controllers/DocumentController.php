<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DocumentController extends Controller
{
    private const REPORTS = [
        'transaksi' => 'Transaksi gadai', 'pencairan' => 'Pencairan pinjaman',
        'pelunasan' => 'Pelunasan', 'perpanjangan' => 'Perpanjangan',
        'bunga' => 'Pendapatan bunga', 'administrasi' => 'Biaya administrasi',
        'denda' => 'Denda diterima', 'aktif' => 'Barang jaminan aktif',
        'terlambat' => 'Barang terlambat', 'lelang' => 'Lelang',
    ];

    private const HEADINGS = [
        'number' => 'No. transaksi', 'name' => 'Nasabah', 'item_name' => 'Barang',
        'originated_on' => 'Pencairan', 'due_on' => 'Jatuh tempo', 'principal' => 'Pokok pinjaman',
        'principal_amount' => 'Pokok diterima', 'interest_amount' => 'Bunga diterima',
        'fine_amount' => 'Denda diterima', 'admin_fee' => 'Administrasi', 'net_disbursed' => 'Pencairan bersih',
        'confirmed_at' => 'Pembayaran', 'requested_at' => 'Pengajuan', 'reference' => 'Referensi',
        'due_after' => 'Jatuh tempo baru', 'sale_amount' => 'Hasil penjualan',
        'surplus' => 'Hak nasabah', 'shortfall' => 'Kekurangan', 'status' => 'Status',
        'location' => 'Lokasi', 'shelf' => 'Rak', 'type' => 'Sumber',
    ];

    private const MONEY = ['principal','principal_amount','interest_amount','fine_amount','admin_fee','net_disbursed','sale_amount','surplus','shortfall'];
    private const DATES = ['originated_on','due_on','confirmed_at','requested_at','due_after'];
    private const STATES = [
        'active'=>'Aktif', 'auction_review'=>'Evaluasi lelang', 'auction'=>'Proses lelang', 'settled'=>'Lunas',
        'sold'=>'Terjual', 'submitted'=>'Diajukan petugas', 'pending'=>'Menunggu persetujuan',
        'approved'=>'Disetujui', 'rejected'=>'Ditolak', 'in_progress'=>'Dalam proses lelang', 'completed'=>'Selesai',
        'extension'=>'Perpanjangan', 'settlement'=>'Pelunasan', 'auction_payment'=>'Penjualan lelang',
    ];

    public function reports(Request $request)
    {
        return $this->report($request, false);
    }

    public function export(Request $request)
    {
        return $this->report($request, true);
    }

    private function report(Request $request, bool $pdf)
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(self::REPORTS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $type = $filters['type'] ?? 'transaksi';
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        if ($from > $to) {
            throw ValidationException::withMessages(['from' => 'Tanggal awal harus sama atau sebelum tanggal akhir.']);
        }
        [$query, $dateColumn, $columns, $periodLabel] = $this->source($type);
        $endExclusive = (new \DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
        $query->where($dateColumn, '>=', $from)->where($dateColumn, '<', $endExclusive)->orderByDesc($dateColumn)->orderByDesc('loans.id');

        $records = $pdf ? $query->get() : $query->paginate(20)->withQueryString();
        $rows = collect($pdf ? $records : $records->items())->map(function ($row) use ($columns) {
            $formatted = [];
            foreach ($columns as $field) {
                $value = $row->{$field};
                $formatted[$field] = $this->display($field, $value);
            }
            return $formatted;
        });
        $data = compact('type', 'from', 'to', 'columns', 'rows', 'periodLabel') + [
            'kinds' => self::REPORTS, 'headings' => self::HEADINGS, 'monetary' => self::MONEY,
            'title' => self::REPORTS[$type], 'records' => $records,
        ];
        if ($pdf) {
            return Pdf::loadView('documents.report-pdf', $data)->setPaper('a4', 'landscape')
                ->download("GadaiKuy-{$type}-{$from}-{$to}.pdf");
        }
        return view('documents.reports', $data);
    }

    private function source(string $type): array
    {
        $query = $this->loans()->select(['loans.number', 'users.name', 'applications.item_name']);
        if (in_array($type, ['pelunasan','perpanjangan','bunga','denda'], true)) {
            $query->join('payments', 'payments.loan_id', '=', 'loans.id')->where('payments.status', 'confirmed')
                ->addSelect('payments.*');
            if ($type === 'pelunasan') {
                $query->where('payments.type', 'settlement');
                $columns = ['number','name','confirmed_at','principal_amount','interest_amount','fine_amount'];
            } elseif ($type === 'perpanjangan') {
                $query->where('payments.type', 'extension');
                $columns = ['number','name','confirmed_at','interest_amount','due_after'];
            } else {
                $amount = $type === 'bunga' ? 'interest_amount' : 'fine_amount';
                $query->where('payments.'.$amount, '>', 0);
                $columns = ['number','name','confirmed_at','type',$amount];
            }
            return [$query, 'payments.confirmed_at', $columns, 'Tanggal pembayaran terverifikasi'];
        }
        if ($type === 'lelang') {
            $query->join('auctions', 'auctions.loan_id', '=', 'loans.id')
                ->addSelect(['auctions.*','auctions.created_at as requested_at']);
            return [$query, 'auctions.created_at', ['number','name','requested_at','status','sale_amount','surplus','shortfall'], 'Tanggal pengajuan lelang'];
        }
        $query->addSelect('loans.*');
        if (in_array($type, ['aktif','terlambat'], true)) {
            $query->join('inventory_items', 'inventory_items.loan_id', '=', 'loans.id')
                ->where('inventory_items.status', 'stored')->whereIn('loans.status', ['active','auction_review','auction'])
                ->addSelect(['inventory_items.location','inventory_items.shelf']);
            if ($type === 'terlambat') {
                $query->where('loans.due_on', '<', now()->toDateString());
                return [$query, 'loans.due_on', ['number','name','item_name','due_on','status','location','shelf'], 'Tanggal jatuh tempo · status per hari ini'];
            }
            return [$query, 'loans.originated_on', ['number','name','item_name','due_on','location','shelf'], 'Tanggal pencairan · status per hari ini'];
        }
        $columns = match ($type) {
            'pencairan' => ['number','name','originated_on','principal','admin_fee','net_disbursed'],
            'administrasi' => ['number','name','originated_on','admin_fee'],
            default => ['number','name','item_name','originated_on','due_on','principal','status'],
        };
        return [$query, 'loans.originated_on', $columns, 'Tanggal pencairan'];
    }

    private function display(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if (in_array($field, self::MONEY, true)) {
            return 'Rp'.number_format((int) $value, 0, ',', '.');
        }
        if (in_array($field, self::DATES, true)) {
            return (new \DateTimeImmutable($value))->format('d/m/Y');
        }
        if ($field === 'type' && $value === 'auction') {
            return 'Penjualan lelang';
        }
        return in_array($field, ['type','status'], true) ? (self::STATES[$value] ?? $value) : (string) $value;
    }

    private function loans(): Builder
    {
        return DB::table('loans')->join('users', 'users.id', '=', 'loans.user_id')
            ->join('applications', 'applications.id', '=', 'loans.application_id');
    }

    public function receipt(Request $request, int $loan)
    {
        $query = $this->loans()->join('categories', 'categories.id', '=', 'applications.category_id')
            ->select(['loans.*','users.name','users.email','applications.reference as application_reference',
                'applications.item_name','applications.brand','applications.model','applications.condition',
                'categories.name as category_name']);
        if ($request->user()->role === 'nasabah') {
            $query->where('loans.user_id', $request->user()->id);
        } else {
            abort_unless(in_array($request->user()->role, ['petugas','admin'], true), 403);
        }
        $record = $query->where('loans.id', $loan)->firstOrFail();
        if ($record->receipt_snapshot !== null) {
            $issued = json_decode($record->receipt_snapshot, true, 512, JSON_THROW_ON_ERROR);
            foreach (['name', 'email', 'item_name', 'brand', 'model', 'condition', 'category_name'] as $field) {
                $record->{$field} = $issued[$field];
            }
        }
        $url = route('qr.show', ['token' => $record->qr_token]);
        $code = base64_encode((string) QrCode::format('svg')->size(150)->margin(3)->generate($url));
        return Pdf::loadView('documents.receipt', ['loan' => $record, 'code' => $code])
            ->setPaper('a4')->download($record->number.'.pdf');
    }

    public function verify(string $token)
    {
        $loan = $this->loans()->select(['loans.id','loans.number','loans.status','loans.due_on','applications.item_name','users.name'])
            ->where('loans.qr_token', $token)->firstOrFail();
        return view('documents.verify', ['loan' => $loan, 'status' => $this->display('status', $loan->status)]);
    }
}
