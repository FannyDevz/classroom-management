<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('Email atau kata sandi salah.')])->onlyInput('email');
        }

        if (Auth::user()->isSuspended()) {
            Auth::logout();

            return back()->withErrors(['email' => __('Akun kamu dinonaktifkan oleh admin.')])->onlyInput('email');
        }

        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        if (! \App\Models\Setting::bool('registration_open')) {
            return redirect()->route('login')->withErrors(['email' => __('Pendaftaran akun baru sedang ditutup. Hubungi admin sekolah.')]);
        }

        return view('auth.register', ['teacherAllowed' => \App\Models\Setting::bool('teacher_registration')]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(\App\Models\Setting::bool('teacher_registration') ? ['guru', 'siswa'] : ['siswa'])],
        ]);
        abort_unless(\App\Models\Setting::bool('registration_open'), 403, __('Pendaftaran akun baru sedang ditutup. Hubungi admin sekolah.'));

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('verification.notice')->withErrors(['email' => __('Akun dibuat, tapi email verifikasi gagal dikirim. Klik "Kirim ulang tautan" beberapa saat lagi.')]);
        }

        return redirect()->route('verification.notice');
    }

    // ---- Verifikasi email

    public function verifyNotice(Request $request)
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('dashboard') : view('auth.verify');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('dashboard')->with('ok', __('Email berhasil diverifikasi. Selamat datang!'));
    }

    public function resendVerification(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['email' => __('Server email sedang bermasalah, coba lagi beberapa saat lagi.')]);
        }

        return back()->with('ok', __('Tautan verifikasi baru sudah dikirim ke :email.', ['email' => $request->user()->email]));
    }

    // ---- Lupa kata sandi

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['email' => __('Server email sedang bermasalah, coba lagi beberapa saat lagi.')])->onlyInput('email');
        }

        // jangan bocorkan apakah email terdaftar
        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => __('Tunggu sebentar sebelum meminta tautan lagi.')])->onlyInput('email');
        }

        return back()->with('ok', __('Jika email terdaftar, tautan atur ulang kata sandi sudah dikirim. Cek kotak masuk / spam.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)]);
            if (! $user->hasVerifiedEmail()) {
                $user->email_verified_at = now(); // pemilik email terbukti lewat tautan
            }
            $user->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __('Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru.')])->onlyInput('email');
        }

        return redirect()->route('login')->with('ok', __('Kata sandi diperbarui. Silakan masuk.'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
