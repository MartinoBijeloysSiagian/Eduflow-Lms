<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\MaterialProgress;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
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

        $teachingClasses = $allClasses->where('user_role', 'teacher')->values();
        $enrolledClasses = $allClasses->where('user_role', 'student')->values();

        $filteredClasses = match ($filter) {
            'teaching' => $teachingClasses,
            'enrolled' => $enrolledClasses,
            default => $allClasses,
        };

        $enrolledClassIds = $enrolledClasses->pluck('id');
        $teachingClassIds = $teachingClasses->pluck('id');
        $classesById = $allClasses->keyBy('id');

        $upcomingDeadlines = $enrolledClassIds->isEmpty()
            ? collect()
            : Assignment::query()
                ->whereIn('class_id', $enrolledClassIds)
                ->with([
                    'submissions' => fn ($query) => $query->where('user_id', $user->id),
                ])
                ->whereNotNull('due_at')
                ->orderBy('due_at')
                ->limit(6)
                ->get()
                ->each(function (Assignment $assignment) use ($classesById): void {
                    $assignment->setRelation('classroom', $classesById->get($assignment->class_id));
                });

        $pendingGradingCount = $teachingClassIds->isEmpty()
            ? 0
            : Submission::query()
                ->whereIn('assignment_id', Assignment::query()->whereIn('class_id', $teachingClassIds)->select('id'))
                ->where('status', 'turned_in')
                ->count();

        $completedMaterialsCount = MaterialProgress::query()
            ->where('user_id', $user->id)
            ->count();

        $avgProgress = $enrolledClasses->count() > 0
            ? (int) round($enrolledClasses->avg('progress_percent'))
            : 0;

        return view('dashboard', [
            'user' => $user,
            'filter' => $filter,
            'classes' => $filteredClasses,
            'teachingCount' => $teachingClasses->count(),
            'enrolledCount' => $enrolledClasses->count(),
            'allCount' => $allClasses->count(),
            'upcomingDeadlines' => $upcomingDeadlines,
            'pendingGradingCount' => $pendingGradingCount,
            'completedMaterialsCount' => $completedMaterialsCount,
            'avgProgress' => $avgProgress,
            'enrolledClasses' => $enrolledClasses,
            'themeOptions' => Classroom::THEME_OPTIONS,
        ]);
    }
}
