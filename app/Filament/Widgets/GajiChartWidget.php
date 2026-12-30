<?php

namespace App\Filament\Widgets;

use App\Services\PayrollChart;
use Filament\Widgets\ChartWidget;

class GajiChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Grafik total gaji';

    public function getHeading(): ?string
    {
        return auth()->user()?->hasRole('super_admin') === true
            ? 'Grafik gaji pokok dan take home pay'
            : 'Grafik total gaji';
    }

    protected static ?string $description = 'Garis = total gaji per bulan, supaya tren kenaikan dari waktu ke waktu lebih jelas.';

    public function getDescription(): ?string
    {
        return auth()->user()?->hasRole('super_admin') === true
            ? 'Dua garis: gaji pokok dan take home pay, supaya kenaikan keduanya terlihat.'
            : 'Garis = total gaji per bulan, supaya tren kenaikan dari waktu ke waktu lebih jelas.';
    }

    protected static ?string $maxHeight = '360px';

    protected static bool $isDiscovered = false;

    public ?int $karyawanId = null;

    public string $tahun = 'all';

    public string $tampil = 'both';

    public static function canView(): bool
    {
        return false;
    }

    protected function getData(): array
    {
        $breakdown = auth()->user()?->hasRole('super_admin') === true;
        $series = app(PayrollChart::class)->series($this->karyawanId, $this->tahun, $breakdown);
        $datasets = [];

        if ($breakdown) {
            $mode = in_array($this->tampil, ['both', 'pokok', 'take_home'], true) ? $this->tampil : 'both';

            if ($mode !== 'take_home') {
                $datasets[] = $this->line('Gaji pokok', $series['pokok_values'], '#2563EB', false);
            }

            if ($mode !== 'pokok') {
                $datasets[] = $this->line('Take home pay', $series['values'], '#111111', true);
            }
        } else {
            $datasets[] = $this->line('Total gaji', $series['values'], '#111111', true);
        }

        return [
            'datasets' => $datasets,
            'labels' => $series['labels'],
        ];
    }

    /**
     * @param  list<int>  $values
     * @return array<string, mixed>
     */
    private function line(string $label, array $values, string $color, bool $fill): array
    {
        return [
            'label' => $label,
            'data' => $values,
            'borderColor' => $color,
            'backgroundColor' => $fill ? 'rgba(17, 17, 17, 0.08)' : 'transparent',
            'borderWidth' => 2,
            'tension' => 0,
            'fill' => $fill,
            'pointRadius' => 4,
            'pointHoverRadius' => 6,
            'pointBackgroundColor' => $color,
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
                    'title' => [
                        'display' => true,
                        'text' => auth()->user()?->hasRole('super_admin') === true ? 'Rupiah' : 'Total gaji',
                    ],
                ],
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ];
    }
}
