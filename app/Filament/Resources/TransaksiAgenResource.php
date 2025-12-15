<?php

namespace App\Filament\Resources;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;
use App\Models\ModalAwal;
use Filament\Forms\Get;
use Filament\Tables\Actions\CreateAction; // agar tampilannya form nya kecil gk full layar
use Filament\Forms\Set;
use Filament\Support\RawJs;
use Filament\Facades\Filament;
use Filament\Tables\Filters\SelectFilter;

use App\Filament\Resources\TransaksiAgenResource\Pages;
use App\Filament\Resources\TransaksiAgenResource\RelationManagers;
use App\Models\TransaksiAgen;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TransaksiAgenResource extends Resource
{
 
        protected ?string $maxContentWidth = 'full';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Administrasi Transaksi Agen';

    protected static ?string $navigationLabel = 'PEMBUKUAN TRX AGEN';

    public const KATEGORI_TRANSFER = 'TRANSFER';
    public const KATEGORI_TARIK_TUNAI = 'TARIK_TUNAI';
    public const KATEGORI_BIAYA_OPERASIONAL = 'BIAYA_OPERASIONAL';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::where('team_id', Filament::getTenant()?->id)
            ->whereDate('tgl_transaksi', today())
            ->count();
    }


    public static function form(Form $form): Form
    {
                // Dapatkan ID akun "cash" dari tabel ModalAwal
        $cashId = ModalAwal::where('nama_akun', 'CASH')
            ->where('team_id', Filament::getTenant()?->id)
            ->value('id');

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
    ->extraAttributes(['class' => 'text-sm text-gray-600']) // opsional styling
    ->hidden(fn (?string $context) => $context === 'create'),



                Forms\Components\Placeholder::make('transaksi')
                    ->label('Kode Transaksi')
                    ->content(fn ($record) => $record?->transaksi ?? '-')
                    ->hidden(fn (?string $context) => $context === 'create'),

                Forms\Components\Select::make('kategori_transaksi')
                    ->label('kategori Transaksi')
                        
                    ->options([
                        'TARIK_TUNAI'   => 'Tarik Tunai',
                        'TRANSFER'      => 'Transfer',
                        'JASA_TRANSFER' => 'Jasa Transfer',
                        'MODE_PULSA'    => 'Mode Pulsa',
                        'FEE_BRILINK'   => 'Fee Brilink',
                        'PEMBAYARAN'    => 'Pembayaran',
                        'BIAYA_OPERASIONAL' => 'Biaya Operasional',
                    ]) ->reactive()
                    ->hiddenOn('edit') 
                    ->afterStateUpdated(function (?string $state, Set $set) use ($cashId) {
                    
                        if ($state === 'TARIK_TUNAI') {
                        $set('modal_awal_id', $cashId);
                    }

                        if ($state === 'TRANSFER') {
                        $set('transfer_ke', $cashId);
                    }
                })
                  ->hiddenOn('edit'),

                Forms\Components\Select::make('tipe_transaksi')
                    ->label('Tipe Transaksi')
                    ->options([
                        'SESAMA_BANK' => 'Sesama Bank',
                        'ANTAR_BANK' => 'Antar Bank',
                        'EWALLET' => 'Ewallet',
                        'VIRTUAL_ACCOUNT' => 'Virtual Account',
                    ])
                    ->visible(fn (Get $get) => in_array($get('kategori_transaksi'), ['TRANSFER', 'PEMBAYARAN'])), //GAR TIDAK WAJIB PILIH
                    
                Forms\Components\Select::make('modal_awal_id')
                    ->label('Sumber Dana')
->options(function ($get) {
                    $teamId = Filament::getTenant()?->id;
                    $selected = $get('transfer_ke');
                    $query = ModalAwal::where('team_id', $teamId);
                    if ($selected) {
                        $nama = ModalAwal::find($selected)?->nama_akun;
                        if ($nama === 'CASH') $query->where('nama_akun', '!=', 'CASH');
                    }
                    return $query->pluck('nama_akun', 'id');
                })

                    ->required()
                    ->searchable()
 ->disabled(fn($get) => $get('kategori_transaksi') === 'TARIK_TUNAI')
                    ->dehydrated()
                    ->hiddenOn('edit')
                    ->visible(fn($get) => !in_array($get('kategori_transaksi'), ['JASA_TRANSFER', 'FEE_BRILINK']))
                    ->live(),

                Forms\Components\Select::make('transfer_ke')
                    ->label('Terima Dana')
                    ->options(function ($get) {
                    $teamId = Filament::getTenant()?->id;
                    $selected = $get('modal_awal_id');
                    $query = ModalAwal::where('team_id', $teamId);
                    if ($get('kategori_transaksi') === 'TRANSFER') {
                        return $query->where('nama_akun', 'CASH')->pluck('nama_akun', 'id');
                    }
                    if ($selected) {
                        $nama = ModalAwal::find($selected)?->nama_akun;
                        if ($nama === 'CASH') $query->where('nama_akun', '!=', 'CASH');
                    }
                    return $query->pluck('nama_akun', 'id');
//!
                    })
                    ->required()
                    ->searchable()
                ->disabled(fn($get) => $get('kategori_transaksi') === 'TRANSFER')
                    ->hiddenOn('edit')
                    ->dehydrated()
                ->visible(fn($get) => in_array($get('kategori_transaksi'), [
                    'TARIK_TUNAI', 'TRANSFER', 'MODE_PULSA', 'PEMBAYARAN', 'JASA_TRANSFER', 'FEE_BRILINK',
                ]))
                    ->live(),

                Forms\Components\Placeholder::make('saldo_awal')
                    ->stripCharacters(',') // agar tampilan nominal ada , nya contoh 900,000 tidak 900000
                    ->label('Saldo Awal')
                    ->content(fn ($record) => 'Rp ' . number_format($record?->saldo_awal ?? 0, 0, ',', '.'))
                    ->hidden(fn (?string $context) => $context === 'create'),

                Forms\Components\TextInput::make('nominal')
                    ->label('Nominal')
                    ->numeric()
                    ->mask(new RawJs('$money($input)'))
                    ->stripCharacters(',')
                    ->required()
                    ->hiddenOn('edit')
                      ->visible(fn($get) => !in_array($get('kategori_transaksi'), ['JASA_TRANSFER', 'MODE_PULSA'])),

                Forms\Components\TextInput::make('admin_dalam')
                    ->label('Admin Dalam (via SALDO)')
                    ->numeric()
                    ->mask(new RawJs('$money($input)'))
                    ->stripCharacters(',')
                    ->hiddenOn('edit')
                    ->visible(fn($get) => !in_array($get('kategori_transaksi'), [
                    'TRANSFER', 'JASA_TRANSFER', 'PEMBAYARAN', 'MODE_PULSA', 'FEE_BRILINK', 'BIAYA_OPERASIONAL'
                    ])),

                Forms\Components\TextInput::make('admin_luar')                
                ->label('Admin Luar (via CASH)')
                ->mask(new RawJs('$money($input)'))
                ->stripCharacters(',')
                ->numeric()
                ->hiddenOn('edit')
                ->visible(fn($get) => !in_array($get('kategori_transaksi'), ['MODE_PULSA', 'FEE_BRILINK', 'BIAYA_OPERASIONAL'])),

                Forms\Components\TextInput::make('potongan_bank')
                    ->label('Potongan Bank')
                    ->mask(RawJs::make('$money($input)'))   // mask format uang untuk potongan
                    ->stripCharacters(',')                 // hapus koma pada nilai
                    ->hiddenOn('edit')
               ->visible(fn($get) => $get('kategori_transaksi') === 'TRANSFER'),
                    
                Forms\Components\Placeholder::make('saldo_akhir')
                    ->stripCharacters(',') // agar tampilan nominal ada , nya contoh 900,000 tidak 900000
                    ->label('Saldo Akhir')
                    ->content(fn ($record) => 'Rp ' . number_format($record?->saldo_akhir ?? 0, 0, ',', '.'))
                    ->hidden(fn (?string $context) => $context === 'create'),

                Forms\Components\TextInput::make('keterangan')
                ->maxLength(100),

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
    ->html()
    ->sortable(false)
    ->searchable(false),
    
                Tables\Columns\TextColumn::make('transaksi')                    
                    ->label('Kode TRX')
                        ->toggleable(isToggledHiddenByDefault: false)
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['class' => 'text-xs px-2 whitespace-nowrap']),

                Tables\Columns\TextColumn::make('kategori_transaksi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tipe_transaksi')
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->searchable()
                        ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('akun_gabungan')
    ->label('Perpindahan Dana')
    ->html()
    ->state(function ($record) {
        $sumber = $record->account?->nama_akun ?? '-';
        $tujuan = $record->penerima?->nama_akun ?? '-';
return <<<HTML
    <div class="text-xs text-center">
        <span>{$sumber}</span>
        <span class="mx-1 text-blue-500 animate-pulse">➡️</span>
        <span>{$tujuan}</span>
    </div>
HTML;

    })
    ->sortable(false)
    ->searchable(false),


                Tables\Columns\TextColumn::make('saldo_awal')
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.'))
                    ->label('Saldo Awal')
                    ->sortable(),

                Tables\Columns\TextColumn::make('nominal')
                    ->numeric()
                    ->sortable()    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.')),

                Tables\Columns\TextColumn::make('admin_dalam')
                    ->numeric()
                    ->sortable()
                        ->formatStateUsing(fn ($state) => '' . number_format($state ?? 0, 0, ',', '.')),
                Tables\Columns\TextColumn::make('admin_luar')
                    ->numeric()
                    ->sortable()
                        ->formatStateUsing(fn ($state) => '' . number_format($state ?? 0, 0, ',', '.')),
                Tables\Columns\TextColumn::make('potongan_bank')
                    ->numeric()
                    ->sortable()
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.')),
                Tables\Columns\TextColumn::make('saldo_akhir')
                        ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state ?? 0, 0, ',', '.'))
                    ->label('Saldo Akhir')
                    ->sortable(),
                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable()
                        ->toggleable(isToggledHiddenByDefault: false),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            
            ->filters([
                        Filter::make('tanggal_transaksi')
                    ->form([
                        DatePicker::make('tanggal')
                    ->label('Tanggal Transaksi')
                    ->reactive()
                    ->afterStateUpdated(fn () => null) // kosongkan
                    ->afterStateHydrated(fn () => null) // cegah reload efek
                    ->extraAttributes([
                        'x-on:change' => '$wire.dispatch("refreshTable")', // ✅ ini trigger JS langsung ke Livewire
                            ]),
                        ])
                    ->indicateUsing(function ($data) {
                        return isset($data['tanggal']) ? 'Tanggal: ' . \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y') : null;
                    }),

                        // ✅ Filter kategori_transaksi dropdown
                        \Filament\Tables\Filters\SelectFilter::make('kategori_transaksi')
                            ->label('Kategori Transaksi')
                            ->options([
                                'TARIK_TUNAI'   => 'Tarik Tunai',
                                'TRANSFER'      => 'Transfer',
                                'JASA_TRANSFER' => 'Jasa Transfer',
                                'MODE_PULSA'    => 'Mode Pulsa',
                                'FEE_BRILINK'   => 'Fee Brilink',
                                'PEMBAYARAN'    => 'Pembayaran',
                            ])
                            ->placeholder('Semua Kategori'),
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
            'index' => Pages\ListTransaksiAgens::route('/'),
            'edit' => Pages\EditTransaksiAgen::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('team_id', Filament::getTenant()?->id)
                            ->with('pengguna'); // ✅ tambahkan ini agar muncul create by
    }



}
