@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Tugas' : 'Buat Tugas') . ' — ' . $classroom->name)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('classes.show', [$classroom, 'tab' => 'assignments']) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke {{ $classroom->name }}
        </a>
        <h1 class="font-heading font-extrabold text-2xl text-slate-900 mt-1">
            {{ $isEdit ? 'Edit Tugas' : 'Buat Tugas Baru' }}
        </h1>
    </div>

    <x-ui.bento-card>
        <form
            method="POST"
            action="{{ $isEdit ? route('assignments.update', [$classroom, $assignment]) : route('assignments.store', $classroom) }}"
            enctype="multipart/form-data"
            class="space-y-5"
        >
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Tugas</label>
                <input
                    type="text"
                    name="title"
                    value="{{ old('title', $assignment->title) }}"
                    required
                    placeholder="Contoh: Tugas 1 - Perancangan ERD"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Topik / Modul</label>
                    <select name="topic_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none">
                        <option value="">-- Tanpa Topik --</option>
                        @foreach ($topics as $topic)
                            <option value="{{ $topic->id }}" @selected((string) old('topic_id', $assignment->topic_id) === (string) $topic->id)>
                                {{ $topic->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tenggat Waktu</label>
                    <input
                        type="datetime-local"
                        name="due_at"
                        value="{{ old('due_at', $assignment->due_at?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Poin Maksimal</label>
                    <input
                        type="number"
                        name="max_points"
                        min="1"
                        max="1000"
                        value="{{ old('max_points', $assignment->max_points ?? 100) }}"
                        required
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#4F46E5] outline-none tabular-nums"
                    >
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Instruksi Tugas</label>
                <textarea
                    name="instructions"
                    rows="6"
                    placeholder="Jelaskan instruksi pengerjaan, format berkas yang diharapkan, dan kriteria penilaian..."
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed focus:border-[#4F46E5] outline-none"
                >{{ old('instructions', $assignment->instructions) }}</textarea>
            </div>

            @if ($isEdit && count($assignment->attachments ?? []) > 0)
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Lampiran Soal Saat Ini (centang untuk menghapus)</label>
                    @foreach ($assignment->attachments as $index => $file)
                        <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs cursor-pointer">
                            <input type="checkbox" name="remove_attachments[]" value="{{ $index }}" class="rounded border-slate-300 text-rose-600">
                            <span class="font-medium text-slate-700">{{ $file['name'] ?? 'Berkas' }}</span>
                        </label>
                    @endforeach
                </div>
            @endif

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Lampiran Referensi / Lembar Kerja (Opsional)</label>
                <input
                    type="file"
                    name="attachments[]"
                    multiple
                    accept=".pdf,.docx,.zip,.jpg,.jpeg,.png"
                    class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-slate-200 file:text-xs file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100"
                >
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <a href="{{ route('classes.show', [$classroom, 'tab' => 'assignments']) }}" class="px-4 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#4F46E5] text-white hover:bg-indigo-700 transition">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Tugas' }}
                </button>
            </div>
        </form>
    </x-ui.bento-card>
</div>
@endsection
