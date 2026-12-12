<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $admin = DB::table('users')->updateOrInsert(
            ['email' => 'admin.demo@gadaikuy.test'],
            [
                'name' => 'Admin Demo',
                'role' => 'admin',
                'password' => Hash::make('Demo12345!'),
                'email_verified_at' => $now,
                'verified_at' => $now,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $adminId = DB::table('users')
            ->where('email', 'admin.demo@gadaikuy.test')
            ->value('id');

        DB::table('users')->updateOrInsert(
            ['email' => 'petugas.demo@gadaikuy.test'],
            [
                'name' => 'Petugas Demo',
                'role' => 'petugas',
                'password' => Hash::make('Demo12345!'),
                'email_verified_at' => $now,
                'verified_at' => $now,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $petugasId = DB::table('users')
            ->where('email', 'petugas.demo@gadaikuy.test')
            ->value('id');

        $nasabah = [];

        foreach ([
            ['Siti Rahma', 'siti.demo@gadaikuy.test'],
            ['Budi Santoso', 'budi.demo@gadaikuy.test'],
            ['Dewi Lestari', 'dewi.demo@gadaikuy.test'],
            ['Andi Pratama', 'andi.demo@gadaikuy.test'],
            ['Rina Wijaya', 'rina.demo@gadaikuy.test'],
        ] as [$name, $email]) {
            DB::table('users')->updateOrInsert(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => 'nasabah',
                    'password' => Hash::make('Demo12345!'),
                    'email_verified_at' => $now,
                    'verified_at' => $now,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $nasabah[] = DB::table('users')
                ->where('email', $email)
                ->value('id');
        }

        $kategori = DB::table('categories')
            ->where('name', 'Elektronik')
            ->value('id');

        $statusPengajuan = [
            'submitted',
            'estimated',
            'inspection',
            'offered',
            'agreed',
            'rejected',
            'cancelled',
        ];

        foreach ($statusPengajuan as $index => $status) {
            for ($ulang = 1; $ulang <= 3; $ulang++) {
                DB::table('applications')->insert([
                    'reference' => 'DEMO-PG-'.$index.'-'.$ulang.'-'.Str::upper(Str::random(4)),
                    'user_id' => $nasabah[($index + $ulang) % count($nasabah)],
                    'category_id' => $kategori,
                    'type' => 'direct',
                    'item_name' => 'Barang pengajuan '.$status.' '.$ulang,
                    'brand' => 'DemoBrand',
                    'model' => 'Model-'.$ulang,
                    'purchase_year' => 2022,
                    'condition' => 'Kondisi baik dan layak diperiksa.',
                    'accessories' => 'Kelengkapan standar.',
                    'notes' => 'Data demo untuk pengujian status.',
                    'photos' => json_encode([]),
                    'status' => $status,
                    'estimate' => 8000000,
                    'appraisal' => 7000000,
                    'requested_amount' => 5000000,
                    'tenor' => 30,
                    'inspected_by' => in_array($status, ['offered', 'agreed']) ? $petugasId : null,
                    'inspected_at' => in_array($status, ['offered', 'agreed']) ? $now : null,
                    'agreed_at' => $status === 'agreed' ? $now : null,
                    'rejection_reason' => $status === 'rejected'
                        ? 'Nilai barang belum memenuhi ketentuan.'
                        : null,
                    'created_at' => $now->copy()->subDays($index + $ulang),
                    'updated_at' => $now,
                ]);
            }
        }

        $statusLelang = [
            'submitted',
            'pending',
            'approved',
            'rejected',
            'in_progress',
            'sold',
            'completed',
        ];

        foreach ($statusLelang as $index => $status) {
            for ($ulang = 1; $ulang <= 4; $ulang++) {
                $customerId = $nasabah[($index + $ulang) % count($nasabah)];

                $applicationId = DB::table('applications')->insertGetId([
                    'reference' => 'DEMO-AU-'.$index.'-'.$ulang.'-'.Str::upper(Str::random(4)),
                    'user_id' => $customerId,
                    'category_id' => $kategori,
                    'type' => 'direct',
                    'item_name' => 'Barang lelang '.$status.' '.$ulang,
                    'brand' => 'DemoBrand',
                    'model' => 'Lelang-'.$ulang,
                    'purchase_year' => 2021,
                    'condition' => 'Kondisi baik.',
                    'accessories' => 'Kelengkapan standar.',
                    'notes' => 'Data demo lelang.',
                    'photos' => json_encode([]),
                    'status' => 'disbursed',
                    'estimate' => 10000000,
                    'appraisal' => 9000000,
                    'requested_amount' => 6500000,
                    'tenor' => 30,
                    'inspected_by' => $petugasId,
                    'inspected_at' => $now,
                    'agreed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $loanId = DB::table('loans')->insertGetId([
                    'number' => 'DEMO-SBG-'.$index.'-'.$ulang.'-'.Str::upper(Str::random(4)),
                    'application_id' => $applicationId,
                    'user_id' => $customerId,
                    'officer_id' => $petugasId,
                    'appraisal' => 9000000,
                    'principal' => 6500000,
                    'tenor_days' => 30,
                    'interest_rate_bp' => 200,
                    'interest_amount' => 130000,
                    'admin_fee' => 25000,
                    'net_disbursed' => 6475000,
                    'max_ltv_bp' => 8000,
                    'daily_fine_bp' => 100,
                    'fine_cap_days' => 7,
                    'carried_fine' => 0,
                    'originated_on' => $now->copy()->subDays(45)->toDateString(),
                    'original_due_on' => $now->copy()->subDays(12)->toDateString(),
                    'due_on' => $now->copy()->subDays(12)->toDateString(),
                    'status' => in_array($status, ['sold', 'completed'])
                        ? 'sold'
                        : 'auction',
                    'qr_token' => Str::random(64),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('inventory_items')->insert([
                    'loan_id' => $loanId,
                    'location' => 'Gudang Demo',
                    'shelf' => 'Rak-'.$index.$ulang,
                    'stored_at' => $now,
                    'status' => in_array($status, ['sold', 'completed'])
                        ? 'sold'
                        : 'stored',
                    'released_at' => in_array($status, ['sold', 'completed'])
                        ? $now
                        : null,
                    'released_by' => in_array($status, ['sold', 'completed'])
                        ? $petugasId
                        : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('auctions')->insert([
                    'loan_id' => $loanId,
                    'requested_by' => $petugasId,
                    'reviewed_by' => in_array($status, [
                        'approved',
                        'in_progress',
                        'sold',
                        'completed',
                    ]) ? $adminId : null,
                    'status' => $status,
                    'sale_amount' => in_array($status, ['sold', 'completed'])
                        ? 7000000
                        : null,
                    'principal_amount' => in_array($status, ['sold', 'completed'])
                        ? 6500000
                        : null,
                    'interest_amount' => in_array($status, ['sold', 'completed'])
                        ? 130000
                        : null,
                    'fine_amount' => 0,
                    'surplus' => in_array($status, ['sold', 'completed'])
                        ? 370000
                        : null,
                    'shortfall' => 0,
                    'notes' => 'Data demo status '.$status,
                    'sale_reference' => in_array($status, ['sold', 'completed'])
                        ? 'RISALAH-'.$index.'-'.$ulang
                        : null,
                    'sold_at' => in_array($status, ['sold', 'completed'])
                        ? $now
                        : null,
                    'completed_at' => $status === 'completed'
                        ? $now
                        : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $this->command?->info(
            'Data demo berhasil dibuat. Password semua akun: Demo12345!'
        );
    }
}