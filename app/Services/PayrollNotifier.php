<?php

namespace App\Services;

use App\Models\GajiBulanan;
use Illuminate\Support\Facades\Http;
use Throwable;

class PayrollNotifier
{
    /**
     * @return array{telegram: bool, push: bool, message: string}
     */
    public function send(GajiBulanan $gaji): array
    {
        $gaji->loadMissing('karyawan.user', 'karyawan.jabatan');
        $text = $this->slipText($gaji);
        $telegram = $this->telegram($gaji->karyawan?->telegram_chat_id, $text);
        $push = false;

        $user = $gaji->karyawan?->user;
        if ($user) {
            app(NotificationService::class)->notifyUser($user, 'payroll', 'Slip gaji', $text, [
                'gaji_id' => $gaji->id,
            ]);
            $push = true;
        }

        if ($telegram || $push) {
            $gaji->forceFill(['notified_at' => now()])->save();
        }

        $parts = [];
        $parts[] = $telegram ? 'Telegram terkirim' : 'Telegram tidak terkirim';
        $parts[] = $push ? 'push terkirim' : 'akun belum terhubung, push dilewati';

        return [
            'telegram' => $telegram,
            'push' => $push,
            'message' => implode(', ', $parts).'.',
        ];
    }

    /**
     * @return list<array{label: string, amount: string}>
     */
    public function components(GajiBulanan $gaji): array
    {
        $rows = [];

        foreach ([
            'Gaji pokok' => $gaji->gaji_pokok,
            'Uang makan' => $gaji->uang_makan,
            'Tunjangan masa kerja' => $gaji->tunjangan_masa_kerja,
            'Tunjangan jabatan' => $gaji->tunjangan_jabatan,
            'Bonus bulanan' => $gaji->bonus_bulanan,
            'Bonus tahunan' => $gaji->bonus_tahunan,
            'Bonus lainnya' => $gaji->bonus_lainnya,
            'THR' => $gaji->thr,
        ] as $label => $amount) {
            if ((int) $amount > 0) {
                $rows[] = ['label' => $label, 'amount' => $this->rupiah((int) $amount)];
            }
        }

        return $rows;
    }

    public function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    public function slipText(GajiBulanan $gaji): string
    {
        $karyawan = $gaji->karyawan;
        $nama = $karyawan?->nama ?: 'Karyawan';
        $bulan = $this->bulan((int) $gaji->bulan);
        $lines = [
            'Halo '.$nama.',',
            '',
            'Salary kamu bulan '.$bulan.' tahun '.$gaji->tahun.' sudah di transfer, berikut rinciannya:',
            '',
            'Slip Gaji — GMT',
            'Periode: '.$bulan.' '.$gaji->tahun,
        ];

        $nip = trim((string) $karyawan?->nip);
        if ($nip !== '') {
            $lines[] = 'NIP: '.$nip;
        }

        $jabatan = trim((string) $karyawan?->jabatan?->nama);
        if ($jabatan !== '') {
            $lines[] = 'Jabatan: '.$jabatan;
        }

        foreach ($this->components($gaji) as $row) {
            $lines[] = $row['label'].': '.$row['amount'];
        }

        $lines[] = 'Total diterima: '.$this->rupiah($gaji->total());

        if ($gaji->tanggal_dibayarkan) {
            $lines[] = 'Tgl dibayarkan: '.$gaji->tanggal_dibayarkan->format('Y-m-d');
        }

        $note = trim((string) $gaji->note);
        if ($note !== '') {
            $lines[] = 'Note: '.$note;
        }

        return implode("\n", $lines);
    }

    private function telegram(?string $chatId, string $text): bool
    {
        $token = config('services.telegram.bot_token');
        $chatId = trim((string) $chatId);

        if (! is_string($token) || $token === '' || $chatId === '') {
            return false;
        }

        try {
            $response = Http::timeout(8)->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                'chat_id' => $chatId,
                'text' => $text,
                'disable_web_page_preview' => true,
            ]);

            return $response->successful() && $response->json('ok') === true;
        } catch (Throwable) {
            return false;
        }
    }

    private function bulan(int $bulan): string
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$bulan] ?? (string) $bulan;
    }

}
