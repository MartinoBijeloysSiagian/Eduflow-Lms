<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\ClassroomResource;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\MaterialProgress;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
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

        $upcomingDeadlines = Assignment::query()
            ->whereIn('class_id', $enrolledClasses->pluck('id'))
            ->with([
                'classroom',
                'submissions' => fn ($query) => $query->where('user_id', $user->id),
            ])
            ->whereNotNull('due_at')
            ->orderBy('due_at')
            ->limit(6)
            ->get();

        $pendingGradingCount = Submission::query()
            ->whereIn('assignment_id', Assignment::query()->whereIn('class_id', $teachingClasses->pluck('id'))->select('id'))
            ->where('status', 'turned_in')
            ->count();

        $completedMaterialsCount = MaterialProgress::query()
            ->where('user_id', $user->id)
            ->count();

        $avgProgress = $enrolledClasses->count() > 0
            ? (int) round($enrolledClasses->avg('progress_percent'))
            : 0;

        return response()->json([
            'summary' => [
                'all_classes_count' => $allClasses->count(),
                'teaching_count' => $teachingClasses->count(),
                'enrolled_count' => $enrolledClasses->count(),
                'avg_progress_percent' => $avgProgress,
                'completed_materials_count' => $completedMaterialsCount,
                'pending_grading_count' => $pendingGradingCount,
            ],
            'upcoming_deadlines' => AssignmentResource::collection($upcomingDeadlines),
            'classes' => ClassroomResource::collection($filteredClasses),
        ]);
    }
}
