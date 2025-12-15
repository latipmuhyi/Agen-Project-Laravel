<?php

namespace App\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Pengeluaran extends Model
{
        use HasFactory;

    protected $fillable = [
        'team_id',
            'pengguna_id', // Tambahan ini
        'kategori',
        'keterangan',
        'nominal',
            'tgl_transaksi', // ✅ tambahkan 
            
    ];

    protected static function booted()
{
static::creating(function ($record) {
    $record->tgl_transaksi = $record->tgl_transaksi ?? now(); // ✅ fallback
    $record->team_id = Filament::getTenant()?->id;
    $record->pengguna_id = auth()->id();
});

}

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function pengguna(): BelongsTo
{
    return $this->belongsTo(User::class, 'pengguna_id');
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

}
