<?php

namespace App\Models;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembukuanHutang extends Model
{

    protected $fillable = [
        'nasabah_peminjam_id',
        'status',
        'description',
        'expense_note',
        'bank_account',
        'starting_balance',
        'ending_balance',
        'amount',
        // 'tanggal',
           'pengguna_id',      
               'tgl_transaksi',  
        'team_id',
    ];


protected static function booted()
{
    static::creating(function ($model) {
        $model->team_id = Filament::getTenant()?->id ?? auth()->user()->currentTeam->id ?? null;
        $model->pengguna_id = Filament::auth()?->user()?->id ?? auth()->id();
        $model->tgl_transaksi = now();

        if ($model->status === 'Lunas') {
            $model->ending_balance = $model->starting_balance - $model->amount;
        } else {
            $model->ending_balance = $model->starting_balance + $model->amount;
        }
    });
}



    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(NasabahPeminjam::class, 'nasabah_peminjam_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
//     public function nasabah()
//     {
//         return $this->belongsTo(NasabahPeminjam::class, 'nasabah_peminjam_id');
//     }

// public function totalDebt()
// {
//     return $this->debts()->sum('nominal');
// }

    
//     public function debts()
// {
//     return $this->hasMany(CustomerDebt::class);
// }

// public function customer()
// {
//     return $this->belongsTo(Customer::class);
// }

// public function branch()
// {
//     return $this->belongsTo(Branch::class);
// }
public function getInfoLoginAttribute(): string
{
    $nama = strtoupper($this->pengguna?->name ?? 'TIDAK DIKETAHUI');

    $tanggal = $this->tgl_transaksi
        ? \Carbon\Carbon::parse($this->tgl_transaksi)->translatedFormat('l, d/m/Y')
        : '-';

    $jam = $this->tgl_transaksi
        ? \Carbon\Carbon::parse($this->tgl_transaksi)->format('H:i')
        : '--:--';

    return <<<HTML
        <div class="text-xs leading-tight space-y-0.5">
            <div>👤 <span class="font-medium">{$nama}</span></div>
            <div>📅 {$tanggal}</div>
            <div>⏰ {$jam}</div>
        </div>
    HTML;
}

    public function pengguna()
{
    return $this->belongsTo(User::class, 'pengguna_id');
}



}
