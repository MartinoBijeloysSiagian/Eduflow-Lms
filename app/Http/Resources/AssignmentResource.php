<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin \App\Models\Assignment
 */
class AssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $attachments = collect($this->attachments ?? [])->values()->map(function (array $file, int $index): array {
            return [
                'index' => $index,
                'name' => $file['name'] ?? 'berkas',
                'size' => (int) ($file['size'] ?? 0),
                'mime_type' => $file['mime_type'] ?? 'application/octet-stream',
                'url' => isset($file['path']) ? Storage::disk('public')->url($file['path']) : null,
                'download_url' => route('assignments.attachments.show', [$this->class_id, $this->id, $index]),
            ];
        })->all();

        $mySubmission = null;
        if ($user && $this->relationLoaded('submissions')) {
            $mySubmission = $this->submissions->firstWhere('user_id', $user->id);
        }

        return [
            'id' => $this->id,
            'class_id' => $this->class_id,
            'topic_id' => $this->topic_id,
            'author_id' => $this->author_id,
            'title' => $this->title,
            'instructions' => $this->instructions,
            'due_at' => $this->due_at?->toIso8601String(),
            'is_past_due' => $this->isPastDue(),
            'is_due_soon' => $this->isDueSoon(),
            'max_points' => $this->max_points,
            'attachments' => $attachments,
            'topic' => TopicResource::make($this->whenLoaded('topic')),
            'author' => UserResource::make($this->whenLoaded('author')),
            'classroom' => ClassroomResource::make($this->whenLoaded('classroom')),
            'my_submission' => $mySubmission ? SubmissionResource::make($mySubmission) : null,
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
