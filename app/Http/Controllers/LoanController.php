<?php

namespace App\Http\Controllers;

use App\Domain\Pawn;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    private function loans(Request $request): Builder
    {
        $query = DB::table('loans as l')->join('applications as a','a.id','=','l.application_id')
            ->join('users as u','u.id','=','l.user_id');
        if ($request->user()->role === 'nasabah') {
            $query->where('l.user_id',$request->user()->id);
        }
        return $query;
    }

    private function filter(Request $request, Builder $query): Builder
    {
        $request->validate(['q'=>'nullable|string|max:120','status'=>'nullable|string|max:32']);
        if ($term = trim((string) $request->input('q'))) {
            $query->where(function (Builder $where) use ($term) {
                $where->where('l.number','like',"%$term%")->orWhere('a.item_name','like',"%$term%")->orWhere('u.name','like',"%$term%");
            });
        }
        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->filter($request, $this->loans($request));
        if ($request->filled('status')) {
            $query->where('l.status',$request->status);
        }
        $rows = $query->select('l.*','a.item_name','u.name')->orderByDesc('l.id')->paginate(15)->withQueryString();
        return view('loans.index',compact('rows'));
    }

    public function prepare(int $application)
    {
        $app = DB::table('applications as a')->join('users as u','u.id','=','a.user_id')->where('a.id',$application)
            ->select('a.*','u.name','u.verified_at')->first();
        abort_unless($app, 404);
        if ($app->status === 'disbursed') {
            $id = DB::table('loans')->where('application_id',$application)->value('id');
            return redirect()->route('loans.show',$id);
        }
        abort_unless($app->status === 'agreed', 409, 'Pengajuan belum disetujui nasabah.');
        $terms = json_decode($app->terms_snapshot,true);
        return view('loans.prepare', compact('app','terms'));
    }

    public function disburse(Request $request,int $application)
    {
        $fields = $request->validate(['location'=>'required|string|max:120','shelf'=>'required|string|max:80','confirmed'=>'accepted']);
        $id = Pawn::disburse($application,$request->user()->id,$fields['location'],$fields['shelf']);
        return redirect()->route('loans.show',$id)->with('success','Pencairan dicatat. Surat Bukti Gadai tersedia.');
    }

    public function show(Request $request, int $loan)
    {
        $record = $this->loans($request)->join('categories as c','c.id','=','a.category_id')->where('l.id',$loan)
            ->select('l.*','a.item_name','a.condition','a.brand','a.model','u.name','c.name as category')->first();
        abort_unless($record,404);
        $debt = Pawn::debt($record,$record->settled_at ? \Carbon\CarbonImmutable::parse($record->settled_at) : null);
        $payments = DB::table('payments')->where('loan_id',$loan)->orderByDesc('id')->get();
        $item = DB::table('inventory_items')->where('loan_id',$loan)->first();
        $auction = DB::table('auctions')->where('loan_id',$loan)->first();
        $events = $auction ? DB::table('auction_events')->where('auction_id',$auction->id)->orderByDesc('id')->get() : collect();
        $terms = Pawn::terms();
        return view('loans.show', compact('record','debt','payments','item','auction','events','terms'));
    }

    public function payments(Request $request)
    {
        $query = $this->filter($request, $this->loans($request)->join('payments as p','p.loan_id','=','l.id'));
        if ($request->filled('status')) {
            $query->where('p.status',$request->status);
        }
        $rows = $query->select('p.*','l.number','a.item_name','u.name')->orderByDesc('p.id')->paginate(15)->withQueryString();
        return view('loans.payments',compact('rows'));
    }

    public function requestPayment(Request $request, int $loan)
    {
        $fields = $request->validate(['type'=>'required|in:settlement,extension', 'tenor'=>'required_if:type,extension|nullable|integer|min:1|max:365',
            'quote'=>'required|integer|min:0','confirmed'=>'accepted']);
        Pawn::requestPayment($loan,$request->user(),$fields['type'],isset($fields['tenor']) ? (int)$fields['tenor'] : null,(int)$fields['quote']);
        return redirect()->route('loans.show',$loan)->with('success','Pengajuan pembayaran menunggu verifikasi petugas.');
    }

    public function verify(Request $request, int $loan, int $payment)
    {
        $fields = $request->validate(['action'=>'required|in:confirm,reject','reference'=>'required_if:action,confirm|nullable|string|max:100|unique:payments,reference',
            'received'=>'required_if:action,confirm|nullable|integer|min:0','confirmed'=>'accepted_if:action,confirm']);
        Pawn::verify($loan,$payment,$request->user()->id,$fields['action'] === 'confirm',$fields['reference'] ?? null,isset($fields['received']) ? (int)$fields['received'] : null);
        return back()->with('success','Keputusan pembayaran telah disimpan.');
    }

    public function inventory(Request $request)
    {
        $query = $this->filter($request,$this->loans($request)->join('inventory_items as i','i.loan_id','=','l.id'));
        if ($request->filled('status')) {
            $query->where('i.status',$request->status);
        }
        $rows = $query->select('i.*','l.number','a.item_name','u.name')->orderByDesc('i.id')->paginate(15)->withQueryString();
        return view('loans.inventory', compact('rows'));
    }

    public function updateInventory(Request $request, int $loan)
    {
        $fields = $request->validate(['action'=>'required|in:move,release','location'=>'required_if:action,move|nullable|string|max:120',
            'shelf'=>'required_if:action,move|nullable|string|max:80','confirmed'=>'accepted_if:action,release']);
        Pawn::inventory($loan,$request->user()->id,$fields['action'],$fields['location'] ?? null,$fields['shelf'] ?? null);
        return back()->with('success','Penyimpanan barang telah diperbarui.');
    }

    public function auctions(Request $request)
    {
        $threshold = now()->subDays(7)->toDateString();
        $query = $this->filter($request,$this->loans($request)->leftJoin('auctions as x','x.loan_id','=','l.id'));
        $query->where(function (Builder $where) use ($threshold) {
            $where->whereNotNull('x.id')->orWhere('l.status','auction_review')->orWhere(fn ($late) =>
                $late->where('l.status','active')->where('l.due_on','<',$threshold));
        });
        if ($request->filled('status')) {
            if ($request->status === 'auction_review') {
                $query->whereNull('x.id');
            } else {
                $query->where('x.status',$request->status);
            }
        }
        $rows = $query->select('l.id','l.number','l.due_on','a.item_name','u.name','x.status as stage','x.sale_amount')
            ->orderBy('l.due_on')->paginate(15)->withQueryString();
        return view('loans.auctions',compact('rows'));
    }

    public function updateAuction(Request $request, int $loan)
    {
        $fields = $request->validate(['action'=>'required|in:submitted,pending,approved,rejected,in_progress,sold,completed',
            'notes'=>'required|string|min:5|max:2000','price'=>'required_if:action,sold|nullable|integer|min:1|max:9999999999999',
            'reference'=>'required_if:action,sold|nullable|string|max:150|unique:auctions,sale_reference','confirmed'=>'accepted']);
        Pawn::auction($loan,$request->user(),$fields['action'],$fields['notes'],isset($fields['price']) ? (int)$fields['price'] : null,$fields['reference'] ?? null);
        return back()->with('success','Tahap lelang telah dicatat.');
    }
}
