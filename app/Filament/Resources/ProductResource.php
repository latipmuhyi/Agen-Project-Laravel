<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Facades\Filament;


use Filament\Forms\Set;

use Milon\Barcode\DNS1D;

use Barryvdh\DomPDF\Facade\Pdf;

use App\Filament\Clusters\Products;




use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    public static function getPermissionPrefixes(): array
    {
        return [
            'view_any',
            'create',
            'update',
            'delete_any',
        ];
    }

    protected static ?string $navigationIcon = 'heroicon-m-square-3-stack-3d';

    protected static ?string $navigationLabel = 'Produk';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationGroup = 'Menejemen Produk';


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
                    ->label('Nama Produk')
                    ->live(onBlur: true)
                    ->required()
                    ->afterStateUpdated(function (Set $set, $state) {
                        $set('slug', Product::generateUniqueSlug($state));
                    })
                    ->maxLength(255)
                    ->hiddenOn('edit'),

Forms\Components\Select::make('category_id')
    ->label('Kategori Produk')
    ->hiddenOn('edit')
    ->relationship('category', 'name', fn (Builder $query) => $query->where('team_id', Filament::getTenant()?->id)),

                Forms\Components\TextInput::make('stock')
                    ->label('Stok Produk')
                                        ->hiddenOn('edit')
                    ->required()
                    ->numeric()
                    ->default(1),
                Forms\Components\TextInput::make('price')
                    ->label('Harga Produk')
                                        ->hiddenOn('edit')
                    ->required()
                    ->numeric()
                    ->prefix('Rp.'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Produk Aktif')
                                        ->hiddenOn('edit')
                    ->required(),

                Forms\Components\TextInput::make('barcode')
                                    ->hiddenOn('edit')
                    ->label('Barcode Produk')
                    ->maxLength(255),
                Forms\Components\TextInput::make('description')
                    ->label('Deskripsi Produk'),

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
                    ->label('Nama Produk')
                    ->searchable(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori Produk')
                    ->sortable(),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Stok')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->label('Harga')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Produk Aktif')
                    ->boolean(),
                Tables\Columns\TextColumn::make('barcode')
                    ->label('Barcode Produk')
                    ->searchable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Deskripsi Produk')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
                    ->defaultSort('deleted_at', 'desc') // ⬅️ ini: urutkan soft-deleted dulu
        ->filters([
            \Filament\Tables\Filters\TrashedFilter::make(), // ⬅️ ini: untuk filter all / trashed / only trashed
                                //! agar memunculkan filter hari
                                \Filament\Tables\Filters\Filter::make('hari_ini')
                ->label('Hari Ini')
                ->query(fn ($query) => $query->whereDate('created_at', today()))//->default()
                ,

            \Filament\Tables\Filters\Filter::make('tanggal_transaksi')
                ->label('Tanggal Transaksi')
                ->form([
                    \Filament\Forms\Components\DatePicker::make('tanggal')
                        ->label('Pilih Tanggal'),
                ])
                ->query(function ($query, array $data) {
                    if (!empty($data['tanggal'])) {
                        return $query->whereDate('created_at', $data['tanggal']);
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
                    Tables\Actions\BulkAction::make('printBarcodes')
                    ->label('Cetak Barcode')
                    ->icon('heroicon-o-printer')
                    ->action(fn ($records) => self::generateBulkBarcode($records))
                    ->color('success'),
                ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('printBarcodes')
                    ->label('Cetak Barcode')
                    ->icon('heroicon-o-printer')
                    ->action(fn () => self::generateBulkBarcode(Product::all()))
                    ->color('success'),
            ]);;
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
            'index' => Pages\ListProducts::route('/'),

        ];
    }

    
    protected static function generateBulkBarcode($records)
{
    $barcodes = [];
    $barcodeGenerator = new DNS1D();
    foreach ($records as $product) {
        $barcodes[] = [
            'name' => $product->name,
            'price' => $product->price,
            'barcode' => $product->barcode ? 'data:image/png;base64,' . $barcodeGenerator->getBarcodePNG($product->barcode, 'C128') : null,
            'number' => $product->barcode
        ];
    }

    // Generate PDF
    $pdf = Pdf::loadView('pdf.barcodes', compact('barcodes'))->setPaper('a4', 'portrait');

    // Simpan PDF ke storage (opsional)
    $pdfPath = storage_path('app/public/barcodes.pdf');
    $pdf->save($pdfPath);

      // Kembalikan response download tanpa metode header()
      return response()->streamDownload(fn () => print($pdf->output()), 'barcodes.pdf');
}

   public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Filament::getTenant()?->id)
                            ->with('pengguna'); // ✅ tambahkan ini agar muncul create by
    }

}
