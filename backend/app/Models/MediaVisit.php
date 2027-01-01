<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaVisit extends Model
{
    /**
     * Waktu kunjungan disimpan eksplisit di last_visited_at,
     * sehingga tabel tidak memakai kolom created_at/updated_at.
     */
    protected $table = 'media_visits';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'media_id',
        'last_visited_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_visited_at' => 'datetime',
        ];
    }
}
