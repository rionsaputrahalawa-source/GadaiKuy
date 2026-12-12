<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PawnLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_agreed_application_becomes_a_loan_and_reconciles_with_the_ledger_after_handover(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-04 10:00', 'Asia/Jakarta'));
        $customer = User::factory()->create(['role' => 'nasabah', 'verified_at' => now()]);
        $officer = User::factory()->create(['role' => 'petugas']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($customer)->post(route('applications.store'), [
            'type' => 'direct', 'category_id' => DB::table('categories')->value('id'),
            'item_name' => 'Cincin uji 22 karat', 'brand' => 'Sampel', 'model' => '22K',
            'condition' => 'Baik', 'purchase_year' => 2025, 'accessories' => 'Nota dan kotak',
        ])->assertSessionHasNoErrors();

        $application = DB::table('applications')->where('user_id', $customer->id)->sole();
        $this->actingAs($officer)->post(route('applications.inspect', $application->id), [
            'physical_check' => 1, 'appraisal' => 5000000, 'inspection_notes' => 'Identitas dan barang asli diperiksa.',
        ])->assertSessionHasNoErrors();

        $quote = $this->actingAs($customer)->get(route('applications.quote', [
            $application->id, 'principal' => 4000000, 'tenor' => 30,
        ]))->assertOk()->viewData('signed');
        $this->post(route('applications.agree', $application->id), ['quote' => $quote, 'consent' => 1])
            ->assertSessionHasNoErrors();

        $this->actingAs($officer)->post(route('loans.disburse', $application->id), [
            'location' => 'Cabang uji', 'shelf' => 'A-01', 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $loan = DB::table('loans')->where('application_id', $application->id)->sole();
        $this->assertDatabaseHas('applications', ['id' => $application->id, 'status' => 'disbursed']);
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id, 'interest_amount' => 80000, 'admin_fee' => 25000,
            'net_disbursed' => 3975000, 'due_on' => '2026-04-03',
        ]);

        $this->actingAs($customer)->get(route('loans.receipt', $loan->id))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->post(route('loans.pay', $loan->id), [
            'type' => 'extension', 'tenor' => 14, 'quote' => 40000, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $extensionId = DB::table('payments')->where('loan_id', $loan->id)->where('type', 'extension')->sole()->id;
        $this->actingAs($officer)->post(route('loans.verify', [$loan->id, $extensionId]), [
            'action' => 'confirm', 'received' => 40000, 'reference' => 'UJI-EXT-001', 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'due_on' => '2026-04-17', 'principal' => 4000000]);

        $this->travelTo(CarbonImmutable::parse('2026-04-20 10:00', 'Asia/Jakarta'));
        $this->actingAs($customer)->post(route('loans.pay', $loan->id), [
            'type' => 'settlement', 'quote' => 4200000, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $settlementId = DB::table('payments')->where('loan_id', $loan->id)->where('type', 'settlement')->sole()->id;
        $this->actingAs($officer)->post(route('loans.verify', [$loan->id, $settlementId]), [
            'action' => 'confirm', 'received' => 4200000, 'reference' => 'UJI-LUNAS-001', 'confirmed' => 1,
        ])->assertSessionHasNoErrors();

        $this->post(route('loans.store', $loan->id), ['action' => 'release', 'confirmed' => 1])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_items', ['loan_id' => $loan->id, 'status' => 'returned']);
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'status' => 'settled']);
        $this->assertDatabaseHas('payments', [
            'id' => $settlementId, 'principal_amount' => 4000000, 'interest_amount' => 80000,
            'fine_amount' => 120000, 'total' => 4200000, 'status' => 'confirmed',
        ]);

        $report = ['from' => '2026-03-01', 'to' => '2026-04-30'];
        $this->actingAs($admin)->get(route('reports.index', $report + ['type' => 'bunga']))
            ->assertOk()->assertSee('Rp40.000')->assertSee('Rp80.000');
        $this->get(route('reports.index', $report + ['type' => 'denda']))
            ->assertOk()->assertSee('Rp120.000');
        $this->get(route('reports.index', $report + ['type' => 'administrasi']))
            ->assertOk()->assertSee('Rp25.000');
    }
}
