<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Registrasi & login email + password. Password di-hash otomatis oleh cast "hashed" (bcrypt).
 * Login dibatasi 5 percobaan per menit per email+IP.
 */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->onlyInput('email')->withErrors([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $credentials['email'] = Str::lower($credentials['email']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->onlyInput('email')->withErrors(['email' => 'Email atau password salah.']);
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            return back()->onlyInput('email')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin BeWild.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $home = Auth::user()->isStaff() ? route('dashboard') : route('account.index');

        return redirect()->intended($home);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'phone.regex' => 'Gunakan nomor HP Indonesia, mis. 081234567890.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
        ], ['name' => 'nama', 'phone' => 'nomor HP']);

        $user = User::create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => User::ROLE_USER,
        ]);

        // Tautkan reservasi tamu sebelumnya yang memakai email yang sama.
        Booking::whereNull('user_id')->where('contact_email', $user->email)->update(['user_id' => $user->id]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.index')->with('status', 'Akun dibuat. Selamat datang di BeWild, '.$user->name.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
