@props([
    'themeOptions' => \App\Models\Classroom::THEME_OPTIONS,
])

<div
    x-data="{
        createOpen: {{ $errors->has('name') || $errors->has('subject') || $errors->has('theme_color') ? 'true' : 'false' }},
        joinOpen: {{ $errors->has('code') ? 'true' : 'false' }}
    }"
    @open-create-class.window="createOpen = true; $nextTick(() => window.renderLucideIcons?.())"
    @open-join-class.window="joinOpen = true; $nextTick(() => window.renderLucideIcons?.())"
>
    {{-- Modal Buat Kelas --}}
    <div
        x-show="createOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[2px]"
        @keydown.escape.window="createOpen = false"
    >
        <div
            x-show="createOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            @click.outside="createOpen = false"
            class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200"
        >
            <div class="flex items-start justify-between mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="font-heading font-bold text-lg text-slate-900">Buat Kelas Baru</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Kode akses 7 karakter dibuat otomatis setelah kelas tersimpan.</p>
                </div>
                <button type="button" @click="createOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('classes.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Kelas</label>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        placeholder="Contoh: Pemrograman Web Modern"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori / Mata Pelajaran</label>
                    <input
                        type="text"
                        name="subject"
                        value="{{ old('subject') }}"
                        required
                        placeholder="Contoh: Rekayasa Perangkat Lunak"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi Singkat</label>
                    <textarea
                        name="description"
                        rows="3"
                        placeholder="Ringkasan silabus atau tujuan kelas..."
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                    >{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Aksen Warna Kelas</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($themeOptions as $key => $label)
                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="theme_color"
                                    value="{{ $key }}"
                                    class="peer sr-only"
                                    @checked(old('theme_color', 'indigo') === $key)
                                >
                                <span class="flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 peer-checked:border-[#4F46E5] peer-checked:bg-indigo-50 peer-checked:text-[#4F46E5] transition">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="createOpen = false" class="px-4 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition">
                        Buat Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Gabung Kelas --}}
    <div
        x-show="joinOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[2px]"
        @keydown.escape.window="joinOpen = false"
    >
        <div
            x-show="joinOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            @click.outside="joinOpen = false"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-slate-200"
        >
            <div class="flex items-start justify-between mb-5 pb-4 border-b border-slate-100">
                <div>
                    <h3 class="font-heading font-bold text-lg text-slate-900">Gabung Kelas</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Masukkan kode unik 6–8 karakter dari pengajar Anda.</p>
                </div>
                <button type="button" @click="joinOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('classes.join') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Kelas</label>
                    <input
                        type="text"
                        name="code"
                        value="{{ old('code') }}"
                        required
                        maxlength="10"
                        placeholder="WEB2026"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-center font-mono text-lg font-bold tracking-widest uppercase focus:border-[#4F46E5] focus:ring-2 focus:ring-indigo-500/15 outline-none"
                    >
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="joinOpen = false" class="px-4 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition">
                        Gabung Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
