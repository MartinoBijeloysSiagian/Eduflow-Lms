@extends('layouts.app')

@section('title', 'Penilaian Split-View: ' . $assignment->title)

@section('content')
<div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <a href="{{ route('assignments.show', [$classroom, $assignment]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Detail Tugas
            </a>
            <h1 class="font-heading font-extrabold text-2xl text-slate-900 mt-1">
                Penilaian: {{ $assignment->title }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $classroom->name }} &bull; Poin maksimal: <span class="font-semibold text-slate-700 tabular-nums">{{ $assignment->max_points }}</span>
            </p>
        </div>

        {{-- Status Filter Segmented Bar --}}
        <div class="flex flex-wrap items-center gap-1 bg-slate-100 border border-slate-200/80 rounded-xl p-1">
            @php
                $filters = [
                    'all' => 'Semua (' . $allRowsCount . ')',
                    'turned_in' => 'Masuk (' . $turnedInCount . ')',
                    'graded' => 'Dinilai (' . $gradedCount . ')',
                    'missing' => 'Belum (' . $missingCount . ')',
                ];
            @endphp
            @foreach ($filters as $fKey => $fLabel)
                <a
                    href="{{ route('assignments.grade', [$classroom, $assignment, 'status' => $fKey]) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $statusFilter === $fKey ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    {{ $fLabel }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Split-View Studio --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Left Panel: Student Roster --}}
        <x-ui.bento-card padding="p-0" class="lg:col-span-5 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Daftar Peserta</span>
                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ $rows->count() }} peserta</span>
            </div>

            <div class="divide-y divide-slate-100 max-h-[72vh] overflow-y-auto">
                @forelse ($rows as $row)
                    @php
                        $student = $row['student'];
                        $sub = $row['submission'];
                        $isSelected = $selectedRow && $selectedRow['student']->id === $student->id;
                        $tone = $sub ? $sub->statusTone() : 'slate';
                        $label = $sub ? $sub->statusLabel() : 'Belum Mengumpulkan';
                    @endphp
                    <a
                        href="{{ route('assignments.grade', [$classroom, $assignment, 'student' => $student->id, 'status' => $statusFilter]) }}"
                        class="flex items-center justify-between gap-3 px-4 py-3 transition {{ $isSelected ? 'bg-indigo-50/75 border-l-4 border-l-[#4F46E5]' : 'hover:bg-slate-50 border-l-4 border-l-transparent' }}"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <x-ui.avatar :user="$student" size="sm" />
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 truncate">{{ $student->name }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $sub?->submitted_at ? $sub->submitted_at->translatedFormat('d M, H:i') : 'Belum ada kiriman' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <x-ui.badge :tone="$tone">{{ $label }}</x-ui.badge>
                            @if ($sub && $sub->status === 'graded')
                                <span class="text-xs font-bold text-[#4F46E5] tabular-nums">{{ $sub->score }}/{{ $assignment->max_points }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="py-12 text-center text-sm text-slate-500">
                        Tidak ada peserta pada filter ini.
                    </div>
                @endforelse
            </div>
        </x-ui.bento-card>

        {{-- Right Panel: Selected Student Submission + Grading Form --}}
        <div class="lg:col-span-7">
            @if ($selectedRow)
                @php
                    $activeStudent = $selectedRow['student'];
                    $activeSub = $selectedRow['submission'];
                @endphp
                <x-ui.bento-card class="space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <x-ui.avatar :user="$activeStudent" size="md" />
                            <div>
                                <h2 class="font-heading font-bold text-lg text-slate-900">{{ $activeStudent->name }}</h2>
                                <p class="text-xs text-slate-500">{{ $activeStudent->email }}</p>
                            </div>
                        </div>

                        <x-ui.badge :tone="$activeSub ? $activeSub->statusTone() : 'slate'">
                            {{ $activeSub ? $activeSub->statusLabel() : 'Belum Mengumpulkan' }}
                        </x-ui.badge>
                    </div>

                    @if ($activeSub)
                        @if ($activeSub->private_note)
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Catatan Privat Peserta</p>
                                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $activeSub->private_note }}</p>
                            </div>
                        @endif

                        {{-- Submitted Files with Inline Preview --}}
                        <div class="space-y-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Berkas Pengumpulan</p>
                            @if (count($activeSub->files ?? []) > 0)
                                <x-ui.attachment-list
                                    :files="$activeSub->files"
                                    route-name="submissions.files.show"
                                    :route-params="['classroom' => $classroom, 'assignment' => $assignment, 'submission' => $activeSub]"
                                    :storage-service="$storageService"
                                />

                                @php
                                    $firstFile = $activeSub->files[0] ?? null;
                                    $firstPreviewable = $firstFile && $storageService->isPreviewable($firstFile['mime_type'] ?? '', $firstFile['name'] ?? '');
                                @endphp
                                @if ($firstPreviewable)
                                    @php
                                        $firstInlineUrl = route('submissions.files.show', [$classroom, $assignment, $activeSub, 0, 'inline' => 1]);
                                        $firstIsPdf = str_contains(strtolower($firstFile['mime_type'] ?? ''), 'pdf') || str_ends_with(strtolower($firstFile['name'] ?? ''), '.pdf');
                                    @endphp
                                    <div class="rounded-xl border border-slate-200 bg-slate-100 p-2">
                                        @if ($firstIsPdf)
                                            <iframe src="{{ $firstInlineUrl }}" class="w-full h-80 rounded-lg bg-white"></iframe>
                                        @else
                                            <img src="{{ $firstInlineUrl }}" alt="{{ $firstFile['name'] }}" class="max-h-80 mx-auto rounded-lg object-contain">
                                        @endif
                                    </div>
                                @endif
                            @else
                                <p class="text-sm text-slate-500 italic">Tidak ada berkas yang diunggah (hanya catatan).</p>
                            @endif
                        </div>

                        {{-- Form Nilai & Feedback --}}
                        <form
                            method="POST"
                            action="{{ route('submissions.grade', [$classroom, $assignment, $activeSub]) }}"
                            class="pt-4 border-t border-slate-100 space-y-4"
                        >
                            @csrf
                            <input type="hidden" name="status" value="{{ $statusFilter }}">

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nilai (0 – {{ $assignment->max_points }})</label>
                                    <input
                                        type="number"
                                        name="score"
                                        min="0"
                                        max="{{ $assignment->max_points }}"
                                        value="{{ old('score', $activeSub->score) }}"
                                        required
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-base font-bold text-[#4F46E5] tabular-nums focus:border-[#4F46E5] outline-none"
                                    >
                                </div>
                                <div class="sm:col-span-2 text-xs text-slate-500 pb-2">
                                    @if ($activeSub->graded_at)
                                        Terakhir dinilai {{ $activeSub->graded_at->diffForHumans() }} oleh {{ $activeSub->grader?->name ?? 'Pengajar' }}.
                                    @else
                                        Masukkan skor lalu simpan untuk mempublikasikan nilai ke peserta.
                                    @endif
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Umpan Balik (Feedback)</label>
                                <textarea
                                    name="feedback"
                                    rows="4"
                                    placeholder="Berikan apresiasi atau saran perbaikan untuk peserta..."
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none"
                                >{{ old('feedback', $activeSub->feedback) }}</textarea>
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold bg-[#10B981] text-white hover:bg-emerald-600 transition"
                                >
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                    Simpan Nilai & Feedback
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="py-12 text-center space-y-1.5">
                            <p class="font-heading font-bold text-slate-700">Peserta belum mengumpulkan tugas</p>
                            <p class="text-xs text-slate-500">Pilih peserta lain di panel kiri untuk memeriksa dan menilai berkas.</p>
                        </div>
                    @endif
                </x-ui.bento-card>
            @else
                <x-ui.bento-card class="text-center py-14">
                    <p class="font-heading font-bold text-slate-700">Belum ada peserta di kelas ini</p>
                </x-ui.bento-card>
            @endif
        </div>
    </div>
</div>
@endsection
