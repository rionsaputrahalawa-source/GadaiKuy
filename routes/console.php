<?php

use App\Domain\Pawn;
use App\Support\Journal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('gadai:admin {email?}', function () {
    $email = mb_strtolower(trim((string) ($this->argument('email') ?: $this->ask('Email administrator'))));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || DB::table('users')->where('email', $email)->exists()) {
        $this->error('Masukkan email valid yang belum digunakan.');
        return 1;
    }
    $name = trim((string) $this->ask('Nama administrator', 'Administrator'));
    $password = (string) $this->secret('Kata sandi (minimal 12 karakter)');
    if ($name === '' || mb_strlen($password) < 12 || $password !== $this->secret('Ulangi kata sandi')) {
        $this->error('Periksa nama dan konfirmasi kata sandi.');
        return 1;
    }
    DB::transaction(function () use ($email, $name, $password) {
        $id = DB::table('users')->insertGetId([
            'name' => $name, 'email' => $email, 'password' => Hash::make($password),
            'role' => 'admin', 'is_active' => true, 'verified_at' => now(),
            'email_verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        Journal::audit(null, 'Pembuatan administrator via konsol', 'users', $id);
    });
    $this->info('Akun administrator berhasil dibuat.');
    return 0;
})->purpose('Membuat akun administrator melalui konsol server.');

Artisan::command('gadai:pengingat', function () {
    $today = CarbonImmutable::today();
    DB::table('loans')->whereIn('status', ['active', 'auction_review'])
        ->where('due_on', '<=', $today->addDays(7)->toDateString())
        ->chunkById(100, function ($rows) use ($today) {
            foreach ($rows as $row) {
                DB::transaction(function () use ($row, $today) {
                    $loan = DB::table('loans')->where('id', $row->id)->lockForUpdate()->first();
                    if (!$loan || !in_array($loan->status, ['active', 'auction_review'], true)) {
                        return;
                    }
                    $daysUntilDue = (int) $today->diffInDays(CarbonImmutable::parse($loan->due_on)->startOfDay(), false);
                    $event = 'jatuh-tempo:'.$loan->id.':'.$loan->due_on.':';
                    $link = route('loans.show', $loan->id, false);
                    if (in_array($daysUntilDue, [7, 3, 1, 0], true)) {
                        $when = $daysUntilDue === 0 ? 'hari ini' : 'dalam '.$daysUntilDue.' hari';
                        Journal::notice($loan->user_id, $event.$daysUntilDue, 'Pengingat jatuh tempo',
                            "Transaksi {$loan->number} jatuh tempo {$when}.", $link);
                    } elseif ($daysUntilDue < 0) {
                        $debt = Pawn::debt($loan, $today);
                        $fine = 'Rp'.number_format($debt['fine'], 0, ',', '.');
                        // One overdue event and at most one notice for each new fine amount.
                        Journal::notice($loan->user_id, $event.'terlambat', 'Pembayaran terlambat',
                            "Transaksi {$loan->number} telah melewati tanggal jatuh tempo.", $link);
                        if ($debt['fine'] > 0) {
                            Journal::notice($loan->user_id, $event.'denda:'.$debt['fine'], 'Denda keterlambatan',
                                "Denda transaksi {$loan->number} saat ini {$fine}.", $link);
                        }
                        if (-$daysUntilDue > 7) {
                            Pawn::evaluate($loan->id);
                        }
                    }
                });
            }
        });
    $this->info('Pengingat jatuh tempo dan evaluasi keterlambatan selesai.');
})->purpose('Memeriksa jatuh tempo, denda, dan evaluasi lelang.');

Schedule::command('gadai:pengingat')->dailyAt('06:00')->timezone(config('app.timezone'))->withoutOverlapping();
