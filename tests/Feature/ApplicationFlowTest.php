<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name, string $role, bool $verified = true): User
    {
        $id = DB::table('users')->insertGetId([
            'name'=>$name, 'email'=>$name.'@example.test', 'password'=>Hash::make('test-only'),
            'role'=>$role, 'is_active'=>true, 'verified_at'=>$verified ? now() : null,
            'created_at'=>now(), 'updated_at'=>now(),
        ]);
        return User::findOrFail($id);
    }

    private function item(): array
    {
        return [
            'type'=>'direct', 'category_id'=>DB::table('categories')->value('id'),
            'item_name'=>'Cincin 24K', 'brand'=>'Sentosa', 'model'=>'K24', 'condition'=>'Baik',
            'purchase_year'=>2022, 'accessories'=>'Kotak dan nota asli',
        ];
    }

    public function test_customer_can_convert_an_estimate_review_terms_and_accept_them(): void
    {
        Storage::fake('local');
        $customer = $this->account('ayu', 'nasabah');
        $other = $this->account('ida', 'nasabah');
        $officer = $this->account('dewi', 'petugas');

        $input = $this->item();
        $input['type'] = 'online';
        $this->actingAs($customer)->post(route('applications.store'), $input)->assertSessionHasErrors('photos');
        $input['photos'] = [UploadedFile::fake()->image('cincin.jpg')];
        $this->post(route('applications.store'), $input)->assertSessionHasNoErrors()->assertRedirect();
        $id = DB::table('applications')->value('id');
        $detail = route('applications.show', $id);
        $this->get($detail)->assertOk()->assertSee('Cincin 24K');
        $this->get(route('applications.photo',[$id,0]))->assertOk();
        $this->actingAs($other)->get($detail)->assertNotFound();
        $this->get(route('applications.photo',[$id,0]))->assertNotFound();
        $this->get(route('applications.index'))->assertOk()->assertDontSee('Cincin 24K');
        $this->actingAs($customer)->post(route('applications.inspect', $id))->assertForbidden();
        $this->actingAs($officer)->post(route('applications.estimate', $id), ['estimate'=>5000000])->assertRedirect($detail);
        $this->actingAs($customer)->post(route('applications.convert', $id), ['confirmed'=>1])->assertRedirect($detail);
        $this->assertDatabaseHas('applications',['id'=>$id,'item_name'=>'Cincin 24K','status'=>'inspection','estimate'=>5000000]);
        $this->actingAs($officer)->post(route('applications.inspect', $id), [
            'physical_check'=>1, 'appraisal'=>5000000, 'inspection_notes'=>'Berat dan keaslian sudah diperiksa.',
        ])->assertSessionHasNoErrors()->assertRedirect($detail);

        $this->actingAs($customer)->get(route('applications.quote',[$id, 'principal'=>4000000, 'tenor'=>30]))
            ->assertOk()->assertSee('Rp3.975.000')->assertSee('Rp4.080.000');
        $this->get(route('applications.quote',[$id, 'principal'=>4000001, 'tenor'=>30]))->assertSessionHasErrors();
        $quote = $this->get(route('applications.quote',[$id, 'principal'=>4000000, 'tenor'=>30]))->assertOk()->viewData('signed');
        $this->post(route('applications.agree',$id), ['quote'=>$quote,'consent'=>1])->assertSessionHasNoErrors()->assertRedirect($detail);
        $this->assertDatabaseHas('applications',['id'=>$id,'status'=>'agreed','requested_amount'=>4000000,'tenor'=>30]);
        $this->post(route('applications.agree',$id), ['quote'=>$quote,'consent'=>1])->assertSessionHasErrors('status');
        $this->assertDatabaseCount('loans',0);
        $this->assertDatabaseCount('applications',1);
        $this->get($detail)->assertOk()->assertSee('Menunggu pencairan');
        $this->assertSame(5, $customer->notifications()->count());
        $this->assertTrue($customer->notifications()->get()->contains(fn ($n) => $n->data['title'] === 'Menunggu pencairan'));
    }

    public function test_counter_service_requires_verified_identity_and_fresh_signed_consent(): void
    {
        $customer = $this->account('adi','nasabah',false);
        $staff = $this->account('rita','admin');
        $this->actingAs($staff)->post(route('applications.store'), $this->item()+['user_id'=>$customer->id])->assertSessionHasNoErrors()->assertRedirect();
        $id = DB::table('applications')->value('id');
        $inspection = ['physical_check'=>1,'inspection_notes'=>'Sesuai nota pembelian','appraisal'=>5000000];
        $this->post(route('applications.inspect',$id),$inspection)->assertSessionHasErrors('physical_check');
        DB::table('users')->where('id',$customer->id)->update(['verified_at'=>now()]);
        $this->post(route('applications.inspect',$id),$inspection)->assertSessionHasNoErrors();
        $quote = $this->get(route('applications.quote',[$id, 'principal'=>4000000, 'tenor'=>30]))->assertOk()->viewData('signed');
        $this->post(route('applications.agree',$id),['consent'=>1,'quote'=>$quote])->assertSessionHasErrors('consent_reference');
        $approval = ['consent'=>1,'quote'=>$quote,'consent_reference'=>'SB-2026-23'];
        DB::table('tariffs')->where('days',30)->update(['interest_bps'=>300]);
        $this->post(route('applications.agree',$id),$approval)->assertSessionHasErrors('quote');
        $this->assertDatabaseHas('applications',['id'=>$id,'status'=>'offered']);
        $approval['quote'] = $this->get(route('applications.quote',[$id, 'principal'=>4000000, 'tenor'=>30]))->assertOk()->viewData('signed');
        $this->post(route('applications.agree',$id),$approval)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('applications',['id'=>$id,'status'=>'agreed']);
    }

    public function test_rejection_and_customer_cancellation_are_terminal(): void
    {
        $customer = $this->account('ika','nasabah');
        $staff = $this->account('agus','petugas');
        $this->actingAs($customer)->post(route('applications.store'),$this->item())->assertSessionHasNoErrors();
        $id = DB::table('applications')->value('id');
        $this->actingAs($staff)->post(route('applications.reject',$id),['rejection_reason'=>'Barang tidak sesuai kategori.'])->assertSessionHasNoErrors();
        $this->actingAs($customer)->get(route('applications.show',$id))->assertSee('Barang tidak sesuai kategori.');
        $this->post(route('applications.cancel',$id),['confirmed'=>1])->assertSessionHasErrors('status');
        $this->post(route('applications.store'),$this->item())->assertSessionHasNoErrors();
        $other = DB::table('applications')->max('id');
        $this->post(route('applications.cancel',$other),['confirmed'=>1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('applications',['id'=>$other,'status'=>'cancelled']);
    }
}
