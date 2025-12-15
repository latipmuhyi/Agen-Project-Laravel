<?php

namespace App\Models;

use App\Models\ModalAwal;
use App\Scopes\TeamScope;
use Illuminate\Support\Str;
use App\Models\TransaksiAgen;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Illuminate\Support\Facades\Log;

class TransaksiAgen extends Model
{
    use HasFactory;


public const KATEGORI_BIAYA_OPERASIONAL = 'BIAYA_OPERASIONAL';
public const KATEGORI_TRANSFER = 'TRANSFER';
public const KATEGORI_TARIK_TUNAI = 'TARIK_TUNAI';
// if ($transaksi->kategori_transaksi === self::KATEGORI_TRANSFER)


    protected $fillable = [
        'transaksi',
        'kategori_transaksi',
        'tipe_transaksi',
        'modal_awal_id',
        'transfer_ke',
        'saldo_awal',
        'nominal',
        'admin_dalam',
        'admin_luar',
        'potongan_bank',
        'saldo_akhir',
        'keterangan',
            'tgl_transaksi', // ← tambahkan ini
        'team_id',
                    'pengguna_id', // Tambahan ini
    ];

    public bool $skipCashMirror = false;
    
protected static function booted()
{
    static::addGlobalScope(new TeamScope());

    static::creating(function ($transaksi) {
        $teamId = Filament::getTenant()?->id;
        $userId = Filament::auth()?->user()?->id;

        if (!$teamId || !$userId) {
            throw new \Exception('Tenant atau pengguna tidak ditemukan.');
        }

if (empty($transaksi->tgl_transaksi)) {
    $transaksi->tgl_transaksi = now();
}


        if ($transaksi->skipCashMirror === true || $transaksi->kategori_transaksi === 'TRX ANTARTOKO') {
            return;
        }

        $akunSumber = ModalAwal::where('team_id', $teamId)->findOrFail($transaksi->modal_awal_id);
        $akunTujuan = ModalAwal::where('team_id', $teamId)->find($transaksi->transfer_ke);

        // $saldoAwal = $akunSumber->saldo_berubah;
        // $transaksi->saldo_awal = $saldoAwal;


        $transaksi->saldo_awal = $akunSumber->saldo_berubah;
        // $transaksi->transaksi = 'TRX-' . strtoupper(Str::random(4));
        $transaksi->transaksi = self::generateKodeTransaksi();

        $transaksi->team_id = $teamId;
        $transaksi->pengguna_id = $userId;

        $nominal      = $transaksi->nominal ?? 0;
        $adminLuar    = $transaksi->admin_luar ?? 0;
        $potonganBank = $transaksi->potongan_bank ?? 0;

        if ($transaksi->kategori_transaksi === 'TARIK_TUNAI') {
            $akunSumber->saldo_berubah -= $nominal;
            $akunSumber->saldo_berubah += $adminLuar;
            $akunSumber->save();

            if ($akunTujuan) {
                $akunTujuan->saldo_berubah += $nominal;
                $akunTujuan->save();
            }
        } elseif ($transaksi->kategori_transaksi === 'TRANSFER') {
            $akunSumber->saldo_berubah -= ($nominal + $potonganBank);
            $akunSumber->save();

if ($akunTujuan) {
    $adminMasuk = $adminLuar;

    // Jika akun tujuan BUKAN CASH, jangan tambahkan admin_luar
    if (strtoupper($akunTujuan->nama_akun) !== 'CASH') {
        $adminMasuk = 0;
    }

    $akunTujuan->saldo_berubah += ($nominal + $adminMasuk);
    $akunTujuan->save();
}

        } elseif ($transaksi->kategori_transaksi === 'BIAYA_OPERASIONAL') {
            if ($akunSumber->saldo_berubah < $nominal) {
                throw new \Exception('Saldo tidak mencukupi untuk Biaya Operasional.');
            }

            $akunSumber->saldo_berubah -= $nominal;
            $akunSumber->save();
        }

        $transaksi->saldo_akhir = $akunSumber->saldo_berubah;
    });
}




    public function account(): BelongsTo // ✅ relasi utama
    {

        return $this->belongsTo(\App\Models\ModalAwal::class, 'modal_awal_id');
    }

    public function penerima(): BelongsTo // ✅ relasi penerima
    {

         return $this->belongsTo(\App\Models\ModalAwal::class, 'transfer_ke');
    }

    public function modalAwal(): BelongsTo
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
    return $this->hasMany(TransaksiAgen::class, 'modal_awal_id')
                ->where('team_id', $this->team_id);
}

public static function generateKodeTransaksi(): string
{
    do {
        // Kombinasi timestamp + 4 digit acak, agar tidak terlalu panjang
        $kode = now()->format('ymdHis') . mt_rand(1000, 9999);
    } while (self::where('transaksi', $kode)->exists());

    return $kode;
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

}
