<?php

namespace App\Filament\Resources\NasabahPeminjamResource\Pages;

use App\Filament\Resources\NasabahPeminjamResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNasabahPeminjam extends EditRecord
{
    protected static string $resource = NasabahPeminjamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
