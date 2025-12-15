<?php

namespace App\Filament\Resources\TransaksiAgenResource\Widgets;

// use App\Models\Pengeluaran;
use App\Models\TransaksiAgen;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;

class StatistikTransaksiOverview extends BaseWidget
{
    public ?string $tanggalTerfilter = null;


protected static string $view = 'filament.widgets.statistik-transaksi-overview';

    protected $listeners = ['filtersChanged' => 'updateTanggal'];

    public function updateTanggal($filters)
    {
        $this->tanggalTerfilter = $filters['tanggal_transaksi']['tanggal'] ?? now()->toDateString();
    }

    protected function getStats(): array
    {
        $teamId = Filament::getTenant()?->id;
        $tanggal = $this->tanggalTerfilter ?? now()->toDateString();

        $transfer = TransaksiAgen::where('team_id', $teamId)
            ->where('kategori_transaksi', 'TRANSFER')
            ->whereDate('tgl_transaksi', $tanggal)
            ->sum('nominal');

        $tarikTunai = TransaksiAgen::where('team_id', $teamId)
            ->where('kategori_transaksi', 'TARIK_TUNAI')
            ->whereDate('tgl_transaksi', $tanggal)
            ->sum('nominal');

        // $omset = TransaksiAgen::where('team_id', $teamId)
        //     ->whereDate('tgl_transaksi', $tanggal)
        //     ->sum('nominal');

        $omset = $transfer + $tarikTunai;

        $potonganBank = TransaksiAgen::where('team_id', $teamId)
            ->whereDate('tgl_transaksi', $tanggal)
            ->sum('potongan_bank');

        $biayaOperasionalNominal = TransaksiAgen::where('team_id', $teamId)
            ->where('kategori_transaksi', 'BIAYA_OPERASIONAL')
            ->whereDate('tgl_transaksi', $tanggal)
            ->sum('nominal');

        $biayaOperasional = $biayaOperasionalNominal + $potonganBank;

        $profit = TransaksiAgen::where('team_id', $teamId)
            ->whereDate('tgl_transaksi', $tanggal)
            ->sum(\DB::raw('IFNULL(admin_dalam,0) + IFNULL(admin_luar,0)'));

        return [

    Stat::make('KEUNTUNGAN', 'Rp ' . number_format($profit, 0, ',', '.'))
        ->color('info')
        ->description('Total Keuntungan')
        ->extraAttributes(['class' => 'text-xs']), 
   

    Stat::make('OMSET', 'Rp ' . number_format($omset, 0, ',', '.'))
        ->color('success')
        ->description('Total Omset')
        ->extraAttributes(['class' => 'text-xs']),


    Stat::make('POTONGAN BANK', 'Rp ' . number_format($potonganBank, 0, ',', '.'))
        ->color('gray')
        ->description('Total Potongan Bank')
        ->extraAttributes(['class' => 'text-xs']),



    Stat::make('TRANSFER', 'Rp ' . number_format($transfer, 0, ',', '.'))
        ->color('primary')
        ->description('Total Transfer')
        
        ->extraAttributes(['class' => 'text-xs']),


    Stat::make('TARIK TUNAI', 'Rp ' . number_format($tarikTunai, 0, ',', '.'))
        ->color('danger')
        ->description('Total Tarik Tunai')
        
        ->extraAttributes(['class' => 'text-xs']),


    Stat::make('BIAYA OPERASIONAL', 'Rp ' . number_format($biayaOperasional, 0, ',', '.'))
        ->color('success')
        ->description('Total Biaya Operasional')
        ->extraAttributes(['class' => 'text-xs']),

];

    }

    protected static ?int $columns = 5;
}
