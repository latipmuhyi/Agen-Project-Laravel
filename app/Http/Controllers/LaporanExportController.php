<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransaksiAgen;
use App\Models\Team;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanProfitHarianExport;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanExportController extends Controller
{
    public function exportExcel(Request $request)
    {
        $bulan = $request->input('bulan', date('m'));
        $tahun = $request->input('tahun', date('Y'));
        $teamId = $request->input('team_id');

        return Excel::download(new LaporanProfitHarianExport($bulan, $tahun, $teamId), 'laporan_profit_harian.xlsx');
    }

    public function exportPDF(Request $request)
    {
        $bulan = $request->input('bulan', date('m'));
        $tahun = $request->input('tahun', date('Y'));
        $teamId = $request->input('team_id');

        $start = Carbon::create($tahun, $bulan)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $data = collect();
        $totalProfit = 0;

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $trx = TransaksiAgen::withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->whereDate('created_at', $date)
                ->get();

            $profit = $trx->sum(fn($t) => ($t->admin_dalam ?? 0) + ($t->admin_luar ?? 0));

            $data->push([
                'tanggal' => $date->toDateString(),
                'omset' => $trx->sum('nominal'),
                'profit' => $profit,
                'potongan_bank' => $trx->sum('potongan_bank'),
                'total_transaksi' => $trx->count(),
            ]);

            $totalProfit += $profit;
        }

        $pdf = Pdf::loadView('exports.laporan-profit-harian-pdf', [
            'data' => $data,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'totalProfit' => $totalProfit,
            'team' => Team::find($teamId),
        ])->setPaper('A4', 'portrait');

        return $pdf->download('laporan_profit_harian.pdf');
    }
}
