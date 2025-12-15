<?php

namespace App\Filament\Resources;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Auth;

use Filament\Facades\Filament;
use Carbon\Carbon;
use App\Filament\Resources\ModalAwalResource\Pages;
use App\Filament\Resources\ModalAwalResource\RelationManagers;
use App\Models\ModalAwal;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\Placeholder;

class ModalAwalResource extends Resource
{
    protected static ?string $model = ModalAwal::class;
    protected ?string $maxContentWidth = 'full';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Administrasi Transaksi Agen';

    protected static ?string $navigationLabel = 'Modal Awal';

    public static function getNavigationBadge(): ?string
    {
                return static::getModel()::whereDate('tgl_transaksi', today())
            ->where('team_id', Filament::getTenant()?->id)
            ->count();
    }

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
                Forms\Components\TextInput::make('nama_akun')
                    ->required()
                    ->hiddenOn('edit'),

                Forms\Components\TextInput::make('saldo_berubah')
                    ->label('Modal Awal')
                    // ->minValue(1000)
                    ->numeric() // numeric agar bisa input angka, tidak bisa huruf
                    ->mask(new RawJs('$money($input)'))
                    ->stripCharacters(',') // agar tampilan nominal ada , nya contoh 900,000 tidak 900000
                    ->required()
                    ->disabledOn('edit'),  // Hanya dapat diisi saat create, edit disable,,

                    Forms\Components\Hidden::make('saldo_berubah')
    ->default(fn ($state, $get) => str_replace('.', '', $get('saldo_berubah')))
    ->disabled(),
    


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
    ->formatStateUsing(fn ($state, $record) => $record->info_login)
    ->html()
    ->sortable(false)
    ->searchable(false)
    ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('nama_akun')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('saldo_diem')
                    ->label('Modal Saat di Input')
                    ->numeric()
                    ->sortable()
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.')),
                Tables\Columns\TextColumn::make('saldo_berubah')
                ->label('Modal Saat Ini')
                    ->numeric()
                    ->sortable()
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.')),

Tables\Columns\TextColumn::make('team.name')
    ->label('Toko')
    ->toggleable(isToggledHiddenByDefault: true),


                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //! agar memunculkan filter hari
                \Filament\Tables\Filters\Filter::make('hari_ini')
                ->label('Hari Ini')
                ->query(fn ($query) => $query->whereDate('tgl_transaksi', today())),

                \Filament\Tables\Filters\Filter::make('tanggal_transaksi')
                ->label('Tanggal Transaksi')
                ->form([
                    \Filament\Forms\Components\DatePicker::make('tanggal')
                        ->label('Pilih Tanggal'),
                ])
                ->query(function ($query, array $data) {
                    if (!empty($data['tanggal'])) {
                        return $query->whereDate('tgl_transaksi', $data['tanggal']);
                    }
                    return $query;
                }),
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
            'index' => Pages\ListModalAwals::route('/'),
            'edit' => Pages\EditModalAwal::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->where('team_id', Filament::getTenant()?->id)
                ->with('pengguna'); // ✅ tambahkan ini agar muncul create by
}
}
