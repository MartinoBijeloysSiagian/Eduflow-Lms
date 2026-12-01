<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\JoinClassroomRequest;
use App\Http\Requests\StoreClassroomRequest;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\ClassroomResource;
use App\Http\Resources\CommentResource;
use App\Http\Resources\MaterialResource;
use App\Http\Resources\TopicResource;
use App\Http\Resources\UserResource;
use App\Models\ClassMember;
use App\Models\Classroom;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassroomController extends Controller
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

        $classes = match ($filter) {
            'teaching' => $allClasses->where('user_role', 'teacher')->values(),
            'enrolled' => $allClasses->where('user_role', 'student')->values(),
            default => $allClasses,
        };

        return response()->json([
            'filter' => $filter,
            'counts' => [
                'all' => $allClasses->count(),
                'teaching' => $allClasses->where('user_role', 'teacher')->count(),
                'enrolled' => $allClasses->where('user_role', 'student')->count(),
            ],
            'data' => ClassroomResource::collection($classes),
        ]);
    }

    public function store(StoreClassroomRequest $request): JsonResponse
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

        $classroom->load('owner')->loadCount(['members', 'materials', 'assignments']);
        $classroom->setAttribute('user_role', 'teacher');

        return response()->json([
            'message' => 'Kelas berhasil dibuat.',
            'data' => ClassroomResource::make($classroom),
        ], 201);
    }

    public function join(JoinClassroomRequest $request): JsonResponse
    {
        $user = $request->user();
        $code = $request->string('code')->toString();

        $classroom = Classroom::query()->where('code', $code)->first();

        if (! $classroom) {
            throw ValidationException::withMessages([
                'code' => ['Kode kelas tidak ditemukan.'],
            ]);
        }

        if ($user->isMemberOf($classroom)) {
            throw ValidationException::withMessages([
                'code' => ['Anda sudah terdaftar di kelas ini.'],
            ]);
        }

        ClassMember::query()->create([
            'class_id' => $classroom->id,
            'user_id' => $user->id,
            'role' => 'student',
            'joined_at' => now(),
        ]);

        $classroom->load('owner')->loadCount(['members', 'materials', 'assignments']);
        $classroom->setAttribute('user_role', 'student');
        $classroom->setAttribute('progress_percent', $classroom->progressPercentageFor($user));

        return response()->json([
            'message' => 'Berhasil bergabung ke kelas.',
            'data' => ClassroomResource::make($classroom),
        ]);
    }

    public function show(Request $request, Classroom $classroom): JsonResponse
    {
        $user = $request->user();

        $classroom->load([
            'owner',
            'topics.materials.author',
            'topics.assignments.submissions' => fn ($query) => $query->where('user_id', $user->id),
            'members' => fn ($query) => $query->orderByPivot('role', 'desc')->orderBy('name'),
        ])->loadCount(['members', 'materials', 'assignments']);

        $looseMaterials = $classroom->materials()->whereNull('topic_id')->with('author')->get();
        $looseAssignments = $classroom->assignments()
            ->whereNull('topic_id')
            ->with(['submissions' => fn ($query) => $query->where('user_id', $user->id)])
            ->get();

        $streamComments = $classroom->comments()->with(['user', 'replies.user'])->get();

        return response()->json([
            'data' => ClassroomResource::make($classroom),
            'topics' => TopicResource::collection($classroom->topics),
            'loose_materials' => MaterialResource::collection($looseMaterials),
            'loose_assignments' => AssignmentResource::collection($looseAssignments),
            'members' => UserResource::collection($classroom->members),
            'stream_comments' => CommentResource::collection($streamComments),
        ]);
    }

    public function update(StoreClassroomRequest $request, Classroom $classroom): JsonResponse
    {
        $classroom->update($request->validated());
        $classroom->load('owner')->loadCount(['members', 'materials', 'assignments']);

        return response()->json([
            'message' => 'Kelas berhasil diperbarui.',
            'data' => ClassroomResource::make($classroom),
        ]);
    }

    public function destroy(Request $request, Classroom $classroom): JsonResponse
    {
        if ($classroom->owner_id !== $request->user()->id) {
            abort(403, 'Hanya pembuat kelas yang dapat menghapus kelas.');
        }

        $classroom->delete();

        return response()->json([
            'message' => 'Kelas berhasil dihapus.',
        ]);
    }
}
