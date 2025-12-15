<?php

namespace App\Models;

use App\Scopes\TeamScope;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ModalAwal extends Model
{
        use HasFactory;

        protected $casts = [
    'saldo_diem' => 'float',
    'saldo_berubah' => 'float',
];

    protected $fillable = [
        'nama_akun',
        'saldo_diem', // sesuai migrasi
        'saldo_berubah', // Pastikan ini terdaftar fillable
            'saldo_awal', // ← pastikan ditambahkan jika digunakan
        'team_id',
            'pengguna_id', // Tambahan ini
            'tgl_transaksi', // Tambahan ini
    ];

protected static function booted()
{

    static::addGlobalScope(new TeamScope());
    
static::creating(function ($modalAwal) {
    $teamId = Filament::getTenant()?->id;
    $userId = Filament::auth()?->user()?->id;

    if (!$teamId || !$userId) {
        throw new \Exception('Tidak ada tenant atau user login.');
    }

    $modalAwal->team_id = $teamId;
    $modalAwal->pengguna_id = $userId;

    // Jika saldo kosong, set ke saldo_berubah
    $modalAwal->saldo_berubah = str_replace('.', '', $modalAwal->saldo_berubah ?? 0);
    $modalAwal->saldo_diem = $modalAwal->saldo_berubah;
});

}





public function setSaldoBerubahAttribute($value)
{
    $this->attributes['saldo_berubah'] = str_replace('.', '', $value);
}

public function setSaldoDiemAttribute($value)
{
    $this->attributes['saldo_diem'] = str_replace('.', '', $value);
}

        public function transaksiAgen()
        {
            return $this->hasMany(\App\Models\TransaksiAgen::class, 'modal_awal_id')
                        ->where('team_id', $this->team_id);
        }

        // 👇 Tambahkan ini
    public function team(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Team::class);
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

public function getSaldoPadaTanggalRekonstruksi(string $tanggal): float
{
    // Jika tanggal adalah hari ini, langsung ambil saldo_berubah biar tidak kacau
    if (Carbon::parse($tanggal)->isToday()) {
        return $this->saldo_berubah;
    }

    // Jika bukan hari ini, hitung ulang dari saldo_diem + mutasi
    $teamId = $this->team_id;
    $isCash = strtoupper($this->nama_akun) === 'CASH';

    $saldoAwal = $this->saldo_diem;

    $cashMasuk = TambahCashSaldo::where('modal_awal_id', $this->id)
        ->where('team_id', $teamId)
        ->whereDate('tgl_transaksi', '<=', $tanggal)
        ->where('type', '+')
        ->sum('nominal');

    $cashKeluar = TambahCashSaldo::where('modal_awal_id', $this->id)
        ->where('team_id', $teamId)
        ->whereDate('tgl_transaksi', '<=', $tanggal)
        ->where('type', '-')
        ->sum('nominal');

    $trxKeluar = TransaksiAgen::where('modal_awal_id', $this->id)
        ->where('team_id', $teamId)
        ->whereDate('tgl_transaksi', '<=', $tanggal)
        ->sum(DB::raw('COALESCE(nominal,0) + COALESCE(potongan_bank,0)'));

    $trxMasuk = TransaksiAgen::where('transfer_ke', $this->id)
        ->where('team_id', $teamId)
        ->whereDate('tgl_transaksi', '<=', $tanggal)
        ->where('kategori_transaksi', '!=', 'CASH_SALDO') // untuk menghindari mirror
        ->where(function ($query) {
            $query->where('kategori_transaksi', '!=', 'TARIK_TUNAI')
                  ->orWhereNull('kategori_transaksi');
        })
        ->sum(DB::raw($isCash
            ? 'COALESCE(nominal,0) + COALESCE(admin_luar,0)'
            : 'COALESCE(nominal,0)'
        ));

    return $saldoAwal + $cashMasuk + $trxMasuk - $cashKeluar - $trxKeluar;
}



}
