<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTopicRequest;
use App\Http\Resources\TopicResource;
use App\Models\Classroom;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;

class TopicController extends Controller
{
    public function store(StoreTopicRequest $request, Classroom $classroom): JsonResponse
    {
        $nextOrder = ((int) $classroom->topics()->max('sort_order')) + 1;

        $topic = $classroom->topics()->create([
            'title' => $request->string('title')->toString(),
            'description' => $request->input('description'),
            'sort_order' => $nextOrder,
        ]);

        return response()->json([
            'message' => 'Topik berhasil ditambahkan.',
            'data' => TopicResource::make($topic),
        ], 201);
    }

    public function update(StoreTopicRequest $request, Classroom $classroom, Topic $topic): JsonResponse
    {
        abort_unless($topic->class_id === $classroom->id, 404);

        $topic->update($request->validated());

        return response()->json([
            'message' => 'Topik berhasil diperbarui.',
            'data' => TopicResource::make($topic->fresh()),
        ]);
    }

    public function destroy(Classroom $classroom, Topic $topic): JsonResponse
    {
        abort_unless($topic->class_id === $classroom->id, 404);

        $topic->delete();

        return response()->json([
            'message' => 'Topik berhasil dihapus.',
        ]);
    }
}
