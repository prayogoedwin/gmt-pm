<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip gaji {{ $gaji->karyawan?->nama }}</title>
    <style>
        body { margin: 0; background: #f6f6f5; color: #111; font-family: system-ui, sans-serif; }
        main { max-width: 640px; margin: 32px auto; background: #fff; border: 1px solid #e6e6e4; border-radius: 16px; padding: 28px; }
        h1 { margin: 0 0 4px; font-size: 22px; }
        .muted { color: #737373; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        td { padding: 8px 0; border-bottom: 1px solid #e6e6e4; }
        td:last-child { text-align: right; }
        .total td { font-weight: 700; border-bottom: 0; }
        button { margin-top: 20px; background: #111; color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; }
        @media print {
            body { background: #fff; }
            main { margin: 0; border: 0; }
            button { display: none; }
        }
    </style>
</head>
<body>
<main>
    <div class="muted">Slip gaji</div>
    <h1>{{ $gaji->karyawan?->nama }}</h1>
    @if (filled($gaji->karyawan?->jabatan?->nama))
        <div>{{ $gaji->karyawan->jabatan->nama }}</div>
    @endif
    @if (filled($gaji->karyawan?->nip))
        <div class="muted">NIP {{ $gaji->karyawan->nip }}</div>
    @endif
    <div class="muted" style="margin-top: 12px;">
        Periode {{ ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$gaji->bulan] ?? $gaji->bulan }} {{ $gaji->tahun }}
    </div>
    @if ($gaji->tanggal_dibayarkan)
        <div class="muted">Dibayar {{ $gaji->tanggal_dibayarkan->format('d M Y') }}</div>
    @endif
    <table>
        @foreach ($lines as $line)
            <tr>
                <td>{{ $line['label'] }}</td>
                <td>{{ $line['amount'] }}</td>
            </tr>
        @endforeach
        <tr class="total">
            <td>Total diterima</td>
            <td>{{ $total }}</td>
        </tr>
    </table>
    @if (filled($gaji->note))
        <p>{{ $gaji->note }}</p>
    @endif
    <button type="button" onclick="window.print()">Cetak</button>
</main>
</body>
</html>
