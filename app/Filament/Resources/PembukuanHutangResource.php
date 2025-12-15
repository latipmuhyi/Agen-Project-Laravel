<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Support\RawJs;
use Filament\Facades\Filament;
use App\Models\PembukuanHutang;
use Filament\Resources\Resource;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\TextInput\Mask;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PembukuanHutangResource\Pages;
use App\Filament\Resources\PembukuanHutangResource\RelationManagers;

use Filament\Forms\Components\Placeholder;



class PembukuanHutangResource extends Resource
{
    protected static ?string $model = PembukuanHutang::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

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

    ->extraAttributes(['class' => 'text-sm text-gray-600'])
    ->hidden(fn (?string $context) => $context === 'create'),
Forms\Components\Hidden::make('tgl_transaksi'),

Forms\Components\Select::make('nasabah_peminjam_id')
    ->label('Pelanggan')
                        ->hiddenOn('edit')
    ->relationship(
    name: 'nasabah',
    titleAttribute: 'name',
    modifyQueryUsing: fn ($query) => $query->where('status', 'Aktif')
)
    // ->searchable()
    ->required()
    ->reactive()
    ->afterStateUpdated(function (Get $get, Set $set, $state) {
        $lastSaldo = \App\Models\PembukuanHutang::where('nasabah_peminjam_id', $state)
            ->latest('tgl_transaksi')
            ->value('ending_balance') ?? 0;

                $set('starting_balance', $lastSaldo);

        $amount = (float) $get('amount');
        $jenis = $get('jenis_transaksi');

        if ($jenis === 'bayar') {
            $set('ending_balance', $lastSaldo - $amount);
            $set('status', 'Lunas');
        } elseif ($jenis === 'tambah') {
            $set('ending_balance', $lastSaldo + $amount);
            $set('status', 'Belum Lunas');
        }
    }),

                Forms\Components\Hidden::make('tgl_transaksi')
    ->default(now()),

                Forms\Components\Select::make('jenis_transaksi')
    ->label('Jenis Transaksi')
                        ->hiddenOn('edit')
    ->options([
        'bayar' => 'Bayar Hutang',
        'tambah' => 'Tambah Hutang',
    ])
    ->default('tambah')
    ->required()
    ->reactive()
    ->afterStateUpdated(function (Get $get, Set $set, $state) {
        $start = (float) $get('starting_balance');
        $amount = (float) $get('amount');

        if ($state === 'bayar') {
            $set('status', 'Lunas');
            $set('ending_balance', $start - $amount);
        } else {
            $set('status', 'Belum Lunas');
            $set('ending_balance', $start + $amount);
        }
    }),

Forms\Components\Select::make('status')
    ->label('Status')
                        ->hiddenOn('edit')
    ->options([
        'Lunas' => 'Lunas',
        'Belum Lunas' => 'Belum Lunas',
    ])
    ->default('Belum Lunas')
    ->required()
    ->reactive()
    ->afterStateUpdated(function (Get $get, Set $set, $state) {
        $start = (float) $get('starting_balance');
        $amount = (float) $get('amount');

        if ($state === 'Lunas') {
            $set('ending_balance', $start - $amount);
        } else {
            $set('ending_balance', $start + $amount);
        }
    }),

            Forms\Components\TextInput::make('description')->label('Keterangan'),
            Forms\Components\TextInput::make('expense_note')->label('Catat Pengeluaran')
                                ->hiddenOn('edit'),
            Forms\Components\TextInput::make('bank_account')->label('Rekening')
                                ->hiddenOn('edit'),

Forms\Components\TextInput::make('starting_balance')
    ->label('Saldo Awal')
                        ->hiddenOn('edit')
    ->numeric()
    ->disabled()
    ->dehydrated(),

Forms\Components\Placeholder::make('ending_balance')
    ->label('Saldo Akhir')
    ->content(fn (Get $get) => number_format($get('ending_balance'), 0, ',', '.'))
    ->hiddenOn('edit')
    ->disabled()
    ->dehydrated()
    ->formatStateUsing(fn ($state) => number_format($state, 0, ',', '.')),


Forms\Components\TextInput::make('amount')
    ->label('Nominal')
    ->required()
    ->hiddenOn('edit')
                        ->mask(RawJs::make('$money($input)'))   // mask format uang untuk potongan
    ->stripCharacters('.') // hapus titik sebelum simpan
    ->reactive()
    ->placeholder('Contoh: 1.000.000')

    ->afterStateUpdated(function (Get $get, Set $set, $state) {
        $amount = floatval(preg_replace('/[^\d]/', '', $state));

        $start = floatval($get('starting_balance'));
        $jenis = $get('jenis_transaksi');

        if ($jenis === 'bayar') {
            $set('ending_balance', $start - $amount);
        } else {
            $set('ending_balance', $start + $amount);
        }
    }),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('info_login')
    ->label('Input Oleh')
    ->formatStateUsing(fn ($state, $record) => $record->info_login)
    ->html()
    ->sortable(false)
    ->searchable(false)
    ->toggleable(isToggledHiddenByDefault: false),



Tables\Columns\TextColumn::make('no')
    ->label('No')
    ->state(fn ($record, $livewire) => $livewire->getTableRecords()->search(fn ($r) => $r->id === $record->id) + 1)
    ->sortable(false)
    ->searchable(false),

            Tables\Columns\TextColumn::make('nasabah.name')->label('Pelanggan'),
            Tables\Columns\TextColumn::make('tgl_transaksi')->date()->label('tgl_transaksi'),
            Tables\Columns\TextColumn::make('description')->label('Keterangan')->limit(20)    ->toggleable(isToggledHiddenByDefault: false),
            Tables\Columns\TextColumn::make('expense_note')->label('Catat Pengeluaran')->limit(20)    ->toggleable(isToggledHiddenByDefault: false),
            Tables\Columns\TextColumn::make('bank_account')->label('Rekening')    ->toggleable(isToggledHiddenByDefault: false),
            Tables\Columns\TextColumn::make('starting_balance')->label('Saldo Awal')->money('IDR'),
            Tables\Columns\TextColumn::make('ending_balance')->label('Saldo Akhir')->money('IDR'),
            Tables\Columns\TextColumn::make('amount')->label('Nominal')->money('IDR'),
            Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'danger' => 'Belum Lunas',
                        'success' => 'Lunas',
                    ]),
            ])
            ->defaultSort('tgl_transaksi', 'desc')
            ->emptyStateHeading('Data Kosong')
            ->emptyStateDescription('Belum ada data hutang.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->label('Tambah Hutang'),
        ])
        ->filters([

            SelectFilter::make('status')->label('Status')
                ->options([
                    'Lunas' => 'Lunas',
                    'Belum Lunas' => 'Belum Lunas',
                ]),
        ])

        ->emptyStateActions([
            Tables\Actions\CreateAction::make()->label('Hutang Baru'),
            ])
            ->filters([
                //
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
            'index' => Pages\ListPembukuanHutangs::route('/'),
            'edit' => Pages\EditPembukuanHutang::route('/{record}/edit'),
        ];
    }

       public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Filament::getTenant()?->id)
                            ->with('pengguna'); // ✅ tambahkan ini agar muncul create by
    }

}
