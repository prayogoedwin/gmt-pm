<?php

namespace App\Filament\Widgets;

use App\Services\PayrollChart;
use Filament\Widgets\ChartWidget;

class GajiChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Grafik total gaji';

    protected static ?string $description = 'Batang = total per bulan. Garis = persen kenaikan dibanding bulan sebelumnya.';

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
                    'type' => 'bar',
                    'label' => 'Total gaji',
                    'data' => $series['values'],
                    'backgroundColor' => '#111111',
                    'borderRadius' => 6,
                    'maxBarThickness' => 36,
                    'yAxisID' => 'y',
                ],
                [
                    'type' => 'line',
                    'label' => '% kenaikan',
                    'data' => $series['growth_pct'],
                    'borderColor' => '#B42318',
                    'backgroundColor' => '#B42318',
                    'borderWidth' => 2,
                    'tension' => 0.25,
                    'spanGaps' => false,
                    'yAxisID' => 'yPct',
                ],
            ],
            'labels' => $series['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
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
                    'position' => 'left',
                    'title' => ['display' => true, 'text' => 'Total gaji'],
                ],
                'yPct' => [
                    'position' => 'right',
                    'grid' => ['drawOnChartArea' => false],
                    'title' => ['display' => true, 'text' => '% kenaikan'],
                ],
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ];
    }
}
