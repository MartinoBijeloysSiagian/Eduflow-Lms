@props([
    'classroom',
])

@php
    $isTeacher = ($classroom->user_role ?? null) === 'teacher';
    $progress = (int) ($classroom->progress_percent ?? 0);
@endphp

<a
    href="{{ route('classes.show', $classroom) }}"
    class="group bento-card rounded-2xl overflow-hidden flex flex-col transition-all duration-150 hover:border-slate-300 hover:shadow-md"
>
    {{-- Top 4px Color Accent Bar --}}
    <div class="h-1.5 w-full {{ $classroom->themeBarColorClass() }}"></div>

    {{-- Editorial Tinted Header --}}
    <div class="px-5 pt-4 pb-3.5 border-b editorial-pattern {{ $classroom->themeSoftSurfaceClasses() }}">
        <div class="flex items-center justify-between gap-2 mb-2.5">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-600 truncate">
                {{ $classroom->subject }}
            </span>
            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $isTeacher ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200' }}">
                {{ $isTeacher ? 'Pengajar' : 'Peserta' }}
            </span>
        </div>

        <h3 class="font-heading font-bold text-base text-slate-900 leading-snug line-clamp-1 group-hover:text-[#4F46E5] transition">
            {{ $classroom->name }}
        </h3>
    </div>

    {{-- Card Body --}}
    <div class="p-5 flex-1 flex flex-col justify-between gap-4 bg-white">
        <div class="space-y-3">
            <p class="text-xs sm:text-sm text-slate-600 line-clamp-2 leading-relaxed min-h-[2.5rem]">
                {{ $classroom->description ?: 'Materi terstruktur, pengumpulan tugas, dan forum diskusi kelas.' }}
            </p>

            @if ($classroom->owner)
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <x-ui.avatar :user="$classroom->owner" size="xs" />
                    <span class="truncate">{{ $classroom->owner->name }}</span>
                </div>
            @endif
        </div>

        <div class="space-y-3">
            @if (! $isTeacher)
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="text-slate-500 font-medium">Progres materi</span>
                        <span class="font-semibold tabular-nums text-[#10B981]">{{ $progress }}%</span>
                    </div>
                    <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-[#10B981] transition-all duration-300" style="width: {{ $progress }}%"></div>
                    </div>
                </div>
            @else
                <div class="flex items-center justify-between text-xs bg-slate-50 border border-slate-200/80 px-3 py-1.5 rounded-lg">
                    <span class="text-slate-500 font-medium">Kode kelas</span>
                    <span class="font-mono font-bold tracking-wider text-slate-800">{{ $classroom->code }}</span>
                </div>
            @endif

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 tabular-nums">
                <span class="inline-flex items-center gap-1.5">
                    <i data-lucide="users" class="w-3.5 h-3.5 text-slate-400"></i>
                    {{ $classroom->members_count ?? 0 }} anggota
                </span>
                <span class="inline-flex items-center gap-3">
                    <span class="inline-flex items-center gap-1">
                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-slate-400"></i>
                        {{ $classroom->materials_count ?? 0 }}
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <i data-lucide="clipboard-list" class="w-3.5 h-3.5 text-slate-400"></i>
                        {{ $classroom->assignments_count ?? 0 }}
                    </span>
                </span>
            </div>
        </div>
    </div>
</a>
