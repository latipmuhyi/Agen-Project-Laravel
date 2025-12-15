<?php

namespace App\Filament\Resources\PembukuanHutangResource\Pages;

use App\Filament\Resources\PembukuanHutangResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPembukuanHutang extends EditRecord
{
    protected static string $resource = PembukuanHutangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
