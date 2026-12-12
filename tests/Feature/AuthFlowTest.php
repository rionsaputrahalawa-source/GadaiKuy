<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetAccountPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role = 'nasabah', array $options = []): User
    {
        return User::factory()->create($options + [
            'role' => $role,
            'password' => 'UjiAkses2026',
            'employee_id' => $role === 'nasabah' ? null : strtoupper($role).'-123',
            'is_active' => true,
        ]);
    }

    public function test_staff_login_validates_identity_and_assigns_server_role(): void
    {
        $officer = $this->account('petugas');
        $this->postJson('/login', ['identity'=>'','password'=>''])->assertUnprocessable()->assertJsonValidationErrors(['identity','password']);
        $this->postJson('/login', ['identity'=>'salah@','password'=>'x'])->assertUnprocessable()->assertJsonValidationErrors('identity');
        $this->post('/login', ['identity'=>'petugas-123','password'=>'UjiAkses2026','role'=>'admin','remember'=>'1'])->assertRedirect('/dashboard')->assertCookieMissing(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($officer);
        $this->get('/pengguna')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_customer_registers_as_customer_and_cannot_use_staff_login(): void
    {
        $this->post('/portal/daftar', ['name'=>'Dewi','email'=>'DEWI@example.test','password'=>'SandiAman2026','password_confirmation'=>'SandiAman2026','role'=>'admin'])->assertRedirect('/dashboard');
        $user = User::where('email','dewi@example.test')->firstOrFail();
        $this->assertSame('nasabah',$user->role);
        $this->assertTrue(Hash::check('SandiAman2026', $user->password));
        $this->get('/nasabah')->assertForbidden();
        $this->post('/logout');
        $this->postJson('/login',['identity'=>$user->email,'password'=>'SandiAman2026'])->assertUnprocessable();
        $this->post('/portal/masuk',['identity'=>$user->email,'password'=>'SandiAman2026'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_logins_use_generic_response_then_throttle(): void
    {
        $staff = $this->account('petugas', ['is_active'=>false]);
        $payload = ['identity'=>$staff->email,'password'=>'UjiAkses2026'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', $payload)->assertUnprocessable()->assertJsonPath('errors.identity.0','Email/ID atau kata sandi tidak sesuai');
        }
        $this->assertStringContainsString('Terlalu banyak percobaan', $this->postJson('/login',$payload)->json('errors.identity.0'));
        $this->assertGuest();
    }

    public function test_recovery_response_is_generic_and_token_is_single_use(): void
    {
        Notification::fake();
        $customer = $this->account();
        $this->post('/lupa-kata-sandi',['email'=>$customer->email])->assertSessionHas('status');
        $message = session('status');
        $this->post('/lupa-kata-sandi',['email'=>'absent@example.test'])->assertSessionHas('status',$message);
        $notification = Notification::sent($customer,ResetAccountPassword::class)->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('/pulihkan/', $notification->toMail($customer)->actionUrl);
        $input = ['email'=>$customer->email,'token'=>$notification->token,'password'=>'Pemulihan2026','password_confirmation'=>'Pemulihan2026'];
        $this->post('/pulihkan',$input)->assertRedirect(route('customer.login'));
        $this->assertTrue(Hash::check('Pemulihan2026', $customer->fresh()->password));
        $this->post('/pulihkan',$input)->assertSessionHasErrors('email');
    }

    public function test_identity_files_are_private_and_require_staff_confirmation(): void
    {
        Storage::fake('local');
        $customer = $this->account();
        $officer = $this->account('petugas');
        $this->actingAs($customer)->put('/profil',['name'=>$customer->name,'identity'=>UploadedFile::fake()->image('ktp.jpg',180,120)])->assertSessionHasNoErrors();
        $customer->refresh();
        $this->assertFalse(str_starts_with(Storage::disk('local')->get($customer->identity_path), "\xff\xd8"));
        $this->actingAs($this->account())->get(route('users.identity', $customer))->assertForbidden();
        $this->actingAs($officer)->get(route('users.identity', $customer))->assertOk()->assertHeader('Content-Type','image/jpeg');
        $this->post(route('customers.verify',$customer),['confirmed'=>1,'version'=>'stale'])->assertSessionHasErrors('identity');
        $version = hash('sha256',$customer->identity_path.'|'.$customer->name);
        $this->post(route('customers.verify',$customer),['confirmed'=>1,'version'=>$version])->assertSessionHasNoErrors();
        $this->assertNotNull($customer->fresh()->verified_at);
        $this->assertDatabaseHas('audit_logs',['action'=>'identity.verified','user_id'=>$officer->id]);
    }

    public function test_help_request_reaches_admin_and_can_be_closed(): void
    {
        $this->post('/bantuan',['name'=>'Budi','email'=>'budi@example.test','message'=>'Saya perlu bantuan akses akun'])->assertSessionHas('status');
        $this->assertDatabaseHas('support_requests',['email'=>'budi@example.test','resolved_at'=>null]);
        $this->actingAs($this->account())->get('/pengguna/bantuan')->assertForbidden();
        $admin = $this->account('admin');
        $this->actingAs($admin)->get('/pengguna/bantuan')->assertOk()->assertSee('Budi');
        $this->post('/pengguna/bantuan/1/selesai')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('support_requests',['resolved_by'=>$admin->id]);
    }

    public function test_admin_manages_staff_and_cannot_edit_an_admin_account(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin)->post('/pengguna', ['name'=>'Rani','email'=>'Rani@example.test','role'=>'petugas','employee_id'=>'ptg-014','password'=>'AkunPetugas14','password_confirmation'=>'AkunPetugas14'])->assertRedirect(route('users.index'));
        $officer = User::where('employee_id','PTG-014')->firstOrFail();
        $this->put(route('users.update',$officer), ['name'=>'Rani','is_active'=>'0'])->assertRedirect(route('users.index'));
        $this->assertFalse($officer->fresh()->is_active);
        $this->put(route('users.update',$admin), ['name'=>'Admin','is_active'=>0])->assertForbidden();
    }

    public function test_public_forms_and_role_pages_render(): void
    {
        foreach (['portal','customer.login','register','help','password.request'] as $page) {
            $this->get(route($page))->assertOk();
        }
        $admin = $this->account('admin');
        $customer = $this->account();
        $this->actingAs($admin);
        foreach (['/profil','/nasabah','/nasabah/'.$customer->id,'/pengguna','/pengguna/tambah','/pengguna/'.$customer->id.'/ubah'] as $page) {
            $this->get($page)->assertOk();
        }
    }
}
