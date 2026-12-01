<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'assignment_id',
        'user_id',
        'files',
        'private_note',
        'status',
        'submitted_at',
        'is_late',
        'score',
        'feedback',
        'graded_at',
        'graded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'files' => 'array',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
            'is_late' => 'boolean',
            'score' => 'integer',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    public function canUnsubmit(): bool
    {
        if ($this->status !== 'turned_in') {
            return false;
        }

        $dueAt = $this->assignment?->due_at;

        if (! $dueAt) {
            return true;
        }

        return now()->lessThanOrEqualTo($dueAt);
    }

    public function statusLabel(): string
    {
        if ($this->status === 'graded') {
            return 'Sudah Dinilai';
        }

        if ($this->status === 'turned_in') {
            return $this->is_late ? 'Terlambat' : 'Tepat Waktu';
        }

        return 'Belum Dikumpulkan';
    }

    public function statusTone(): string
    {
        if ($this->status === 'graded') {
            return 'indigo';
        }

        if ($this->status === 'turned_in') {
            return $this->is_late ? 'amber' : 'emerald';
        }

        return 'slate';
    }
}
