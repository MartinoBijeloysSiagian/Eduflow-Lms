<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinClassroomRequest;
use App\Http\Requests\StoreClassroomRequest;
use App\Models\Assignment;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\MaterialProgress;
use App\Models\Submission;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->string('filter', 'all')->toString();

        $allClasses = $user->classes()
            ->with(['owner'])
            ->withCount(['members', 'materials', 'assignments'])
            ->orderByDesc('class_members.joined_at')
            ->get();

        $progressMap = Classroom::progressMapFor($user, $allClasses);

        $allClasses->each(function (Classroom $classroom) use ($progressMap): void {
            $classroom->setAttribute('user_role', $classroom->pivot->role);
            $classroom->setAttribute('progress_percent', $progressMap[$classroom->id] ?? 0);
        });

        $classes = match ($filter) {
            'teaching' => $allClasses->where('user_role', 'teacher')->values(),
            'enrolled' => $allClasses->where('user_role', 'student')->values(),
            default => $allClasses,
        };

        return view('classes.index', [
            'classes' => $classes,
            'filter' => $filter,
            'allCount' => $allClasses->count(),
            'teachingCount' => $allClasses->where('user_role', 'teacher')->count(),
            'enrolledCount' => $allClasses->where('user_role', 'student')->count(),
            'themeOptions' => Classroom::THEME_OPTIONS,
        ]);
    }

    public function store(StoreClassroomRequest $request): RedirectResponse
    {
        $user = $request->user();

        $classroom = DB::transaction(function () use ($request, $user): Classroom {
            $classroom = Classroom::query()->create([
                'owner_id' => $user->id,
                'name' => $request->string('name')->toString(),
                'subject' => $request->string('subject')->toString(),
                'description' => $request->input('description'),
                'code' => Classroom::generateUniqueCode(),
                'theme_color' => $request->string('theme_color')->toString(),
            ]);

            ClassMember::query()->create([
                'class_id' => $classroom->id,
                'user_id' => $user->id,
                'role' => 'teacher',
                'joined_at' => now(),
            ]);

            return $classroom;
        });

        return redirect()->route('classes.show', $classroom)
            ->with('success', "Kelas \"{$classroom->name}\" berhasil dibuat! Bagikan kode {$classroom->code} kepada peserta.");
    }

    public function join(JoinClassroomRequest $request): RedirectResponse
    {
        $user = $request->user();
        $code = $request->string('code')->toString();

        $classroom = Classroom::query()->where('code', $code)->first();

        if (! $classroom) {
            return back()
                ->withInput()
                ->withErrors(['code' => 'Kode kelas tidak ditemukan. Periksa kembali kode dari pengajar Anda.']);
        }

        if ($user->isMemberOf($classroom)) {
            return back()
                ->withInput()
                ->withErrors(['code' => 'Anda sudah terdaftar di kelas ini.']);
        }

        ClassMember::query()->create([
            'class_id' => $classroom->id,
            'user_id' => $user->id,
            'role' => 'student',
            'joined_at' => now(),
        ]);

        return redirect()->route('classes.show', $classroom)
            ->with('success', "Berhasil bergabung ke kelas \"{$classroom->name}\".");
    }

    public function show(Request $request, Classroom $classroom): View
    {
        $user = $request->user();
        $isTeacher = $user->isTeacherOf($classroom);
        $activeTab = $request->string('tab', 'stream')->toString();

        if (! in_array($activeTab, ['stream', 'materials', 'assignments', 'members'], true)) {
            $activeTab = 'stream';
        }

        $classroom->load([
            'topics',
            'members' => fn ($query) => $query->orderByPivot('role', 'desc')->orderBy('name'),
        ]);

        $membersById = $classroom->members->keyBy('id');
        $classroom->setRelation('owner', $membersById->get($classroom->owner_id) ?? $classroom->owner);

        $allMaterials = $classroom->materials()->get();
        $allAssignments = $classroom->assignments()->get();

        $materialsByTopic = $allMaterials->groupBy('topic_id');
        $assignmentsByTopic = $allAssignments->groupBy('topic_id');
        $topicsById = $classroom->topics->keyBy('id');

        $classroom->topics->each(function (Topic $topic) use ($materialsByTopic, $assignmentsByTopic): void {
            $topic->setRelation('materials', $materialsByTopic->get($topic->id, collect()));
            $topic->setRelation('assignments', $assignmentsByTopic->get($topic->id, collect()));
        });

        $allMaterials->each(function ($material) use ($topicsById, $membersById): void {
            $material->setRelation('topic', $material->topic_id ? $topicsById->get($material->topic_id) : null);
            if ($membersById->has($material->author_id)) {
                $material->setRelation('author', $membersById->get($material->author_id));
            }
        });

        $allAssignments->each(function ($assignment) use ($topicsById): void {
            $assignment->setRelation('topic', $assignment->topic_id ? $topicsById->get($assignment->topic_id) : null);
        });

        $looseMaterials = $materialsByTopic->get(null, collect());

        $completedMaterialIds = $allMaterials->isEmpty()
            ? []
            : MaterialProgress::query()
                ->where('user_id', $user->id)
                ->whereIn('material_id', $allMaterials->pluck('id'))
                ->pluck('material_id')
                ->all();

        $userSubmissions = ($isTeacher || $allAssignments->isEmpty())
            ? collect()
            : Submission::query()
                ->where('user_id', $user->id)
                ->whereIn('assignment_id', $allAssignments->pluck('id'))
                ->get()
                ->keyBy('assignment_id');

        $submissionStats = [];
        if ($isTeacher && $allAssignments->isNotEmpty()) {
            $studentCount = $classroom->members->where('pivot.role', 'student')->count();
            $groupedCounts = Submission::query()
                ->whereIn('assignment_id', $allAssignments->pluck('id'))
                ->whereIn('status', ['turned_in', 'graded'])
                ->groupBy('assignment_id', 'status')
                ->selectRaw('assignment_id, status, COUNT(*) as total')
                ->get()
                ->groupBy('assignment_id');

            foreach ($allAssignments as $assignment) {
                $rows = $groupedCounts->get($assignment->id, collect());
                $turnedIn = (int) $rows->sum('total');
                $graded = (int) ($rows->firstWhere('status', 'graded')->total ?? 0);

                $submissionStats[$assignment->id] = [
                    'turned_in' => $turnedIn,
                    'graded' => $graded,
                    'total_students' => $studentCount,
                ];
            }
        }

        $allClassStreamComments = \App\Models\Comment::query()
            ->where('commentable_type', Classroom::class)
            ->where('commentable_id', $classroom->id)
            ->orderBy('created_at')
            ->get();

        $allClassStreamComments->each(function ($comment) use ($membersById): void {
            if ($membersById->has($comment->user_id)) {
                $comment->setRelation('user', $membersById->get($comment->user_id));
            }
        });

        $repliesByParent = $allClassStreamComments->whereNotNull('parent_id')->groupBy('parent_id');
        $streamComments = $allClassStreamComments
            ->whereNull('parent_id')
            ->sortByDesc('created_at')
            ->values()
            ->each(function ($comment) use ($repliesByParent): void {
                $comment->setRelation('replies', $repliesByParent->get($comment->id, collect())->values());
            });

        $upcomingClassDeadlines = $allAssignments
            ->filter(fn (Assignment $assignment): bool => $assignment->due_at !== null)
            ->sortBy('due_at')
            ->take(5);

        $progressPercent = $allMaterials->isEmpty()
            ? 0
            : (int) min(100, round((count($completedMaterialIds) / $allMaterials->count()) * 100));

        $teacherIds = $classroom->members
            ->where('pivot.role', 'teacher')
            ->pluck('id')
            ->push($classroom->owner_id)
            ->unique()
            ->values()
            ->all();

        return view('classes.show', [
            'classroom' => $classroom,
            'isTeacher' => $isTeacher,
            'activeTab' => $activeTab,
            'looseMaterials' => $looseMaterials,
            'allMaterials' => $allMaterials,
            'allAssignments' => $allAssignments,
            'completedMaterialIds' => $completedMaterialIds,
            'userSubmissions' => $userSubmissions,
            'submissionStats' => $submissionStats,
            'streamComments' => $streamComments,
            'upcomingClassDeadlines' => $upcomingClassDeadlines,
            'progressPercent' => $progressPercent,
            'teacherIds' => $teacherIds,
            'themeOptions' => Classroom::THEME_OPTIONS,
        ]);
    }

    public function update(StoreClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $classroom->update($request->validated());

        return redirect()->route('classes.show', $classroom)
            ->with('success', 'Informasi kelas berhasil diperbarui.');
    }

    public function destroy(Request $request, Classroom $classroom): RedirectResponse
    {
        if ($classroom->owner_id !== $request->user()->id) {
            abort(403, 'Hanya pembuat kelas yang dapat menghapus kelas.');
        }

        $name = $classroom->name;
        $classroom->delete();

        return redirect()->route('dashboard')
            ->with('success', "Kelas \"{$name}\" telah dihapus.");
    }
}
