@extends('layouts.app')

@section('title', $material->title . ' — ' . $classroom->name)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('classes.show', [$classroom, 'tab' => 'materials']) }}" class="font-semibold text-slate-600 hover:text-slate-900 inline-flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> {{ $classroom->name }}
                </a>
                @if ($material->topic)
                    <span class="text-slate-300">/</span>
                    <span>{{ $material->topic->title }}</span>
                @endif
            </div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-900">{{ $material->title }}</h1>
            <p class="text-xs text-slate-500">
                Oleh <span class="font-semibold text-slate-700">{{ $material->author?->name }}</span> &bull; {{ $material->created_at->translatedFormat('d M Y, H:i') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <form method="POST" action="{{ route('materials.toggle-progress', [$classroom, $material]) }}">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition {{ $isCompleted ? 'bg-[#10B981] text-white hover:bg-emerald-600' : 'bg-white border border-slate-200 text-slate-700 hover:border-[#10B981] hover:text-[#10B981]' }}"
                >
                    <i data-lucide="{{ $isCompleted ? 'check-circle-2' : 'circle' }}" class="w-4 h-4"></i>
                    {{ $isCompleted ? 'Sudah Dipelajari' : 'Tandai Sudah Dipelajari' }}
                </button>
            </form>

            @if ($isTeacher)
                <a href="{{ route('materials.edit', [$classroom, $material]) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">
                    Edit
                </a>
                <form method="POST" action="{{ route('materials.destroy', [$classroom, $material]) }}" onsubmit="return confirm('Hapus materi ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-rose-200 text-rose-600 hover:bg-rose-50">
                        Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Progress Bar Strip --}}
    <div class="bento-card rounded-xl px-4 py-3 flex items-center justify-between gap-4">
        <span class="text-xs font-medium text-slate-600">Progres materi kelas</span>
        <div class="flex items-center gap-3 w-44 sm:w-64">
            <div class="h-1.5 flex-1 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full bg-[#10B981]" style="width: {{ $progressPercent }}%"></div>
            </div>
            <span class="text-xs font-bold text-[#10B981] tabular-nums">{{ $progressPercent }}%</span>
        </div>
    </div>

    {{-- Material Content --}}
    <x-ui.bento-card class="space-y-6">
        @if ($material->youtubeEmbedUrl())
            <div class="aspect-video w-full rounded-xl overflow-hidden bg-slate-900 border border-slate-200">
                <iframe
                    src="{{ $material->youtubeEmbedUrl() }}"
                    title="{{ $material->title }}"
                    class="w-full h-full"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen
                ></iframe>
            </div>
        @endif

        @if ($material->content)
            <div class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">{{ $material->content }}</div>
        @endif

        @if ($material->external_url)
            <a
                href="{{ $material->external_url }}"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:border-[#4F46E5] px-4 py-3 transition"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="h-8 w-8 rounded-lg bg-indigo-50 text-[#4F46E5] flex items-center justify-center shrink-0">
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-900">Tautan Referensi Eksternal</p>
                        <p class="text-xs text-slate-500 truncate">{{ $material->external_url }}</p>
                    </div>
                </div>
                <span class="text-xs font-semibold text-[#4F46E5] shrink-0">Buka &rarr;</span>
            </a>
        @endif

        @if (count($material->attachments ?? []) > 0)
            <div class="space-y-2.5 pt-4 border-t border-slate-100">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Berkas Lampiran</h2>
                <x-ui.attachment-list
                    :files="$material->attachments"
                    route-name="materials.attachments.show"
                    :route-params="['classroom' => $classroom, 'material' => $material]"
                    :storage-service="$storageService"
                />
            </div>
        @endif
    </x-ui.bento-card>

    {{-- Komentar Materi --}}
    <x-ui.bento-card>
        <x-ui.comments-section
            :classroom="$classroom"
            :comments="$material->comments"
            target-type="material"
            :target-id="$material->id"
            :is-teacher="$isTeacher"
            :teacher-ids="$teacherIds"
            title="Diskusi Materi"
            placeholder="Ajukan pertanyaan atau catatan terkait materi ini..."
        />
    </x-ui.bento-card>
</div>
@endsection
