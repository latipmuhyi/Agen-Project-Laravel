<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MutasiAntarTimResource\Pages;
use App\Filament\Resources\MutasiAntarTimResource\RelationManagers;
use Filament\Tables\Actions\CreateAction; // agar tampilannya form nya kecil gk full layar
use App\Models\MutasiAntarTim;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Get;
use Filament\Facades\Filament;
use App\Models\Team;


use App\Filament\Resources\MutasiAntarTimResource;
use Filament\Resources\Pages\CreateRecord;


use App\Models\ModalAwal;



use Filament\Support\RawJs;


use Filament\Tables\Filters\SelectFilter;

class MutasiAntarTimResource extends Resource
{
    protected static ?string $model = MutasiAntarTim::class;
        protected ?string $maxContentWidth = 'full';
    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';
    protected static ?string $navigationGroup = 'Administrasi Transaksi Agen';
    protected static ?string $navigationLabel = 'TRX ANTAR TOKO';




    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([            

                // Forms\Components\Placeholder::make('transaksi')
                //     ->label('Kode Transaksi')
                //     ->content(fn ($record) => $record?->transaksi ?? '-')
                //     ->hidden(fn (?string $context) => $context === 'create'),

Forms\Components\Placeholder::make('info_login')
    ->label('Tanggal & User Input')
    ->content(function ($record) {
        $nama = strtoupper($record->pengguna->name ?? '❌ TIDAK DIKETAHUI');
        $tanggal = $record->tgl_transaksi
            ? \Carbon\Carbon::parse($record->tgl_transaksi)->translatedFormat('l, d/m/Y')
            : now()->translatedFormat('l, d/m/Y');
        $jam = $record->tgl_transaksi
            ? \Carbon\Carbon::parse($record->tgl_transaksi)->format('H:i')
            : now()->format('H:i');

        return "👤 {$nama} | 📅 {$tanggal} ⏰ {$jam}";
    })
    ->extraAttributes(['class' => 'text-sm text-gray-600']) // opsional styling
    ->hidden(fn (?string $context) => $context === 'create'),

Forms\Components\Hidden::make('tgl_transaksi')
    ->default(now()),


Forms\Components\Placeholder::make('pengirim_team_id')
    ->label('Toko Pengirim')
    ->hiddenOn('edit')
    ->content(fn () => Filament::getTenant()?->name ?? '-')
        ->afterStateUpdated(function (callable $set) {
        // Reset akun_penerima_id agar refresh
        $set('akun_pengirim_id', null);
    }),

Forms\Components\Select::make('penerima_team_id')
    ->label('Toko Penerima')
                        ->hiddenOn('edit')
    ->hint('Pilih toko selain pengirim')
    ->options(function () {
        $currentTeamId = Filament::getTenant()?->id;

        return \App\Models\Team::query()
            ->where('id', '!=', $currentTeamId)
            ->pluck('name', 'id');
    })
    ->required()
    ->searchable()
    ->live()
    ->afterStateUpdated(fn (callable $set) => $set('akun_penerima_id', null)),




Forms\Components\Select::make('akun_pengirim_id')
    ->label('Dari')
                        ->hiddenOn('edit')
    ->options(function () {
        $teamId = \Filament\Facades\Filament::getTenant()?->id;

        return \App\Models\ModalAwal::where('team_id', $teamId)
            ->get()
->mapWithKeys(function ($a) {
    return [
        $a->id => "{$a->nama_akun} - Rp " . number_format($a->saldo_berubah, 0, ',', '.'),
    ];
});
    })
    ->required()
    ->searchable(),

Forms\Components\Select::make('akun_penerima_id')
    ->label('Tujuan')
                        ->hiddenOn('edit')
    ->hint('Pilih toko penerima terlebih dahulu')
    ->options(function (Get $get) {
        $teamId = $get('penerima_team_id');
        if (!$teamId) return [];

        $tanggal = now()->toDateString();

        return \App\Models\ModalAwal::withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->get()
            ->mapWithKeys(function ($akun) use ($tanggal) {
                $saldo = method_exists($akun, 'saldoPerTanggal')
                    ? $akun->saldoPerTanggal($tanggal)
                    : $akun->saldo_berubah;

                return [
                    $akun->id => "{$akun->nama_akun} - Rp " . number_format($saldo, 0, ',', '.'),
                ];
            })->toArray();
    })
    ->required()
    ->searchable()
    ->reactive()
    ->disabled(fn (Get $get) => !$get('penerima_team_id'))
    ->placeholder('-- Pilih Tujuan Akun --'),

                Forms\Components\Placeholder::make('user_login')
                    ->label('User Pemindah')
                    ->content(fn () => auth()->user()?->name ?? '-'),

                Forms\Components\Select::make('operasional')
                    ->label('Operasional')
                    ->options([
                        'PENGIRIM' => 'Pengirim',
                        'PENERIMA' => 'Penerima',
                        'TIDAK_ADA' => 'Tidak Ada',
                    ])
                    ->default('TIDAK_ADA')
                    ->required()
                    ->searchable(),
  
                Forms\Components\TextInput::make('nominal')
                    ->label('Nominal')
                                        ->hiddenOn('edit')
                    ->numeric()
                    ->required()
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(','),

                Forms\Components\TextInput::make('potongan_bank')
                    ->label('POT Bank')
                    ->numeric()
                                        ->hiddenOn('edit')
                    // ->default(0)
                    ->required()
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(','),


    Forms\Components\Textarea::make('keterangan')
        ->label('Catatan')
        ->maxLength(200)
        ->rows(2)
        ->columnSpan('full'),
            ]);
    }




    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('No')
    ->label('No')
    ->state(
        static function ($record, $livewire) {
            $perPage = $livewire->getTableRecordsPerPage();
            $page = $livewire->getTablePage();
            $index = $livewire->getTableRecords()->search(fn ($r) => $r->getKey() === $record->getKey());

            return ($page - 1) * $perPage + $index + 1;
        }
    )
    ->sortable(false)
    ->searchable(false),


    Tables\Columns\TextColumn::make('info_login')
    ->label('Input Oleh')
    ->html()
    ->sortable(false)
    ->searchable(false)
    ->toggleable(isToggledHiddenByDefault: false),

    
