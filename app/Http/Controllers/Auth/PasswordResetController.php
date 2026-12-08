<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Lupa password: kirim link reset lewat email, lalu atur password baru.
 *
 * Mode demo (APP_DEMO=true): email tidak dikirim sungguhan, jadi link ditampilkan di layar
 * agar alur bisa dicoba penguji. Tiga akun demo dikunci supaya password-nya tidak diubah orang lain.
 */
class PasswordResetController extends Controller
{
    public const DEMO_ACCOUNTS = ['admin@demo.test', 'staff@demo.test', 'user@demo.test'];

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $email = Str::lower($data['email']);
        $demo = config('app.demo');

        if ($demo && in_array($email, self::DEMO_ACCOUNTS, true)) {
            return back()->onlyInput('email')->withErrors(['email' => 'Akun demo tidak bisa direset agar tetap bisa dipakai penguji.']);
        }

        $user = User::where('email', $email)->where('is_active', true)->first();
        $generic = 'Jika email terdaftar, link untuk membuat password baru sudah dikirim. Link berlaku 60 menit.';

        if (! $user) {
            return back()->with('status', $generic);
        }

        $token = Password::createToken($user);
        $user->sendPasswordResetNotification($token);

        $back = back()->with('status', $generic);
        if ($demo) {
            $back->with('demo_reset_url', route('password.reset', ['token' => $token, 'email' => $user->email]));
        }

        return $back;
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [], ['password' => 'password baru']);

        $data['email'] = Str::lower($data['email']);
        if (config('app.demo') && in_array($data['email'], self::DEMO_ACCOUNTS, true)) {
            return back()->withErrors(['email' => 'Akun demo tidak bisa direset.']);
        }

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->onlyInput('email')->withErrors(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Password diganti. Silakan masuk dengan password baru.');
    }
}
