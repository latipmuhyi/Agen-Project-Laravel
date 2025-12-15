<?php

namespace App\Exports;

use App\Models\TransaksiAgen;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LaporanProfitTahunanExport implements FromCollection, WithHeadings
{
    protected $tahun, $teamId;

    public function __construct($tahun, $teamId)
    {
        $this->tahun = $tahun;
        $this->teamId = $teamId;
    }

    public function collection()
    {
        $data = collect();

        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($this->tahun, $month)->startOfMonth();
            $end = $start->copy()->endOfMonth();

            $trx = TransaksiAgen::withoutGlobalScopes()
                ->where('team_id', $this->teamId)
                ->whereBetween('created_at', [$start, $end])
                ->get();

            $data->push([
                $start->translatedFormat('F'),
                $trx->count(),
                $trx->sum('admin_dalam') + $trx->sum('admin_luar'),
                $trx->sum('nominal'),
            ]);
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Bulan',
            'Total Transaksi',
            'Total Profit',
            'Total Omset',
        ];
    }
}
