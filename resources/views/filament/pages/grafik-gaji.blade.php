<x-filament-panels::page>
    @php
        $series = $this->series();
        $average = $series['avg_growth_pct'];
        $averageLabel = $average === null ? '—' : (($average > 0 ? '+' : '').$average.'%');
    @endphp

    <style>
        .gmt-chart { display: flex; flex-direction: column; gap: 1rem; }
        .gmt-filters { display: flex; flex-wrap: wrap; gap: 1rem; }
        .gmt-field { display: flex; flex-direction: column; gap: 0.35rem; min-width: 220px; flex: 1; }
        .gmt-field label { font-size: 0.8rem; color: #52525b; }
        .gmt-field select {
            border: 1px solid #e4e4e7;
            border-radius: 0.6rem;
            padding: 0.55rem 0.75rem;
            background: #fff;
        }
        .gmt-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
        .gmt-stat { background: #fff; border: 1px solid #e4e4e7; border-radius: 0.8rem; padding: 0.9rem 1rem; }
        .gmt-stat span { display: block; color: #71717a; font-size: 0.75rem; }
        .gmt-stat strong { display: block; margin-top: 0.25rem; font-size: 1.05rem; }
        .gmt-empty { color: #71717a; padding: 2rem 0; }
        @media (max-width: 800px) {
            .gmt-stats { grid-template-columns: 1fr 1fr; }
        }
    </style>

    <div class="gmt-chart">
        <div class="gmt-filters">
            <div class="gmt-field">
                <label for="grafik-karyawan">Karyawan</label>
                <select id="grafik-karyawan" wire:model.live="karyawanId">
                    <option value="">— Pilih karyawan —</option>
                    @foreach ($this->karyawanOptions() as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="gmt-field">
                <label for="grafik-tahun">Filter tahun</label>
                <select id="grafik-tahun" wire:model.live="tahun">
                    @foreach ($this->yearOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if (\App\Filament\Pages\GrafikGaji::showsBreakdown())
                <div class="gmt-field">
                    <label for="grafik-tampil">Tampilan</label>
                    <select id="grafik-tampil" wire:model.live="tampil">
                        <option value="both">Gaji pokok dan take home pay</option>
                        <option value="pokok">Gaji pokok saja</option>
                        <option value="take_home">Take home pay saja</option>
                    </select>
                </div>
            @endif
        </div>

        @if ($series['needs_karyawan'])
            <p class="gmt-empty">{{ $series['message'] }}</p>
        @else
            <div class="gmt-stats">
                <div class="gmt-stat">
                    <span>Karyawan</span>
                    <strong>{{ $series['karyawan_nama'] }}</strong>
                    <span>{{ $series['karyawan_nip'] }}</span>
                </div>
                <div class="gmt-stat">
                    <span>Filter</span>
                    <strong>{{ $series['filter_label'] }}</strong>
                </div>
                <div class="gmt-stat">
                    <span>Total diterima</span>
                    <strong>Rp {{ number_format($series['total'], 0, ',', '.') }}</strong>
                </div>
                <div class="gmt-stat">
                    <span>Rata-rata kenaikan</span>
                    <strong>{{ $averageLabel }}</strong>
                </div>
            </div>

            @if ($series['has_data'])
                @livewire(\App\Filament\Widgets\GajiChartWidget::class, [
                    'karyawanId' => (int) $karyawanId,
                    'tahun' => $tahun,
                    'tampil' => $tampil,
                ], key('gaji-chart-'.$karyawanId.'-'.$tahun.'-'.$tampil))
            @else
                <p class="gmt-empty">Belum ada data gaji untuk filter ini.</p>
            @endif
        @endif
    </div>
</x-filament-panels::page>
