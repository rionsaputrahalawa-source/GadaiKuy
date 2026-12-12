<?php

namespace App\Http\Controllers;

use App\Domain\Pawn;
use App\Support\Journal;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApplicationController extends Controller
{
    private const LABELS = [
        'submitted' => 'Menunggu estimasi',
        'estimated' => 'Estimasi tersedia',
        'inspection' => 'Menunggu pemeriksaan',
        'offered' => 'Penawaran tersedia',
        'agreed' => 'Menunggu pencairan',
        'disbursed' => 'Sudah dicairkan',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    private function isStaff(Request $request): bool
    {
        return in_array($request->user()->role, ['admin', 'petugas'], true);
    }

    private function authorized(Request $request, int $id, bool $lock = false): object
    {
        $query = DB::table('applications')->where('id', $id);
        if (!$this->isStaff($request)) {
            abort_unless($request->user()->role === 'nasabah', 403);
            $query->where('user_id', $request->user()->id);
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->first() ?? abort(404);
    }

    private function requireState(object $record, array $allowed): void
    {
        if (!in_array($record->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status pengajuan sudah berubah. Buka kembali pengajuan untuk melihat tahap terakhir.']);
        }
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::LABELS))],
        ]);
        $rows = DB::table('applications as a')
            ->join('users as u', 'u.id', '=', 'a.user_id')
            ->join('categories as c', 'c.id', '=', 'a.category_id')
            ->select('a.*', 'u.name as customer', 'c.name as category');
        $staff = $this->isStaff($request);
        if (!$staff) {
            abort_unless($request->user()->role === 'nasabah', 403);
            $rows->where('a.user_id', $request->user()->id);
        }
        if (!empty($filters['status'])) {
            $rows->where('a.status', $filters['status']);
        }
        if (isset($filters['q']) && trim($filters['q']) !== '') {
            $keyword = '%'.trim($filters['q']).'%';
            $rows->where(function ($query) use ($keyword) {
                $query->where('a.reference', 'like', $keyword)
                    ->orWhere('a.item_name', 'like', $keyword)
                    ->orWhere('u.name', 'like', $keyword);
            });
        }
        return view('applications.index', [
            'rows' => $rows->orderByDesc('a.id')->paginate(15)->withQueryString(),
            'labels' => self::LABELS,
            'staff' => $staff,
        ]);
    }

    public function create(Request $request)
    {
        $staff = $this->isStaff($request);
        abort_unless($staff || $request->user()->role === 'nasabah', 403);
        return view('applications.create', [
            'staff' => $staff,
            'categories' => DB::table('categories')->where('is_active', true)->orderBy('name')->get(),
            'customers' => $staff ? DB::table('users')->where('role', 'nasabah')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']) : collect(),
            'type' => $staff || $request->query('type') === 'direct' ? 'direct' : 'online',
        ]);
    }

    public function store(Request $request)
    {
        $staff = $this->isStaff($request);
        abort_unless($staff || $request->user()->role === 'nasabah', 403);
        $data = $request->validate([
            'type' => ['required', Rule::in($staff ? ['direct'] : ['online', 'direct'])],
            'user_id' => $staff
                ? ['required', 'integer', Rule::exists('users', 'id')->where('role', 'nasabah')->where('is_active', true)]
                : ['prohibited'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'item_name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'purchase_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'condition' => ['required', 'string', 'max:240'],
            'accessories' => ['nullable', 'string', 'max:240'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photos' => ['required_if:type,online', 'array', 'min:1', 'max:4'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096','dimensions:max_width=8000,max_height=8000'],
        ], [
            'photos.required_if' => 'Unggah minimal satu foto barang untuk taksiran online.',
            'photos.max' => 'Unggah maksimal empat foto barang.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 4 MB.',
            'photos.*.mimes' => 'Gunakan foto berformat JPG, PNG, atau WebP.',
            'category_id.exists' => 'Kategori tersebut sudah tidak tersedia.',
            'user_id.exists' => 'Pilih nasabah yang aktif.',
        ], ['type'=>'layanan', 'user_id'=>'nasabah', 'item_name'=>'nama barang','condition'=>'kondisi barang','category_id'=>'kategori','purchase_year'=>'tahun pembelian']);
        $paths = [];
        try {
            foreach ($request->file('photos', []) as $file) {
                $path = $file->store('pengajuan/'.now()->format('Y/m'), 'local');
                abort_if($path === false, 503, 'Foto belum tersimpan. Silakan coba kembali.');
                $paths[] = $path;
            }
            $id = DB::transaction(function () use ($data, $request, $paths, $staff) {
                $customer = $staff ? (int) $data['user_id'] : (int) $request->user()->id;
                $id = DB::table('applications')->insertGetId([
                    'reference' => 'PG-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                    'user_id' => $customer,
                    'category_id' => $data['category_id'],
                    'type' => $data['type'],
                    'item_name' => $data['item_name'],
                    'brand' => $data['brand'] ?? null,
                    'model' => $data['model'] ?? null,
                    'purchase_year' => $data['purchase_year'] ?? null,
                    'condition' => $data['condition'],
                    'accessories' => $data['accessories'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'photos' => json_encode($paths, JSON_THROW_ON_ERROR),
                    'status' => $data['type'] === 'online' ? 'submitted' : 'inspection',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                Journal::audit($request->user()->id, 'Pengajuan dibuat', 'application', $id, ['type'=>$data['type']]);
                Journal::notice($customer, "application-$id-created", 'Pengajuan diterima', 'Pengajuan '.$data['item_name'].' telah tercatat.', route('applications.show', $id, false));
                return $id;
            });
        } catch (\Throwable $error) {
            if ($paths !== []) {
                Storage::disk('local')->delete($paths);
            }
            throw $error;
        }
        return redirect()->route('applications.show', $id)->with('success', 'Pengajuan berhasil dicatat.');
    }

    public function show(Request $request, int $application)
    {
        return $this->detail($request, $this->authorized($request, $application));
    }

    private function detail(Request $request, object $record, ?array $quote = null, ?string $signed = null)
    {
        $terms = Pawn::terms();
        return view('applications.show', [
            'record' => $record,
            'customer' => DB::table('users')->where('id', $record->user_id)->first(['name', 'verified_at']),
            'category' => DB::table('categories')->where('id', $record->category_id)->value('name'),
            'staff' => $this->isStaff($request),
            'labels' => self::LABELS,
            'terms' => $terms,
            'photos' => json_decode($record->photos ?? '[]', true) ?: [],
            'quote' => $quote,
            'signed' => $signed,
        ]);
    }

    public function photo(Request $request, int $application, int $index)
    {
        $record = $this->authorized($request, $application);
        $photos = json_decode($record->photos ?? '[]', true);
        abort_unless(isset($photos[$index]) && Storage::disk('local')->exists($photos[$index]), 404);
        return Storage::disk('local')->response($photos[$index], 'barang-'.($index+1).'.'.pathinfo($photos[$index], PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function transition(Request $request, int $application, array $allowed, string $status, string $message, array $fields = [], array $audit = [], ?callable $guard = null)
    {
        DB::transaction(function () use ($request, $application, $allowed, $status, $message, $fields, $audit, $guard) {
            $record = $this->authorized($request, $application, true);
            $this->requireState($record, $allowed);
            if ($guard !== null) {
                $guard($record);
            }
            DB::table('applications')->where('id', $application)->update($fields + ['status'=>$status, 'updated_at'=>now()]);
            Journal::audit($request->user()->id, self::LABELS[$status], 'application', $application, ['from'=>$record->status,'to'=>$status] + $audit);
            Journal::notice($record->user_id, "application-$application-$status", self::LABELS[$status], $message, route('applications.show', $application, false));
        });
        return redirect()->route('applications.show', $application)->with('success', $message);
    }

    public function estimate(Request $request, int $application)
    {
        abort_unless($this->isStaff($request), 403);
        $data = $request->validate(['estimate'=>['required','integer','between:1,100000000000']]);
        return $this->transition($request, $application, ['submitted'], 'estimated', 'Estimasi barang telah tersedia. Nasabah dapat melanjutkan ke pemeriksaan fisik.', ['estimate'=>(int)$data['estimate']]);
    }

    public function convert(Request $request, int $application)
    {
        abort_unless($request->user()->role === 'nasabah', 403);
        $request->validate(['confirmed'=>['accepted']]);
        return $this->transition($request, $application, ['estimated'], 'inspection', 'Bawa barang dan identitas asli ke gerai untuk pemeriksaan fisik.');
    }

    public function inspect(Request $request, int $application)
    {
        abort_unless($this->isStaff($request), 403);
        $data = $request->validate([
            'appraisal'=>['required','integer','between:1,100000000000'],
            'inspection_notes'=>['required','string','max:1500'],
            'physical_check'=>['accepted'],
        ]);
        return $this->transition($request, $application, ['inspection'], 'offered', 'Penaksiran akhir selesai. Silakan periksa penawaran pinjaman.', [
            'appraisal'=>(int)$data['appraisal'], 'inspection_notes'=>$data['inspection_notes'],
            'inspected_by'=>$request->user()->id, 'inspected_at'=>now(),
        ], [], function ($record) use ($data) {
            if (!DB::table('users')->where('id',$record->user_id)->whereNotNull('verified_at')->where('is_active',true)->exists()) {
                throw ValidationException::withMessages(['physical_check'=>'Verifikasi lebih dahulu identitas nasabah pada menu nasabah.']);
            }
            $terms = Pawn::terms();
            if (Pawn::maximumLoan((int) $data['appraisal'], $terms['max_ltv_bp']) <= $terms['admin_fee']) {
                throw ValidationException::withMessages(['appraisal'=>'Nilai taksiran belum mencukupi biaya administrasi. Periksa kembali taksiran atau tolak pengajuan.']);
            }
        });
    }

    public function reject(Request $request, int $application)
    {
        abort_unless($this->isStaff($request), 403);
        $data = $request->validate(['rejection_reason'=>['required','string','max:500']]);
        return $this->transition($request, $application, ['submitted','inspection'], 'rejected', 'Pengajuan ditolak. Alasan dapat dilihat pada detail pengajuan.', ['rejection_reason'=>$data['rejection_reason']]);
    }

    public function cancel(Request $request, int $application)
    {
        abort_unless($request->user()->role === 'nasabah', 403);
        $request->validate(['confirmed'=>['accepted']]);
        return $this->transition($request, $application, ['submitted','estimated','inspection','offered'], 'cancelled', 'Pengajuan telah dibatalkan oleh nasabah.');
    }

    public function quote(Request $request, int $application)
    {
        $record = $this->authorized($request, $application);
        try {
            $this->requireState($record, ['offered']);
            $data = $request->validate([
                'principal'=>['required','integer','between:1,100000000000'],
                'tenor'=>['required','integer','min:1'],
            ]);
            $quote = Pawn::offer((int)$record->appraisal, (int)$data['principal'], (int)$data['tenor']);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('applications.show', $application));
        }
        $signed = Crypt::encryptString(json_encode(['id'=>$record->id,'actor'=>$request->user()->id,'offer'=>$quote], JSON_THROW_ON_ERROR));
        return $this->detail($request, $record, $quote, $signed);
    }

    public function agree(Request $request, int $application)
    {
        $data = $request->validate([
            'quote'=>['required','string','max:12000'], 'consent'=>['accepted'],
            'consent_reference'=>$this->isStaff($request) ? ['required','string','max:150'] : ['prohibited'],
        ]);
        try {
            $saved = json_decode(Crypt::decryptString($data['quote']), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            throw ValidationException::withMessages(['quote'=>'Rincian penawaran sudah tidak berlaku. Hitung kembali rincian pinjaman.']);
        }
        abort_unless((int)$saved['id'] === $application && (int)$saved['actor'] === (int)$request->user()->id, 403);
        $quote = $saved['offer'];
        return $this->transition($request, $application, ['offered'], 'agreed', 'Persetujuan tersimpan. Petugas dapat melanjutkan pencairan.', [
            'requested_amount'=>$quote['principal'], 'tenor'=>$quote['tenor_days'],
            'terms_snapshot'=>json_encode($quote, JSON_THROW_ON_ERROR), 'agreed_at'=>now(),
        ], ['consent_reference'=>$data['consent_reference'] ?? null], function ($record) use ($quote) {
            $current = Pawn::offer((int)$record->appraisal,(int)$quote['principal'],(int)$quote['tenor_days']);
            if ($current != $quote) {
                throw ValidationException::withMessages(['quote'=>'Tarif telah berubah. Hitung dan periksa kembali rincian pinjaman.']);
            }
        });
    }
}
