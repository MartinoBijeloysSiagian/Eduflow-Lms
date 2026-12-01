@extends('layouts.app')

@section('title', $classroom->name . ' — EduFlow LMS')

@section('content')
<div
    class="space-y-6"
    x-data="{
        activeTab: @js($activeTab),
        topicModalOpen: false,
        editClassOpen: false,
        copied: false,
        setTab(tab) {
            this.activeTab = tab;
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        },
        copyCode(code) {
            navigator.clipboard?.writeText(code);
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        }
    }"
>
    {{-- Editorial Class Header Card --}}
    <div class="bento-card rounded-2xl overflow-hidden">
        <div class="h-1.5 w-full {{ $classroom->themeBarColorClass() }}"></div>

        <div class="p-5 sm:p-7 editorial-pattern relative">
            <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                <div class="space-y-3 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 font-medium text-slate-500 hover:text-slate-900">
                            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Dashboard
                        </a>
                        <span class="text-slate-300">/</span>
                        <span class="px-2.5 py-0.5 rounded-md font-semibold border {{ $classroom->themeAccentBgClasses() }}">
                            {{ $classroom->subject }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-md font-semibold border {{ $isTeacher ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200' }}">
                            {{ $isTeacher ? 'Pengajar' : 'Peserta' }}
                        </span>
                    </div>

                    <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-900 tracking-tight">
                        {{ $classroom->name }}
                    </h1>

                    @if ($classroom->description)
                        <p class="text-sm text-slate-600 leading-relaxed">{{ $classroom->description }}</p>
                    @endif

                    @if ($classroom->owner)
                        <div class="flex items-center gap-2.5 pt-1">
                            <x-ui.avatar :user="$classroom->owner" size="xs" />
                            <span class="text-xs text-slate-600">
                                Diampu oleh <span class="font-semibold text-slate-900">{{ $classroom->owner->name }}</span>
                            </span>
                        </div>
                    @endif
                </div>

                @if ($isTeacher)
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="topicModalOpen = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition"
                        >
                            <i data-lucide="folder-plus" class="w-3.5 h-3.5 text-slate-500"></i>
                            Topik
                        </button>
                        <a
                            href="{{ route('materials.create', $classroom) }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition"
                        >
                            <i data-lucide="file-plus-2" class="w-3.5 h-3.5 text-slate-500"></i>
                            Materi
                        </a>
                        <a
                            href="{{ route('assignments.create', $classroom) }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition"
                        >
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            Buat Tugas
                        </a>
                        <button
                            type="button"
                            @click="editClassOpen = true"
                            class="p-2 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition"
                            title="Pengaturan Kelas"
                        >
                            <i data-lucide="settings" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Underline Tab Navigation --}}
        <div class="px-5 sm:px-7 border-t border-slate-200/80 bg-white flex items-center gap-6 overflow-x-auto">
            @php
                $tabs = [
                    'stream' => ['label' => 'Aliran & Diskusi', 'icon' => 'message-square'],
                    'materials' => ['label' => 'Materi & Topik', 'icon' => 'book-open'],
                    'assignments' => ['label' => 'Tugas', 'icon' => 'clipboard-list'],
                    'members' => ['label' => 'Anggota (' . $classroom->members->count() . ')', 'icon' => 'users'],
                ];
            @endphp
            @foreach ($tabs as $tabKey => $tabInfo)
                <a
                    href="{{ route('classes.show', [$classroom, 'tab' => $tabKey]) }}"
                    @click.prevent="setTab('{{ $tabKey }}')"
                    :class="activeTab === '{{ $tabKey }}' ? 'border-[#4F46E5] text-[#4F46E5]' : 'border-transparent text-slate-500 hover:text-slate-800'"
                    class="inline-flex items-center gap-2 py-3.5 border-b-2 text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors duration-150"
                >
                    <i data-lucide="{{ $tabInfo['icon'] }}" class="w-4 h-4"></i>
                    {{ $tabInfo['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- 2-Column Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Main Column --}}
        <div class="lg:col-span-8 space-y-5">
            <div x-show="activeTab === 'stream'" @if ($activeTab !== 'stream') x-cloak @endif class="space-y-5">
                @if ($allAssignments->isNotEmpty() || $allMaterials->isNotEmpty())
                    <x-ui.bento-card class="space-y-3.5">
                        <div class="flex items-center justify-between">
                            <h2 class="font-heading font-bold text-sm uppercase tracking-wider text-slate-500">Pembaruan Terbaru</h2>
                            <a href="{{ route('classes.show', [$classroom, 'tab' => 'materials']) }}" @click.prevent="setTab('materials')" class="text-xs font-semibold text-[#4F46E5] hover:underline">
                                Semua materi &rarr;
                            </a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($allMaterials->take(2) as $mat)
                                @php $done = in_array($mat->id, $completedMaterialIds, true); @endphp
                                <a href="{{ route('materials.show', [$classroom, $mat]) }}" class="rounded-xl border border-slate-200 hover:border-slate-300 bg-slate-50/60 hover:bg-white p-3.5 flex items-center gap-3 transition">
                                    <div class="h-9 w-9 rounded-lg {{ $done ? 'bg-emerald-50 text-[#10B981]' : 'bg-indigo-50 text-[#4F46E5]' }} flex items-center justify-center shrink-0">
                                        <i data-lucide="{{ $done ? 'check-circle-2' : 'file-text' }}" class="w-4 h-4"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-medium text-slate-400">Materi</p>
                                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $mat->title }}</p>
                                    </div>
                                </a>
                            @endforeach

                            @foreach ($allAssignments->take(2) as $assign)
                                <a href="{{ route('assignments.show', [$classroom, $assign]) }}" class="rounded-xl border border-slate-200 hover:border-slate-300 bg-slate-50/60 hover:bg-white p-3.5 flex items-center gap-3 transition">
                                    <div class="h-9 w-9 rounded-lg bg-amber-50 text-[#F59E0B] flex items-center justify-center shrink-0">
                                        <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[11px] font-medium text-slate-400">
                                            Tugas {{ $assign->due_at ? '• ' . $assign->due_at->translatedFormat('d M') : '' }}
                                        </p>
                                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $assign->title }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </x-ui.bento-card>
                @endif

                <x-ui.bento-card>
                    <x-ui.comments-section
                        :classroom="$classroom"
                        :comments="$streamComments"
                        target-type="classroom"
                        :target-id="$classroom->id"
                        :is-teacher="$isTeacher"
                        :teacher-ids="$teacherIds"
                        title="Forum Diskusi Kelas"
                        placeholder="Bagikan pengumuman, pertanyaan, atau topik diskusi dengan seluruh kelas..."
                    />
                </x-ui.bento-card>
            </div>

            <div x-show="activeTab === 'materials'" @if ($activeTab !== 'materials') x-cloak @endif class="space-y-5">
                    @foreach ($classroom->topics as $topic)
                        <x-ui.bento-card class="space-y-4">
                            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                                <div>
                                    <h2 class="font-heading font-bold text-base sm:text-lg text-slate-900">{{ $topic->title }}</h2>
                                    @if ($topic->description)
                                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">{{ $topic->description }}</p>
                                    @endif
                                </div>

                                @if ($isTeacher)
                                    <form method="POST" action="{{ route('topics.destroy', [$classroom, $topic]) }}" onsubmit="return confirm('Hapus topik ini? Materi di dalamnya tidak akan terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition" title="Hapus Topik">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="divide-y divide-slate-100">
                                @forelse ($topic->materials as $material)
                                    @php $completed = in_array($material->id, $completedMaterialIds, true); @endphp
                                    <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                        <a href="{{ route('materials.show', [$classroom, $material]) }}" class="flex items-center gap-3 min-w-0 flex-1 group">
                                            <div class="h-9 w-9 rounded-lg {{ $completed ? 'bg-emerald-50 text-[#10B981]' : 'bg-indigo-50 text-[#4F46E5]' }} flex items-center justify-center shrink-0">
                                                <i data-lucide="{{ $completed ? 'check-circle-2' : 'book-open' }}" class="w-4 h-4"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <h3 class="font-heading font-semibold text-sm text-slate-900 group-hover:text-[#4F46E5] truncate">{{ $material->title }}</h3>
                                                <p class="text-xs text-slate-500">
                                                    {{ $material->created_at->translatedFormat('d M Y') }}
                                                    @if ($material->youtube_url)
                                                        &bull; Video YouTube
                                                    @endif
                                                    @if (count($material->attachments ?? []) > 0)
                                                        &bull; {{ count($material->attachments) }} lampiran
                                                    @endif
                                                </p>
                                            </div>
                                        </a>

                                        <div class="flex items-center gap-2 shrink-0">
                                            @if ($completed)
                                                <x-ui.badge tone="emerald">Sudah Dipelajari</x-ui.badge>
                                            @endif
                                            <a href="{{ route('materials.show', [$classroom, $material]) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 text-slate-700 hover:bg-slate-50 transition">
                                                Buka
                                            </a>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic py-2">Belum ada materi pada topik ini.</p>
                                @endforelse

                                @foreach ($topic->assignments as $assignment)
                                    @php $sub = $userSubmissions->get($assignment->id); @endphp
                                    <a href="{{ route('assignments.show', [$classroom, $assignment]) }}" class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3 group">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="h-9 w-9 rounded-lg bg-amber-50 text-[#F59E0B] flex items-center justify-center shrink-0">
                                                <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <h3 class="font-heading font-semibold text-sm text-slate-900 group-hover:text-[#4F46E5] truncate">{{ $assignment->title }}</h3>
                                                <p class="text-xs text-slate-500">
                                                    Tugas &bull; {{ $assignment->due_at ? 'Tenggat ' . $assignment->due_at->translatedFormat('d M Y, H:i') : 'Tanpa tenggat' }}
                                                </p>
                                            </div>
                                        </div>
                                        @if (! $isTeacher)
                                            <x-ui.badge :tone="$sub ? $sub->statusTone() : 'slate'">
                                                {{ $sub ? $sub->statusLabel() : 'Belum Dikumpulkan' }}
                                            </x-ui.badge>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </x-ui.bento-card>
                    @endforeach

                    @if ($looseMaterials->isNotEmpty())
                        <x-ui.bento-card class="space-y-3">
                            <h2 class="font-heading font-bold text-base text-slate-900">Materi Umum</h2>
                            <div class="divide-y divide-slate-100">
                                @foreach ($looseMaterials as $material)
                                    @php $completed = in_array($material->id, $completedMaterialIds, true); @endphp
                                    <a href="{{ route('materials.show', [$classroom, $material]) }}" class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3 group">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="h-9 w-9 rounded-lg {{ $completed ? 'bg-emerald-50 text-[#10B981]' : 'bg-indigo-50 text-[#4F46E5]' }} flex items-center justify-center shrink-0">
                                                <i data-lucide="{{ $completed ? 'check-circle-2' : 'file-text' }}" class="w-4 h-4"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <h3 class="font-heading font-semibold text-sm text-slate-900 group-hover:text-[#4F46E5] truncate">{{ $material->title }}</h3>
                                                <p class="text-xs text-slate-500">{{ $material->created_at->translatedFormat('d M Y') }}</p>
                                            </div>
                                        </div>
                                        @if ($completed)
                                            <x-ui.badge tone="emerald">Sudah Dipelajari</x-ui.badge>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </x-ui.bento-card>
                    @endif

                    @if ($classroom->topics->isEmpty() && $looseMaterials->isEmpty())
                        <x-ui.bento-card class="text-center py-12">
                            <p class="font-heading font-bold text-slate-800">Belum ada materi pembelajaran</p>
                            <p class="text-sm text-slate-500 mt-1">
                                {{ $isTeacher ? 'Mulai dengan membuat topik atau menambahkan materi pertama.' : 'Pengajar belum mempublikasikan materi di kelas ini.' }}
                            </p>
                        </x-ui.bento-card>
                    @endif
            </div>

            <div x-show="activeTab === 'assignments'" @if ($activeTab !== 'assignments') x-cloak @endif class="space-y-3.5">
                    @forelse ($allAssignments as $assignment)
                        @php
                            $sub = $userSubmissions->get($assignment->id);
                            $stats = $submissionStats[$assignment->id] ?? null;
                        @endphp
                        <x-ui.bento-card class="hover:border-slate-300 transition">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        @if ($assignment->topic)
                                            <span class="font-semibold text-slate-700">{{ $assignment->topic->title }}</span>
                                            <span>&bull;</span>
                                        @endif
                                        <span class="tabular-nums">Maks {{ $assignment->max_points }} poin</span>
                                    </div>

                                    <a href="{{ route('assignments.show', [$classroom, $assignment]) }}" class="block font-heading font-bold text-base sm:text-lg text-slate-900 hover:text-[#4F46E5] transition">
                                        {{ $assignment->title }}
                                    </a>

                                    <p class="text-xs {{ $assignment->isPastDue() ? 'text-[#F59E0B] font-semibold' : 'text-slate-500' }} flex items-center gap-1.5">
                                        <i data-lucide="calendar-clock" class="w-3.5 h-3.5"></i>
                                        {{ $assignment->due_at ? 'Tenggat: ' . $assignment->due_at->translatedFormat('d M Y, H:i') : 'Tanpa batas waktu' }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if ($isTeacher && $stats)
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 tabular-nums">
                                            {{ $stats['turned_in'] }}/{{ $stats['total_students'] }} masuk
                                        </span>
                                        <a href="{{ route('assignments.grade', [$classroom, $assignment]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition">
                                            <i data-lucide="check-square" class="w-3.5 h-3.5"></i>
                                            Nilai Split-View
                                        </a>
                                    @else
                                        <x-ui.badge :tone="$sub ? $sub->statusTone() : 'slate'">
                                            {{ $sub ? $sub->statusLabel() : 'Belum Dikumpulkan' }}
                                        </x-ui.badge>
                                        @if ($sub && $sub->status === 'graded')
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-[#4F46E5] tabular-nums">
                                                {{ $sub->score }}/{{ $assignment->max_points }}
                                            </span>
                                        @endif
                                        <a href="{{ route('assignments.show', [$classroom, $assignment]) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition">
                                            Buka
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </x-ui.bento-card>
                    @empty
                        <x-ui.bento-card class="text-center py-12">
                            <p class="font-heading font-bold text-slate-800">Belum ada tugas</p>
                            <p class="text-sm text-slate-500 mt-1">
                                {{ $isTeacher ? 'Buat tugas pertama agar siswa dapat mengumpulkan pekerjaan.' : 'Belum ada tugas yang diberikan pada kelas ini.' }}
                            </p>
                        </x-ui.bento-card>
                    @endforelse
            </div>

            <div x-show="activeTab === 'members'" @if ($activeTab !== 'members') x-cloak @endif>
                <x-ui.bento-card class="space-y-4">
                    <h2 class="font-heading font-bold text-base text-slate-900">Pengajar & Peserta Kelas</h2>
                    <div class="divide-y divide-slate-100">
                        @foreach ($classroom->members as $member)
                            @php $memberIsTeacher = $member->pivot->role === 'teacher'; @endphp
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-ui.avatar :user="$member" size="sm" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $member->name }}</p>
                                        <p class="text-xs text-slate-500 truncate">{{ $member->email }}</p>
                                    </div>
                                </div>
                                <x-ui.badge :tone="$memberIsTeacher ? 'indigo' : 'emerald'">
                                    {{ $memberIsTeacher ? 'Pengajar' : 'Peserta' }}
                                </x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                </x-ui.bento-card>
            </div>
        </div>

        {{-- Right Sticky Sidebar --}}
        <aside class="lg:col-span-4 space-y-4 lg:sticky lg:top-6">
            {{-- Kode Kelas + 1-Click Copy --}}
            <x-ui.bento-card class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kode Kelas</span>
                    <span x-show="copied" x-transition class="text-xs font-semibold text-[#10B981]">Tersalin</span>
                </div>
                <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                    <span class="font-mono font-bold text-lg tracking-widest text-slate-900">{{ $classroom->code }}</span>
                    <button
                        type="button"
                        @click="copyCode('{{ $classroom->code }}')"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:border-slate-300 transition"
                    >
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        Salin
                    </button>
                </div>
            </x-ui.bento-card>

            {{-- Progres Belajar / Statistik Pengajar --}}
            <x-ui.bento-card class="space-y-3">
                @if (! $isTeacher)
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Progres Materi</span>
                        <span class="text-sm font-bold text-[#10B981] tabular-nums">{{ $progressPercent }}%</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-[#10B981]" style="width: {{ $progressPercent }}%"></div>
                    </div>
                    <p class="text-xs text-slate-500">
                        {{ count($completedMaterialIds) }} dari {{ $allMaterials->count() }} materi selesai dipelajari.
                    </p>
                @else
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Ringkasan Kelas</span>
                    <div class="grid grid-cols-3 divide-x divide-slate-100 border border-slate-100 rounded-xl bg-slate-50/60 text-center">
                        <div class="py-2.5">
                            <p class="font-heading font-bold text-base text-slate-900 tabular-nums">{{ $classroom->members->count() }}</p>
                            <p class="text-[11px] text-slate-500">Anggota</p>
                        </div>
                        <div class="py-2.5">
                            <p class="font-heading font-bold text-base text-[#4F46E5] tabular-nums">{{ $allMaterials->count() }}</p>
                            <p class="text-[11px] text-slate-500">Materi</p>
                        </div>
                        <div class="py-2.5">
                            <p class="font-heading font-bold text-base text-[#F59E0B] tabular-nums">{{ $allAssignments->count() }}</p>
                            <p class="text-[11px] text-slate-500">Tugas</p>
                        </div>
                    </div>
                @endif
            </x-ui.bento-card>

            {{-- Kalender Mini Tenggat --}}
            <x-ui.bento-card class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kalender Tenggat</span>
                    <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($upcomingClassDeadlines as $deadline)
                        <a href="{{ route('assignments.show', [$classroom, $deadline]) }}" class="py-2.5 first:pt-0 last:pb-0 flex items-center gap-3 group">
                            <div class="h-10 w-10 rounded-lg bg-slate-50 border border-slate-200 flex flex-col items-center justify-center shrink-0">
                                <span class="text-[9px] font-bold uppercase text-slate-500 leading-none">{{ $deadline->due_at->translatedFormat('M') }}</span>
                                <span class="font-heading font-extrabold text-xs text-slate-900 tabular-nums mt-0.5 leading-none">{{ $deadline->due_at->format('d') }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-800 group-hover:text-[#4F46E5] truncate">{{ $deadline->title }}</p>
                                <p class="text-[11px] {{ $deadline->isPastDue() ? 'text-[#F59E0B] font-medium' : 'text-slate-500' }}">
                                    {{ $deadline->due_at->format('H:i') }} WIB
                                </p>
                            </div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500">Tidak ada jadwal tenggat aktif.</p>
                    @endforelse
                </div>
            </x-ui.bento-card>

            {{-- Ringkasan Anggota --}}
            <x-ui.bento-card class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Anggota ({{ $classroom->members->count() }})</span>
                    <a href="{{ route('classes.show', [$classroom, 'tab' => 'members']) }}" @click.prevent="setTab('members')" class="text-xs font-semibold text-[#4F46E5] hover:underline">Lihat semua</a>
                </div>
                <div class="flex -space-x-2 overflow-hidden py-0.5">
                    @foreach ($classroom->members->take(8) as $member)
                        <x-ui.avatar :user="$member" size="sm" title="{{ $member->name }}" />
                    @endforeach
                </div>
            </x-ui.bento-card>
        </aside>
    </div>

    {{-- Modal Tambah Topik & Edit Kelas --}}
    @if ($isTeacher)
        <div
            x-show="topicModalOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[2px]"
            @keydown.escape.window="topicModalOpen = false"
        >
            <div
                x-show="topicModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                @click.outside="topicModalOpen = false"
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-slate-200"
            >
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <h3 class="font-heading font-bold text-base text-slate-900">Tambah Topik / Modul</h3>
                    <button type="button" @click="topicModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('topics.store', $classroom) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Topik</label>
                        <input type="text" name="title" required placeholder="Contoh: Modul 3: REST API & Auth" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi (Opsional)</label>
                        <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="topicModalOpen = false" class="px-4 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-100">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div
            x-show="editClassOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-[2px]"
            @keydown.escape.window="editClassOpen = false"
        >
            <div
                x-show="editClassOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                @click.outside="editClassOpen = false"
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl border border-slate-200"
            >
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <h3 class="font-heading font-bold text-base text-slate-900">Pengaturan Kelas</h3>
                    <button type="button" @click="editClassOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('classes.update', $classroom) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelas</label>
                        <input type="text" name="name" value="{{ old('name', $classroom->name) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mata Pelajaran</label>
                        <input type="text" name="subject" value="{{ old('subject', $classroom->subject) }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi</label>
                        <textarea name="description" rows="3" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">{{ old('description', $classroom->description) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Aksen Warna</label>
                        <select name="theme_color" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm">
                            @foreach ($themeOptions as $key => $label)
                                <option value="{{ $key }}" @selected($classroom->theme_color === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                        @if ($classroom->owner_id === auth()->id())
                            <button type="submit" form="delete-class-form" onclick="return confirm('Yakin ingin menghapus kelas ini beserta semua materi dan tugas?')" class="text-xs font-semibold text-rose-600 hover:underline">
                                Hapus Kelas
                            </button>
                        @else
                            <span></span>
                        @endif
                        <div class="flex gap-2">
                            <button type="button" @click="editClassOpen = false" class="px-4 py-2 rounded-xl text-sm text-slate-600 hover:bg-slate-100">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700">Simpan</button>
                        </div>
                    </div>
                </form>
                @if ($classroom->owner_id === auth()->id())
                    <form id="delete-class-form" method="POST" action="{{ route('classes.destroy', $classroom) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
