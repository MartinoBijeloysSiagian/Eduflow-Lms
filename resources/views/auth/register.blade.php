@extends('layouts.guest')

@section('title', 'Daftar — EduFlow LMS')

@section('content')
<div class="min-h-screen grid lg:grid-cols-12">
    {{-- Left Editorial Showcase --}}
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

        <div class="relative z-10 space-y-6 max-w-lg">
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-400">Mulai dalam Satu Menit</p>
            <h1 class="font-heading font-extrabold text-3xl xl:text-4xl leading-tight">
                Buat kelas Anda atau bergabung dengan kode undangan.
            </h1>
            <ul class="space-y-3 text-sm text-slate-300">
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 h-5 w-5 rounded-md bg-slate-800 border border-slate-700 text-[#10B981] flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </span>
                    <span>Materi dikelompokkan per topik dengan pratinjau PDF, gambar, dan embed video.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 h-5 w-5 rounded-md bg-slate-800 border border-slate-700 text-[#10B981] flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </span>
                    <span>Pengumpulan file tugas drag-and-drop dengan penandaan tepat waktu atau terlambat.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="mt-0.5 h-5 w-5 rounded-md bg-slate-800 border border-slate-700 text-[#10B981] flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </span>
                    <span>Koreksi dan beri umpan balik cepat melalui tampilan penilaian split-view.</span>
                </li>
            </ul>
        </div>

        <p class="relative z-10 text-xs text-slate-500">
            EduFlow LMS &mdash; Sistem Manajemen Pembelajaran
        </p>
    </div>

    {{-- Right Register Form --}}
    <div class="lg:col-span-6 canvas-grid flex items-center justify-center p-6 sm:p-10">
        <div class="w-full max-w-md space-y-6">
            <div class="lg:hidden flex items-center gap-2.5">
                <div class="h-9 w-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </div>
                <span class="font-heading font-bold text-lg text-slate-900">EduFlow LMS</span>
            </div>

            <div class="bento-card rounded-2xl p-6 sm:p-8 space-y-5">
                <div>
                    <h2 class="font-heading font-bold text-2xl text-slate-900">Buat Akun Baru</h2>
                    <p class="text-sm text-slate-500 mt-1">Gunakan satu akun untuk mengajar maupun mengikuti kelas.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            autofocus
                            placeholder="Nadia Kusuma"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                        >
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            placeholder="nama@email.com"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="Minimal 8 karakter"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                        >
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            placeholder="Ulangi kata sandi"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full py-2.5 rounded-xl bg-[#4F46E5] text-white font-semibold text-sm hover:bg-indigo-700 transition-colors duration-150"
                    >
                        Daftar
                    </button>
                </form>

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
                    <span>Daftar / Masuk dengan Google</span>
                </a>
            </div>

            <p class="text-center text-sm text-slate-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-[#4F46E5] hover:underline">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
@endsection
