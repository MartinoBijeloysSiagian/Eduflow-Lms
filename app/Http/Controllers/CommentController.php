<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\Comment;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Classroom $classroom): RedirectResponse
    {
        $targetType = $request->string('target_type')->toString();
        $targetId = $request->integer('target_id');

        $commentable = match ($targetType) {
            'classroom' => $targetId === $classroom->id ? $classroom : null,
            'material' => Material::query()->where('class_id', $classroom->id)->find($targetId),
            'assignment' => Assignment::query()->where('class_id', $classroom->id)->find($targetId),
            default => null,
        };

        abort_unless($commentable !== null, 404);

        $parentId = $request->input('parent_id');
        if ($parentId) {
            $parentExists = Comment::query()
                ->where('id', $parentId)
                ->where('class_id', $classroom->id)
                ->exists();

            abort_unless($parentExists, 404);
        }

        Comment::query()->create([
            'class_id' => $classroom->id,
            'user_id' => $request->user()->id,
            'commentable_type' => $commentable::class,
            'commentable_id' => $commentable->id,
            'parent_id' => $parentId ?: null,
            'body' => $request->string('body')->toString(),
        ]);

        return back()->with('success', 'Komentar berhasil dikirim.');
    }

    public function destroy(Request $request, Classroom $classroom, Comment $comment): RedirectResponse
    {
        abort_unless($comment->class_id === $classroom->id, 404);

        $user = $request->user();
        if ($comment->user_id !== $user->id && ! $user->isTeacherOf($classroom)) {
            abort(403, 'Anda tidak memiliki izin menghapus komentar ini.');
        }

        $comment->delete();

        return back()->with('success', 'Komentar berhasil dihapus.');
    }
}
