<?php

namespace App\Filament\Resources\TambahCashSaldoResource\Pages;
use App\Models\ModalAwal;
use Filament\Resources\Components\Tab;



use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;


use App\Filament\Resources\TambahCashSaldoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTambahCashSaldos extends ListRecords
{

    protected static string $resource = TambahCashSaldoResource::class;
    // ✅ Tambahkan ini untuk mengubah layout menjadi layar penuh
    protected ?string $maxContentWidth = 'full';
protected $listeners = ['filtersChanged' => '$refresh'];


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
                ->indicateUsing(fn (array $data): ?string =>
                    isset($data['tanggal']) 
                        ? 'Tanggal: ' . \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y')
                        : null
            ),
    ];
}


    public function updatedTableFilters(): void
    {
    $this->dispatch('filtersChanged', filters: $this->tableFilters);
    }


    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

public function getTabs(): array
{
    $teamId = Filament::getTenant()?->id;
    $tanggal = $this->tableFilters['tanggal_transaksi']['tanggal'] ?? today()->toDateString();

    // Ambil seluruh akun hanya sekali
    $akunList = ModalAwal::where('team_id', $teamId)
        ->get(['id', 'nama_akun', 'saldo_berubah']);

    // Query sekali untuk seluruh afterTanggal, group by akun
    $afterTanggalCollection = \App\Models\TambahCashSaldo::where('team_id', $teamId)
        ->whereDate('tgl_transaksi', '>', $tanggal)
        ->where(function ($q) {
            $q->whereNull('keterangan')
                ->orWhere('keterangan', 'not like', 'Profit dari transaksi%');
        })
        ->get(['modal_awal_id', 'nominal']);

    // Group by modal_awal_id, sum nominal per akun
    $afterTanggalSums = $afterTanggalCollection
        ->groupBy('modal_awal_id')
        ->map(fn ($rows) => $rows->sum('nominal'));

    $tabs = [
        'all' => Tab::make('Semua Akun')
            ->modifyQueryUsing(fn ($query) =>
                $query->where('team_id', $teamId)
                    ->whereDate('tgl_transaksi', $tanggal)
                    ->where(function ($q) {
                        $q->whereNull('keterangan')
                            ->orWhere('keterangan', 'not like', 'Profit dari transaksi%');
                    })
            )
            ->extraAttributes(['class' => 'text-xs whitespace-nowrap']),
    ];

    foreach ($akunList as $akun) {
        $afterTanggal = $afterTanggalSums[$akun->id] ?? 0;
        $saldoAkhir = ($akun->saldo_berubah ?? 0) - $afterTanggal;

        $tabs["akun_{$akun->id}"] = Tab::make($akun->nama_akun)
            ->modifyQueryUsing(fn ($query) =>
                $query->where('team_id', $teamId)
                    ->where('modal_awal_id', $akun->id)
                    ->whereDate('tgl_transaksi', $tanggal)
                    ->where(function ($q) {
                        $q->whereNull('keterangan')
                            ->orWhere('keterangan', 'not like', 'Profit dari transaksi%');
                    })
            )
            ->badge('Rp ' . number_format($saldoAkhir, 0, ',', '.'))
            ->badgeColor('primary')
            ->extraAttributes(['class' => 'text-xs whitespace-nowrap']);
    }

    return $tabs;
}


protected function getTableQuery(): Builder
{
    $query = parent::getTableQuery();

    $tanggal = $this->tableFilters['tanggal_transaksi']['tanggal'] ?? null;

    if ($tanggal) {
        $query->whereDate('tgl_transaksi', $tanggal);
    }

    return $query;
}



}
