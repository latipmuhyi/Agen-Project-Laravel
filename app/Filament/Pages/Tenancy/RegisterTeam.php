<?php

namespace App\Filament\Pages\Tenancy;

use App\Models\Team;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Tenancy\RegisterTenant;

class RegisterTeam extends RegisterTenant
{
    public static function canView(): bool
    {
        return auth()->user()->id == 1;  // agar bisa nambah cabang
        // return auth()->user()->id == 1;  // agar tidak bisa nambah cabang
    }

//     public static function canCreate(): bool
// {
//     return true; // ❌ ini akan sembunyikan tombol Create dan akses langsung juga 404
// }


    public static function getLabel(): string
    {
        return 'Register team';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->required()
                    ->unique()
                    ->maxLength(100),
            ]);
    }

    protected function handleRegistration(array $data): Team  // setelah regis akan terbuat team baru maka admin jadi member
    {
        $team = Team::create($data);

        $team->members()->attach(auth()->user());  // agar tidak error perlu function di members

        return $team;
    }
}