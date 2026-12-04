<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SimpegAudit extends Model
{
    protected $fillable = [
        'code',
        'actor',
        'role',
        'action',
        'detail',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }
}
