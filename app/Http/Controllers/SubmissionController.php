<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeSubmissionRequest;
use App\Http\Requests\SubmitAssignmentRequest;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Submission;
use App\Services\AttachmentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function __construct(private readonly AttachmentStorageService $storageService)
    {
    }

    public function submit(
        SubmitAssignmentRequest $request,
        Classroom $classroom,
        Assignment $assignment,
    ): RedirectResponse {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $user = $request->user();
        $submission = Submission::query()->firstOrNew([
            'assignment_id' => $assignment->id,
            'user_id' => $user->id,
        ]);

        if ($submission->status === 'graded') {
            return back()->withErrors(['files' => 'Tugas ini sudah dinilai oleh pengajar dan tidak dapat diubah.']);
        }

        $mergedFiles = $this->storageService->mergeAndRemove(
            $submission->files ?? [],
            $request->input('remove_files', []),
            $request->file('files', []),
            'submissions/' . $assignment->id . '/' . $user->id,
        );

        if (count($mergedFiles) === 0 && blank($request->input('private_note'))) {
            return back()
                ->withInput()
                ->withErrors(['files' => 'Unggah minimal satu berkas atau tulis catatan sebelum menyerahkan tugas.']);
        }

        $now = now();
        $isLate = $assignment->due_at !== null && $now->greaterThan($assignment->due_at);

        $submission->fill([
            'files' => $mergedFiles,
            'private_note' => $request->input('private_note'),
            'status' => 'turned_in',
            'submitted_at' => $now,
            'is_late' => $isLate,
        ]);
        $submission->save();

        $statusText = $isLate ? 'Tugas diserahkan (status: Terlambat).' : 'Tugas berhasil diserahkan tepat waktu!';

        return redirect()->route('assignments.show', [$classroom, $assignment])
            ->with('success', $statusText);
    }

    public function unsubmit(Request $request, Classroom $classroom, Assignment $assignment): RedirectResponse
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $submission = Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $submission || ! $submission->canUnsubmit()) {
            return back()->withErrors(['submission' => 'Pengiriman tidak dapat dibatalkan karena sudah melewati tenggat waktu atau sudah dinilai.']);
        }

        $submission->update([
            'status' => 'draft',
            'submitted_at' => null,
            'is_late' => false,
        ]);

        return redirect()->route('assignments.show', [$classroom, $assignment])
            ->with('success', 'Pengiriman dibatalkan. Anda dapat memperbarui berkas lalu menyerahkan kembali sebelum tenggat.');
    }

    public function grade(
        GradeSubmissionRequest $request,
        Classroom $classroom,
        Assignment $assignment,
        Submission $submission,
    ): RedirectResponse {
        abort_unless(
            $assignment->class_id === $classroom->id && $submission->assignment_id === $assignment->id,
            404,
        );

        $submission->update([
            'score' => $request->integer('score'),
            'feedback' => $request->input('feedback'),
            'status' => 'graded',
            'graded_at' => now(),
            'graded_by' => $request->user()->id,
        ]);

        return redirect()->route('assignments.grade', [
            $classroom,
            $assignment,
            'student' => $submission->user_id,
            'status' => $request->input('status', 'all'),
        ])->with('success', 'Nilai dan umpan balik berhasil disimpan.');
    }

    public function file(
        Request $request,
        Classroom $classroom,
        Assignment $assignment,
        Submission $submission,
        int $index,
    ): BinaryFileResponse|StreamedResponse {
        abort_unless(
            $assignment->class_id === $classroom->id && $submission->assignment_id === $assignment->id,
            404,
        );

        $user = $request->user();
        if ($submission->user_id !== $user->id && ! $user->isTeacherOf($classroom)) {
            abort(403, 'Anda tidak berhak mengakses berkas pengumpulan ini.');
        }

        $files = $submission->files ?? [];
        abort_unless(isset($files[$index]), 404);

        return $this->storageService->serveFile(
            $files[$index],
            $request->boolean('inline'),
        );
    }
}
