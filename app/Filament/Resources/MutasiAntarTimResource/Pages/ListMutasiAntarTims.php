<?php

namespace App\Filament\Resources\MutasiAntarTimResource\Pages;

use App\Filament\Resources\MutasiAntarTimResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\CreateAction;

class ListMutasiAntarTims extends ListRecords
{
    protected static string $resource = MutasiAntarTimResource::class;
protected ?string $maxContentWidth = 'full';
protected function getHeaderActions(): array
{
    return [
        Actions\CreateAction::make(),
    ];
}
}
