<?php

namespace App\Exports;

use App\Models\TransaksiAgen;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LaporanProfitHarianExport implements FromCollection, WithHeadings
{
    protected $bulan, $tahun, $teamId;

    public function __construct($bulan, $tahun, $teamId)
    {
        $this->bulan = $bulan;
        $this->tahun = $tahun;
        $this->teamId = $teamId;
    }

    public function collection()
    {
        $start = Carbon::create($this->tahun, $this->bulan)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $data = collect();

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $trx = TransaksiAgen::withoutGlobalScopes()
                ->where('team_id', $this->teamId)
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
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Omset',
            'Profit',
            'Potongan Bank',
            'Total Transaksi',
        ];
    }
}
