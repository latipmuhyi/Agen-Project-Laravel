<?php

namespace App\Filament\Resources\NasabahPeminjamResource\Pages;

use App\Filament\Resources\NasabahPeminjamResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListNasabahPeminjams extends ListRecords
{
    protected static string $resource = NasabahPeminjamResource::class;
    protected ?string $maxContentWidth = 'full';
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
