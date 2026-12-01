<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaterialRequest;
use App\Models\Classroom;
use App\Models\Material;
use App\Models\MaterialProgress;
use App\Services\AttachmentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function __construct(private readonly AttachmentStorageService $storageService)
    {
    }

    public function create(Classroom $classroom): View
    {
        return view('materials.form', [
            'classroom' => $classroom,
            'material' => new Material(),
            'topics' => $classroom->topics()->get(),
            'isEdit' => false,
        ]);
    }

    public function store(StoreMaterialRequest $request, Classroom $classroom): RedirectResponse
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

        return redirect()->route('materials.show', [$classroom, $material])
            ->with('success', 'Materi pembelajaran berhasil dipublikasikan.');
    }

    public function show(Request $request, Classroom $classroom, Material $material): View
    {
        abort_unless($material->class_id === $classroom->id, 404);

        $user = $request->user();
        $material->load(['topic', 'author', 'comments.user', 'comments.replies.user']);

        $teacherIds = $classroom->classMembers()
            ->where('role', 'teacher')
            ->pluck('user_id')
            ->push($classroom->owner_id)
            ->unique()
            ->values()
            ->all();

        $totalMaterials = $classroom->materials()->count();
        $completedIds = $totalMaterials === 0
            ? collect()
            : \App\Models\MaterialProgress::query()
                ->join('materials', 'materials.id', '=', 'material_progress.material_id')
                ->where('material_progress.user_id', $user->id)
                ->where('materials.class_id', $classroom->id)
                ->pluck('material_progress.material_id');

        $isCompleted = $completedIds->contains($material->id);
        $progressPercent = $totalMaterials === 0
            ? 0
            : (int) min(100, round(($completedIds->count() / $totalMaterials) * 100));

        return view('materials.show', [
            'classroom' => $classroom,
            'material' => $material,
            'isTeacher' => in_array($user->id, $teacherIds, true),
            'isCompleted' => $isCompleted,
            'progressPercent' => $progressPercent,
            'teacherIds' => $teacherIds,
            'storageService' => $this->storageService,
        ]);
    }

    public function edit(Classroom $classroom, Material $material): View
    {
        abort_unless($material->class_id === $classroom->id, 404);

        return view('materials.form', [
            'classroom' => $classroom,
            'material' => $material,
            'topics' => $classroom->topics()->get(),
            'isEdit' => true,
        ]);
    }

    public function update(StoreMaterialRequest $request, Classroom $classroom, Material $material): RedirectResponse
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

        return redirect()->route('materials.show', [$classroom, $material])
            ->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom, Material $material): RedirectResponse
    {
        abort_unless($material->class_id === $classroom->id, 404);

        $this->storageService->deleteFiles($material->attachments ?? []);
        $material->delete();

        return redirect()->route('classes.show', [$classroom, 'tab' => 'materials'])
            ->with('success', 'Materi berhasil dihapus.');
    }

    public function toggleProgress(Request $request, Classroom $classroom, Material $material): RedirectResponse
    {
        abort_unless($material->class_id === $classroom->id, 404);

        $user = $request->user();
        $existing = MaterialProgress::query()
            ->where('material_id', $material->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $message = 'Status materi dikembalikan ke belum dipelajari.';
        } else {
            MaterialProgress::query()->create([
                'material_id' => $material->id,
                'user_id' => $user->id,
                'completed_at' => now(),
            ]);
            $message = 'Materi ditandai sudah dipelajari! Progres kelas diperbarui.';
        }

        return back()->with('success', $message);
    }

    public function attachment(
        Request $request,
        Classroom $classroom,
        Material $material,
        int $index,
    ): BinaryFileResponse|StreamedResponse {
        abort_unless($material->class_id === $classroom->id, 404);

        $attachments = $material->attachments ?? [];
        abort_unless(isset($attachments[$index]), 404);

        return $this->storageService->serveFile(
            $attachments[$index],
            $request->boolean('inline'),
        );
    }
}
