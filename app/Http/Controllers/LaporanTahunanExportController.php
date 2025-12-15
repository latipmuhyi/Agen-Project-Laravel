<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransaksiAgen;
use App\Models\Team;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanProfitTahunanExport;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanTahunanExportController extends Controller
{
    public function exportExcel(Request $request)
    {
        $tahun = $request->input('tahun');
        $teamId = $request->input('team_id');

        if (!$tahun || !$teamId) {
            abort(400, 'Parameter tahun dan team_id diperlukan.');
        }

        return Excel::download(
            new LaporanProfitTahunanExport($tahun, $teamId),
            "laporan_profit_tahunan_{$tahun}.xlsx"
        );
    }

    public function exportPDF(Request $request)
    {
        $tahun = $request->input('tahun');
        $teamId = $request->input('team_id');

        if (!$tahun || !$teamId) {
            abort(400, 'Parameter tahun dan team_id diperlukan.');
        }

        $data = collect();

        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($tahun, $month)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $trx = TransaksiAgen::withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->whereBetween('created_at', [$start, $end])
                ->get();

            $data->push([
                'bulan' => $start->translatedFormat('F'),
                'total_transaksi' => $trx->count(),
                'total_profit' => $trx->sum('admin_dalam') + $trx->sum('admin_luar'),
                'total_omset' => $trx->sum('nominal'),
            ]);
        }

        $totalProfit = $data->sum('total_profit');
        $team = Team::find($teamId);

        $pdf = Pdf::loadView('exports.laporan-profit-tahunan-pdf', compact('tahun', 'team', 'data', 'totalProfit'))
            ->setPaper('A4', 'portrait');

        return $pdf->download("laporan_profit_tahunan_{$tahun}.pdf");
    }
}
