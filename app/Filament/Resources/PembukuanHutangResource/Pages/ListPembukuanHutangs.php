<?php

namespace App\Filament\Resources\PembukuanHutangResource\Pages;

use App\Filament\Resources\PembukuanHutangResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPembukuanHutangs extends ListRecords
{
    protected static string $resource = PembukuanHutangResource::class;
    protected ?string $maxContentWidth = 'full';
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
