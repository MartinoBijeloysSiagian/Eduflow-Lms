<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Classroom
 */
class ClassroomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $role = $this->user_role ?? ($user ? $user->roleIn($this->resource) : null);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'subject' => $this->subject,
            'description' => $this->description,
            'code' => $this->code,
            'theme_color' => $this->theme_color,
            'owner_id' => $this->owner_id,
            'owner' => UserResource::make($this->whenLoaded('owner')),
            'user_role' => $role,
            'progress_percent' => $this->when(
                $this->progress_percent !== null || ($user && $role === 'student'),
                fn () => (int) ($this->progress_percent ?? $this->resource->progressPercentageFor($user)),
            ),
            'members_count' => $this->whenCounted('members'),
            'materials_count' => $this->whenCounted('materials'),
            'assignments_count' => $this->whenCounted('assignments'),
            'topics' => TopicResource::collection($this->whenLoaded('topics')),
            'members' => UserResource::collection($this->whenLoaded('members')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
