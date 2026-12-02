<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PrintController extends Controller
{
    public function resi($kode_tracking)
    {
        $pengaduan = Pengaduan::with(['user', 'kategori'])
            ->where('kode_tracking', $kode_tracking)
            ->firstOrFail();

        if (!Gate::allows('printResi', $pengaduan)) {
            abort(403, 'Unauthorized action.');
        }

        $settings = Setting::allCached();
        $ttd = [
            'jabatan' => $settings['ttd_jabatan'] ?? 'Admin Sistem Kembaran Ngadu',
            'nama' => $settings['ttd_nama'] ?? '',
            'file' => $settings['ttd_file'] ?? null,
        ];

        return view('print.resi', compact('pengaduan', 'ttd', 'settings'));
    }

    public function laporan(Request $request)
    {
        if (!Gate::allows('manage', Pengaduan::class)) {
            abort(403, 'Unauthorized action.');
        }

        $query = Pengaduan::with(['user', 'kategori']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $pengaduans = $query->orderBy('created_at', 'desc')->get();

        $filterInfo = [
            'status'     => $request->status,
            'start_date' => $request->start_date,
            'end_date'   => $request->end_date,
        ];

        $settings = Setting::allCached();

        return view('print.rekap-laporan', compact('pengaduans', 'filterInfo', 'settings'));
    }
}
