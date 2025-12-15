<?php

namespace App\Filament\Resources;
use App\Models\ModalAwal;
use Filament\Support\RawJs;
use App\Filament\Resources\TransaksiAgenResource;

use Filament\Facades\Filament;

// ini yg benar 
use App\Filament\Resources\TambahCashSaldoResource\Pages;
use App\Filament\Resources\TambahCashSaldoResource\RelationManagers;
use App\Models\TambahCashSaldo;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TambahCashSaldoResource extends Resource
{
    protected static ?string $model = TambahCashSaldo::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Administrasi Transaksi Agen';

    protected static ?string $navigationLabel = '+ & - CASH SALDO TOKO';
        protected ?string $maxContentWidth = 'full';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::whereDate('tgl_transaksi', today())
            ->where('team_id', Filament::getTenant()?->id)
            ->where(function ($query) {
                $query->whereNull('keterangan')
                      ->orWhere('keterangan', 'not like', 'Profit dari transaksi%');
            })->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

Forms\Components\Placeholder::make('info_login')
    ->label('Input Oleh')
->content(function ($record) {
    if (!$record || !$record->pengguna) {
        return '❌ Tidak diketahui';
    }

    $nama = strtoupper($record->pengguna->name);
    $tanggal = $record->tgl_transaksi ? \Carbon\Carbon::parse($record->tgl_transaksi)->translatedFormat('l, d/m/Y') : '-';
    $jam = $record->tgl_transaksi ? \Carbon\Carbon::parse($record->tgl_transaksi)->format('H:i') : '--:--';

    return "👤 {$nama} | 📅 {$tanggal} ⏰ {$jam}";
})
    ->extraAttributes(['class' => 'text-sm text-gray-600']) // opsional styling
    ->hidden(fn (?string $context) => $context === 'create'),

                Forms\Components\Select::make('type')
                ->label('TAMBAH / AMBIL CASH SALDO')->options([  // agar muncul pilihan jenis transaksi
                   '+' => 'TAMBAH SALDO CASH',
                   '-' => 'AMBIL SALDO CASH',
                   ])->live()->hiddenOn('edit')                
                    ->required(),
                Forms\Components\Select::make('modal_awal_id')
                    ->label('Akun Bank')
                ->options(fn () =>
                    ModalAwal::where('team_id', Filament::getTenant()?->id)
                        ->pluck('nama_akun', 'id')
                )
                    ->searchable()
                    ->required()
                    ->hiddenOn('edit'),
                Forms\Components\TextInput::make('nominal')
                    ->mask(new RawJs('$money($input)'))
                    ->stripCharacters(',') // agar tampilan nominal ada , nya contoh 900,000 tidak 900000
                    ->required()
                    ->hiddenOn('edit')
                    ->numeric(),

                Forms\Components\TextInput::make('keterangan')
                    ->maxLength(200),
                Forms\Components\Placeholder::make('saldo_awal')
                    ->label('Saldo Awal')
                    ->content(fn ($record) => 'Rp ' . number_format($record?->saldo_awal ?? 0, 0, ',', '.'))
                    ->hidden(fn (?string $context) => $context === 'create'),
                Forms\Components\Placeholder::make('saldo_akhir')
                    ->label('Saldo Akhir')
                    ->content(fn ($record) => 'Rp ' . number_format($record?->saldo_akhir ?? 0, 0, ',', '.'))
                    ->hidden(fn (?string $context) => $context === 'create'),

Forms\Components\Hidden::make('tgl_transaksi')
    ->default(now())

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
Tables\Columns\TextColumn::make('no')
    ->label('No')
    ->state(fn ($record, $livewire) => $livewire->getTableRecords()->search(fn ($r) => $r->id === $record->id) + 1)
    ->sortable(false)
    ->searchable(false),


    Tables\Columns\TextColumn::make('info_login')
    ->label('Input Oleh')
    ->formatStateUsing(function ($state, $record) {
        $nama = strtoupper($record->pengguna?->name ?? 'TIDAK DIKETAHUI');
        $tanggal = \Carbon\Carbon::parse($record->tgl_transaksi)->translatedFormat('l, d/m/Y');
        $jam = \Carbon\Carbon::parse($record->tgl_transaksi)->format('H:i');

        return "👤 {$nama} | 📅 {$tanggal} ⏰ {$jam}";
    })
    ->html()
    ->sortable(false)
    ->searchable(false)
    ->toggleable(isToggledHiddenByDefault: false),
    
                Tables\Columns\TextColumn::make('type')
                    ->searchable()
                    ->label('Jenis')
                    ->sortable()
                        ->formatStateUsing(fn ($state) => $state === '+' ? 'Tambah Saldo' : 'Ambil Saldo')
    ->badge()
    ->color(fn ($state) => $state === '+' ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('modal_awal.nama_akun')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nominal')
                    ->numeric()
                    ->sortable()
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.')),

                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('saldo_awal')
                    ->label('Saldo Awal')
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.'))
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('saldo_akhir')
                    ->numeric()
                    ->label('Saldo Akhir')
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([  //! agar memunculkan filter hari

\Filament\Tables\Filters\Filter::make('tanggal_transaksi')
    ->label('Tanggal Transaksi')
    ->form([
        \Filament\Forms\Components\DatePicker::make('tanggal')
            ->label('Pilih Tanggal')
            ->reactive()
            ->afterStateUpdated(fn () => null)
            ->extraAttributes([
                'wire:change' => '$refresh', // ✅ ini penting agar trigger refresh Livewire component
            ]),
    ])
    ->indicateUsing(function (array $data): ?string {
        return isset($data['tanggal']) ? 'Tanggal: ' . \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y') : null;
    }),
    //!     ])  katanya harus pake dibawah ini 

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
            'index' => Pages\ListTambahCashSaldos::route('/'),

            'edit' => Pages\EditTambahCashSaldo::route('/{record}/edit'),
        ];
    }

        public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
        {
    return parent::getEloquentQuery()
        ->where('team_id', Filament::getTenant()?->id)
        ->where(function ($query) {
            $query->whereNull('keterangan')
                  ->orWhere('keterangan', 'not like', 'Profit dari transaksi%');
        })
        ->with(['pengguna', 'modal_awal']); //✅ tambahkan ini agar muncul create by;
                
        }

}
