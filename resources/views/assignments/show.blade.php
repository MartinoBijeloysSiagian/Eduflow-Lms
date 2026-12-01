@extends('layouts.app')

@section('title', $assignment->title . ' — ' . $classroom->name)

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('classes.show', [$classroom, 'tab' => 'assignments']) }}" class="font-semibold text-slate-600 hover:text-slate-900 inline-flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> {{ $classroom->name }}
                </a>
                @if ($assignment->topic)
                    <span class="text-slate-300">/</span>
                    <span>{{ $assignment->topic->title }}</span>
                @endif
            </div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-slate-900">{{ $assignment->title }}</h1>
            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                <span class="inline-flex items-center gap-1 tabular-nums">
                    <i data-lucide="award" class="w-3.5 h-3.5 text-[#4F46E5]"></i>
                    Maks {{ $assignment->max_points }} poin
                </span>
                <span>&bull;</span>
                <span class="inline-flex items-center gap-1 {{ $assignment->isPastDue() ? 'text-[#F59E0B] font-semibold' : '' }}">
                    <i data-lucide="calendar-clock" class="w-3.5 h-3.5"></i>
                    {{ $assignment->due_at ? 'Tenggat: ' . $assignment->due_at->translatedFormat('d M Y, H:i') : 'Tanpa batas waktu' }}
                </span>
            </div>
        </div>

        @if ($isTeacher)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('assignments.grade', [$classroom, $assignment]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition">
                    <i data-lucide="columns-2" class="w-4 h-4"></i>
                    Penilaian Split-View
                </a>
                <a href="{{ route('assignments.edit', [$classroom, $assignment]) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50">
                    Edit
                </a>
                <form method="POST" action="{{ route('assignments.destroy', [$classroom, $assignment]) }}" onsubmit="return confirm('Hapus tugas ini beserta semua pengumpulan siswa?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-rose-200 text-rose-600 hover:bg-rose-50">
                        Hapus
                    </button>
                </form>
            </div>
        @endif
    </div>

    {{-- 2-Column Body --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left: Instructions + Comments --}}
        <div class="lg:col-span-7 space-y-5">
            <x-ui.bento-card class="space-y-5">
                <h2 class="font-heading font-bold text-base text-slate-900 border-b border-slate-100 pb-3">Instruksi & Lampiran</h2>

                <div class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">
                    {{ $assignment->instructions ?: 'Tidak ada instruksi tambahan.' }}
                </div>

                @if (count($assignment->attachments ?? []) > 0)
                    <div class="pt-4 border-t border-slate-100 space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Berkas dari Pengajar</p>
                        <x-ui.attachment-list
                            :files="$assignment->attachments"
                            route-name="assignments.attachments.show"
                            :route-params="['classroom' => $classroom, 'assignment' => $assignment]"
                            :storage-service="$storageService"
                        />
                    </div>
                @endif
            </x-ui.bento-card>

            <x-ui.bento-card>
                <x-ui.comments-section
                    :classroom="$classroom"
                    :comments="$assignment->comments"
                    target-type="assignment"
                    :target-id="$assignment->id"
                    :is-teacher="$isTeacher"
                    :teacher-ids="$teacherIds"
                    title="Diskusi Tugas"
                    placeholder="Tanyakan kejelasan instruksi tugas..."
                />
            </x-ui.bento-card>
        </div>

        {{-- Right: Student Submission Zone OR Teacher Stats --}}
        <div class="lg:col-span-5 lg:sticky lg:top-6 space-y-5">
            @if ($isTeacher && $teacherStats)
                <x-ui.bento-card class="space-y-4">
                    <h2 class="font-heading font-bold text-base text-slate-900">Ringkasan Pengumpulan</h2>
                    <div class="grid grid-cols-2 divide-x divide-slate-100 border border-slate-200 rounded-xl bg-slate-50/70 text-center">
                        <div class="p-4">
                            <p class="font-heading font-extrabold text-2xl text-slate-900 tabular-nums">{{ $teacherStats['turned_in'] }}/{{ $teacherStats['total_students'] }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">Mengumpulkan</p>
                        </div>
                        <div class="p-4">
                            <p class="font-heading font-extrabold text-2xl text-[#10B981] tabular-nums">{{ $teacherStats['graded'] }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">Sudah Dinilai</p>
                        </div>
                    </div>
                    @if ($teacherStats['late'] > 0)
                        <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs font-medium text-amber-800 flex items-center gap-2">
                            <i data-lucide="alert-triangle" class="w-4 h-4 text-[#F59E0B] shrink-0"></i>
                            {{ $teacherStats['late'] }} pengumpulan berstatus terlambat.
                        </div>
                    @endif
                    <a href="{{ route('assignments.grade', [$classroom, $assignment]) }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition">
                        <i data-lucide="check-square" class="w-4 h-4"></i>
                        Buka Penilaian Split-View
                    </a>
                </x-ui.bento-card>
            @else
                @php
                    $statusLabel = $submission ? $submission->statusLabel() : 'Belum Dikumpulkan';
                    $statusTone = $submission ? $submission->statusTone() : 'slate';
                    $isLocked = $submission && in_array($submission->status, ['turned_in', 'graded'], true);
                @endphp

                <x-ui.bento-card class="space-y-5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <h2 class="font-heading font-bold text-base text-slate-900">Pengumpulan Anda</h2>
                        <x-ui.badge :tone="$statusTone">{{ $statusLabel }}</x-ui.badge>
                    </div>

                    @if ($submission?->submitted_at)
                        <p class="text-xs text-slate-500">
                            Diserahkan pada {{ $submission->submitted_at->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    @endif

                    @if ($submission && $submission->status === 'graded')
                        <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase tracking-wider text-[#4F46E5]">Nilai Akhir</span>
                                <span class="font-heading font-extrabold text-2xl text-slate-900 tabular-nums">
                                    {{ $submission->score }} <span class="text-sm font-medium text-slate-500">/ {{ $assignment->max_points }}</span>
                                </span>
                            </div>
                            @if ($submission->feedback)
                                <div class="pt-2 border-t border-indigo-200/70">
                                    <p class="text-xs font-semibold text-slate-700 mb-1">Umpan Balik Pengajar:</p>
                                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $submission->feedback }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($submission && count($submission->files ?? []) > 0)
                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Berkas Terunggah</p>
                            <x-ui.attachment-list
                                :files="$submission->files"
                                route-name="submissions.files.show"
                                :route-params="['classroom' => $classroom, 'assignment' => $assignment, 'submission' => $submission]"
                                :storage-service="$storageService"
                            />
                        </div>
                    @endif

                    @if ($isLocked)
                        @if ($submission->private_note)
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Catatan Privat Anda</p>
                                <p class="text-xs sm:text-sm text-slate-700 whitespace-pre-line">{{ $submission->private_note }}</p>
                            </div>
                        @endif

                        @if ($submission->canUnsubmit())
                            <form method="POST" action="{{ route('submissions.unsubmit', [$classroom, $assignment]) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full py-2.5 rounded-xl text-sm font-semibold border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 transition"
                                >
                                    Batalkan Pengiriman
                                </button>
                            </form>
                            <p class="text-[11px] text-center text-slate-400">Dapat dibatalkan untuk revisi sebelum batas waktu berakhir.</p>
                        @endif
                    @else
                        <form
                            method="POST"
                            action="{{ route('submissions.submit', [$classroom, $assignment]) }}"
                            enctype="multipart/form-data"
                            class="space-y-4"
                            x-data="{
                                dragging: false,
                                selectedFiles: [],
                                handleFiles(fileList) {
                                    const dt = new DataTransfer();
                                    const combined = [...this.selectedFiles, ...Array.from(fileList)];
                                    const unique = [];
                                    const seen = new Set();
                                    for (const f of combined) {
                                        const key = f.name + '_' + f.size;
                                        if (!seen.has(key)) {
                                            seen.add(key);
                                            unique.push(f);
                                            dt.items.add(f);
                                        }
                                    }
                                    this.selectedFiles = unique;
                                    this.$refs.fileInput.files = dt.files;
                                },
                                removeSelected(index) {
                                    const dt = new DataTransfer();
                                    this.selectedFiles.splice(index, 1);
                                    for (const f of this.selectedFiles) {
                                        dt.items.add(f);
                                    }
                                    this.$refs.fileInput.files = dt.files;
                                }
                            }"
                        >
                            @csrf

                            @if ($submission && count($submission->files ?? []) > 0)
                                <div class="space-y-1.5">
                                    <p class="text-xs font-medium text-slate-600">Centang untuk menghapus berkas sebelumnya:</p>
                                    @foreach ($submission->files as $index => $existingFile)
                                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs cursor-pointer">
                                            <input type="checkbox" name="remove_files[]" value="{{ $index }}" class="rounded border-slate-300 text-rose-600">
                                            <span class="truncate text-slate-700">{{ $existingFile['name'] ?? 'Berkas' }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Dropzone --}}
                            <div
                                @dragover.prevent="dragging = true"
                                @dragleave.prevent="dragging = false"
                                @drop.prevent="dragging = false; handleFiles($event.dataTransfer.files)"
                                @click="$refs.fileInput.click()"
                                :class="dragging ? 'border-[#4F46E5] bg-indigo-50/70' : 'border-slate-300 bg-slate-50/70 hover:border-slate-400'"
                                class="cursor-pointer rounded-xl border-2 border-dashed p-5 text-center transition"
                            >
                                <input
                                    x-ref="fileInput"
                                    type="file"
                                    name="files[]"
                                    multiple
                                    accept=".pdf,.docx,.zip,.jpg,.jpeg,.png"
                                    class="sr-only"
                                    @change="handleFiles($event.target.files)"
                                >
                                <div class="h-10 w-10 rounded-xl bg-white border border-slate-200 text-slate-600 flex items-center justify-center mx-auto mb-2">
                                    <i data-lucide="upload-cloud" class="w-5 h-5"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-800">Tarik & lepas file di sini</p>
                                <p class="text-xs text-slate-500 mt-1">PDF, DOCX, ZIP, JPG, PNG &bull; Maks 10MB</p>
                            </div>

                            {{-- Selected Files Preview List --}}
                            <template x-if="selectedFiles.length > 0">
                                <div class="space-y-1.5">
                                    <p class="text-xs font-semibold text-slate-600">Siap diserahkan:</p>
                                    <template x-for="(file, idx) in selectedFiles" :key="idx">
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-indigo-200 bg-indigo-50/50 px-3 py-2 text-xs">
                                            <span class="font-medium text-slate-800 truncate" x-text="file.name"></span>
                                            <button type="button" @click="removeSelected(idx)" class="text-rose-600 hover:text-rose-800 font-semibold shrink-0">
                                                Hapus
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Privat ke Pengajar (Opsional)</label>
                                <textarea
                                    name="private_note"
                                    rows="3"
                                    placeholder="Catatan singkat mengenai berkas tugas..."
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none"
                                >{{ old('private_note', $submission?->private_note) }}</textarea>
                            </div>

                            <button
                                type="submit"
                                class="w-full py-2.5 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition"
                            >
                                {{ $assignment->isPastDue() ? 'Serahkan Tugas (Terlambat)' : 'Serahkan Tugas' }}
                            </button>
                        </form>
                    @endif
                </x-ui.bento-card>
            @endif
        </div>
    </div>
</div>
@endsection
