@extends('layouts.app')

@section('title', 'Kelas Saya — EduFlow LMS')

@section('content')
<div class="space-y-6" x-data>
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Direktori</p>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-900 mt-0.5">Kelas Saya</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="$dispatch('open-join-class')"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition"
            >
                <i data-lucide="key-round" class="w-4 h-4 text-slate-500"></i>
                Gabung Kelas
            </button>
            <button
                type="button"
                @click="$dispatch('open-create-class')"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition"
            >
                <i data-lucide="plus" class="w-4 h-4"></i>
                Buat Kelas
            </button>
        </div>
    </div>

    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80">
        <a
            href="{{ route('classes.index', ['filter' => 'all']) }}"
            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $filter === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
        >
            Semua ({{ $allCount }})
        </a>
        <a
            href="{{ route('classes.index', ['filter' => 'teaching']) }}"
            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $filter === 'teaching' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
        >
            Kelas yang Diajar ({{ $teachingCount }})
        </a>
        <a
            href="{{ route('classes.index', ['filter' => 'enrolled']) }}"
            class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $filter === 'enrolled' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
        >
            Kelas yang Diikuti ({{ $enrolledCount }})
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse ($classes as $classroom)
            <x-ui.class-card :classroom="$classroom" />
        @empty
            <x-ui.bento-card class="md:col-span-2 xl:col-span-3 text-center py-12">
                <p class="font-heading font-bold text-slate-800">Belum ada kelas pada filter ini</p>
                <p class="text-sm text-slate-500 mt-1">Gunakan tombol Buat Kelas atau Gabung Kelas di kanan atas.</p>
            </x-ui.bento-card>
        @endforelse
    </div>

    <x-ui.class-modals :theme-options="$themeOptions" />
</div>
@endsection
