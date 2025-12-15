<?php

namespace App\Filament\Pages;

use App\Models\Team;
use Filament\Pages\Page;
use App\Models\ModalAwal;
use App\Models\Pengeluaran;
use App\Models\TransaksiAgen;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;

class LaporanProfitTahunan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static string $view = 'filament.pages.laporan-profit-tahunan';
    protected static ?string $title = 'Laporan Profit Tahunan';
    protected static ?string $navigationGroup = 'Laporan';
    protected ?string $maxContentWidth = 'full';
    protected static bool $shouldRegisterNavigation = false;


    public $tahun;
    public $dataTahunan;
    public $totalProfit;
        public $selectedTeamId;
    public $availableTeams;
        public $totalSummary;

    public function mount()
    {
        $this->tahun = request()->input('tahun', now()->year);
        $this->selectedTeamId = request()->input('team_id', Filament::getTenant()?->id);
        $this->availableTeams = Team::all();

        $this->generateReport();
    }

    public function generateReport()
    {
    $teamId = $this->selectedTeamId ?? Filament::getTenant()?->id;
        abort_if(!$teamId, 403, 'Tenant tidak aktif.');

        $this->dataTahunan = collect();

       $totalOmset = $totalProfitKotor = $totalProfitBersih = $totalPengeluaran = $totalTransaksi = $totalBiayaOperasional = $totalPotongan = 0;

        for ($month = 1; $month <= 12; $month++) {
            $start = Carbon::create($this->tahun, $month)->startOfMonth();
        $end = Carbon::create($this->tahun, $month)->endOfMonth();

        // Hindari hitung di masa depan
        if ($end->greaterThan(now())) {
            $end = now();
        }


            $akuns = ModalAwal::withoutGlobalScopes()->where('team_id', $teamId)->get();

            // $modalCash = $akuns->filter(fn ($a) => strtoupper($a->nama_akun) === 'CASH')
            //     ->sum(fn ($a) => $a->getSaldoPadaTanggalRekonstruksi($end->toDateString()));

            // $modalSaldoBank = $akuns->reject(fn ($a) => strtoupper($a->nama_akun) === 'CASH')
            //     ->sum(fn ($a) => $a->getSaldoPadaTanggalRekonstruksi($end->toDateString()));

       $modalCash = $akuns->where('nama_akun', 'CASH')->sum(function($a) use ($end) {
            return $a->getSaldoPadaTanggalRekonstruksi($end->toDateString());
        });

        $modalSaldoBank = $akuns->where('nama_akun', '!=', 'CASH')->sum(function($a) use ($end) {
            return $a->getSaldoPadaTanggalRekonstruksi($end->toDateString());
        });


// $omset = $profitKotor = $potonganBank = $biayaOperasional = 0;
            // $trx = TransaksiAgen::query()
            //     ->where('team_id', $teamId)
            //     ->whereBetween('tgl_transaksi', [$start, $end])
            //     ->get();
$jumlahTransaksi = 0;
$potonganBank = 0;
$biayaOperasional = 0;
$profitKotor = 0;
$omset = 0;

            foreach ($akuns as $akun) {
                $trx = TransaksiAgen::withoutGlobalScopes()
                    ->where('modal_awal_id', $akun->id)
                    ->where('team_id', $teamId)
                    ->whereBetween('tgl_transaksi', [$start, $end])
                    ->get();


                $jumlahTransaksi += $trx->count();


                $omset += $trx
                ->whereIn('kategori_transaksi', [
                    TransaksiAgen::KATEGORI_TRANSFER,
                    TransaksiAgen::KATEGORI_TARIK_TUNAI
                ])
                ->sum(fn($t) => $t->nominal ?? 0);
                $profitKotor += $trx->sum(fn ($t) => ($t->admin_dalam ?? 0) + ($t->admin_luar ?? 0));
            $potongan = $trx->sum(fn($t) => $t->potongan_bank ?? 0);
                $potonganBank += $potongan;
                        $biaya = $trx->where('kategori_transaksi', TransaksiAgen::KATEGORI_BIAYA_OPERASIONAL)
                ->sum(fn($t) => $t->nominal ?? 0);
                $biayaOperasional += $biaya + $potongan;


                // $omset += $trx->sum(fn($t) => $t->nominal ?? 0); 
            $profitBersih = $profitKotor - $biayaOperasional;
                // $transaksiCount += $trx->count();
            }
            $pengeluaran = Pengeluaran::withoutGlobalScopes()
                ->where('team_id', $teamId)
                ->whereBetween('tgl_transaksi', [$start, $end])
                ->sum('nominal');

            $profitBersih = $profitKotor - $biayaOperasional;

            $this->dataTahunan->push([
                'bulan' => $start->translatedFormat('F'),
                'modal_cash' => $modalCash,
                'modal_saldo_berubah' => $modalSaldoBank,
                'modal_total' => $modalCash + $modalSaldoBank,
                'omset' => $omset,
                'profit_kotor' => $profitKotor,
                'profit_bersih' => $profitBersih,
                'biaya_operasional' => $biayaOperasional,
                'pengeluaran' => $pengeluaran,
'total_transaksi' => $jumlahTransaksi,
                'potongan_bank' => $potonganBank, // Tambahkan ini

            ]);

            $totalOmset += $omset;
            $totalProfitKotor += $profitKotor;
            $totalProfitBersih += $profitBersih;
$totalPotongan += $potonganBank; // bukan $potongan
            $totalPengeluaran += $pengeluaran;
$totalTransaksi += $jumlahTransaksi; // dari per bulan
            $totalBiayaOperasional += $biayaOperasional;
        }

        $this->totalSummary = [
            'omset' => $totalOmset,
            'profit_kotor' => $totalProfitKotor,
            'profit_bersih' => $totalProfitBersih,
            'potongan_bank' => $totalPotongan,
            'pengeluaran' => $totalPengeluaran,
            'transaksi' => $totalTransaksi,
            'biaya_operasional' => $totalBiayaOperasional,
        ];
    }
}
