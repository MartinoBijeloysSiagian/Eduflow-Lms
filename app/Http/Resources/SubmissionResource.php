<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin \App\Models\Submission
 */
class SubmissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $classId = $this->assignment?->class_id;
        $files = collect($this->files ?? [])->values()->map(function (array $file, int $index) use ($classId): array {
            return [
                'index' => $index,
                'name' => $file['name'] ?? 'berkas',
                'size' => (int) ($file['size'] ?? 0),
                'mime_type' => $file['mime_type'] ?? 'application/octet-stream',
                'url' => isset($file['path']) ? Storage::disk('public')->url($file['path']) : null,
                'download_url' => $classId
                    ? route('submissions.files.show', [$classId, $this->assignment_id, $this->id, $index])
                    : null,
            ];
        })->all();

        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'user_id' => $this->user_id,
            'files' => $files,
            'private_note' => $this->private_note,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'status_tone' => $this->statusTone(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'is_late' => (bool) $this->is_late,
            'can_unsubmit' => $this->canUnsubmit(),
            'score' => $this->score,
            'feedback' => $this->feedback,
            'graded_at' => $this->graded_at?->toIso8601String(),
            'graded_by' => $this->graded_by,
            'user' => UserResource::make($this->whenLoaded('user')),
            'grader' => UserResource::make($this->whenLoaded('grader')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
