<?php

namespace App\Filament\Resources;

use Filament\Forms;
use App\Models\User;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Models\Pengeluaran;
use Filament\Support\RawJs;
use Filament\Resources\Resource;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;

use Filament\Tables\Actions\CreateAction;



use Illuminate\Database\Eloquent\Builder;

use Filament\Facades\Filament; // ✅ Tambahkan ini
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\PengeluaranResource\Pages;
use App\Filament\Resources\PengeluaranResource\RelationManagers;


class PengeluaranResource extends Resource
{
    protected static ?string $model = Pengeluaran::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationLabel = 'PENGELUARAN TAK TERDUGA';
    protected static ?string $navigationGroup = 'Administrasi Transaksi Agen';

        public static function getNavigationBadge(): ?string
    {
        return Pengeluaran::where('team_id', \Filament\Facades\Filament::getTenant()?->id)
            ->whereDate('tgl_transaksi', today())
            ->count();
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                            Forms\Components\TextInput::make('kategori')
                ->label('Keperluan')
                                    ->hiddenOn('edit')
                ->required()
                ->maxLength(100),
            
            Forms\Components\TextInput::make('keterangan')
                ->label('Keterangan')
                ->maxLength(100),
                // ->rows(2),

            Forms\Components\TextInput::make('nominal')
                ->label('Nominal')
                                    ->hiddenOn('edit')
                ->required()
                ->numeric()
                    ->minValue(100) // ✅ contoh minimal Rp100
                ->mask(RawJs::make('$money($input)'))
                ->stripCharacters(','),
                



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

Forms\Components\Hidden::make('tgl_transaksi')
    ->default(now()),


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
                        return $record->info_login;
                    })
                    ->html()
                    ->sortable(false)
                        ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('kategori')
                    ->label('Keperluan')
                    ->searchable()
                    ->sortable(),

                 Tables\Columns\TextColumn::make('nominal')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('keterangan')
                    ->limit(50)
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                   \Filament\Tables\Filters\Filter::make('tanggal_transaksi')
        ->label('Tanggal Transaksi')
        ->form([
            \Filament\Forms\Components\DatePicker::make('tanggal')
                ->label('Pilih Tanggal')
                ->reactive()
                ->afterStateUpdated(fn () => null),
        ])
        ->query(function (Builder $query, array $data) {
            if (!empty($data['tanggal'])) {
                return $query->whereDate('tgl_transaksi', $data['tanggal']);
            }
            return $query;
        }),
            ])
            ->actions([
    Tables\Actions\EditAction::make(),
    Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListPengeluarans::route('/'),
            'edit' => Pages\EditPengeluaran::route('/{record}/edit'),
        ];
    }

public static function getEloquentQuery(): Builder
{
    $tenantId = Filament::getTenant()?->id;

    return parent::getEloquentQuery()
        ->when($tenantId, fn ($query) => $query->where('team_id', $tenantId))
        ->with('pengguna');
}




}
