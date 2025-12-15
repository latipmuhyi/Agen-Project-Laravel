<?php

namespace App\Filament\Resources\ModalAwalResource\Pages;

use App\Filament\Resources\ModalAwalResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditModalAwal extends EditRecord
{
    protected static string $resource = ModalAwalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
