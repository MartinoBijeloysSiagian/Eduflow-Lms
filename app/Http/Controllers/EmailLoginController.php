<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailLoginController extends Controller
{
    public function __construct(private readonly EmailLoginService $emailLoginService)
    {
    }

    public function sendCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->with('login_mode', 'email_code')
                ->withErrors(['email' => 'Email belum terdaftar di EduFlow. Silakan daftar akun baru atau masuk dengan Google.']);
        }

        $this->emailLoginService->issueFor($user);

        return redirect()->route('login.email.verify', ['email' => $user->email])
            ->with('status', 'Kode OTP 6 digit dan tautan masuk telah dikirim ke email Anda.');
    }

    public function showVerifyForm(Request $request): View
    {
        return view('auth.verify-email-login', [
            'email' => $request->string('email')->toString(),
            'usingLogMailer' => config('mail.default') === 'log',
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->emailLoginService->verifyOtp(
            $validated['email'],
            $validated['otp'],
        );

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Berhasil masuk menggunakan kode verifikasi email.');
    }

    public function verifyMagicLink(Request $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $token = $request->string('token')->toString();

        if ($email === '' || $token === '') {
            return redirect()->route('login')
                ->withErrors(['email' => 'Tautan masuk tidak lengkap.']);
        }

        $user = $this->emailLoginService->verifyMagicToken($email, $token);

        if (! $user) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Tautan masuk tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.']);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Berhasil masuk melalui tautan email.');
    }
}
