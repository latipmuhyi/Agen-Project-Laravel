<?php

namespace App\Filament\Resources\ModalAwalResource\Pages;

use App\Filament\Resources\ModalAwalResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Facades\Filament;

class CreateModalAwal extends CreateRecord
{
    protected static string $resource = ModalAwalResource::class;
    protected ?string $maxContentWidth = 'full';
}
