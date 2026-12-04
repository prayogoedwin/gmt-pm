<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GajiBulanan;
use App\Models\Karyawan;
use App\Support\SimpegAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KepegawaianController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $manages = SimpegAccess::manages($request->user());
        $own = $request->user()->karyawan;

        $karyawan = $manages
            ? Karyawan::query()->with(['jabatan', 'user'])->orderBy('nama')->get()
            : collect($own ? [$own->load(['jabatan', 'user'])] : []);

        $slips = GajiBulanan::query()
            ->with('karyawan:id,nama,nip')
            ->when(! $manages, function ($query) use ($own) {
                $query->where('karyawan_id', $own?->id ?? 0);
            })
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        return response()->json([
            'can_manage' => $manages,
            'karyawan' => $karyawan->map(fn (Karyawan $item) => [
                'id' => $item->id,
                'nama' => $item->nama,
                'nip' => $item->nip,
                'user_id' => $item->user_id,
                'email' => $item->user?->email,
                'jabatan' => $item->jabatan?->nama,
                'gaji_pokok' => $item->gaji_pokok,
                'status' => $item->status,
                'tanggal_masuk' => $item->tanggal_masuk?->toDateString(),
            ])->values(),
            'slips' => $slips->map(fn (GajiBulanan $gaji) => [
                'id' => $gaji->id,
                'karyawan' => $gaji->karyawan?->nama,
                'bulan' => $gaji->bulan,
                'tahun' => $gaji->tahun,
                'total' => $gaji->total(),
                'tanggal_dibayarkan' => $gaji->tanggal_dibayarkan?->toDateString(),
                'note' => $gaji->note,
            ])->values(),
        ]);
    }
}
