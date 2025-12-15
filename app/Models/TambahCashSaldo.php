<?php

namespace App\Models;

use App\Scopes\TeamScope;
use App\Models\TransaksiAgen;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TambahCashSaldo extends Model
{
        use HasFactory;

        public bool $skipMirror = false;


    protected $fillable = [
        'type',
        'modal_awal_id',
        'nominal',
        'tgl_transaksi',
        'keterangan',
        'saldo_awal',
        'saldo_akhir',
        'team_id',
                    'pengguna_id', // Tambahan ini
                        // 'tgl_transaksi', // ✅ agar tanggal input manual tidak diabaikan
                        'tgl_transaksi', // ✅ agar tanggal input manual tidak diabaikan
    ];




protected static function booted()
{
    static::addGlobalScope(new TeamScope());

static::creating(function ($item) {
    $teamId = Filament::getTenant()?->id;
    $userId = Filament::auth()?->user()?->id;

    if (!$teamId || !$userId) {
        throw new \Exception('Tenant atau user tidak ditemukan.');
    }

    if ($item->nominal <= 0) {
        throw new \Exception('Nominal harus lebih dari 0.');
    }

    $item->team_id = $teamId;
    $item->pengguna_id = $userId;

    $akun = ModalAwal::where('id', $item->modal_awal_id)
                     ->where('team_id', $teamId)
                     ->firstOrFail();

    $item->saldo_awal = $akun->saldo_berubah;

    if ($item->type === '-') {
        if ($akun->saldo_berubah < $item->nominal) {
            throw new \Exception('Saldo tidak mencukupi untuk pengambilan cash.');
        }
        $akun->saldo_berubah -= $item->nominal;
    } elseif ($item->type === '+') {
        $akun->saldo_berubah += $item->nominal;
    }

    $akun->save();

    $item->saldo_akhir = $akun->saldo_berubah;
    // $item->transaksi = self::generateKodeTransaksi();

    if ($item->skipMirror === true) return;

    \App\Models\TransaksiAgen::create([
        'pengguna_id'        => $userId,
        'kategori_transaksi' => 'TRX TOKO',
        'transaksi'          => self::generateKodeTransaksi(),
        'modal_awal_id'      => $akun->id,
        'saldo_awal'         => $item->saldo_awal,
        'nominal'            => $item->nominal,
        'saldo_akhir'        => $item->saldo_akhir,
        'keterangan'         => $item->keterangan ?? 'TRX dari TambahCashSaldo',
        'team_id'            => $teamId,
        'skipCashMirror'     => true,
    ]);
});

}


           

    public function modal_awal(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ModalAwal::class, 'modal_awal_id');
    }

        // 👇 Tambahkan ini
    public function team(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Team::class);
    }

    public function transaksiAgen()
{
    return $this->hasMany(\App\Models\TransaksiAgen::class, 'modal_awal_id')
                ->where('team_id', $this->team_id);
}

    public function pengguna()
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

public static function generateKodeTransaksi(): string
{
    do {
        $kode = now()->format('ymdHis') . mt_rand(1000, 9999);
    } while (TransaksiAgen::where('transaksi', $kode)->exists());

    return $kode;
}

}
