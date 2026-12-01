<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

class Classroom extends Model
{
    use HasFactory;

    protected $table = 'classes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'owner_id',
        'name',
        'subject',
        'description',
        'code',
        'theme_color',
    ];

    public const array THEME_OPTIONS = [
        'indigo' => 'Deep Indigo',
        'emerald' => 'Emerald Mint',
        'amber' => 'Warm Amber',
        'sky' => 'Ocean Sky',
        'rose' => 'Coral Rose',
        'violet' => 'Royal Violet',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function classMembers(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_members', 'class_id', 'user_id')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function teachers(): BelongsToMany
    {
        return $this->members()->wherePivot('role', 'teacher');
    }

    public function students(): BelongsToMany
    {
        return $this->members()->wherePivot('role', 'student');
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class, 'class_id')->orderBy('sort_order')->orderBy('id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'class_id')->latest();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'class_id')->orderByRaw('due_at IS NULL')->orderBy('due_at');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->whereNull('parent_id')->latest();
    }

    public function allComments(): HasMany
    {
        return $this->hasMany(Comment::class, 'class_id');
    }

    public static function generateUniqueCode(int $length = 7): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, $maxIndex)];
            }
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    public function progressPercentageFor(User $user): int
    {
        $totalMaterials = $this->materials()->count();

        if ($totalMaterials === 0) {
            return 0;
        }

        $completedCount = MaterialProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('material_id', $this->materials()->select('id'))
            ->count();

        return (int) min(100, round(($completedCount / $totalMaterials) * 100));
    }

    /**
     * Hitung persentase progres belajar untuk banyak kelas sekaligus dalam 1 query.
     *
     * @param  Collection<int, self>  $classes
     * @return array<int, int>
     */
    public static function progressMapFor(User $user, Collection $classes): array
    {
        if ($classes->isEmpty()) {
            return [];
        }

        $classIds = $classes->pluck('id')->all();

        $completedByClass = MaterialProgress::query()
            ->join('materials', 'materials.id', '=', 'material_progress.material_id')
            ->where('material_progress.user_id', $user->id)
            ->whereIn('materials.class_id', $classIds)
            ->groupBy('materials.class_id')
            ->selectRaw('materials.class_id, COUNT(*) as completed_count')
            ->pluck('completed_count', 'materials.class_id');

        $progress = [];

        foreach ($classes as $classroom) {
            $totalMaterials = (int) ($classroom->materials_count ?? $classroom->materials()->count());

            if ($totalMaterials === 0) {
                $progress[$classroom->id] = 0;

                continue;
            }

            $completed = (int) ($completedByClass->get($classroom->id, 0));
            $progress[$classroom->id] = (int) min(100, round(($completed / $totalMaterials) * 100));
        }

        return $progress;
    }

    public function themeGradientClasses(): string
    {
        return match ($this->theme_color) {
            'emerald' => 'from-emerald-600 via-teal-600 to-cyan-600',
            'amber' => 'from-amber-500 via-orange-500 to-rose-500',
            'sky' => 'from-sky-500 via-blue-600 to-indigo-600',
            'rose' => 'from-rose-500 via-pink-600 to-fuchsia-600',
            'violet' => 'from-violet-600 via-purple-600 to-indigo-600',
            default => 'from-indigo-600 via-indigo-500 to-violet-600',
        };
    }

    public function themeAccentBgClasses(): string
    {
        return match ($this->theme_color) {
            'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
            'sky' => 'bg-sky-50 text-sky-700 border-sky-200',
            'rose' => 'bg-rose-50 text-rose-700 border-rose-200',
            'violet' => 'bg-violet-50 text-violet-700 border-violet-200',
            default => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        };
    }

    public function themeBarColorClass(): string
    {
        return match ($this->theme_color) {
            'emerald' => 'bg-[#10B981]',
            'amber' => 'bg-[#F59E0B]',
            'sky' => 'bg-sky-500',
            'rose' => 'bg-rose-500',
            'violet' => 'bg-violet-600',
            default => 'bg-[#4F46E5]',
        };
    }

    public function themeSoftSurfaceClasses(): string
    {
        return match ($this->theme_color) {
            'emerald' => 'bg-emerald-50/70 border-emerald-200/70',
            'amber' => 'bg-amber-50/70 border-amber-200/70',
            'sky' => 'bg-sky-50/70 border-sky-200/70',
            'rose' => 'bg-rose-50/70 border-rose-200/70',
            'violet' => 'bg-violet-50/70 border-violet-200/70',
            default => 'bg-indigo-50/70 border-indigo-200/70',
        };
    }

    public function themeAccentHex(): string
    {
        return match ($this->theme_color) {
            'emerald' => '#10B981',
            'amber' => '#F59E0B',
            'sky' => '#0EA5E9',
            'rose' => '#F43F5E',
            'violet' => '#7C3AED',
            default => '#4F46E5',
        };
    }
}
