<?php


namespace App\Scopes;

use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Filament\Facades\Filament;

class TeamScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $tenantId = Filament::getTenant()?->id;
        if ($tenantId) {
            $builder->where($model->getTable().'.team_id', $tenantId);
        } else {
            abort(403, 'Tenant tidak ditemukan.');
        }
    }
}
