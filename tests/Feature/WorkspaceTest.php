<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Journal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function application(User $user, string $reference, string $name, string $status): int
    {
        return DB::table('applications')->insertGetId([
            'user_id' => $user->id, 'category_id' => DB::table('categories')->value('id'),
            'type' => 'direct', 'reference' => $reference, 'status' => $status,
            'item_name' => $name, 'condition' => 'Baik', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_role_dashboards_show_real_balances_and_scope_customer_records(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $officer = User::factory()->create(['role'=>'petugas']);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $application = $this->application($owner,'A-1','Emas milik pemohon','disbursed');
        $this->application($other,'A-2','Kamera pemohon lain','inspection');
        $due = today()->subDays(3)->toDateString();
        DB::table('loans')->insert([
            'application_id'=>$application, 'user_id'=>$owner->id, 'officer_id'=>$officer->id,
            'number'=>'SBG-TEST-1', 'status'=>'active', 'qr_token'=>str_repeat('f',64),
            'appraisal'=>5000000, 'principal'=>4000000, 'tenor_days'=>30, 'interest_rate_bp'=>200,
            'interest_amount'=>80000, 'admin_fee'=>25000, 'net_disbursed'=>3975000,
            'max_ltv_bp'=>8000, 'daily_fine_bp'=>100, 'fine_cap_days'=>7,
            'originated_on'=>today()->subDays(33)->toDateString(), 'original_due_on'=>$due, 'due_on'=>$due,
            'created_at'=>now(), 'updated_at'=>now(),
        ]);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('Emas milik pemohon')
            ->assertSee('Rp4.200.000')->assertSee('Rp120.000')->assertDontSee('Kamera pemohon lain')->assertDontSee('Log aktivitas');
        $this->actingAs($officer)->get('/dashboard')->assertOk()->assertSee('Pemeriksaan fisik')->assertSee('Kamera pemohon lain')
            ->assertSee('Serah terima barang')->assertDontSee('Log aktivitas');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Aktivitas transaksi')
            ->assertSee('Rp3.975.000')->assertSee('Log aktivitas')->assertSee('Kamera pemohon lain');
    }

    public function test_only_admin_can_update_tariffs_categories_and_audit(): void
    {
        $admin = User::factory()->create(['role'=>'admin']);
        $officer = User::factory()->create(['role'=>'petugas']);
        $changes = ['max_loan_percent'=>'82.75','admin_fee'=>27000,'fine_daily_percent'=>'0.75','fine_max_days'=>7,
            'rates'=>[14=>'1.15',30=>'2.25',60=>'4.05']];
        $this->actingAs($officer)->get('/pengaturan')->assertForbidden();
        $this->put(route('settings.update'),$changes)->assertForbidden();
        $this->get('/aktivitas')->assertForbidden();
        $this->actingAs($admin)->get('/pengaturan')->assertOk()->assertSee('Tarif dan kebijakan gadai');
        $this->put(route('settings.update'),array_replace($changes,['max_loan_percent'=>110]))->assertSessionHasErrors('max_loan_percent');
        $this->put(route('settings.update'),$changes)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('settings',['key'=>'max_loan_bps','value'=>'8275']);
        $this->assertDatabaseHas('tariffs',['days'=>30,'interest_bps'=>225]);
        $this->post(route('categories.store'),['name'=>'Peralatan musik','is_active'=>1])->assertSessionHasNoErrors();
        $id = DB::table('categories')->where('name','Peralatan musik')->value('id');
        $this->put(route('categories.update',$id),['name'=>'Alat musik','is_active'=>0])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories',['id'=>$id,'name'=>'Alat musik','is_active'=>false]);
        $this->get('/aktivitas?q=Kategori')->assertOk()->assertSee('Kategori barang diperbarui')->assertDontSee('Tarif dan kebijakan diperbarui');
        $this->get('/aktivitas')->assertOk()->assertSee('Tarif dan kebijakan diperbarui');
    }

    public function test_notifications_are_scoped_and_read_actions_are_idempotent(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Journal::notice($owner->id, 'notice-a', 'Pengingat hari ini', 'Baca informasi profil.', '/profil');
        Journal::notice($owner->id, 'notice-a', 'Pengingat hari ini', 'Baca informasi profil.', '/profil');
        Journal::notice($other->id, 'notice-b', 'Pengingat khusus akun lain', 'Pengajuan Anda dicatat.');
        $id = $owner->notifications()->firstOrFail()->id;
        $otherId = $other->notifications()->firstOrFail()->id;
        $this->assertSame(1,$owner->unreadNotifications()->count());
        $this->actingAs($owner)->get('/notifikasi')->assertOk()->assertSee('Pengingat hari ini')->assertDontSee('Pengingat khusus akun lain');
        $this->post(route('notices.read',$otherId))->assertNotFound();
        $this->post(route('notices.read',$id))->assertRedirect('/profil');
        $this->post(route('notices.read-all'))->assertRedirect();
        $this->assertSame(0,$owner->unreadNotifications()->count());
        $this->assertSame(1,$other->unreadNotifications()->count());
    }
}
