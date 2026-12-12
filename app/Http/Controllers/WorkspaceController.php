<?php

namespace App\Http\Controllers;

use App\Domain\Pawn;
use App\Support\Journal;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $customer = $user->role === 'nasabah';
        $today = CarbonImmutable::today(config('app.timezone'));
        $applications = DB::table('applications')->when($customer, fn ($q) => $q->where('applications.user_id', $user->id));
        $loans = DB::table('loans')->when($customer, fn ($q) => $q->where('loans.user_id', $user->id));
        $openLoans = (clone $loans)->whereIn('loans.status', ['active', 'auction_review', 'auction']);
        $data = [
            'today' => $today,
            'applications' => (clone $applications)->join('users', 'users.id', '=', 'applications.user_id')
                ->select('applications.*', 'users.name as customer_name')->orderByDesc('applications.id')->limit(5)->get(),
            'upcoming' => (clone $openLoans)->join('applications', 'applications.id', '=', 'loans.application_id')
                ->select('loans.*', 'applications.item_name')->orderBy('loans.due_on')->limit(5)->get(),
            'summary' => [],
        ];

        if ($customer) {
            $open = $openLoans->get();
            $debts = $open->map(fn ($loan) => Pawn::debt($loan));
            $data['stats'] = [
                $this->stat('Pinjaman aktif', $open->count(), 'wallet', 'Kontrak berjalan'),
                $this->stat('Pokok pinjaman', $this->money($open->sum('principal')), 'banknote', 'Pada kontrak berjalan'),
                $this->stat('Estimasi pelunasan', $this->money($debts->sum('total')), 'receipt', 'Dihitung hari ini'),
                $this->stat('Denda berjalan', $this->money($debts->sum('fine')), 'clock', 'Seluruh pinjaman aktif'),
            ];
            $data['customerNotices'] = $user->notifications()->latest()->limit(4)->get();
            $data['extensions'] = DB::table('payments')
                ->join('loans', 'loans.id', '=', 'payments.loan_id')
                ->where('loans.user_id', $user->id)->where('payments.type', 'extension')->where('payments.status', 'confirmed')
                ->select('payments.*', 'loans.number')->orderByDesc('payments.confirmed_at')->limit(4)->get();
        } elseif ($user->role === 'petugas') {
            $states = (clone $applications)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $pendingPayments = DB::table('payments')->where('status', 'pending')->count();
            $data['stats'] = [
                $this->stat('Taksiran online', $states['submitted'] ?? 0, 'scan', 'Menunggu penaksir'),
                $this->stat('Pemeriksaan fisik', $states['inspection'] ?? 0, 'box', 'Menunggu pemeriksaan'),
                $this->stat('Siap dicairkan', $states['agreed'] ?? 0, 'banknote', 'Disetujui nasabah'),
                $this->stat('Verifikasi pembayaran', $pendingPayments, 'receipt', 'Menunggu konfirmasi'),
            ];
            $data['summary'] = [
                ['Serah terima barang', DB::table('inventory_items')->where('status', 'ready')->count(), 'loans.inventory'],
                ['Evaluasi lelang', DB::table('loans')->where('status', 'auction_review')->count(), 'loans.auctions'],
                ['Identitas perlu diverifikasi', DB::table('users')->where('role', 'nasabah')->whereNotNull('identity_path')->whereNull('verified_at')->count(), 'customers.index'],
            ];
        } else {
            $confirmed = DB::table('payments')->where('status', 'confirmed');
            $data['stats'] = [
                $this->stat('Total transaksi', (clone $loans)->count(), 'receipt', 'Seluruh periode'),
                $this->stat('Pencairan bersih', $this->money((clone $loans)->sum('net_disbursed')), 'banknote', 'Dana diterima nasabah'),
                $this->stat('Pendapatan bunga', $this->money($confirmed->sum('interest_amount')), 'chart', 'Pembayaran terkonfirmasi'),
                $this->stat('Biaya administrasi', $this->money((clone $loans)->sum('admin_fee')), 'wallet', 'Saat pencairan pertama'),
            ];
            $data['summary'] = [
                ['Nasabah terdaftar', DB::table('users')->where('role', 'nasabah')->count(), 'customers.index'],
                ['Petugas terdaftar', DB::table('users')->where('role', 'petugas')->count(), 'users.index'],
                ['Barang tersimpan', DB::table('inventory_items')->where('status', 'stored')->count(), 'loans.inventory'],
                ['Jatuh tempo hari ini', (clone $openLoans)->whereDate('due_on', $today->toDateString())->count(), 'loans.index'],
                ['Transaksi terlambat', (clone $openLoans)->whereDate('due_on', '<', $today->toDateString())->count(), 'loans.index'],
                ['Pengajuan lelang', DB::table('auctions')->whereIn('status', ['submitted', 'pending'])->count(), 'loans.auctions'],
            ];
            $data['months'] = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = $today->startOfMonth()->subMonths($i);
                $row = (clone $loans)->whereBetween('originated_on', [$month->toDateString(), $month->endOfMonth()->toDateString()])
                    ->selectRaw('count(*) as count, coalesce(sum(net_disbursed), 0) as amount')->first();
                $data['months'][] = ['name' => $month->locale('id')->translatedFormat('M'), 'count' => (int) $row->count, 'amount' => (int) $row->amount];
            }
        }

        return view('workspace.dashboard', $data);
    }

    private function money($amount): string
    {
        return 'Rp'.number_format((int) $amount, 0, ',', '.');
    }

    private function stat(string $label, $value, string $icon, string $detail): array
    {
        return compact('label', 'value', 'icon', 'detail');
    }

    public function notices(Request $request)
    {
        $notices = $request->user()->notifications()->latest()->paginate(15);
        return view('workspace.notices', compact('notices'));
    }

    public function markRead(Request $request, string $notice)
    {
        $notification = $request->user()->notifications()->findOrFail($notice);
        $notification->markAsRead();
        $url = $notification->data['url'] ?? '';
        if (is_string($url) && str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\')) {
            return redirect($url);
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function settings()
    {
        return view('workspace.settings', [
            'settings' => DB::table('settings')->pluck('value', 'key'),
            'tariffs' => DB::table('tariffs')->orderBy('days')->get(),
            'categories' => DB::table('categories')->orderBy('name')->get(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $days = DB::table('tariffs')->orderBy('days')->pluck('days')->all();
        $pct = ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'];
        $rules = [
            'max_loan_percent' => [...$pct, 'gt:0'],
            'admin_fee' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'fine_daily_percent' => $pct,
            'fine_max_days' => ['required', 'integer', 'between:0,7'],
            'rates' => ['required', 'array:'.implode(',', $days)],
        ];
        foreach ($days as $day) {
            $rules['rates.'.$day] = $pct;
        }
        $input = $request->validate($rules);
        $bps = static fn ($percent) => (int) round((float) $percent * 100);
        $changes = [
            'max_loan_bps' => $bps($input['max_loan_percent']),
            'admin_fee' => $input['admin_fee'],
            'fine_daily_bps' => $bps($input['fine_daily_percent']),
            'fine_max_days' => $input['fine_max_days'],
        ];
        DB::transaction(function () use ($changes, $input, $days, $bps, $request) {
            foreach ($changes as $key => $value) {
                DB::table('settings')->where('key', $key)->update(['value' => (string) $value, 'updated_at' => now()]);
            }
            foreach ($days as $day) {
                DB::table('tariffs')->where('days', $day)->update(['interest_bps' => $bps($input['rates'][$day]), 'updated_at' => now()]);
            }
            Journal::audit($request->user()->id, 'Tarif dan kebijakan diperbarui', 'settings', null, $changes + ['rates' => $input['rates']]);
        }, 3);

        return back()->with('status', 'Tarif dan kebijakan baru berhasil disimpan.');
    }

    public function saveCategory(Request $request, ?int $category = null)
    {
        if ($category !== null) {
            abort_unless(DB::table('categories')->where('id', $category)->exists(), 404);
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->ignore($category)],
            'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($validated, $category, $request) {
            $data = ['name' => $validated['name'], 'is_active' => $request->boolean('is_active'), 'updated_at' => now()];
            if ($category === null) {
                $id = DB::table('categories')->insertGetId($data + ['created_at' => now()]);
                $action = 'Kategori barang ditambahkan';
            } else {
                DB::table('categories')->where('id', $category)->update($data);
                $id = $category;
                $action = 'Kategori barang diperbarui';
            }
            Journal::audit($request->user()->id, $action, 'category', $id, $validated);
        });

        return back()->with('status', 'Kategori barang berhasil disimpan.');
    }

    public function audit(Request $request)
    {
        $filter = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $search = trim((string) ($filter['q'] ?? ''));
        $logs = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->select('audit_logs.*', 'users.name as actor')
            ->when($search !== '', fn ($query) => $query->where(fn ($filter) => $filter
                ->where('audit_logs.action', 'like', '%'.$search.'%')->orWhere('audit_logs.entity_type', 'like', '%'.$search.'%')
                ->orWhere('users.name', 'like', '%'.$search.'%')))
            ->orderByDesc('audit_logs.id')->paginate(20)->withQueryString();
        return view('workspace.audit', compact('logs', 'search'));
    }
}
