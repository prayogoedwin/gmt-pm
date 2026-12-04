<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GajiBulanan extends Model
{
    protected $fillable = [
        'code',
        'karyawan_id',
        'gaji_pokok',
        'uang_makan',
        'bonus_bulanan',
        'bonus_tahunan',
        'bonus_lainnya',
        'thr',
        'bulan',
        'tahun',
        'tanggal_dibayarkan',
        'note',
        'created_by',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'integer',
            'uang_makan' => 'integer',
            'bonus_bulanan' => 'integer',
            'bonus_tahunan' => 'integer',
            'bonus_lainnya' => 'integer',
            'thr' => 'integer',
            'bulan' => 'integer',
            'tahun' => 'integer',
            'tanggal_dibayarkan' => 'date',
            'notified_at' => 'datetime',
        ];
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function total(): int
    {
        return $this->gaji_pokok
            + $this->uang_makan
            + $this->bonus_bulanan
            + $this->bonus_tahunan
            + $this->bonus_lainnya
            + $this->thr;
    }
}
