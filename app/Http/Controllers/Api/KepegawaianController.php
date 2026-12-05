<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GajiBulanan;
use App\Models\Karyawan;
use App\Services\PayrollChart;
use App\Support\SimpegAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KepegawaianController extends Controller
{
    public function mine(Request $request): JsonResponse
    {
        $karyawan = $request->user()->karyawan?->load(['jabatan', 'user']);
        $slips = $karyawan
            ? $karyawan->gaji()->orderByDesc('tahun')->orderByDesc('bulan')->get()
            : collect();

        return response()->json([
            'profile' => $karyawan ? $this->profile($karyawan) : null,
            'slips' => $slips->map(fn (GajiBulanan $gaji): array => $this->slip($gaji))->values(),
        ]);
    }

    public function chart(Request $request): JsonResponse
    {
        $tahun = (string) $request->query('tahun', 'all');
        $user = $request->user();
        $chart = app(PayrollChart::class);

        if (SimpegAccess::manages($user)) {
            $karyawanId = $request->filled('karyawan_id') ? $request->integer('karyawan_id') : null;
        } else {
            $karyawanId = $user->karyawan?->id;
        }

        return response()->json($chart->series($karyawanId, $tahun));
    }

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

    /**
     * @return array{nama: string, nip: string, email: ?string, jabatan: ?string, gaji_pokok: int, tanggal_masuk: ?string, telegram_chat_id: ?string, status: string}
     */
    private function profile(Karyawan $karyawan): array
    {
        return [
            'nama' => $karyawan->nama,
            'nip' => $karyawan->nip,
            'email' => $karyawan->user?->email,
            'jabatan' => $karyawan->jabatan?->nama,
            'gaji_pokok' => $karyawan->gaji_pokok,
            'uang_makan' => $karyawan->uang_makan,
            'tunjangan_masa_kerja' => $karyawan->tunjangan_masa_kerja,
            'tunjangan_jabatan' => $karyawan->tunjangan_jabatan,
            'tanggal_masuk' => $karyawan->tanggal_masuk?->toDateString(),
            'telegram_chat_id' => $karyawan->telegram_chat_id,
            'status' => $karyawan->status,
        ];
    }

    /**
     * @return array{id: int, bulan: int, tahun: int, gaji_pokok: int, bonus_bulanan: int, bonus_tahunan: int, bonus_lainnya: int, thr: int, total: int, tanggal_dibayarkan: ?string, note: ?string}
     */
    private function slip(GajiBulanan $gaji): array
    {
        return [
            'id' => $gaji->id,
            'bulan' => $gaji->bulan,
            'tahun' => $gaji->tahun,
            'gaji_pokok' => $gaji->gaji_pokok,
            'uang_makan' => $gaji->uang_makan,
            'tunjangan_masa_kerja' => $gaji->tunjangan_masa_kerja,
            'tunjangan_jabatan' => $gaji->tunjangan_jabatan,
            'bonus_bulanan' => $gaji->bonus_bulanan,
            'bonus_tahunan' => $gaji->bonus_tahunan,
            'bonus_lainnya' => $gaji->bonus_lainnya,
            'thr' => $gaji->thr,
            'total' => $gaji->total(),
            'tanggal_dibayarkan' => $gaji->tanggal_dibayarkan?->toDateString(),
            'note' => $gaji->note,
        ];
    }
}
