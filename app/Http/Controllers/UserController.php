<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function profile(Request $request)
    {
        return view('users.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $input = $request->validate([
            'name' => ['required','string','max:100'],
            'phone' => ['nullable','regex:/^[0-9+() -]{6,25}$/'],
            'address' => ['nullable','string','max:500'],
            'identity' => [$request->user()->role === 'nasabah' ? 'nullable' : 'prohibited', 'file','mimes:jpeg,jpg,png','max:4096','dimensions:max_width=8000,max_height=8000'],
        ]);
        $disk = Storage::disk('local');
        $newPath = null;
        if ($document = $request->file('identity')) {
            $newPath = 'identities/'.Str::uuid().'.'.$document->extension().'.enc';
            $contents = Crypt::encryptString(base64_encode($document->get()));
            abort_unless($disk->put($newPath, $contents), 503, 'Penyimpanan dokumen belum tersedia.');
        }
        try {
            $previous = DB::transaction(function () use ($request, $input, $newPath) {
                $user = User::lockForUpdate()->findOrFail($request->user()->id);
                $oldPath = $user->identity_path;
                $user->fill(collect($input)->only(['name','phone','address'])->all());
                if ($newPath || $user->isDirty('name')) {
                    $user->verified_at = null;
                }
                if ($newPath) {
                    $user->identity_path = $newPath;
                }
                $user->save();
                Journal::audit($user->id, 'profile.updated', 'user', $user->id);
                return $oldPath;
            });
        } catch (\Throwable $exception) {
            if ($newPath) $disk->delete($newPath);
            throw $exception;
        }
        if ($newPath && $previous) $disk->delete($previous);

        return back()->with('success', 'Profil Anda telah diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $input = $request->validate([
            'current_password' => ['required','string','current_password'],
            'password' => ['required','string',Password::min(10)->letters()->numbers(),'max:72','confirmed','different:current_password'],
        ]);
        $user = $request->user();
        DB::transaction(function () use ($user, $input) {
            $user->forceFill(['password' => $input['password'], 'remember_token' => Str::random(60)])->save();
            Journal::audit($user->id, 'account.password.changed', 'user', $user->id);
        });
        $request->session()->regenerate();
        $request->session()->put('account_signature', hash('sha256', $user->getAuthPassword()));

        return back()->with('success', 'Kata sandi Anda sudah diperbarui.');
    }

    public function identity(Request $request, User $user)
    {
        abort_unless($request->user()->id === $user->id || ($user->role === 'nasabah' && in_array($request->user()->role, ['admin','petugas'], true)), 403);
        $path = $user->identity_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $bytes = base64_decode(Crypt::decryptString(Storage::disk('local')->get($path)), true);
        abort_if($bytes === false, 500);
        if ($user->id !== $request->user()->id) Journal::audit($request->user()->id, 'identity.viewed', 'user', $user->id);

        return response($bytes, 200, [
            'Content-Type' => str_ends_with($path, '.png.enc') ? 'image/png' : 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function customers(Request $request)
    {
        return $this->listUsers($request, true);
    }

    public function index(Request $request)
    {
        return $this->listUsers($request, false);
    }

    private function listUsers(Request $request, bool $customersOnly)
    {
        $input = $request->validate([
            'q' => ['nullable','string','max:100'],
            'filter' => ['nullable', Rule::in(['pending','verified','active','inactive','petugas','nasabah','admin'])],
        ]);
        $query = User::query()->when($customersOnly, fn ($q) => $q->where('role', 'nasabah'));
        if ($search = trim($input['q'] ?? '')) {
            $query->where(fn ($q) => $q->where('name','like',"%{$search}%")->orWhere('email','like',"%{$search}%")->orWhere('employee_id','like',"%{$search}%"));
        }
        match ($input['filter'] ?? null) {
            'verified' => $query->whereNotNull('verified_at'),
            'pending' => $query->whereNull('verified_at'),
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'petugas','nasabah','admin' => $query->where('role', $input['filter']),
            default => null,
        };
        return view('users.index', ['users' => $query->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(), 'customersOnly' => $customersOnly]);
    }

    public function review(User $user)
    {
        abort_unless($user->role === 'nasabah', 404);
        return view('users.review', compact('user'));
    }

    public function verify(Request $request, User $user)
    {
        $input = $request->validate(['confirmed' => ['accepted'], 'version' => ['required','string','max:64']]);
        DB::transaction(function () use ($request, $user, $input) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($user->role === 'nasabah', 404);
            if (!$user->identity_path || !$user->is_active) {
                throw ValidationException::withMessages(['identity' => 'Nasabah aktif perlu mengunggah identitas sebelum verifikasi.']);
            }
            if (!hash_equals(hash('sha256', $user->identity_path.'|'.$user->name), $input['version'])) {
                throw ValidationException::withMessages(['identity' => 'Data identitas telah berubah. Muat ulang dan periksa kembali.']);
            }
            if ($user->verified_at) return;
            $user->verified_at = now();
            $user->save();
            Journal::audit($request->user()->id, 'identity.verified', 'user', $user->id);
            Journal::notice($user->id, 'identity.verified.'.hash('sha256', $user->identity_path.'|'.$user->name), 'Identitas terverifikasi', 'Petugas telah memverifikasi data identitas Anda.', '/profil');
        });
        return back()->with('success', 'Identitas nasabah telah diverifikasi.');
    }

    public function create()
    {
        return view('users.edit', ['account' => new User()]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'email' => is_string($request->email) ? Str::lower(trim($request->email)) : null,
            'employee_id' => is_string($request->employee_id) ? Str::upper(trim($request->employee_id)) : null,
        ]);
        $input = $request->validate([
            'name' => ['required','string','max:100'],
            'email' => ['required','email','max:254','unique:users,email'],
            'role' => ['required',Rule::in(['petugas','nasabah'])],
            'employee_id' => ['required_if:role,petugas','nullable','regex:/^[A-Z0-9-]{2,32}$/','unique:users,employee_id'],
            'password' => ['required','string',Password::min(10)->letters()->numbers(),'max:72','confirmed'],
        ]);
        DB::transaction(function () use ($request, $input) {
            $user = new User(collect($input)->only(['name','email','password'])->all());
            $user->role = $input['role'];
            $user->employee_id = $user->role === 'petugas' ? $input['employee_id'] : null;
            $user->is_active = true;
            $user->save();
            Journal::audit($request->user()->id, 'account.created', 'user', $user->id, ['role' => $user->role]);
        });

        return redirect()->route('users.index')->with('success', 'Akun baru sudah dibuat.');
    }

    public function edit(User $user)
    {
        abort_if($user->role === 'admin', 403);
        return view('users.edit', ['account' => $user]);
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->role === 'admin', 403);
        $input = $request->validate(['name' => ['required','string','max:100'], 'is_active' => ['required','boolean']]);
        DB::transaction(function () use ($request, $user, $input) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            abort_if($user->role === 'admin', 403);
            if ($user->name !== $input['name']) $user->verified_at = null;
            $user->name = $input['name'];
            $user->is_active = (bool)$input['is_active'];
            if ($user->isDirty('is_active') && !$user->is_active) {
                // Invalidate outstanding sessions even if the account is reactivated later.
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->setRememberToken(Str::random(60));
            }
            $user->save();
            Journal::audit($request->user()->id, 'account.updated', 'user', $user->id, ['active' => $user->is_active]);
        });
        return redirect()->route('users.index')->with('success', 'Perubahan akun telah disimpan.');
    }

    public function supportInbox()
    {
        return view('users.support', ['requests' => DB::table('support_requests')->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')->latest('id')->paginate(15)]);
    }

    public function resolveSupport(Request $request, int $id)
    {
        DB::transaction(function () use ($id, $request) {
            $record = DB::table('support_requests')->where('id', $id)->lockForUpdate()->first();
            abort_unless($record, 404);
            if ($record->resolved_at) return;
            DB::table('support_requests')->where('id', $id)->update(['resolved_at' => now(), 'resolved_by' => $request->user()->id, 'updated_at' => now()]);
            Journal::audit($request->user()->id, 'support.resolved', 'support_request', $id);
        });
        return back()->with('success', 'Permintaan ditandai selesai.');
    }
}
