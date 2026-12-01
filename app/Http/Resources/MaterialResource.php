<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin \App\Models\Material
 */
class MaterialResource extends JsonResource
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
                'download_url' => route('materials.attachments.show', [$this->class_id, $this->id, $index]),
            ];
        })->all();

        return [
            'id' => $this->id,
            'class_id' => $this->class_id,
            'topic_id' => $this->topic_id,
            'author_id' => $this->author_id,
            'title' => $this->title,
            'content' => $this->content,
            'external_url' => $this->external_url,
            'youtube_url' => $this->youtube_url,
            'youtube_embed_url' => $this->youtubeEmbedUrl(),
            'attachments' => $attachments,
            'is_completed' => $user ? $this->isCompletedBy($user) : false,
            'topic' => TopicResource::make($this->whenLoaded('topic')),
            'author' => UserResource::make($this->whenLoaded('author')),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
