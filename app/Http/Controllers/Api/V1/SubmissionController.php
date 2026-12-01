<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GradeSubmissionRequest;
use App\Http\Requests\SubmitAssignmentRequest;
use App\Http\Resources\SubmissionResource;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Submission;
use App\Services\AttachmentStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SubmissionController extends Controller
{
    public function __construct(private readonly AttachmentStorageService $storageService)
    {
    }

    public function submit(
        SubmitAssignmentRequest $request,
        Classroom $classroom,
        Assignment $assignment,
    ): JsonResponse {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $user = $request->user();
        $submission = Submission::query()->firstOrNew([
            'assignment_id' => $assignment->id,
            'user_id' => $user->id,
        ]);

        if ($submission->status === 'graded') {
            throw ValidationException::withMessages([
                'files' => ['Tugas ini sudah dinilai dan tidak dapat diubah.'],
            ]);
        }

        $mergedFiles = $this->storageService->mergeAndRemove(
            $submission->files ?? [],
            $request->input('remove_files', []),
            $request->file('files', []),
            'submissions/' . $assignment->id . '/' . $user->id,
        );

        if (count($mergedFiles) === 0 && blank($request->input('private_note'))) {
            throw ValidationException::withMessages([
                'files' => ['Unggah minimal satu berkas atau tulis catatan sebelum menyerahkan tugas.'],
            ]);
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
        $submission->load(['assignment', 'user']);

        return response()->json([
            'message' => $isLate ? 'Tugas diserahkan (status: Terlambat).' : 'Tugas berhasil diserahkan tepat waktu.',
            'data' => SubmissionResource::make($submission),
        ]);
    }

    public function unsubmit(Request $request, Classroom $classroom, Assignment $assignment): JsonResponse
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $submission = Submission::query()
            ->where('assignment_id', $assignment->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $submission || ! $submission->canUnsubmit()) {
            throw ValidationException::withMessages([
                'submission' => ['Pengiriman tidak dapat dibatalkan karena sudah melewati tenggat atau sudah dinilai.'],
            ]);
        }

        $submission->update([
            'status' => 'draft',
            'submitted_at' => null,
            'is_late' => false,
        ]);
        $submission->load(['assignment', 'user']);

        return response()->json([
            'message' => 'Pengiriman dibatalkan.',
            'data' => SubmissionResource::make($submission),
        ]);
    }

    public function grade(
        GradeSubmissionRequest $request,
        Classroom $classroom,
        Assignment $assignment,
        Submission $submission,
    ): JsonResponse {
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

        $submission->load(['assignment', 'user', 'grader']);

        return response()->json([
            'message' => 'Nilai dan umpan balik berhasil disimpan.',
            'data' => SubmissionResource::make($submission),
        ]);
    }
}
