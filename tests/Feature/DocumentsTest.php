<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentsTest extends TestCase
{
    use RefreshDatabase;

    private function loan(User $owner, User $officer, string $due): int
    {
        $now = now();
        $application = DB::table('applications')->insertGetId([
            'user_id' => $owner->id, 'category_id' => DB::table('categories')->value('id'),
            'type' => 'direct', 'reference' => 'P-UJI', 'status' => 'disbursed',
            'item_name' => 'Cincin uji', 'condition' => 'Baik', 'created_at' => $now, 'updated_at' => $now,
        ]);
        return DB::table('loans')->insertGetId([
            'application_id' => $application, 'user_id' => $owner->id, 'officer_id' => $officer->id,
            'number' => 'UJI-100', 'status' => 'active', 'qr_token' => str_repeat('a', 64),
            'appraisal' => 5000000, 'principal' => 4000000, 'tenor_days' => 30, 'interest_rate_bp' => 200,
            'interest_amount' => 80000, 'admin_fee' => 25000, 'net_disbursed' => 3975000, 'max_ltv_bp' => 8000,
            'daily_fine_bp' => 100, 'fine_cap_days' => 7, 'originated_on' => $now->toDateString(),
            'original_due_on' => $due, 'due_on' => $due, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function test_pdf_receipt_and_read_only_qr_respect_ownership_and_staff_roles(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $owner = User::factory()->create(['role'=>'nasabah']);
        $other = User::factory()->create(['role'=>'nasabah']);
        $id = $this->loan($owner, $admin, today()->addDays(30)->toDateString());
        $receipt = route('loans.receipt', $id);
        $qr = route('qr.show', str_repeat('a', 64));
        $this->actingAs($other)->get($receipt)->assertNotFound();
        $this->actingAs($owner)->get($qr)->assertForbidden();
        $response = $this->get($receipt)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->actingAs($admin)->get($qr)->assertOk()->assertSee('UJI-100');
        $this->assertDatabaseHas('loans', ['id'=>$id,'status'=>'active']);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_report_types_render_and_filters_exclude_outside_dates(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $owner = User::factory()->create(['role'=>'nasabah']);
        $this->loan($owner, $admin, today()->addDays(30)->toDateString());
        $this->actingAs($owner)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($admin);
        foreach (['transaksi','pencairan','pelunasan','perpanjangan','bunga','administrasi','denda','aktif','terlambat','lelang'] as $type) {
            $this->get(route('reports.index', ['type'=>$type]))->assertOk();
        }
        $this->get(route('reports.index', ['type'=>'pencairan']))->assertSee('Rp3.975.000');
        $this->get(route('reports.index', ['from'=>'2000-01-01','to'=>'2000-01-02']))->assertDontSee('UJI-100');
        $this->get(route('reports.pdf', ['type'=>'pencairan']))->assertOk()->assertHeader('Content-Type','application/pdf');
    }

    public function test_reminders_are_idempotent_and_day_eight_starts_evaluation(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $owner = User::factory()->create(['role'=>'nasabah']);
        $id = $this->loan($owner, $admin, today()->addDays(7)->toDateString());
        $this->artisan('gadai:pengingat')->assertSuccessful();
        $this->artisan('gadai:pengingat')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 1);
        DB::table('loans')->where('id', $id)->update(['due_on' => today()->subDays(8)->toDateString()]);
        $this->artisan('gadai:pengingat')->assertSuccessful();
        $this->assertDatabaseHas('loans', ['id'=>$id,'status'=>'auction_review']);
        $this->assertDatabaseCount('notifications', 4);
        $this->artisan('gadai:pengingat')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 4);
        $this->assertDatabaseCount('auctions', 0);
    }
}
