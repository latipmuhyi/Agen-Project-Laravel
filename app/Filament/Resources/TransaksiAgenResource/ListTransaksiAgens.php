<?php

namespace App\Filament\Resources\TransaksiAgenResource\Pages;
use Illuminate\Support\Collection;
use App\Models\TambahCashSaldo;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\ModalAwal;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use App\Services\SaldoService;

use Filament\Resources\Components\Tab;
use Filament\Actions\Action;
use App\Models\TransaksiAgen;

use App\Filament\Resources\TransaksiAgenResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTransaksiAgens extends ListRecords
{
    protected static string $resource = TransaksiAgenResource::class;
    protected ?string $maxContentWidth = 'full';
protected $listeners = ['filtersChanged' => '$refresh'];


    
    public function updatedTableFilters(): void
    {
        $this->dispatch('filtersChanged', filters: $this->tableFilters);
    }


    protected function getHeaderActions(): array
    {
    return [
       Actions\CreateAction::make(),

            Action::make('DashboardOverview')
            ->label('📊 Dashboard Semua Toko')
            ->url(fn () => url('admin/' . request()->segment(2) . '/dashboard-overview'))
            ->color('success')
            ->icon('heroicon-o-chart-bar'),

            Action::make('laporanProfitHarian')
            ->label('📊 Laporan Profit Harian')
            ->url(fn () => url('admin/' . request()->segment(2) . '/laporan-profit-harian'))
            ->color('success')
            ->icon('heroicon-o-chart-bar'),
            
// laporan-profit-tahunan.blade.php
            Action::make('laporanProfitTahunan')
            ->label('📊 Laporan Profit Tahunan')
            ->url(fn () => url('admin/' . request()->segment(2) . '/laporan-profit-tahunan'))
            ->color('success')
            ->icon('heroicon-o-chart-bar'),

                    // Button WA tambahan
        Action::make('Kirim Laporan WhatsApp')
            ->label('📲 Kirim Laporan WhatsApp')
            ->color('success')
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->url(fn() => $this->generateWhatsAppLink()) // Pastikan mengarahkan ke link yang benar
            ->openUrlInNewTab(),


        ]; }

        protected function getHeaderWidgets(): array
        {
            return [
                \App\Filament\Resources\TransaksiAgenResource\Widgets\StatistikTransaksiOverview::class,
            ];
        }
        

public function getTabs(): array
{
    $selectedTeamId = $this->tableFilters['team_id'] ?? Filament::getTenant()?->id;
    $tanggal = $this->tableFilters['tanggal_transaksi']['tanggal'] ?? today()->toDateString();

    // Ambil semua akun aktif untuk team
    $akunList = \App\Models\ModalAwal::withoutGlobalScope('team')
        ->where('team_id', $selectedTeamId)
        ->get();

    // $transaksiHariIni = \App\Models\TransaksiAgen::where('team_id', $selectedTeamId)
    //     ->whereDate('tgl_transaksi', $tanggal)
    //     ->get();
    $transaksiHariIni = TransaksiAgen::withoutGlobalScopes()
        ->where('team_id', $selectedTeamId)
        ->whereDate('tgl_transaksi', $tanggal)
        ->get();

    // Hitung saldo per akun per tanggal
    $saldoPerAkun = [];
    $totalCash = 0;
    $totalNonCash = 0;
    $totalModal = 0;
$totalProfit = 0; // <-- inisialisasi profit di luar
    $tanggalRekonsiliasi = $tanggal; // ✅ penting: ambil dari filter

$adminLuarTarikTunai = $transaksiHariIni
    ->where('kategori_transaksi', 'TARIK_TUNAI')
    ->sum('admin_luar');
foreach ($akunList as $akun) {
    $isCash = strtoupper($akun->nama_akun) === 'CASH';

    // Sudah otomatis update di saldo_berubah, tidak perlu tambah admin_luar manual lagi!
    // $saldo = $akun->saldo_berubah;  ///!!!!!!PERHITUNGAN BENAR
    // $saldo = $akun->getSaldoPadaTanggalRekonstruksi($tanggal); // 👈 PERHITUNGAN SALAH  ///!!!!!!!!!

// $tanggalRekonsiliasi = $tanggal; // dari filter user

        $saldo = $akun->getSaldoPadaTanggalRekonstruksi($tanggalRekonsiliasi); // ✅ benar


    $totalModal += $saldo;
    if ($isCash) {
        $totalCash += $saldo;
    } else {
        $totalNonCash += $saldo;
    }

    $saldoPerAkun[] = [
        'id' => $akun->id,
        'nama_akun' => $akun->nama_akun,
        'saldo' => $saldo,
    ];
}





// 💡 Tambah profit lainnya (admin_dalam + admin_luar dari transaksi biasa)
// $totalProfit += $transaksiHariIni->sum(fn ($trx) =>
//     ($trx->admin_dalam ?? 0) + (($trx->kategori_transaksi !== 'TARIK_TUNAI') ? ($trx->admin_luar ?? 0) : 0)
// );
// $totalProfit += $transaksiHariIni->sum(function ($trx) {
//     return ($trx->admin_dalam ?? 0) + 
//            (($trx->kategori_transaksi !== 'TARIK_TUNAI') ? ($trx->admin_luar ?? 0) : 0);
// });
$totalProfit = $transaksiHariIni->sum(function ($trx) {
    return ($trx->admin_dalam ?? 0) + ($trx->admin_luar ?? 0);
});

    
$totalPotonganBank = $transaksiHariIni->sum('potongan_bank');
    $totalNetProfit = $totalProfit - $totalPotonganBank;

    $tabs = [];

    // 💰 TOTAL MODAL
$tabs['total_modal'] = Tab::make('💰 Total Modal')
    ->badge('Rp ' . number_format($totalModal, 0, ',', '.'))
    ->badgeColor('success');

    // Semua Transaksi
$tabs['all'] = Tab::make('📋')
    ->modifyQueryUsing(fn ($query) =>
        $query->where('team_id', $selectedTeamId)
            ->whereDate('tgl_transaksi', $tanggal)
            ->where('kategori_transaksi', '!=', 'CASH_SALDO')
    );

    // 🧮 KEUNTUNGAN
$tabs['total_profit'] = Tab::make('📊 KEUNTUNGAN')
    ->badge('Rp ' . number_format($totalNetProfit, 0, ',', '.'))
    ->badgeColor('info');

    // TABS CASH & NON CASH DARI DATA AKUN YANG ADA (DIPERBAIKI)
    foreach ($saldoPerAkun as $akun) {
        $tabs["akun_{$akun['id']}"] = Tab::make($akun['nama_akun'])
            ->badge('Rp ' . number_format($akun['saldo'], 0, ',', '.'))
            ->badgeColor(strtoupper($akun['nama_akun']) === 'CASH' ? 'danger' : 'primary')
            ->modifyQueryUsing(fn ($query) =>
                $query->where('team_id', $selectedTeamId)
                      ->whereDate('tgl_transaksi', $tanggal)
                      ->where(function ($q) use ($akun) {
                          $q->where('modal_awal_id', $akun['id'])
                            ->orWhere('transfer_ke', $akun['id']);
                      })
            );
    }

    return $tabs;
}



protected function getTableFilters(): array
{
    return [
        \Filament\Tables\Filters\Filter::make('tanggal_transaksi')
            ->label('Tanggal Transaksi')
            ->form([
                \Filament\Forms\Components\DatePicker::make('tanggal')
                    ->label('Pilih Tanggal')
                    ->reactive()
                    ->afterStateUpdated(fn () => null)
                    ->extraAttributes([
                        'x-on:change' => '$wire.dispatch("refreshTable")',
                    ]),
            ])
            ->indicateUsing(function (array $data): ?string {
                return isset($data['tanggal']) 
                    ? 'Tanggal: ' . \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y')
                    : null;
            }),
    ];
}


protected function getTableQuery(): Builder
{
    $selectedTeamId = Filament::getTenant()?->id;
    $tanggal = $this->tableFilters['tanggal_transaksi']['tanggal'] ?? now()->toDateString();

    return TransaksiAgen::query()
        ->where('team_id', $selectedTeamId)
        ->whereDate('tgl_transaksi', $tanggal);
}



protected function generateWhatsAppLink(): string
{
    $team = Filament::getTenant(); // Ini object Team (toko)
    $teamId = $team?->id;
    $namaCabang = strtoupper($team?->name ?? '❌ TIDAK DIKETAHUI');

    $akunList = ModalAwal::where('team_id', $teamId)->get(['nama_akun', 'saldo_berubah']);
    $totalSaldo = $akunList->sum('saldo_berubah');

    $tanggal = Carbon::now('Asia/Jakarta')->format('d-m-Y H:i:s');
    $namaUser = Auth::user()->name ?? 'User';

    $pesan = "*LAPORAN SUMBER DANA,*\n\n";
    $pesan .= "*CABANG : Agen {$namaCabang}*\n\n";
    $pesan .= "*Report By:* {$namaUser}\n";
    $pesan .= "*Generated at:* {$tanggal}\n\n";

    $counter = 1;
    foreach ($akunList as $akun) {
        $saldoFormat = number_format($akun->saldo_berubah, 0, ',', '.');
        $pesan .= "*{$counter}. {$akun->nama_akun}:* Rp {$saldoFormat}\n";
        $counter++;
    }

    $pesan .= "\n*TOTAL SALDO:* Rp " . number_format($totalSaldo, 0, ',', '.');

    return 'https://api.whatsapp.com/send/?text=' . urlencode($pesan) . '&tenant=' . $teamId;
}




        
        
}
