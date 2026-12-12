<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Journal;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function staffLogin(Request $request)
    {
        return $this->authenticate($request, ['admin', 'petugas']);
    }

    public function customerLogin(Request $request)
    {
        return $this->authenticate($request, ['nasabah']);
    }

    private function authenticate(Request $request, array $roles)
    {
        $input = $request->validate([
            'identity' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:1024'],
        ], [
            'identity.required' => 'Email atau ID Pegawai wajib diisi',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);
        $identity = Str::lower(trim($input['identity']));
        $byEmail = str_contains($identity, '@');
        if ($byEmail && !filter_var($identity, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['identity' => 'Format email tidak valid.']);
        }

        $key = 'login:'.hash('sha256', $identity.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $wait = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['identity' => "Terlalu banyak percobaan. Coba lagi dalam {$wait} detik."]);
        }
        $column = $byEmail ? 'email' : 'employee_id';
        $credentials = [
            $column => $byEmail ? $identity : Str::upper($identity),
            'password' => $input['password'],
            'is_active' => true,
            'role' => $roles,
        ];
        if (!Auth::attempt($credentials)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['identity' => 'Email/ID atau kata sandi tidak sesuai']);
        }
        RateLimiter::clear($key);
        $this->startSession($request);
        Journal::audit(Auth::id(), 'account.login', 'user', Auth::id());

        return $request->expectsJson()
            ? response()->json(['redirect' => route('dashboard')])
            : redirect()->intended(route('dashboard'));
    }

    private function startSession(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put('account_signature', hash('sha256', Auth::user()->getAuthPassword()));
    }

    public function register(Request $request)
    {
        $request->merge(['email' => is_string($request->email) ? Str::lower(trim($request->email)) : null]);
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', PasswordRule::min(10)->letters()->numbers(), 'max:72', 'confirmed'],
        ]);
        $user = DB::transaction(function () use ($input) {
            $user = new User($input);
            $user->role = 'nasabah';
            $user->is_active = true;
            $user->save();
            Journal::audit($user->id, 'account.registered', 'user', $user->id);
            return $user;
        });
        Auth::login($user);
        $this->startSession($request);

        return redirect()->route('dashboard')->with('success', 'Akun Anda siap digunakan. Lengkapi identitas melalui menu Profil.');
    }

    public function forgot(Request $request)
    {
        $input = $request->validate(['email' => ['required', 'email', 'max:254']]);
        Password::sendResetLink(['email' => Str::lower(trim($input['email'])), 'is_active' => true]);
        return back()->with('status', 'Jika email cocok dengan akun yang aktif, tautan pemulihan akan dikirim. Silakan periksa kotak masuk dan folder spam.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => is_string($request->query('email')) ? $request->query('email') : '']);
    }

    public function reset(Request $request)
    {
        $input = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', PasswordRule::min(10)->letters()->numbers(), 'max:72', 'confirmed'],
        ]);
        $status = Password::reset([
            'email' => Str::lower(trim($input['email'])),
            'password' => $input['password'],
            'password_confirmation' => $request->password_confirmation,
            'token' => $input['token'],
            'is_active' => true,
        ], function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                Journal::audit($user->id, 'account.password.recovered', 'user', $user->id);
            });
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);
        }
        $login = User::whereEmail(Str::lower(trim($input['email'])))->value('role') === 'nasabah' ? 'customer.login' : 'login';

        return redirect()->route($login)->with('status', 'Kata sandi diperbarui. Silakan masuk dengan kata sandi baru.');
    }

    public function logout(Request $request)
    {
        $role = $request->user()->role;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route($role === 'nasabah' ? 'portal' : 'login');
    }

    public function support(Request $request)
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'message' => ['required', 'string', 'min:10', 'max:1500'],
        ]);
        DB::table('support_requests')->insert($input + ['created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', 'Permintaan bantuan sudah diterima administrator.');
    }
}
