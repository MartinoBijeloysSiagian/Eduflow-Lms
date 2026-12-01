@extends('layouts.app')

@section('title', 'Profil Saya — EduFlow LMS')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pengaturan Akun</p>
        <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-900 mt-0.5">Profil Pengguna</h1>
    </div>

    <x-ui.bento-card>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6" x-data="{ previewUrl: null }">
            @csrf
            @method('PUT')

            <div class="flex flex-col sm:flex-row sm:items-center gap-5 pb-6 border-b border-slate-100">
                <div class="relative shrink-0">
                    <template x-if="previewUrl">
                        <img :src="previewUrl" alt="Preview Avatar" class="h-20 w-20 rounded-full object-cover ring-2 ring-slate-200">
                    </template>
                    <template x-if="!previewUrl">
                        <x-ui.avatar :user="$user" size="xl" />
                    </template>
                </div>

                <div class="space-y-2 flex-1">
                    <h2 class="font-heading font-bold text-lg text-slate-900">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500">{{ $user->email }}</p>
                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition">
                            <i data-lucide="camera" class="w-3.5 h-3.5 text-slate-500"></i>
                            <span>Ganti Foto</span>
                            <input
                                type="file"
                                name="avatar"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                                @change="if ($event.target.files[0]) { previewUrl = URL.createObjectURL($event.target.files[0]); }"
                            >
                        </label>
                        @if ($user->avatar_path)
                            <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 cursor-pointer px-2 py-1">
                                <input type="checkbox" name="remove_avatar" value="1" class="rounded border-rose-300 text-rose-600">
                                <span>Hapus foto</span>
                            </label>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-400">Format JPG, PNG, atau WebP maksimal 2 MB.</p>
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                    >
                </div>

                <div>
                    <label for="bio" class="block text-xs font-semibold text-slate-700 mb-1.5">Bio / Bidang Keahlian</label>
                    <textarea
                        id="bio"
                        name="bio"
                        rows="4"
                        placeholder="Tuliskan deskripsi singkat mengenai diri atau minat belajar Anda..."
                        class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                    >{{ old('bio', $user->bio) }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100">
                    Kembali
                </a>
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </x-ui.bento-card>
</div>
@endsection
