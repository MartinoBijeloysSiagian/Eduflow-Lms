@extends('layouts.guest')

@section('title', 'Masuk — EduFlow LMS')

@section('content')
<div class="min-h-screen grid lg:grid-cols-12">
    {{-- Left Editorial Workspace Showcase --}}
    <div class="hidden lg:flex lg:col-span-6 flex-col justify-between p-12 bg-[#0F172A] text-white relative overflow-hidden">
        <div
            class="pointer-events-none absolute inset-0 opacity-20"
            style="background-image: linear-gradient(to right, #334155 1px, transparent 1px), linear-gradient(to bottom, #334155 1px, transparent 1px); background-size: 36px 36px;"
        ></div>

        <div class="relative z-10 flex items-center gap-3">
            <div class="h-9 w-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center">
                <i data-lucide="layers" class="w-4 h-4"></i>
            </div>
            <span class="font-heading font-bold text-lg tracking-tight">EduFlow LMS</span>
        </div>

        <div class="relative z-10 space-y-4 max-w-lg">
            <p class="text-xs font-semibold uppercase tracking-widest text-indigo-400">Blended Learning Workspace</p>
            <h1 class="font-heading font-extrabold text-3xl xl:text-4xl leading-tight text-white">
                Ruang kelas terstruktur untuk materi, tugas, dan penilaian.
            </h1>
            <p class="text-sm text-slate-300 leading-relaxed">
                Satu akun dapat berperan sebagai pengajar maupun peserta di kelas berbeda. Tanpa distraksi, fokus pada alur belajar yang jelas.
            </p>
        </div>

        <p class="relative z-10 text-xs text-slate-500">
            EduFlow LMS &mdash; Sistem Manajemen Pembelajaran
        </p>
    </div>

    {{-- Right Login Form Panel --}}
    <div class="lg:col-span-6 canvas-grid flex items-center justify-center p-6 sm:p-10">
        <div
            class="w-full max-w-md space-y-6"
            x-data="{
                mode: @js(session('login_mode', old('login_mode', 'password'))),
                email: @js(old('email', '')),
                password: ''
            }"
        >
            <div class="lg:hidden flex items-center gap-2.5">
                <div class="h-9 w-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </div>
                <span class="font-heading font-bold text-lg text-slate-900">EduFlow LMS</span>
            </div>

            <div class="bento-card rounded-2xl p-6 sm:p-8 space-y-5">
                <div>
                    <h2 class="font-heading font-bold text-2xl text-slate-900">Masuk ke Akun</h2>
                    <p class="text-sm text-slate-500 mt-1">Pilih metode masuk dengan kata sandi, kode email, atau Google.</p>
                </div>

                {{-- Mode Switcher --}}
                <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80">
                    <button
                        type="button"
                        @click="mode = 'password'"
                        :class="mode === 'password' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="py-2 px-3 rounded-lg text-xs font-semibold transition-colors duration-150"
                    >
                        Kata Sandi
                    </button>
                    <button
                        type="button"
                        @click="mode = 'email_code'"
                        :class="mode === 'email_code' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                        class="py-2 px-3 rounded-lg text-xs font-semibold transition-colors duration-150"
                    >
                        Kode / Link Email
                    </button>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- Password Login Form --}}
                <form x-show="mode === 'password'" method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            x-model="email"
                            required
                            autofocus
                            placeholder="nama@eduflow.test"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            x-model="password"
                            required
                            placeholder="••••••••"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                        >
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#4F46E5] focus:ring-[#4F46E5]">
                            <span>Ingat sesi masuk</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#4F46E5] text-white font-semibold text-sm hover:bg-indigo-700 transition-colors duration-150"
                    >
                        Masuk
                    </button>
                </form>

                {{-- Passwordless Email OTP / Magic Link Form --}}
                <form x-show="mode === 'email_code'" x-cloak method="POST" action="{{ route('login.email.send') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email_code_input" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email Terdaftar</label>
                        <input
                            id="email_code_input"
                            type="email"
                            name="email"
                            x-model="email"
                            required
                            placeholder="nama@eduflow.test"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                        >
                        <p class="text-[11px] text-slate-500 mt-1.5">
                            Kami akan mengirim kode OTP 6 digit dan tautan masuk langsung (*Magic Link*) ke email Anda.
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#4F46E5] text-white font-semibold text-sm hover:bg-indigo-700 transition-colors duration-150"
                    >
                        Kirim Kode & Link Masuk
                    </button>

                    <p class="text-center text-xs text-slate-500">
                        Sudah menerima kode OTP?
                        <a href="{{ route('login.email.verify') }}" class="font-semibold text-[#4F46E5] hover:underline">Masukkan kode di sini</a>
                    </p>
                </form>

                {{-- Divider + Google OAuth Button --}}
                <div class="relative flex items-center py-1">
                    <div class="flex-grow border-t border-slate-200"></div>
                    <span class="mx-3 shrink text-[11px] font-semibold uppercase tracking-wider text-slate-400">atau</span>
                    <div class="flex-grow border-t border-slate-200"></div>
                </div>

                <a
                    href="{{ route('auth.google.redirect') }}"
                    class="w-full inline-flex items-center justify-center gap-2.5 py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 text-sm font-semibold text-slate-700 transition-colors duration-150"
                >
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                    </svg>
                    <span>Masuk dengan Google</span>
                </a>

                {{-- Demo Switcher --}}
                <div class="pt-4 border-t border-slate-100 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akun Demo</span>
                        <span class="text-[11px] text-slate-400">Kata sandi: <code class="font-mono text-slate-600">password</code></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="email = 'budi@eduflow.test'; password = 'password'"
                            class="text-left rounded-xl border border-slate-200 hover:border-[#4F46E5] hover:bg-indigo-50/40 px-3 py-2 transition-colors duration-150"
                        >
                            <p class="text-xs font-semibold text-slate-800">Budi Santoso</p>
                            <p class="text-[11px] text-slate-500 truncate">Pengajar & Peserta</p>
                        </button>
                        <button
                            type="button"
                            @click="email = 'sari@eduflow.test'; password = 'password'"
                            class="text-left rounded-xl border border-slate-200 hover:border-[#10B981] hover:bg-emerald-50/40 px-3 py-2 transition-colors duration-150"
                        >
                            <p class="text-xs font-semibold text-slate-800">Sari Wulandari</p>
                            <p class="text-[11px] text-slate-500 truncate">Peserta & Pengajar</p>
                        </button>
                    </div>
                </div>
            </div>

            <p class="text-center text-sm text-slate-600">
                Belum memiliki akun?
                <a href="{{ route('register') }}" class="font-semibold text-[#4F46E5] hover:underline">Daftar baru</a>
            </p>
        </div>
    </div>
</div>
@endsection
