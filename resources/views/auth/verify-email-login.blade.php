@extends('layouts.guest')

@section('title', 'Verifikasi Kode Email — EduFlow LMS')

@section('content')
<div class="min-h-screen canvas-grid flex items-center justify-center p-6">
    <div class="w-full max-w-md space-y-5">
        <div class="flex items-center justify-center gap-2.5">
            <div class="h-9 w-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center">
                <i data-lucide="layers" class="w-4 h-4"></i>
            </div>
            <span class="font-heading font-bold text-lg text-slate-900">EduFlow LMS</span>
        </div>

        <div class="bento-card rounded-2xl p-6 sm:p-8 space-y-5">
            <div>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-slate-900 mb-3">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Login
                </a>
                <h1 class="font-heading font-bold text-2xl text-slate-900">Verifikasi Kode Email</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Masukkan kode OTP 6 digit yang dikirim ke email Anda, atau klik tautan masuk langsung di dalam email tersebut.
                </p>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs sm:text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($usingLogMailer)
                <div class="rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-800">
                    Mode email lokal aktif (<code class="font-mono">MAIL_MAILER=log</code>). Untuk pengujian lokal, kode OTP &amp; Magic Link dapat dilihat di <code class="font-mono">storage/logs/laravel.log</code>.
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.email.verify.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        required
                        placeholder="nama@eduflow.test"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none"
                    >
                </div>

                <div>
                    <label for="otp" class="block text-xs font-semibold text-slate-700 mb-1.5">Kode OTP (6 Digit)</label>
                    <input
                        id="otp"
                        type="text"
                        name="otp"
                        value="{{ old('otp') }}"
                        required
                        maxlength="6"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        placeholder="000000"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-center font-mono text-2xl font-bold tracking-[0.35em] focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full py-2.5 rounded-xl bg-[#4F46E5] text-white font-semibold text-sm hover:bg-indigo-700 transition-colors duration-150"
                >
                    Verifikasi &amp; Masuk
                </button>
            </form>

            <form method="POST" action="{{ route('login.email.send') }}" class="pt-3 border-t border-slate-100 text-center">
                @csrf
                <input type="hidden" name="email" value="{{ old('email', $email) }}">
                <button type="submit" class="text-xs font-semibold text-[#4F46E5] hover:underline">
                    Kirim ulang kode &amp; tautan masuk
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
