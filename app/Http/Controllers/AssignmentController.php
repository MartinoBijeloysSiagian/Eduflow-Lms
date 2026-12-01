<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssignmentRequest;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Submission;
use App\Models\User;
use App\Services\AttachmentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentController extends Controller
{
    public function __construct(private readonly AttachmentStorageService $storageService)
    {
    }

    public function create(Classroom $classroom): View
    {
        return view('assignments.form', [
            'classroom' => $classroom,
            'assignment' => new Assignment(['max_points' => 100]),
            'topics' => $classroom->topics()->get(),
            'isEdit' => false,
        ]);
    }

    public function store(StoreAssignmentRequest $request, Classroom $classroom): RedirectResponse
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

        return redirect()->route('assignments.show', [$classroom, $assignment])
            ->with('success', 'Tugas baru berhasil diterbitkan.');
    }

    public function show(Request $request, Classroom $classroom, Assignment $assignment): View
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $user = $request->user();
        $isTeacher = $user->isTeacherOf($classroom);
        $assignment->load(['topic', 'author', 'comments.user', 'comments.replies.user']);

        $teacherIds = $classroom->classMembers()
            ->where('role', 'teacher')
            ->pluck('user_id')
            ->push($classroom->owner_id)
            ->unique()
            ->values()
            ->all();

        $submission = $isTeacher ? null : $assignment->submissionFor($user);
        $teacherStats = null;

        if ($isTeacher) {
            $totalStudents = $classroom->students()->count();
            $subs = $assignment->submissions()->get(['status', 'is_late']);

            $teacherStats = [
                'total_students' => $totalStudents,
                'turned_in' => $subs->whereIn('status', ['turned_in', 'graded'])->count(),
                'graded' => $subs->where('status', 'graded')->count(),
                'late' => $subs->where('is_late', true)->count(),
            ];
        }

        return view('assignments.show', [
            'classroom' => $classroom,
            'assignment' => $assignment,
            'isTeacher' => $isTeacher,
            'submission' => $submission,
            'teacherStats' => $teacherStats,
            'teacherIds' => $teacherIds,
            'storageService' => $this->storageService,
        ]);
    }

    public function edit(Classroom $classroom, Assignment $assignment): View
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        return view('assignments.form', [
            'classroom' => $classroom,
            'assignment' => $assignment,
            'topics' => $classroom->topics()->get(),
            'isEdit' => true,
        ]);
    }

    public function update(StoreAssignmentRequest $request, Classroom $classroom, Assignment $assignment): RedirectResponse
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

        return redirect()->route('assignments.show', [$classroom, $assignment])
            ->with('success', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom, Assignment $assignment): RedirectResponse
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $this->storageService->deleteFiles($assignment->attachments ?? []);

        foreach ($assignment->submissions as $submission) {
            $this->storageService->deleteFiles($submission->files ?? []);
        }

        $assignment->delete();

        return redirect()->route('classes.show', [$classroom, 'tab' => 'assignments'])
            ->with('success', 'Tugas berhasil dihapus.');
    }

    public function attachment(
        Request $request,
        Classroom $classroom,
        Assignment $assignment,
        int $index,
    ): BinaryFileResponse|StreamedResponse {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $attachments = $assignment->attachments ?? [];
        abort_unless(isset($attachments[$index]), 404);

        return $this->storageService->serveFile(
            $attachments[$index],
            $request->boolean('inline'),
        );
    }

    public function gradeIndex(Request $request, Classroom $classroom, Assignment $assignment): View
    {
        abort_unless($assignment->class_id === $classroom->id, 404);

        $statusFilter = $request->string('status', 'all')->toString();
        $students = $classroom->students()->orderBy('name')->get();
        $submissionsByUser = $assignment->submissions()->with('grader')->get()->keyBy('user_id');

        $rows = $students->map(function (User $student) use ($submissionsByUser): array {
            /** @var Submission|null $sub */
            $sub = $submissionsByUser->get($student->id);
            $category = 'missing';

            if ($sub && $sub->status === 'graded') {
                $category = 'graded';
            } elseif ($sub && $sub->status === 'turned_in') {
                $category = $sub->is_late ? 'late' : 'turned_in';
            }

            return [
                'student' => $student,
                'submission' => $sub,
                'category' => $category,
            ];
        });

        $filteredRows = match ($statusFilter) {
            'turned_in' => $rows->whereIn('category', ['turned_in', 'late'])->values(),
            'late' => $rows->where('category', 'late')->values(),
            'graded' => $rows->where('category', 'graded')->values(),
            'missing' => $rows->where('category', 'missing')->values(),
            default => $rows->values(),
        };

        $selectedStudentId = $request->integer('student');
        $selectedRow = $filteredRows->first(
            fn (array $row): bool => $row['student']->id === $selectedStudentId,
        );

        if (! $selectedRow) {
            $selectedRow = $filteredRows->first(fn (array $row): bool => $row['submission'] !== null)
                ?? $filteredRows->first();
        }

        return view('assignments.grade', [
            'classroom' => $classroom,
            'assignment' => $assignment,
            'rows' => $filteredRows,
            'allRowsCount' => $rows->count(),
            'turnedInCount' => $rows->whereIn('category', ['turned_in', 'late'])->count(),
            'gradedCount' => $rows->where('category', 'graded')->count(),
            'missingCount' => $rows->where('category', 'missing')->count(),
            'statusFilter' => $statusFilter,
            'selectedRow' => $selectedRow,
            'storageService' => $this->storageService,
        ]);
    }
}
