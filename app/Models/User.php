<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'password',
        'bio',
        'avatar_path',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function ownedClasses(): HasMany
    {
        return $this->hasMany(Classroom::class, 'owner_id');
    }

    public function classMemberships(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'user_id');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'class_members', 'user_id', 'class_id')
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    public function materialProgress(): HasMany
    {
        return $this->hasMany(MaterialProgress::class, 'user_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'user_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    /**
     * @var array<int, string|null>
     */
    private array $classRoleCache = [];

    public function isMemberOf(Classroom $classroom): bool
    {
        return $this->roleIn($classroom) !== null;
    }

    public function isTeacherOf(Classroom $classroom): bool
    {
        return $this->roleIn($classroom) === 'teacher';
    }

    public function roleIn(Classroom $classroom): ?string
    {
        if ($classroom->owner_id === $this->id) {
            return 'teacher';
        }

        if (array_key_exists($classroom->id, $this->classRoleCache)) {
            return $this->classRoleCache[$classroom->id];
        }

        /** @var ClassMember|null $membership */
        $membership = $this->classMemberships()
            ->where('class_id', $classroom->id)
            ->first();

        if ($membership !== null) {
            return $this->classRoleCache[$classroom->id] = $membership->role;
        }

        return null;
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'U';
    }
}
