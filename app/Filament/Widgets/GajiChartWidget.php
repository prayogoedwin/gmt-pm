<?php

namespace App\Filament\Widgets;

use App\Services\PayrollChart;
use Filament\Widgets\ChartWidget;

class GajiChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Grafik total gaji';

    protected static ?string $description = 'Garis = total gaji per bulan, supaya tren kenaikan dari waktu ke waktu lebih jelas.';

    protected static ?string $maxHeight = '360px';

    protected static bool $isDiscovered = false;

    public ?int $karyawanId = null;

    public string $tahun = 'all';

    public static function canView(): bool
    {
        return false;
    }

    protected function getData(): array
    {
        $series = app(PayrollChart::class)->series($this->karyawanId, $this->tahun);

        return [
            'datasets' => [
                [
                    'label' => 'Total gaji',
                    'data' => $series['values'],
                    'borderColor' => '#111111',
                    'backgroundColor' => 'rgba(17, 17, 17, 0.08)',
                    'borderWidth' => 2,
                    'tension' => 0,
                    'fill' => true,
                    'pointRadius' => 4,
                    'pointHoverRadius' => 6,
                    'pointBackgroundColor' => '#111111',
                ],
            ],
            'labels' => $series['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'title' => ['display' => true, 'text' => 'Total gaji'],
                ],
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ];
    }
}
