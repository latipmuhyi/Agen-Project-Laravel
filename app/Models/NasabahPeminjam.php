<?php

namespace App\Models;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NasabahPeminjam extends Model
{
        protected $fillable = ['name', 'whatsapp_number', 'address', 'status', 'team_id', 'pengguna_id', 'tgl_transaksi',];

        protected static function booted()
{
    static::creating(function ($nasabah) {
        $nasabah->team_id = Filament::getTenant()?->id;
        $nasabah->pengguna_id = Filament::auth()?->user()?->id ?? null;
        $nasabah->tgl_transaksi = now();
    });
}

    public function pembukuanHutangs(): HasMany
    {
        return $this->hasMany(PembukuanHutang::class, 'nasabah_peminjam_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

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
