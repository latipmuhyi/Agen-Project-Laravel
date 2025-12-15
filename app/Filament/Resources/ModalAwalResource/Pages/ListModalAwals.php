<?php

namespace App\Filament\Resources\ModalAwalResource\Pages;

use App\Filament\Resources\ModalAwalResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Facades\Filament;


class ListModalAwals extends ListRecords
{



    public function updatedTableFilters(): void
{
    $this->dispatch('filtersChanged', filters: $this->tableFilters);
}

    protected static string $resource = ModalAwalResource::class;
protected $listeners = ['filtersChanged' => '$refresh'];

    // ✅ Tambahkan ini untuk mengubah layout menjadi layar penuh
    protected ?string $maxContentWidth = 'full';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
