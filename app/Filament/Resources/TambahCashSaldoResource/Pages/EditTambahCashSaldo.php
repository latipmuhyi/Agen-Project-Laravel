<?php

namespace App\Filament\Resources\TambahCashSaldoResource\Pages;

use App\Filament\Resources\TambahCashSaldoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTambahCashSaldo extends EditRecord
{
    protected static string $resource = TambahCashSaldoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
