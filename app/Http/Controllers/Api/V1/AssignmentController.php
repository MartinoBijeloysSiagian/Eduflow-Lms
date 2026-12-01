<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\SubmissionResource;
use App\Http\Resources\UserResource;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Submission;
use App\Models\User;
use App\Services\AttachmentStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function __construct(private readonly AttachmentStorageService $storageService)
    {
    }

    public function show(Request $request, Classroom $classroom, Assignment $assignment): JsonResponse
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $user = $request->user();
        $assignment->load([
            'topic',
            'author',
            'comments.user',
            'comments.replies.user',
            'submissions' => fn ($query) => $query->where('user_id', $user->id),
        ]);

        return response()->json([
            'data' => AssignmentResource::make($assignment),
        ]);
    }

    public function store(StoreAssignmentRequest $request, Classroom $classroom): JsonResponse
    {
        $attachments = $this->storageService->storeUploadedFiles(
            $request->file('attachments', []),
            'assignments/' . $classroom->id,
        );

        $assignment = Assignment::query()->create([
            'class_id' => $classroom->id,
            'topic_id' => $request->input('topic_id') ?: null,
            'author_id' => $request->user()->id,
            'title' => $request->string('title')->toString(),
            'instructions' => $request->input('instructions'),
            'due_at' => $request->input('due_at') ?: null,
            'max_points' => $request->integer('max_points', 100),
            'attachments' => $attachments,
        ]);

        $assignment->load(['topic', 'author']);

        return response()->json([
            'message' => 'Tugas berhasil diterbitkan.',
            'data' => AssignmentResource::make($assignment),
        ], 201);
    }

    public function update(StoreAssignmentRequest $request, Classroom $classroom, Assignment $assignment): JsonResponse
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $attachments = $this->storageService->mergeAndRemove(
            $assignment->attachments ?? [],
            $request->input('remove_attachments', []),
            $request->file('attachments', []),
            'assignments/' . $classroom->id,
        );

        $assignment->update([
            'topic_id' => $request->input('topic_id') ?: null,
            'title' => $request->string('title')->toString(),
            'instructions' => $request->input('instructions'),
            'due_at' => $request->input('due_at') ?: null,
            'max_points' => $request->integer('max_points', 100),
            'attachments' => $attachments,
        ]);

        $assignment->load(['topic', 'author']);

        return response()->json([
            'message' => 'Tugas berhasil diperbarui.',
            'data' => AssignmentResource::make($assignment),
        ]);
    }

    public function destroy(Classroom $classroom, Assignment $assignment): JsonResponse
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $this->storageService->deleteFiles($assignment->attachments ?? []);

        foreach ($assignment->submissions as $submission) {
            $this->storageService->deleteFiles($submission->files ?? []);
        }

        $assignment->delete();

        return response()->json([
            'message' => 'Tugas berhasil dihapus.',
        ]);
    }

    public function submissions(Request $request, Classroom $classroom, Assignment $assignment): JsonResponse
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $statusFilter = $request->string('status', 'all')->toString();
        $students = $classroom->students()->orderBy('name')->get();
        $submissionsByUser = $assignment->submissions()->with(['grader', 'assignment'])->get()->keyBy('user_id');

        $rows = $students->map(function (User $student) use ($submissionsByUser): array {
            /** @var Submission|null $sub */
            $sub = $submissionsByUser->get($student->id);

            return [
                'student' => UserResource::make($student),
                'submission' => $sub ? SubmissionResource::make($sub) : null,
                'status' => $sub ? $sub->status : 'missing',
                'is_late' => (bool) ($sub?->is_late ?? false),
            ];
        });

        $filtered = match ($statusFilter) {
            'turned_in' => $rows->where('status', 'turned_in')->values(),
            'late' => $rows->where('status', 'turned_in')->where('is_late', true)->values(),
            'graded' => $rows->where('status', 'graded')->values(),
            'missing' => $rows->where('status', 'missing')->values(),
            default => $rows->values(),
        };

        return response()->json([
            'assignment' => AssignmentResource::make($assignment),
            'data' => $filtered,
        ]);
    }
}
