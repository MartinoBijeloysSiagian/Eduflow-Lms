<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaterialRequest;
use App\Http\Resources\MaterialResource;
use App\Models\Classroom;
use App\Models\Material;
use App\Models\MaterialProgress;
use App\Services\AttachmentStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    public function __construct(private readonly AttachmentStorageService $storageService)
    {
    }

    public function show(Classroom $classroom, Material $material): JsonResponse
    {
        abort_unless($material->class_id === $classroom->id, 404);

        $material->load(['topic', 'author', 'comments.user', 'comments.replies.user']);

        return response()->json([
            'data' => MaterialResource::make($material),
        ]);
    }

    public function store(StoreMaterialRequest $request, Classroom $classroom): JsonResponse
    {
        $attachments = $this->storageService->storeUploadedFiles(
            $request->file('attachments', []),
            'materials/' . $classroom->id,
        );

        $material = Material::query()->create([
            'class_id' => $classroom->id,
            'topic_id' => $request->input('topic_id') ?: null,
            'author_id' => $request->user()->id,
            'title' => $request->string('title')->toString(),
            'content' => $request->input('content'),
            'external_url' => $request->input('external_url') ?: null,
            'youtube_url' => $request->input('youtube_url') ?: null,
            'attachments' => $attachments,
        ]);

        $material->load(['topic', 'author']);

        return response()->json([
            'message' => 'Materi berhasil dipublikasikan.',
            'data' => MaterialResource::make($material),
        ], 201);
    }

    public function update(StoreMaterialRequest $request, Classroom $classroom, Material $material): JsonResponse
    {
        abort_unless($material->class_id === $classroom->id, 404);

        $attachments = $this->storageService->mergeAndRemove(
            $material->attachments ?? [],
            $request->input('remove_attachments', []),
            $request->file('attachments', []),
            'materials/' . $classroom->id,
        );

        $material->update([
            'topic_id' => $request->input('topic_id') ?: null,
            'title' => $request->string('title')->toString(),
            'content' => $request->input('content'),
            'external_url' => $request->input('external_url') ?: null,
            'youtube_url' => $request->input('youtube_url') ?: null,
            'attachments' => $attachments,
        ]);

        $material->load(['topic', 'author']);

        return response()->json([
            'message' => 'Materi berhasil diperbarui.',
            'data' => MaterialResource::make($material),
        ]);
    }

    public function destroy(Classroom $classroom, Material $material): JsonResponse
    {
        abort_unless($material->class_id === $classroom->id, 404);

        $this->storageService->deleteFiles($material->attachments ?? []);
        $material->delete();

        return response()->json([
            'message' => 'Materi berhasil dihapus.',
        ]);
    }

    public function toggleProgress(Request $request, Classroom $classroom, Material $material): JsonResponse
    {
        abort_unless($material->class_id === $classroom->id, 404);

        $user = $request->user();
        $existing = MaterialProgress::query()
            ->where('material_id', $material->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $isCompleted = false;
            $message = 'Status materi dikembalikan ke belum dipelajari.';
        } else {
            MaterialProgress::query()->create([
                'material_id' => $material->id,
                'user_id' => $user->id,
                'completed_at' => now(),
            ]);
            $isCompleted = true;
            $message = 'Materi ditandai sudah dipelajari.';
        }

        return response()->json([
            'message' => $message,
            'is_completed' => $isCompleted,
            'progress_percent' => $classroom->progressPercentageFor($user),
        ]);
    }
}
