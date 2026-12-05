<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Karyawan extends Model
{
    protected $fillable = [
        'code',
        'user_id',
        'nip',
        'nama',
        'email',
        'jabatan_id',
        'gaji_pokok',
        'uang_makan',
        'tunjangan_masa_kerja',
        'tunjangan_jabatan',
        'tanggal_masuk',
        'telegram_chat_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'integer',
            'uang_makan' => 'integer',
            'tunjangan_masa_kerja' => 'integer',
            'tunjangan_jabatan' => 'integer',
            'tanggal_masuk' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function gaji(): HasMany
    {
        return $this->hasMany(GajiBulanan::class);
    }
}
