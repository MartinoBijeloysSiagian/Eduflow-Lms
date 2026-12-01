@extends('layouts.app')

@section('title', 'Dashboard — EduFlow LMS')

@section('content')
<div class="space-y-6" x-data>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-1">
        <div>
            <p class="text-xs font-medium text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-900 mt-0.5">
                Selamat datang, {{ explode(' ', $user->name)[0] }}
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="$dispatch('open-join-class')"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold bg-white border border-slate-200 text-slate-700 hover:border-slate-300 hover:bg-slate-50 transition"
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

    {{-- Top Bento Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left Bento Card: Progress & KPIs --}}
        <x-ui.bento-card padding="p-0" class="lg:col-span-5 flex flex-col justify-between overflow-hidden">
            <div class="p-5 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Progres Belajar</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="font-heading font-extrabold text-3xl text-slate-900 tabular-nums">{{ $avgProgress }}%</span>
                            <span class="text-xs text-slate-500">rata-rata kelas diikuti</span>
                        </div>
                    </div>
                    <span class="h-9 w-9 rounded-xl bg-emerald-50 text-[#10B981] border border-emerald-200/70 flex items-center justify-center">
                        <i data-lucide="trending-up" class="w-4 h-4"></i>
                    </span>
                </div>

                {{-- Class Progress Bars --}}
                <div class="space-y-3">
                    @forelse ($enrolledClasses->take(3) as $enrolled)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1 gap-2">
                                <a href="{{ route('classes.show', $enrolled) }}" class="font-medium text-slate-700 hover:text-[#4F46E5] truncate">
                                    {{ $enrolled->name }}
                                </a>
                                <span class="font-semibold tabular-nums text-slate-700 shrink-0">{{ $enrolled->progress_percent }}%</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-[#10B981]" style="width: {{ $enrolled->progress_percent }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 py-2">Belum ada kelas yang diikuti sebagai peserta.</p>
                    @endforelse
                </div>
            </div>

            {{-- Hairline Divided KPI Footer --}}
            <div class="grid grid-cols-3 divide-x divide-slate-100 border-t border-slate-100 bg-slate-50/60 text-center">
                <div class="py-3 px-2">
                    <p class="font-heading font-bold text-lg text-slate-900 tabular-nums">{{ $allCount }}</p>
                    <p class="text-[11px] text-slate-500">Total Kelas</p>
                </div>
                <div class="py-3 px-2">
                    <p class="font-heading font-bold text-lg text-[#10B981] tabular-nums">{{ $completedMaterialsCount }}</p>
                    <p class="text-[11px] text-slate-500">Materi Selesai</p>
                </div>
                <div class="py-3 px-2">
                    <p class="font-heading font-bold text-lg text-[#4F46E5] tabular-nums">{{ $pendingGradingCount }}</p>
                    <p class="text-[11px] text-slate-500">Perlu Dinilai</p>
                </div>
            </div>
        </x-ui.bento-card>

        {{-- Right Bento Card: Upcoming Deadlines --}}
        <x-ui.bento-card class="lg:col-span-7 flex flex-col justify-between gap-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jadwal Tugas</p>
                    <h2 class="font-heading font-bold text-lg text-slate-900 mt-0.5">Tenggat Terdekat</h2>
                </div>
                <span class="text-xs font-medium text-slate-400">{{ $upcomingDeadlines->count() }} tugas</span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($upcomingDeadlines->take(4) as $assignment)
                    @php
                        $submission = $assignment->submissions->first();
                        $statusLabel = $submission ? $submission->statusLabel() : 'Belum Dikumpulkan';
                        $tone = $submission ? $submission->statusTone() : ($assignment->isPastDue() ? 'amber' : 'slate');
                    @endphp
                    <a
                        href="{{ route('assignments.show', [$assignment->classroom, $assignment]) }}"
                        class="group py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3 hover:bg-slate-50/70 -mx-2 px-2 rounded-xl transition"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="h-11 w-11 rounded-xl border border-slate-200 bg-slate-50 flex flex-col items-center justify-center shrink-0">
                                <span class="text-[10px] font-bold uppercase text-slate-500 leading-none">{{ $assignment->due_at->translatedFormat('M') }}</span>
                                <span class="font-heading font-extrabold text-sm text-slate-900 tabular-nums mt-0.5 leading-none">{{ $assignment->due_at->format('d') }}</span>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-heading font-semibold text-sm text-slate-900 group-hover:text-[#4F46E5] truncate">
                                    {{ $assignment->title }}
                                </h3>
                                <p class="text-xs text-slate-500 truncate mt-0.5">
                                    {{ $assignment->classroom->name }} &bull; {{ $assignment->due_at->format('H:i') }} WIB
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            <x-ui.badge :tone="$tone">{{ $statusLabel }}</x-ui.badge>
                            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-300 group-hover:text-[#4F46E5] transition"></i>
                        </div>
                    </a>
                @empty
                    <div class="py-10 text-center">
                        <p class="text-sm font-medium text-slate-600">Tidak ada tenggat tugas aktif saat ini.</p>
                        <p class="text-xs text-slate-400 mt-1">Tugas dari kelas yang Anda ikuti akan tampil di sini.</p>
                    </div>
                @endforelse
            </div>
        </x-ui.bento-card>
    </div>

    {{-- Class Grid Section --}}
    <div class="space-y-4 pt-1">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-heading font-bold text-lg text-slate-900">Ruang Kelas</h2>

            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200/80 self-start">
                <a
                    href="{{ route('dashboard', ['filter' => 'all']) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $filter === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Semua ({{ $allCount }})
                </a>
                <a
                    href="{{ route('dashboard', ['filter' => 'teaching']) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $filter === 'teaching' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Kelas yang Diajar ({{ $teachingCount }})
                </a>
                <a
                    href="{{ route('dashboard', ['filter' => 'enrolled']) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $filter === 'enrolled' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Kelas yang Diikuti ({{ $enrolledCount }})
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @forelse ($classes as $classroom)
                <x-ui.class-card :classroom="$classroom" />
            @empty
                <x-ui.bento-card class="md:col-span-2 xl:col-span-3 text-center py-12">
                    <p class="font-heading font-bold text-base text-slate-800">Belum ada kelas pada kategori ini</p>
                    <p class="text-sm text-slate-500 mt-1 mb-5">Buat kelas baru sebagai pengajar atau gabung menggunakan kode kelas.</p>
                    <div class="flex items-center justify-center gap-2.5">
                        <button type="button" @click="$dispatch('open-join-class')" class="px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 bg-white hover:bg-slate-50">
                            Gabung Kelas
                        </button>
                        <button type="button" @click="$dispatch('open-create-class')" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700">
                            Buat Kelas
                        </button>
                    </div>
                </x-ui.bento-card>
            @endforelse
        </div>
    </div>

    <x-ui.class-modals :theme-options="$themeOptions" />
</div>
@endsection
