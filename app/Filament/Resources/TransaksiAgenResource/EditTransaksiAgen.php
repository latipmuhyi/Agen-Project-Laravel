<?php

namespace App\Filament\Resources\TransaksiAgenResource\Pages;

use App\Filament\Resources\TransaksiAgenResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTransaksiAgen extends EditRecord
{
    protected static string $resource = TransaksiAgenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
