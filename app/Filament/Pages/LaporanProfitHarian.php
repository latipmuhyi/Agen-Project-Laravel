<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\ModalAwal;
use App\Models\Pengeluaran;
// use App\Models\TransaksiAgen;
use App\Models\TransaksiAgen;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use App\Filament\Pages\DashboardOverview;
use App\Models\Team; // pastikan ini sudah ada
use Illuminate\Support\Facades\DB;

class LaporanProfitHarian extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static string $view = 'filament.pages.laporan-profit-harian';
    protected static ?string $title = 'Laporan Profit Harian';
    protected static ?string $navigationGroup = 'Laporan';
    protected ?string $maxContentWidth = 'full';
    protected static bool $shouldRegisterNavigation = false;

    public $bulan;
    public $tahun;
    public $dataHarian;
    public $totalProfitBersih;
    public $selectedTeamId;
    public $availableTeams;
    public $summary;

    public function mount()
    {
        $this->bulan = request()->input('bulan', date('m'));
        $this->tahun = request()->input('tahun', date('Y'));
        $this->selectedTeamId = request()->input('team_id', Filament::getTenant()?->id);
        $this->availableTeams = Team::all();
        $this->generateReport();
    }

public function generateReport()
{
    $teamId = $this->selectedTeamId ?? Filament::getTenant()?->id;
    abort_if(!$teamId, 403, 'Tenant tidak aktif.');

    $start = Carbon::create($this->tahun, $this->bulan)->startOfMonth();
    $end = $start->copy()->endOfMonth();

    $this->dataHarian = collect();

    $totalProfitKotor = $totalProfitBersih = $totalOmset = $totalTransaksi = 0;
    $totalPotongan = $biayaOperasional = $totalPengeluaran = 0;

    // Nilai pembanding awal (hari sebelum bulan berjalan)
    $baselineDate = $start->copy()->subDay();

    $prevCash = ModalAwal::where('team_id', $teamId)
        ->where('nama_akun', 'CASH')
        ->get()
        ->sum(fn($akun) => $akun->getSaldoPadaTanggalRekonstruksi($baselineDate->toDateString()));

    $prevSaldo = ModalAwal::where('team_id', $teamId)
        ->where('nama_akun', '!=', 'CASH')
        ->get()
        ->sum(fn($akun) => $akun->getSaldoPadaTanggalRekonstruksi($baselineDate->toDateString()));

    $prevTotalModal = $prevCash + $prevSaldo;

    // foreach (range(0, $end->day - 1) as $i) {
    //     $date = $start->copy()->addDays($i);
    $today = Carbon::today();
foreach (range(0, $end->day - 1) as $i) {
    $date = $start->copy()->addDays($i);
    if ($date->gt($today)) break;


        $cash = ModalAwal::where('team_id', $teamId)
            ->where('nama_akun', 'CASH')
            ->get()
            ->sum(fn($akun) => $akun->getSaldoPadaTanggalRekonstruksi($date->toDateString()));

        $saldo = ModalAwal::where('team_id', $teamId)
            ->where('nama_akun', '!=', 'CASH')
            ->get()
            ->sum(fn($akun) => $akun->getSaldoPadaTanggalRekonstruksi($date->toDateString()));

        $totalModal = $cash + $saldo;

        $trx = TransaksiAgen::query()
            ->where('team_id', $teamId)
            ->whereNotNull('tgl_transaksi')
            ->whereDate('tgl_transaksi', $date)
            ->get();

        $jumlahTransaksi = $trx->count();
        $omset = $trx
    ->whereIn('kategori_transaksi', [
        TransaksiAgen::KATEGORI_TRANSFER,
        TransaksiAgen::KATEGORI_TARIK_TUNAI
    ])
    ->sum(fn($t) => $t->nominal ?? 0);

        $profitKotor = $trx->sum(fn($t) => ($t->admin_dalam ?? 0) + ($t->admin_luar ?? 0));
        $potongan = $trx->sum(fn($t) => $t->potongan_bank ?? 0);


$biaya = $trx->where('kategori_transaksi', TransaksiAgen::KATEGORI_BIAYA_OPERASIONAL)->sum(fn($t) => $t->nominal ?? 0)
    + $trx->sum(fn($t) => $t->potongan_bank ?? 0);


        $profitBersih = $profitKotor - $biaya;

        $pengeluaranHarian = Pengeluaran::withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->whereDate('tgl_transaksi', $date)
            ->sum('nominal');

            $modeLengkap = request()->input('mode') === 'lengkap';

        // Tampilkan hanya jika berubah atau ada transaksi
$harusTampil = $modeLengkap || (
    $date->lte(Carbon::today()) && (
        ((float)$cash != (float)$prevCash)
        || ((float)$saldo != (float)$prevSaldo)
        || ((float)$totalModal != (float)$prevTotalModal)
        || ($jumlahTransaksi > 0)
    )
);


        $cashDisplay = $harusTampil ? $cash : null;
        $saldoDisplay = $harusTampil ? $saldo : null;
        $totalModalDisplay = $harusTampil ? $totalModal : null;

        $this->dataHarian->push([
            'tanggal' => $date->toDateString(),
            'modal_total' => $totalModalDisplay,
            'modal_cash' => $cashDisplay,
            'modal_saldo_berubah' => $saldoDisplay,
            'omset' => $omset,
            'profit_kotor' => $profitKotor,
            'profit_bersih' => $profitBersih,
            'potongan_bank' => $potongan,
            'biaya_operasional' => $biaya,
            'pengeluaran' => $pengeluaranHarian,
            'total_transaksi' => $jumlahTransaksi,
        ]);

        // Simpan pembanding
        $prevCash = (float)$cash;
        $prevSaldo = (float)$saldo;
        $prevTotalModal = (float)$totalModal;

        // Akumulasi summary
        $totalOmset += $omset;
        $totalProfitKotor += $profitKotor;
        $totalProfitBersih += $profitBersih;
        $totalPotongan += $potongan;
        $biayaOperasional += $biaya;
        $totalPengeluaran += $pengeluaranHarian;
        $totalTransaksi += $jumlahTransaksi;
    }

    // Summary akhir bulan
$endDateString = $this->dataHarian->last()['tanggal'] ?? $end->toDateString();


    
    $cashAkhir = ModalAwal::where('team_id', $teamId)
        ->where('nama_akun', 'CASH')
        ->get()
        ->sum(fn($akun) => method_exists($akun, 'getSaldoPadaTanggalRekonstruksi')
            ? $akun->getSaldoPadaTanggalRekonstruksi($endDateString)
            : 0);

    $saldoAkhir = ModalAwal::where('team_id', $teamId)
        ->where('nama_akun', '!=', 'CASH')
        ->get()
        ->sum(fn($akun) => method_exists($akun, 'getSaldoPadaTanggalRekonstruksi')
            ? $akun->getSaldoPadaTanggalRekonstruksi($endDateString)
            : 0);

    $modalAkhir = $cashAkhir + $saldoAkhir;

    $pengeluaran = Pengeluaran::withoutGlobalScopes()
        ->where('team_id', $teamId)
        ->whereMonth('tgl_transaksi', $this->bulan)
        ->whereYear('tgl_transaksi', $this->tahun)
        ->sum('nominal');

    $this->summary = [
        'modal_cash' => $cashAkhir,
        'modal_saldo_berubah' => $saldoAkhir,
        'modal_total' => $modalAkhir,
        'omset' => $totalOmset,
        'profit_kotor' => $totalProfitKotor,
        'profit_bersih' => $totalProfitBersih,
        'potongan_bank' => $totalPotongan,
        'biaya_operasional' => $biayaOperasional,
        'pengeluaran' => $pengeluaran,
        'total_transaksi' => $totalTransaksi,
    ];

    $this->totalProfitBersih = $totalProfitBersih;
}

}