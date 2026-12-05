<?php

namespace App\Http\Controllers;

use App\Models\GajiBulanan;
use App\Services\PayrollNotifier;

class GajiSlipController extends Controller
{
    public function __invoke(GajiBulanan $gaji, PayrollNotifier $notifier)
    {
        abort_unless(auth()->user()?->can('view_gaji::bulanan'), 403);

        $gaji->loadMissing('karyawan.jabatan');

        return view('gaji.slip', [
            'gaji' => $gaji,
            'lines' => $notifier->components($gaji),
            'total' => $notifier->rupiah($gaji->total()),
        ]);
    }
}
