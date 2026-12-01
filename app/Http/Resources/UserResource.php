<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'bio' => $this->bio,
            'avatar_url' => $this->avatar_url,
            'initials' => $this->initials,
            'role' => $this->whenPivotLoaded('class_members', fn () => $this->pivot->role),
            'joined_at' => $this->whenPivotLoaded('class_members', fn () => $this->pivot->joined_at),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
