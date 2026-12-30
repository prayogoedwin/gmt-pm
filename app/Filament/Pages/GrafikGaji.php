<?php

namespace App\Filament\Pages;

use App\Models\Karyawan;
use App\Services\PayrollChart;
use Filament\Pages\Page;

class GrafikGaji extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Kepegawaian';

    protected static ?string $navigationLabel = 'Grafik Gaji';

    protected static ?string $title = 'Grafik gaji';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'grafik-gaji';

    protected static string $view = 'filament.pages.grafik-gaji';

    public string $karyawanId = '';

    public string $tahun = 'all';

    public string $tampil = 'both';

    public static function showsBreakdown(): bool
    {
        return auth()->user()?->hasRole('super_admin') === true;
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('page_GrafikGaji') === true;
    }

    /**
     * @return array<string, string>
     */
    public function karyawanOptions(): array
    {
        return Karyawan::query()
            ->orderBy('nama')
            ->get()
            ->mapWithKeys(fn (Karyawan $karyawan): array => [
                (string) $karyawan->id => $karyawan->nama.' ('.$karyawan->nip.')',
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function yearOptions(): array
    {
        $now = (int) now()->year;
        $options = [
            'all' => 'ALL',
            'current' => 'Tahun sekarang ('.$now.')',
        ];

        foreach (app(PayrollChart::class)->years() as $year) {
            $options[(string) $year] = (string) $year;
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    public function series(): array
    {
        $id = $this->karyawanId === '' ? null : (int) $this->karyawanId;

        return app(PayrollChart::class)->series($id, $this->tahun, self::showsBreakdown());
    }
}
