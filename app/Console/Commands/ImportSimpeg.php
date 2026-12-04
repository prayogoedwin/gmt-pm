<?php

namespace App\Console\Commands;

use App\Models\GajiBulanan;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\SimpegAudit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportSimpeg extends Command
{
    protected $signature = 'simpeg:import {path : Path file xlsx Simpeg}';

    protected $description = 'Impor jabatan, karyawan, gaji, dan audit dari spreadsheet Simpeg';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! is_file($path)) {
            $this->error('File tidak ditemukan.');

            return self::FAILURE;
        }

        $book = IOFactory::load($path);
        $passwords = [];

        $jabatans = $this->rows($book->getSheetByName('Jabatan'));
        foreach ($jabatans as $row) {
            if (($row['id'] ?? '') === '') {
                continue;
            }

            Jabatan::query()->updateOrCreate(
                ['code' => (string) $row['id']],
                [
                    'nama' => (string) ($row['nama'] ?? ''),
                    'deskripsi' => $this->blank($row['deskripsi'] ?? null),
                    'status' => (string) ($row['status'] ?: 'aktif'),
                ],
            );
        }

        $karyawans = $this->rows($book->getSheetByName('Karyawan'));
        foreach ($karyawans as $row) {
            if (($row['id'] ?? '') === '') {
                continue;
            }

            $jabatan = Jabatan::query()->where('code', (string) ($row['jabatan_id'] ?? ''))->first();
            $karyawan = Karyawan::query()->updateOrCreate(
                ['code' => (string) $row['id']],
                [
                    'nip' => $this->digits($row['nip'] ?? ''),
                    'nama' => (string) ($row['nama'] ?? ''),
                    'email' => $this->blank($row['email'] ?? null),
                    'jabatan_id' => $jabatan?->id,
                    'gaji_pokok' => $this->money($row['gaji_pokok'] ?? 0),
                    'uang_makan' => $this->money($row['uang_makan'] ?? 0),
                    'tanggal_masuk' => $this->day($row['tanggal_masuk'] ?? null),
                    'telegram_chat_id' => $this->digits($row['telegram_chat_id'] ?? ''),
                    'status' => (string) ($row['status'] ?: 'aktif'),
                ],
            );

            $email = strtolower((string) $karyawan->email);
            if ($email === '') {
                continue;
            }

            $user = User::query()->where('email', $email)->first();
            $plain = null;
            if (! $user) {
                $plain = Str::password(12, symbols: false);
                $user = User::query()->create([
                    'name' => $karyawan->nama,
                    'email' => $email,
                    'password' => $plain,
                ]);
                $passwords[] = $email.' '.$plain;
            }

            $karyawan->user()->associate($user);
            $karyawan->save();
        }

        $gajiRows = $this->rows($book->getSheetByName('GajiBulanan'));
        foreach ($gajiRows as $row) {
            if (($row['id'] ?? '') === '') {
                continue;
            }

            $karyawan = Karyawan::query()->where('code', (string) ($row['karyawan_id'] ?? ''))->first();
            if (! $karyawan) {
                continue;
            }

            $creator = User::query()->where('email', strtolower((string) ($row['created_by'] ?? '')))->first();

            GajiBulanan::query()->updateOrCreate(
                ['code' => (string) $row['id']],
                [
                    'karyawan_id' => $karyawan->id,
                    'gaji_pokok' => $this->money($row['gaji_pokok'] ?? 0),
                    'uang_makan' => $this->money($row['uang_makan'] ?? 0),
                    'bonus_bulanan' => $this->money($row['bonus_bulanan'] ?? 0),
                    'bonus_tahunan' => $this->money($row['bonus_tahunan'] ?? 0),
                    'bonus_lainnya' => $this->money($row['bonus_lainnya'] ?? 0),
                    'thr' => $this->money($row['thr'] ?? 0),
                    'bulan' => (int) $row['bulan'],
                    'tahun' => (int) $row['tahun'],
                    'tanggal_dibayarkan' => $this->day($row['tanggal_dibayarkan'] ?? null),
                    'note' => $this->blank($row['note'] ?? null),
                    'created_by' => $creator?->id,
                ],
            );
        }

        $audits = $this->rows($book->getSheetByName('AuditLog'));
        foreach ($audits as $row) {
            if (($row['id'] ?? '') === '') {
                continue;
            }

            SimpegAudit::query()->updateOrCreate(
                ['code' => (string) $row['id']],
                [
                    'actor' => $this->blank($row['actor'] ?? null),
                    'role' => $this->blank($row['role'] ?? null),
                    'action' => (string) ($row['action'] ?? ''),
                    'detail' => $this->blank($row['detail'] ?? null),
                    'occurred_at' => $this->moment($row['timestamp'] ?? null),
                ],
            );
        }

        $this->info('Jabatan '.Jabatan::query()->count().', karyawan '.Karyawan::query()->count().', gaji '.GajiBulanan::query()->count().', audit '.SimpegAudit::query()->count().'.');

        foreach ($passwords as $line) {
            $this->line('akun-baru '.$line);
        }

        return self::SUCCESS;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(?\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        if ($sheet === null) {
            return [];
        }

        $matrix = $sheet->toArray(null, true, false, false);
        if ($matrix === [] || ! isset($matrix[0])) {
            return [];
        }

        $headers = array_map(fn ($header) => trim((string) $header), $matrix[0]);
        $rows = [];

        foreach (array_slice($matrix, 1) as $line) {
            $row = [];
            $empty = true;
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }
                $value = $line[$index] ?? null;
                $row[$header] = $value;
                if ($value !== null && $value !== '') {
                    $empty = false;
                }
            }
            if (! $empty) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function money(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return (int) round((float) $value);
    }

    private function digits(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_numeric($value)) {
            return sprintf('%.0f', (float) $value);
        }

        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    private function blank(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function day(mixed $value): ?string
    {
        $moment = $this->moment($value);

        return $moment?->format('Y-m-d');
    }

    private function moment(mixed $value): ?\DateTimeInterface
    {
        if ($value === null || $value === '' || $value === 0 || $value === 0.0) {
            return null;
        }

        if (is_numeric($value) && (float) $value > 1000) {
            return ExcelDate::excelToDateTimeObject((float) $value);
        }

        return null;
    }
}
