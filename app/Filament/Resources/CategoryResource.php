<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Filament\Resources\CategoryResource\RelationManagers;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Clusters\Products;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;
use Filament\Facades\Filament;




class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

   public static function getPermissionPrefixes(): array
    {
        return [
            'view_any',
            'create',
            'update',
            'delete_any',
        ];
    }

    protected static ?string $navigationIcon = 'heroicon-s-tag';

    protected static ?string $navigationLabel = 'Kategori';

    protected static ?string $navigationGroup = 'Menejemen Produk';

    protected static ?int $navigationSort = 1;


    public static function getNavigationBadge(): ?string
{
    return static::getModel()::count();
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

Forms\Components\Hidden::make('tgl_transaksi'),
    
Forms\Components\Hidden::make('slug')->dehydrated()->required(),

                Forms\Components\TextInput::make('name')
                    ->label('Nama Kategori')
                    // ->afterStateUpdated(function (Set $set, $state) {
                    //     $set('slug', Category::generateUniqueSlug($state));
                    // })
                    ->afterStateUpdated(function ($state, callable $set) {
    $set('slug', Category::generateUniqueSlug($state));
})

                    ->required()
                    ->hiddenOn('edit')
                    ->live(onBlur: true)
                    ->maxLength(255),

                //             ->dehydrated(), // penting: agar tetap dikirim ke DB meskipun hidden
                Forms\Components\TextInput::make('description')
                    ->label('Deskripsi'),
                    // ->columnSpanFull(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Aktif')
                    ->required()
                    ->hiddenOn('edit'),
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
 

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Kategori')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                    
                Tables\Columns\TextColumn::make('description')
                    ->label('Deskripsi'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                    Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                            Tables\Actions\RestoreBulkAction::make(),       // ⬅️ Restore
        Tables\Actions\ForceDeleteBulkAction::make(),   // ⬅️ Permanent delete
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
            'index' => Pages\ListCategories::route('/'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }

       public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Filament::getTenant()?->id)
                            ->with('pengguna'); // ✅ tambahkan ini agar muncul create by
    }

}
