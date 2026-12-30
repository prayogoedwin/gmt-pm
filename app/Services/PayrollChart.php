<?php

namespace App\Services;

use App\Models\GajiBulanan;
use App\Models\Karyawan;

class PayrollChart
{
    /**
     * @return array{
     *     needs_karyawan: bool,
     *     karyawan_nama: string,
     *     karyawan_nip: string,
     *     filter: string,
     *     filter_label: string,
     *     labels: list<string>,
     *     values: list<int>,
     *     pokok_values: list<int>,
     *     growth_pct: list<float|null>,
     *     avg_growth_pct: float|null,
     *     total: int,
     *     available_years: list<int>,
     *     has_data: bool,
     *     message: string
     * }
     */
    public function series(?int $karyawanId, string $tahun, bool $includePokok = false): array
    {
        $nowYear = (int) now()->year;
        $tahunRaw = $this->normalizeYear($tahun);
        $years = $this->years();

        if (! $karyawanId) {
            return $this->blank($years, $nowYear, $tahunRaw, true, 'Pilih karyawan untuk menampilkan grafik.');
        }

        $karyawan = Karyawan::query()->find($karyawanId);
        if (! $karyawan) {
            return $this->blank($years, $nowYear, $tahunRaw, true, 'Karyawan tidak ditemukan.');
        }

        $rows = GajiBulanan::query()->where('karyawan_id', $karyawan->id)->get();
        $filterYear = null;

        if ($tahunRaw === 'current') {
            $filterYear = $nowYear;
            $rows = $rows->where('tahun', $nowYear)->values();
        } elseif ($tahunRaw !== 'all') {
            $filterYear = (int) $tahunRaw;
            if ($filterYear < 2000 || $filterYear > 2100) {
                $tahunRaw = 'all';
                $filterYear = null;
            } else {
                $rows = $rows->where('tahun', $filterYear)->values();
            }
        }

        [$labels, $values, $pokokValues] = $this->buckets($rows, $tahunRaw);
        [$growth, $average] = $this->growth($values);

        $filterLabel = match ($tahunRaw) {
            'all' => 'ALL',
            'current' => 'Tahun sekarang ('.$nowYear.')',
            default => (string) ($filterYear ?? $tahunRaw),
        };

        return [
            'needs_karyawan' => false,
            'karyawan_nama' => $karyawan->nama,
            'karyawan_nip' => (string) $karyawan->nip,
            'filter' => $tahunRaw,
            'filter_label' => $filterLabel,
            'labels' => $labels,
            'values' => $values,
            'pokok_values' => $includePokok ? $pokokValues : [],
            'growth_pct' => $growth,
            'avg_growth_pct' => $average,
            'total' => array_sum($values),
            'available_years' => $years,
            'has_data' => collect($values)->contains(fn (int $value): bool => $value > 0),
            'message' => '',
        ];
    }

    /**
     * @return list<int>
     */
    public function years(): array
    {
        $years = GajiBulanan::query()
            ->whereBetween('tahun', [2000, 2100])
            ->distinct()
            ->pluck('tahun')
            ->map(fn (mixed $year): int => (int) $year)
            ->all();

        $years[] = (int) now()->year;
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    private function normalizeYear(string $tahun): string
    {
        $tahunRaw = strtolower(trim($tahun === '' ? 'all' : $tahun));

        if (in_array($tahunRaw, ['tahun_sekarang', 'sekarang'], true)) {
            return 'current';
        }

        return $tahunRaw;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, GajiBulanan>  $rows
     * @return array{0: list<string>, 1: list<int>, 2: list<int>}
     */
    private function buckets($rows, string $tahunRaw): array
    {
        $short = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        if ($tahunRaw !== 'all') {
            $series = array_fill(0, 12, 0);
            $pokok = array_fill(0, 12, 0);
            foreach ($rows as $gaji) {
                $month = (int) $gaji->bulan;
                if ($month < 1 || $month > 12) {
                    continue;
                }
                $series[$month - 1] += $gaji->total();
                $pokok[$month - 1] += (int) $gaji->gaji_pokok;
            }

            return [$short, $series, $pokok];
        }

        $bucket = [];
        $pokokBucket = [];
        foreach ($rows as $gaji) {
            $year = (int) $gaji->tahun;
            $month = (int) $gaji->bulan;
            if ($month < 1 || $month > 12 || $year < 2000) {
                continue;
            }
            $key = sprintf('%d-%02d', $year, $month);
            $bucket[$key] = ($bucket[$key] ?? 0) + $gaji->total();
            $pokokBucket[$key] = ($pokokBucket[$key] ?? 0) + (int) $gaji->gaji_pokok;
        }

        ksort($bucket);
        $labels = [];
        $values = [];
        $pokokValues = [];
        foreach ($bucket as $key => $amount) {
            [$year, $month] = array_map('intval', explode('-', (string) $key));
            $labels[] = $short[$month - 1].' '.$year;
            $values[] = $amount;
            $pokokValues[] = $pokokBucket[$key] ?? 0;
        }

        return [$labels, $values, $pokokValues];
    }

    /**
     * @param  list<int>  $values
     * @return array{0: list<float|null>, 1: float|null}
     */
    private function growth(array $values): array
    {
        $growth = [];
        $sum = 0.0;
        $count = 0;

        foreach ($values as $index => $current) {
            if ($index === 0) {
                $growth[] = null;

                continue;
            }

            $previous = $values[$index - 1];
            if ($previous === 0) {
                $growth[] = $current === 0 ? 0.0 : null;

                continue;
            }

            $pct = round((($current - $previous) / $previous) * 1000) / 10;
            $growth[] = $pct;
            $sum += $pct;
            $count++;
        }

        return [$growth, $count > 0 ? round(($sum / $count) * 10) / 10 : null];
    }

    /**
     * @param  list<int>  $years
     * @return array{
     *     needs_karyawan: bool,
     *     karyawan_nama: string,
     *     karyawan_nip: string,
     *     filter: string,
     *     filter_label: string,
     *     labels: list<string>,
     *     values: list<int>,
     *     pokok_values: list<int>,
     *     growth_pct: list<float|null>,
     *     avg_growth_pct: float|null,
     *     total: int,
     *     available_years: list<int>,
     *     has_data: bool,
     *     message: string
     * }
     */
    private function blank(array $years, int $nowYear, string $tahunRaw, bool $needsKaryawan, string $message): array
    {
        $filterLabel = match ($tahunRaw) {
            'current' => 'Tahun sekarang ('.$nowYear.')',
            'all' => 'ALL',
            default => $tahunRaw,
        };

        return [
            'needs_karyawan' => $needsKaryawan,
            'karyawan_nama' => '',
            'karyawan_nip' => '',
            'filter' => $tahunRaw,
            'filter_label' => $filterLabel,
            'labels' => [],
            'values' => [],
            'pokok_values' => [],
            'growth_pct' => [],
            'avg_growth_pct' => null,
            'total' => 0,
            'available_years' => $years,
            'has_data' => false,
            'message' => $message,
        ];
    }
}
