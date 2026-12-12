<?php

namespace App\Domain;

use App\Support\Journal;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Pawn
{
    public static function terms(): array
    {
        $settings = DB::table('settings')->pluck('value', 'key');
        return [
            'rates' => DB::table('tariffs')->where('is_active', true)->orderBy('days')
                ->pluck('interest_bps', 'days')->map(fn ($value) => (int) $value)->all(),
            'admin_fee' => (int) $settings->get('admin_fee', 25000),
            'max_ltv_bp' => (int) $settings->get('max_loan_bps', 8000),
            'daily_fine_bp' => (int) $settings->get('fine_daily_bps', 100),
            'fine_cap_days' => (int) $settings->get('fine_max_days', 7),
        ];
    }

    public static function portion(int $amount, int $basisPoints): int
    {
        // Whole rupiah, rounded half up. Decompose before multiplying to avoid overflow.
        return intdiv($amount, 10000) * $basisPoints
            + intdiv(($amount % 10000) * $basisPoints + 5000, 10000);
    }

    private static function require(bool $valid, string $message): void
    {
        if (!$valid) {
            throw ValidationException::withMessages(['transaksi' => $message]);
        }
    }

    public static function maximumLoan(int $appraisal, int $basisPoints): int
    {
        // Round the lending limit down to whole rupiah, including on 32-bit runtimes.
        return intdiv($appraisal, 10000) * $basisPoints
            + intdiv(($appraisal % 10000) * $basisPoints, 10000);
    }

    public static function offer(int $appraisal, int $principal, int $tenor): array
    {
        $terms = self::terms();
        self::require(isset($terms['rates'][$tenor]), 'Pilihan tenor tidak tersedia.');
        $max = self::maximumLoan($appraisal, $terms['max_ltv_bp']);
        self::require($appraisal > 0 && $principal > $terms['admin_fee'] && $principal <= $max,
            'Pokok pinjaman harus melebihi biaya administrasi dan berada dalam batas taksiran.');
        $rate = $terms['rates'][$tenor];
        $interest = self::portion($principal, $rate);
        return [
            'appraisal' => $appraisal, 'principal' => $principal, 'tenor_days' => $tenor,
            'interest_rate_bp' => $rate, 'interest_amount' => $interest, 'admin_fee' => $terms['admin_fee'],
            'net_disbursed' => $principal - $terms['admin_fee'], 'max_ltv_bp' => $terms['max_ltv_bp'],
            'max_principal' => $max, 'daily_fine_bp' => $terms['daily_fine_bp'],
            'fine_cap_days' => $terms['fine_cap_days'], 'settlement_total' => $principal + $interest,
        ];
    }

    public static function debt(object $loan, ?CarbonInterface $asOf = null): array
    {
        $day = CarbonImmutable::instance($asOf ?? now())->startOfDay();
        $due = CarbonImmutable::parse($loan->due_on)->startOfDay();
        $late = max(0, (int) $due->diffInDays($day, false));
        $periodDays = min($late, (int) $loan->fine_cap_days);
        $periodFine = self::portion((int) $loan->principal, (int) $loan->daily_fine_bp * $periodDays);
        $maximumFine = self::portion((int) $loan->principal, (int) $loan->daily_fine_bp * (int) $loan->fine_cap_days);
        $fine = min($maximumFine, $periodFine + (int) ($loan->carried_fine ?? 0));
        return ['principal' => (int) $loan->principal, 'interest' => (int) $loan->interest_amount,
            'fine' => $fine, 'total' => $loan->principal + $loan->interest_amount + $fine, 'days_late' => $late];
    }

    public static function disburse(int $applicationId, int $officerId, string $location, string $shelf): int
    {
        return DB::transaction(function () use ($applicationId, $officerId, $location, $shelf) {
            $app = DB::table('applications')->where('id', $applicationId)->lockForUpdate()->first();
            abort_unless($app, 404);
            self::require($app->status === 'agreed' && $app->inspected_at && $app->inspected_by && $app->agreed_at,
                'Pengajuan memerlukan pemeriksaan fisik dan persetujuan nasabah sebelum dicairkan.');
            $customer = DB::table('users')->where('id', $app->user_id)->lockForUpdate()
                ->first(['name', 'email', 'role', 'is_active', 'verified_at']);
            self::require($customer && $customer->role === 'nasabah' && $customer->is_active && $customer->verified_at,
                'Identitas nasabah perlu diverifikasi sebelum pencairan.');
            $snapshot = json_decode($app->terms_snapshot ?? '', true);
            self::require(is_array($snapshot) && ($snapshot['principal'] ?? 0) == $app->requested_amount
                && ($snapshot['appraisal'] ?? 0) == $app->appraisal && ($snapshot['tenor_days'] ?? 0) == $app->tenor,
                'Rincian yang disetujui tidak lengkap. Periksa pengajuan.');
            $row = [];
            foreach (['appraisal','principal','tenor_days','interest_rate_bp','interest_amount','admin_fee','net_disbursed',
                'max_ltv_bp','daily_fine_bp','fine_cap_days'] as $key) {
                self::require(isset($snapshot[$key]) && is_numeric($snapshot[$key]), 'Ketentuan pencairan tidak lengkap.');
                $row[$key] = (int) $snapshot[$key];
            }
            $now = now();
            $due = $now->copy()->addDays($row['tenor_days'])->toDateString();
            $number = 'SBG-'.$now->format('ymd').'-'.strtoupper(Str::random(10));
            $receipt = [
                'name' => $customer->name, 'email' => $customer->email,
                'item_name' => $app->item_name, 'brand' => $app->brand, 'model' => $app->model,
                'condition' => $app->condition,
                'category_name' => DB::table('categories')->where('id', $app->category_id)->value('name'),
            ];
            $loanId = DB::table('loans')->insertGetId($row + [
                'receipt_snapshot' => json_encode($receipt, JSON_THROW_ON_ERROR),
                'number' => $number, 'user_id' => $app->user_id, 'application_id' => $app->id, 'officer_id' => $officerId,
                'originated_on' => $now->toDateString(), 'due_on' => $due, 'original_due_on' => $due,
                'qr_token' => bin2hex(random_bytes(32)), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('inventory_items')->insert(['loan_id' => $loanId, 'location' => $location, 'shelf' => $shelf,
                'stored_at' => $now, 'status' => 'stored', 'created_at' => $now, 'updated_at' => $now]);
            DB::table('applications')->where('id', $applicationId)->update(['status' => 'disbursed','updated_at' => $now]);
            Journal::audit($officerId, 'pencairan', 'loan', $loanId, ['principal' => $row['principal'], 'net' => $row['net_disbursed']]);
            Journal::notice($app->user_id, "loan-$loanId-disbursed", 'Pinjaman dicairkan', "Surat Bukti Gadai $number tersedia.", "/transaksi/$loanId");
            return $loanId;
        }, 3);
    }

    public static function evaluate(int $loanId): void
    {
        DB::transaction(function () use ($loanId) {
            $loan = DB::table('loans')->where('id', $loanId)->lockForUpdate()->first();
            if ($loan && $loan->status === 'active' && self::debt($loan)['days_late'] > 7) {
                DB::table('loans')->where('id',$loanId)->update(['status'=>'auction_review','updated_at'=>now()]);
                Journal::audit(null,'evaluasi_lelang','loan',$loanId);
                Journal::notice($loan->user_id,"loan-$loanId-eval-$loan->due_on",'Menunggu evaluasi lelang',
                    "Transaksi $loan->number telah melewati tujuh hari keterlambatan. Hubungi petugas untuk penyelesaian.", "/transaksi/$loanId");
            }
        }, 3);
    }

    public static function extension(object $loan, int $tenor): array
    {
        $rate = self::terms()['rates'][$tenor] ?? null;
        self::require($rate !== null, 'Tenor perpanjangan tidak tersedia.');
        return ['rate_bp' => $rate, 'interest_amount' => self::portion($loan->principal, $rate), 'tenor_days' => $tenor];
    }

    public static function requestPayment(int $loanId, object $actor, string $type, ?int $tenor, int $displayedAmount): void
    {
        DB::transaction(function () use ($loanId, $actor, $type, $tenor, $displayedAmount) {
            $loan = self::lockedLoan($loanId);
            abort_if($actor->role === 'nasabah' && $actor->id != $loan->user_id, 403);
            self::require(in_array($loan->status, ['active','auction_review'],true), 'Transaksi ini tidak menerima pengajuan pembayaran.');
            self::require(!DB::table('payments')->where('loan_id',$loanId)->where('status','pending')->exists(),
                'Terdapat pembayaran yang masih menunggu verifikasi.');
            $debt = self::debt($loan);
            $extension = $type === 'extension' ? self::extension($loan, (int) $tenor) : null;
            $total = $extension ? $extension['interest_amount'] : $debt['total'];
            self::require($displayedAmount === $total, 'Rincian berubah. Periksa kembali jumlah pembayaran.');
            $now = now();
            $paymentId = DB::table('payments')->insertGetId(['loan_id'=>$loanId,'requested_by'=>$actor->id,
                'type'=>$type,'status'=>'pending','principal_amount'=>$extension ? 0 : $debt['principal'],
                'interest_amount'=>$extension['interest_amount'] ?? $debt['interest'], 'fine_amount'=>$extension ? 0 : $debt['fine'],
                'total'=>$total,'tenor_days'=>$extension['tenor_days'] ?? null,'rate_bp'=>$extension['rate_bp'] ?? null,
                'due_before'=>$loan->due_on,'created_at'=>$now,'updated_at'=>$now]);
            Journal::audit($actor->id,'pengajuan_pembayaran','payment',$paymentId,['jenis'=>$type,'total'=>$total]);
            Journal::notice($loan->user_id,"payment-$paymentId-pending",$extension ? 'Perpanjangan diajukan' : 'Pelunasan diajukan',
                "Pembayaran untuk $loan->number menunggu verifikasi petugas.", "/transaksi/$loanId");
        },3);
    }

    public static function verify(int $loanId, int $paymentId, int $officerId, bool $confirm, ?string $reference, ?int $received): void
    {
        DB::transaction(function () use ($loanId,$paymentId,$officerId,$confirm,$reference,$received) {
            $loan = self::lockedLoan($loanId);
            $payment = DB::table('payments')->where('loan_id',$loanId)->where('id',$paymentId)->lockForUpdate()->first();
            abort_unless($payment,404);
            self::require($payment->status === 'pending','Permintaan ini sudah diproses.');
            $now = now();
            if ($confirm) {
                self::require(in_array($loan->status,['active','auction_review'],true),'Transaksi sudah ditutup atau sedang dilelang.');
                self::require($received === (int) $payment->total, 'Nominal yang diterima harus sesuai dengan tagihan.');
                self::require($reference && !DB::table('payments')->where('reference',$reference)->exists(), 'Referensi pembayaran sudah digunakan.');
                $debt = self::debt($loan);
                $nextDue = null;
                if ($payment->type === 'settlement') {
                    self::require($debt['total'] == $payment->total, 'Tagihan berubah. Tolak permintaan lama dan buat pengajuan dengan nominal terbaru.');
                    DB::table('loans')->where('id',$loanId)->update(['status'=>'settled','settled_at'=>$now,'updated_at'=>$now]);
                    DB::table('inventory_items')->where('loan_id',$loanId)->update(['status'=>'ready','updated_at'=>$now]);
                } else {
                    $start = max($now->toDateString(),$loan->due_on);
                    $nextDue = CarbonImmutable::parse($start)->addDays($payment->tenor_days)->toDateString();
                    DB::table('loans')->where('id',$loanId)->update(['due_on'=>$nextDue,'carried_fine'=>$debt['fine'],
                        'status'=>'active','updated_at'=>$now]);
                }
                DB::table('payments')->where('id',$paymentId)->update(['status'=>'confirmed','reference'=>$reference,
                    'confirmed_by'=>$officerId,'confirmed_at'=>$now,'due_after'=>$nextDue,'updated_at'=>$now]);
            } else {
                DB::table('payments')->where('id',$paymentId)->update(['status'=>'rejected','confirmed_by'=>$officerId,'updated_at'=>$now]);
            }
            $result = $confirm ? 'dikonfirmasi' : 'ditolak';
            Journal::audit($officerId,'pembayaran_'.$result,'payment',$paymentId,['total'=>$payment->total]);
            Journal::notice($loan->user_id,"payment-$paymentId-$result","Pembayaran $result",
                "Pembayaran untuk $loan->number telah $result.", "/transaksi/$loanId");
        },3);
    }

    public static function inventory(int $loanId, int $actorId, string $action, ?string $location, ?string $shelf): void
    {
        DB::transaction(function () use ($loanId,$actorId,$action,$location,$shelf) {
            $loan = self::lockedLoan($loanId);
            $item = DB::table('inventory_items')->where('loan_id',$loanId)->lockForUpdate()->first();
            abort_unless($item,404);
            if ($action === 'release') {
                self::require($loan->status === 'settled' && $item->status === 'ready', 'Serah terima hanya tersedia setelah pelunasan diverifikasi.');
                $changes = ['status'=>'returned','released_by'=>$actorId,'released_at'=>now()];
                Journal::notice($loan->user_id,"loan-$loanId-returned",'Barang telah diserahkan',"Serah terima untuk $loan->number dicatat.", "/transaksi/$loanId");
            } else {
                self::require(in_array($item->status,['stored','ready'],true),'Barang ini sudah keluar dari penyimpanan.');
                $changes = ['location'=>$location,'shelf'=>$shelf];
            }
            DB::table('inventory_items')->where('id',$item->id)->update($changes + ['updated_at'=>now()]);
            Journal::audit($actorId,$action === 'release' ? 'serah_terima' : 'pindah_penyimpanan','loan',$loanId,$changes);
        },3);
    }

    public static function auction(int $loanId, object $actor, string $action, string $notes, ?int $price, ?string $ref): void
    {
        DB::transaction(function () use ($loanId,$actor,$action,$notes,$price,$ref) {
            $loan = self::lockedLoan($loanId);
            $auction = DB::table('auctions')->where('loan_id',$loanId)->lockForUpdate()->first();
            $stage = $auction->status ?? null;
            $now = now();
            $updates = ['notes'=>$notes,'updated_at'=>$now];
            if ($action === 'submitted') {
                self::require(in_array($loan->status,['active','auction_review'],true) && self::debt($loan)['days_late'] > 7
                    && in_array($stage,[null,'rejected'],true),'Transaksi belum memenuhi syarat evaluasi lelang.');
                self::require(!DB::table('payments')->where('loan_id',$loanId)->where('status','pending')->exists(), 'Selesaikan verifikasi pembayaran terlebih dahulu.');
                $updates += ['requested_by'=>$actor->id,'reviewed_by'=>null];
                DB::table('loans')->where('id',$loanId)->update(['status'=>'auction','updated_at'=>$now]);
            } else {
                $transitions = ['pending'=>'submitted','approved'=>'pending','rejected'=>'pending',
                    'in_progress'=>'approved','sold'=>'in_progress','completed'=>'sold'];
                self::require(isset($transitions[$action]) && $stage === $transitions[$action], 'Tahap lelang sudah berubah. Muat ulang rincian transaksi.');
                if (in_array($action,['approved','rejected'],true)) {
                    abort_unless($actor->role === 'admin',403);
                    self::require((int)$auction->requested_by !== (int)$actor->id, 'Persetujuan memerlukan admin lain dari pengaju lelang.');
                    $updates['reviewed_by'] = $actor->id;
                    if ($action === 'rejected') {
                        DB::table('loans')->where('id',$loanId)->update(['status'=>'auction_review','updated_at'=>$now]);
                    }
                }
                if ($action === 'sold') {
                    self::require($price > 0 && $ref, 'Cantumkan nilai penjualan dan nomor risalah lelang.');
                    self::require(!DB::table('auctions')->where('sale_reference',$ref)->exists(),'Nomor risalah sudah dipakai.');
                    $debt = self::debt($loan);
                    // Store actual recovery by component; any residual balance remains visible.
                    $principal = min($price, $debt['principal']);
                    $interest = min($price - $principal, $debt['interest']);
                    $fine = min($price - $principal - $interest, $debt['fine']);
                    $updates += ['sale_amount'=>$price,'principal_amount'=>$principal,'interest_amount'=>$interest,
                        'fine_amount'=>$fine,'surplus'=>max(0,$price-$debt['total']),'shortfall'=>max(0,$debt['total']-$price),
                        'sale_reference'=>$ref,'sold_at'=>$now];
                    DB::table('payments')->insert(['loan_id'=>$loanId,'requested_by'=>$actor->id,'confirmed_by'=>$actor->id,
                        'type'=>'auction','status'=>'confirmed','principal_amount'=>$principal,'interest_amount'=>$interest,
                        'fine_amount'=>$fine,'total'=>$principal+$interest+$fine,'due_before'=>$loan->due_on,
                        'confirmed_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);
                    DB::table('inventory_items')->where('loan_id',$loanId)->update(['status'=>'sold','released_at'=>$now,'released_by'=>$actor->id,'updated_at'=>$now]);
                    DB::table('loans')->where('id',$loanId)->update(['status'=>'sold','settled_at'=>$now,'updated_at'=>$now]);
                }
                if ($action === 'completed') {
                    $updates['completed_at'] = $now;
                }
            }
            $updates['status'] = $action;
            if ($auction) {
                DB::table('auctions')->where('id',$auction->id)->update($updates);
                $auctionId = $auction->id;
            } else {
                $auctionId = DB::table('auctions')->insertGetId($updates + ['loan_id'=>$loanId,'created_at'=>$now]);
            }
            $event = DB::table('auction_events')->insertGetId(['auction_id'=>$auctionId,'user_id'=>$actor->id,'status'=>$action,
                'notes'=>$notes,'created_at'=>$now,'updated_at'=>$now]);
            Journal::audit($actor->id,'lelang_'.$action,'auction',$auctionId,['loan_id'=>$loanId,'catatan'=>$notes]);
            Journal::notice($loan->user_id,"auction-event-$event",'Pembaruan evaluasi lelang',
                'Status lelang untuk '.$loan->number.' berubah menjadi '.self::label($action).'.', "/transaksi/$loanId");
        },3);
    }

    private static function lockedLoan(int $loanId): object
    {
        $loan = DB::table('loans')->where('id',$loanId)->lockForUpdate()->first();
        abort_unless($loan,404);
        return $loan;
    }

    public static function label(?string $state): string
    {
        return [
            'active'=>'Aktif','settled'=>'Lunas','auction_review'=>'Menunggu evaluasi lelang','auction'=>'Lelang',
            'sold'=>'Terjual','ready'=>'Siap diserahkan','returned'=>'Diserahkan','stored'=>'Tersimpan',
            'submitted'=>'Diajukan petugas','pending'=>'Menunggu verifikasi','approved'=>'Disetujui','rejected'=>'Ditolak',
            'confirmed'=>'Dikonfirmasi','in_progress'=>'Dalam proses lelang','completed'=>'Selesai',
            'settlement'=>'Pelunasan','extension'=>'Perpanjangan',
        ][$state] ?? 'Belum diajukan';
    }
}
