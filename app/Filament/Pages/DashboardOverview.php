<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Team;
use App\Models\ModalAwal;
use App\Models\TransaksiAgen;
use App\Models\Pengeluaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;


class DashboardOverview extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-bar';
    protected static string $view = 'filament.pages.dashboard-overview';
    protected static ?string $navigationLabel = 'Dashboard Semua Toko';
    protected ?string $maxContentWidth = 'full';
    


    public $filterAkunPerTeam = [];
    public $filterTanggal = 'harian';
    public $selectedDate;

    public function mount(): void
    {
        $this->selectedDate = now()->toDateString();
    }

public function getTahunProperty()
{
    return Carbon::parse($this->selectedDate)->year;
}


public function getSemuaTokoProperty(): array
{
    $teams = Team::all();
    $data = [];
    $parsedDate = Carbon::parse($this->selectedDate);

    foreach ($teams as $team) {
        $akuns = ModalAwal::withoutGlobalScopes()
            ->where('team_id', $team->id)
            ->when(
                isset($this->filterAkunPerTeam[$team->id]) && $this->filterAkunPerTeam[$team->id] != 'all',
                fn ($query) => $query->where('id', $this->filterAkunPerTeam[$team->id])
            )
            ->get(); 

        $cashAccounts = $akuns->filter(fn ($a) => strtoupper($a->nama_akun) === 'CASH');
        $nonCashAccounts = $akuns->reject(fn ($a) => strtoupper($a->nama_akun) === 'CASH');

$modalCash = $cashAccounts->sum(fn ($a) => $a->getSaldoPadaTanggalRekonstruksi($this->selectedDate));

$modalSaldoBank = $nonCashAccounts->sum(fn ($a) => $a->getSaldoPadaTanggalRekonstruksi($this->selectedDate));


        $modalTotal = $modalCash + $modalSaldoBank;

        $teamOmset = $teamProfitKotor = $teamPotongan = $teamTransaksi = 0;
        $teamBiayaOperasional = $teamPengeluaran = 0;

        foreach ($akuns as $akun) {
$trxQuery = TransaksiAgen::withoutGlobalScopes()
    ->where('modal_awal_id', $akun->id)
    ->where('team_id', $team->id)
    ->whereIn('kategori_transaksi', ['TRANSFER', 'TARIK_TUNAI']);


            if ($this->filterTanggal === 'harian') {
                $trxQuery->whereDate('tgl_transaksi', $this->selectedDate);
            } elseif ($this->filterTanggal === 'bulanan') {
                $trxQuery->whereMonth('tgl_transaksi', $parsedDate->month)->whereYear('tgl_transaksi', $parsedDate->year);
            } elseif ($this->filterTanggal === 'tahunan') {
                $trxQuery->whereYear('tgl_transaksi', $parsedDate->year);
            }

            $trx = $trxQuery->get();

$teamOmset += $trx->whereIn('kategori_transaksi', ['TRANSFER', 'TARIK_TUNAI'])->sum('nominal');

            $teamProfitKotor += $trx->sum(fn ($t) => ($t->admin_dalam ?? 0) + ($t->admin_luar ?? 0));
            $teamPotongan += $trx->sum('potongan_bank');
           $teamBiayaOperasional += $trx->where('kategori_transaksi', TransaksiAgen::KATEGORI_BIAYA_OPERASIONAL)->sum('nominal') + $trx->sum('potongan_bank');

            $teamTransaksi += $trx->count();
        }

        $teamProfitBersih = $teamProfitKotor - $teamBiayaOperasional;

        $teamPengeluaran = Pengeluaran::withoutGlobalScopes()
            ->where('team_id', $team->id)
            ->when($this->filterTanggal === 'harian', fn ($q) => $q->whereDate('tgl_transaksi', $this->selectedDate))
            ->when($this->filterTanggal === 'bulanan', fn ($q) => $q->whereMonth('tgl_transaksi', $parsedDate->month)->whereYear('tgl_transaksi', $parsedDate->year))
            ->when($this->filterTanggal === 'tahunan', fn ($q) => $q->whereYear('tgl_transaksi', $parsedDate->year))
            ->sum('nominal');

        $data[] = [
            'id' => $team->id,
            'nama' => $team->name,
            'modal_cash' => $modalCash,
            'modal_saldo_berubah' => $modalSaldoBank,
            'modal_total' => $modalTotal,
            'omset' => $teamOmset,
            'profit_kotor' => $teamProfitKotor,
            'profit_bersih' => $teamProfitBersih,
            'potongan_bank' => $teamPotongan,
            'biaya_operasional' => $teamBiayaOperasional,
            'pengeluaran' => $teamPengeluaran,
            'total_transaksi' => $teamTransaksi,
        ];
    }

    return $data;
        return Cache::remember("semua_toko_{$this->selectedDate}_{$this->filterTanggal}", 60, function () {
        // isi original getSemuaTokoProperty di sini
    });
}



   public function getTotalGlobalProperty(): array
{
    $totalCash = $totalSaldo = $totalOmset = $totalProfitKotor = $totalProfitBersih = $totalPotongan = $totalBiayaOperasional = $totalPengeluaran = $totalTransaksi = 0;

    foreach ($this->semuaToko as $toko) {
        $totalCash += $toko['modal_cash'];
        $totalSaldo += $toko['modal_saldo_berubah'];
        $totalOmset += $toko['omset'];
        $totalProfitKotor += $toko['profit_kotor'];
        $totalProfitBersih += $toko['profit_bersih'];
        $totalPotongan += $toko['potongan_bank'];
        $totalBiayaOperasional += $toko['biaya_operasional'];
        $totalPengeluaran += $toko['pengeluaran'];
        $totalTransaksi += $toko['total_transaksi'];
    }

    return [
        'modal_cash' => $totalCash,
        'modal_saldo_berubah' => $totalSaldo,
        'modal_total' => $totalCash + $totalSaldo,
        'omset' => $totalOmset,
        'profit_kotor' => $totalProfitKotor,
        'profit_bersih' => $totalProfitBersih,
        'potongan_bank' => $totalPotongan,
        'biaya_operasional' => $totalBiayaOperasional,
        'pengeluaran' => $totalPengeluaran,
        'total_transaksi' => $totalTransaksi,
    ];
}
}