Tables\Columns\TextColumn::make('toko_mutasi')
    ->label('Sumber Dana')
    ->html()
    ->state(function ($record) {
        return <<<HTML
            <div class="text-xs">
                <div>{$record->pengirimTeam->name}</div>
         <div class="text-center text-cyan-500 text-xs animate-bounce">➟</div>

                <div>{$record->penerimaTeam->name}</div>
            </div>
        HTML;
    }),

            Tables\Columns\TextColumn::make('saldo_awal_detail')
                ->label('Saldo Pengirim')
                ->html()
                ->sortable(false)
                ->searchable(false),

                Tables\Columns\TextColumn::make('nominal')
                    ->label('Nominal')
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.')),


            Tables\Columns\TextColumn::make('saldo_akhir_detail')
                ->label('Saldo Penerima')
                ->html()
                ->sortable(false)
                ->searchable(false),



                Tables\Columns\TextColumn::make('potongan_bank')
                    ->label('POT Bank')
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.')),

                Tables\Columns\TextColumn::make('operasional')
                    ->badge()
                    ->colors([
                        'gray' => 'TIDAK_ADA',
                        'warning' => 'PENGIRIM',
                        'info' => 'PENERIMA',
                    ])
                    ->label('Status Trx'),

Tables\Columns\TextColumn::make('keterangan')
    ->label('Catatan')
    ->limit(100)
    ->tooltip(fn ($record) => $record->keterangan),

            ])
            ->filters([
                SelectFilter::make('pengirim_team_id')
                    ->label('Toko Pengirim')
                    ->options(Team::pluck('name', 'id')),

                SelectFilter::make('penerima_team_id')
                    ->label('Toko Penerima')
                    ->options(Team::pluck('name', 'id')),

                SelectFilter::make('akun_pengirim_id')
                    ->label('Dari')
                    ->options(ModalAwal::pluck('nama_akun', 'id')),

                SelectFilter::make('akun_penerima_id')
                    ->label('Tujuan')
                    ->options(ModalAwal::pluck('nama_akun', 'id')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMutasiAntarTims::route('/'),
            'edit' => Pages\EditMutasiAntarTim::route('/{record}/edit'),
        ];
    }

public static function getEloquentQuery(): Builder
{
    return MutasiAntarTim::withoutGlobalScopes()->with([
        'pengirimTeam',
        'penerimaTeam',
        'akunPengirim',
        'akunPenerima',
        'pengguna',
    ]);
}
}
