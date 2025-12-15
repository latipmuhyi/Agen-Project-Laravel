<?php

namespace App\Models;

use App\Models\ModalAwal;
use App\Models\TransaksiAgen;
use App\Models\TambahCashSaldo;
use App\Observers\TeamObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[ObservedBy (TeamObserver::class)]
class Team extends Model
{
    protected $fillable = ['name'];

    /**
     * The members that belong to the Team
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function modalAwals()
{
    return $this->hasMany(ModalAwal::class);
}

public function tambahCashSaldos()
{
    return $this->hasMany(TambahCashSaldo::class);
}

public function transaksiAgens()
{
    return $this->hasMany(TransaksiAgen::class);
}

public function mutasiAntarTims()
{
    return $this->hasMany(\App\Models\MutasiAntarTim::class, 'team_id');
}

public function pengeluarans()
{
    return $this->hasMany(\App\Models\Pengeluaran::class, 'team_id');
}

// app/Models/Team.php

public function nasabahPeminjams()
{
    return $this->hasMany(NasabahPeminjam::class);
}

public function pembukuanHutangs()
{
    return $this->hasMany(\App\Models\PembukuanHutang::class);
}

// app/Models/Team.php

public function serviceActivations()
{
    return $this->hasMany(\App\Models\ServiceActivation::class);
}

// app/Models/Team.php

public function categories()
{
    return $this->hasMany(\App\Models\Category::class);
}

public function products()
{
    return $this->hasMany(\App\Models\Product::class);
}

}
