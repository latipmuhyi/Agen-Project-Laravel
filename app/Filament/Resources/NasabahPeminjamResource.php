<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Tables\Columns\TextColumn;
use App\Models\NasabahPeminjam;
use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\NasabahPeminjamResource\Pages;
use App\Filament\Resources\NasabahPeminjamResource\RelationManagers;
use Filament\Facades\Filament;



class NasabahPeminjamResource extends Resource
{
    protected static ?string $model = NasabahPeminjam::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationLabel = 'Data Pelanggan';
    protected static ?string $pluralModelLabel = 'Pelanggan';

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
    


                            Forms\Components\TextInput::make('name')
                ->label('Nama Lengkap')
                ->required()
                ->maxLength(255)
                                    ->hiddenOn('edit'),
            Forms\Components\TextInput::make('whatsapp_number')
                ->label('No Whatsapp')
                ->required()
                ->tel(),
            Forms\Components\Textarea::make('address')
                ->label('Alamat')
                ->rows(3),
            Forms\Components\Select::make('status')
                ->label('Status')
                                    ->hiddenOn('edit')
                ->options([
                    'Aktif' => 'Aktif',
                    'Nonaktif' => 'Nonaktif',
                ])
                ->default('Aktif')
                ->required(),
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
 

            Tables\Columns\TextColumn::make('name')->label('Nama Lengkap')->searchable(),
                Tables\Columns\TextColumn::make('whatsapp_number')->label('No Whatsapp'),
                Tables\Columns\TextColumn::make('address')->label('Alamat')->limit(30),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'primary' => 'Aktif',
                        'danger' => 'Nonaktif',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Data Kosong')
            ->emptyStateDescription('Belum ada data pelanggan.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->label('Tambah Pelanggan'),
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
            'index' => Pages\ListNasabahPeminjams::route('/'),
            'edit' => Pages\EditNasabahPeminjam::route('/{record}/edit'),
        ];
    }

       public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Filament::getTenant()?->id)
                            ->with('pengguna'); // ✅ tambahkan ini agar muncul create by
    }

}
