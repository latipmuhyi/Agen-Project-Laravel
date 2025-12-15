<?php

namespace App\Filament\Resources\MutasiAntarTimResource\Pages;

use App\Filament\Resources\MutasiAntarTimResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMutasiAntarTim extends EditRecord
{
    protected static string $resource = MutasiAntarTimResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }



}
