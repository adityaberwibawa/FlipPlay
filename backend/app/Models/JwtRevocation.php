<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JwtRevocation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'jti',
        'user_id',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }
}
