<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTopicRequest;
use App\Models\Classroom;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;

class TopicController extends Controller
{
    public function store(StoreTopicRequest $request, Classroom $classroom): RedirectResponse
    {
        $nextOrder = ((int) $classroom->topics()->max('sort_order')) + 1;

        $classroom->topics()->create([
            'title' => $request->string('title')->toString(),
            'description' => $request->input('description'),
            'sort_order' => $nextOrder,
        ]);

        return redirect()->route('classes.show', [$classroom, 'tab' => 'materials'])
            ->with('success', 'Topik baru berhasil ditambahkan.');
    }

    public function update(StoreTopicRequest $request, Classroom $classroom, Topic $topic): RedirectResponse
    {
        abort_unless($topic->class_id === $classroom->id, 404);

        $topic->update($request->validated());

        return redirect()->route('classes.show', [$classroom, 'tab' => 'materials'])
            ->with('success', 'Topik berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom, Topic $topic): RedirectResponse
    {
        abort_unless($topic->class_id === $classroom->id, 404);

        $topic->delete();

        return redirect()->route('classes.show', [$classroom, 'tab' => 'materials'])
            ->with('success', 'Topik berhasil dihapus.');
    }
}
