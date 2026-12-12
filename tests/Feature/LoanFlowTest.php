<?php

namespace Tests\Feature;

use App\Domain\Pawn;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LoanFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private User $client;
    private User $admin;
    private int $appId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key'=>'base64:'.base64_encode(random_bytes(32))]);
        $this->travelTo(CarbonImmutable::parse('2026-06-01 09:00'));
        $this->staff = $this->person('petugas');
        $this->client = $this->person('nasabah');
        $this->admin = $this->person('admin');
        $this->appId = DB::table('applications')->insertGetId(['reference'=>'GDU-TEST','type'=>'direct',
            'user_id'=>$this->client->id,'category_id'=>DB::table('categories')->value('id'),'item_name'=>'Gelang emas',
            'condition'=>'Baik','status'=>'agreed','requested_amount'=>4000000,'appraisal'=>5000000,'tenor'=>30,
            'inspected_by'=>$this->staff->id,'inspected_at'=>now(),'agreed_at'=>now(),
            'terms_snapshot'=>json_encode(Pawn::offer(5000000,4000000,30)),'created_at'=>now(),'updated_at'=>now()]);
    }

    private function person(string $role): User
    {
        $id = DB::table('users')->insertGetId(['name'=>ucfirst($role),'email'=>$role.uniqid().'@example.test',
            'role'=>$role,'password'=>bcrypt('test-sandi'),'verified_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        return User::findOrFail($id);
    }

    private function disburse(): object
    {
        $this->actingAs($this->staff)->post(route('loans.disburse',$this->appId),[
            'location'=>'Bandung','shelf'=>'Rak A','confirmed'=>1])->assertRedirect();
        $this->assertDatabaseCount('loans',1);
        return DB::table('loans')->first();
    }

    public function test_signed_terms_survive_tariff_changes_and_prevent_double_disbursement(): void
    {
        DB::table('settings')->where('key','admin_fee')->update(['value'=>'35000']);
        DB::table('tariffs')->where('days',30)->update(['interest_bps'=>300]);
        $loan = $this->disburse();
        $this->assertEquals(3975000,$loan->net_disbursed);
        $this->assertEquals(80000,$loan->interest_amount);
        $this->assertEquals(4080000,Pawn::debt($loan)['total']);
        $this->post(route('loans.disburse',$this->appId),['location'=>'Cabang','shelf'=>'A','confirmed'=>1])
            ->assertSessionHasErrors('transaksi');
        $this->assertDatabaseCount('loans',1);
        $this->assertDatabaseCount('inventory_items',1);
        $this->assertDatabaseCount('audit_logs',1);
        $this->assertDatabaseCount('notifications',1);
    }

    public function test_settlement_requires_owner_and_verified_funds_before_handover(): void
    {
        $loan = $this->disburse();
        $fields = ['type'=>'settlement','quote'=>4080000,'confirmed'=>1];
        $other = $this->person('nasabah');
        $this->actingAs($other)->get(route('loans.show',$loan->id))->assertNotFound();
        $this->post(route('loans.pay',$loan->id),$fields)->assertForbidden();
        $this->actingAs($this->client)->post(route('loans.pay',$loan->id),$fields)->assertSessionHasNoErrors();
        $this->post(route('loans.pay',$loan->id),$fields)->assertSessionHasErrors('transaksi');
        $id = DB::table('payments')->value('id');
        $this->post(route('loans.verify',[$loan->id,$id]),['action'=>'confirm'])->assertForbidden();
        $this->actingAs($this->staff)->post(route('loans.store',$loan->id),['action'=>'release','confirmed'=>1])
            ->assertSessionHasErrors('transaksi');
        $verify = ['action'=>'confirm','received'=>4080000,'reference'=>'RECEIPT-1','confirmed'=>1];
        $this->post(route('loans.verify',[$loan->id,$id]),array_replace($verify,['received'=>4000000]))->assertSessionHasErrors('transaksi');
        $this->post(route('loans.verify',[$loan->id,$id]),$verify)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments',['id'=>$id,'total'=>4080000,'principal_amount'=>4000000,'interest_amount'=>80000,'fine_amount'=>0,'status'=>'confirmed']);
        $this->assertDatabaseHas('inventory_items',['loan_id'=>$loan->id,'status'=>'ready']);
        $this->post(route('loans.verify',[$loan->id,$id]),$verify)->assertSessionHasErrors();
        $this->post(route('loans.store',$loan->id),['action'=>'release','confirmed'=>1])->assertSessionHasNoErrors();
        $this->post(route('loans.store',$loan->id),['action'=>'release','confirmed'=>1])->assertSessionHasErrors('transaksi');
        $this->assertDatabaseHas('inventory_items',['loan_id'=>$loan->id,'status'=>'returned','released_by'=>$this->staff->id]);
    }

    public function test_extension_keeps_principal_and_extends_once_after_verification(): void
    {
        $loan = $this->disburse();
        $this->actingAs($this->client)->post(route('loans.pay',$loan->id),['type'=>'extension','tenor'=>14,'quote'=>40000,'confirmed'=>1])
            ->assertSessionHasNoErrors();
        $id = DB::table('payments')->value('id');
        $this->assertDatabaseHas('loans',['id'=>$loan->id,'due_on'=>'2026-07-01']);
        $this->actingAs($this->staff)->post(route('loans.verify',[$loan->id,$id]),['action'=>'confirm','received'=>40000,'reference'=>'EXT-1','confirmed'=>1])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('loans',['id'=>$loan->id,'due_on'=>'2026-07-15','principal'=>4000000,'interest_amount'=>80000,'admin_fee'=>25000]);
        $this->assertDatabaseHas('payments',['type'=>'extension','principal_amount'=>0,'interest_amount'=>40000,'total'=>40000]);
    }

    public function test_late_debt_caps_and_auction_requires_review_and_records_surplus(): void
    {
        $loan = $this->disburse();
        foreach ([0=>0,1=>40000,3=>120000,5=>200000,7=>280000,10=>280000] as $late=>$expected) {
            $this->assertEquals($expected,Pawn::debt($loan,CarbonImmutable::parse($loan->due_on)->addDays($late))['fine']);
        }
        $this->travelTo(CarbonImmutable::parse($loan->due_on)->addDays(10));
        Pawn::evaluate($loan->id);
        Pawn::evaluate($loan->id);
        $this->assertDatabaseCount('notifications',2);
        $this->assertDatabaseHas('loans',['status'=>'auction_review']);
        $this->assertDatabaseHas('inventory_items',['status'=>'stored']);
        $route = route('loans.auction',$loan->id);
        $input = ['notes'=>'Bukti penilaian dan komunikasi nasabah telah ditinjau','confirmed'=>1];
        $this->post($route,$input+['action'=>'sold','price'=>5000000,'reference'=>'LEL-1'])->assertSessionHasErrors('transaksi');
        $this->post($route,$input+['action'=>'submitted'])->assertSessionHasNoErrors();
        $this->post($route,$input+['action'=>'pending'])->assertSessionHasNoErrors();
        $this->post($route,$input+['action'=>'approved'])->assertForbidden();
        $this->actingAs($this->admin)->post($route,$input+['action'=>'approved'])->assertSessionHasNoErrors();
        $this->actingAs($this->staff)->post($route,$input+['action'=>'in_progress'])->assertSessionHasNoErrors();
        $this->post($route,$input+['action'=>'sold','price'=>5000000,'reference'=>'LEL-1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments',['type'=>'auction','principal_amount'=>4000000,'interest_amount'=>80000,'fine_amount'=>280000,'total'=>4360000]);
        $this->assertDatabaseHas('auctions',['surplus'=>640000,'shortfall'=>0]);
        $this->assertDatabaseHas('inventory_items',['status'=>'sold']);
        $this->post($route,$input+['action'=>'completed'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('auction_events',6);
    }

    public function test_receipt_keeps_the_issued_customer_and_item_information(): void
    {
        $loan = $this->disburse();
        $name = $this->client->name;
        $category = DB::table('categories')->where('id', DB::table('applications')->value('category_id'))->value('name');
        DB::table('users')->where('id', $this->client->id)->update(['name' => 'Nama diperbarui']);
        DB::table('categories')->where('name', $category)->update(['name' => 'Kategori diperbarui']);

        $receipt = null;
        view()->composer('documents.receipt', function ($view) use (&$receipt) {
            $receipt = $view->getData()['loan'];
        });
        $this->actingAs($this->client)->get(route('loans.receipt', $loan->id))->assertOk();
        $this->assertSame($name, $receipt->name);
        $this->assertSame($category, $receipt->category_name);
    }

    public function test_late_extension_carries_existing_fine_within_contract_limit(): void
    {
        $loan = $this->disburse();
        $this->travelTo(CarbonImmutable::parse($loan->due_on)->addDays(5));
        $this->actingAs($this->client)->post(route('loans.pay', $loan->id), [
            'type' => 'extension', 'tenor' => 14, 'quote' => 40000, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $id = DB::table('payments')->value('id');
        $this->actingAs($this->staff)->post(route('loans.verify', [$loan->id, $id]), [
            'action' => 'confirm', 'reference' => 'EXT-LATE', 'confirmed' => 1, 'received' => 40000,
        ])->assertSessionHasNoErrors();

        $renewed = DB::table('loans')->where('id', $loan->id)->first();
        $this->assertSame(200000, Pawn::debt($renewed)['fine']);
        $this->assertSame(240000, Pawn::debt($renewed, CarbonImmutable::parse($renewed->due_on)->addDay())['fine']);
        $this->assertSame(280000, Pawn::debt($renewed, CarbonImmutable::parse($renewed->due_on)->addDays(12))['fine']);
    }

    public function test_stale_unpaid_settlement_can_be_rejected_and_requoted(): void
    {
        $loan = $this->disburse();
        $this->actingAs($this->client)->post(route('loans.pay', $loan->id), [
            'type' => 'settlement', 'quote' => 4080000, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $first = DB::table('payments')->value('id');
        $this->travelTo(CarbonImmutable::parse($loan->due_on)->addDay());
        $route = route('loans.verify', [$loan->id, $first]);
        $this->actingAs($this->staff)->post($route, [
            'action' => 'confirm', 'received' => 4080000, 'reference' => 'BUKTI-LAMA', 'confirmed' => 1,
        ])->assertSessionHasErrors('transaksi');
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'status' => 'active']);
        $this->post($route, ['action' => 'reject'])->assertSessionHasNoErrors();
        $this->actingAs($this->client)->post(route('loans.pay', $loan->id), [
            'type' => 'settlement', 'quote' => 4120000, 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $current = DB::table('payments')->where('status', 'pending')->value('id');
        $this->actingAs($this->staff)->post(route('loans.verify', [$loan->id, $current]), [
            'action' => 'confirm', 'received' => 4120000, 'reference' => 'BUKTI-BARU', 'confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('payments', ['id' => $first, 'status' => 'rejected']);
        $this->assertDatabaseHas('payments', ['id' => $current, 'fine_amount' => 40000, 'status' => 'confirmed']);
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'status' => 'settled']);
    }

    public function test_quote_rejects_above_eighty_percent(): void
    {
        $this->expectException(ValidationException::class);
        Pawn::offer(5000000,4000001,30);
    }
}
