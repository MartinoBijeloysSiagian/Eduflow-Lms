<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Assignment extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'class_id',
        'topic_id',
        'author_id',
        'title',
        'instructions',
        'due_at',
        'max_points',
        'attachments',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'max_points' => 'integer',
            'attachments' => 'array',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class, 'topic_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'assignment_id');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->whereNull('parent_id')->latest();
    }

    public function submissionFor(User $user): ?Submission
    {
        if ($this->relationLoaded('submissions')) {
            return $this->submissions->firstWhere('user_id', $user->id);
        }

        return $this->submissions()->where('user_id', $user->id)->first();
    }

    public function isPastDue(): bool
    {
        if (! $this->due_at) {
            return false;
        }

        return now()->greaterThan($this->due_at);
    }

    public function isDueSoon(): bool
    {
        if (! $this->due_at || $this->isPastDue()) {
            return false;
        }

        return now()->diffInHours($this->due_at, false) <= 48;
    }
}
