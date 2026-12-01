<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLoginToken extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'token_hash',
        'otp_code_hash',
        'expires_at',
        'used_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
