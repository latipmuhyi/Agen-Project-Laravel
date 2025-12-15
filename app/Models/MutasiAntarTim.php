<?php

namespace App\Models;

use App\Models\Team;
use App\Models\ModalAwal;
use Illuminate\Support\Str;
use App\Models\TransaksiAgen;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class MutasiAntarTim extends Model
{
        protected $fillable = [
                    // 'transaksi',
        'pengirim_team_id',
        'penerima_team_id',
        'akun_pengirim_id',
        'akun_penerima_id',
        'nominal',
        'potongan_bank',
        'keterangan',
        'team_id',
                    'pengguna_id', // Tambahan ini
                    'transaksi',
'tgl_transaksi'
    ];

    protected static function booted()
    {
static::creating(function (MutasiAntarTim $record) {
    $teamId = Filament::getTenant()?->id;
    $record->pengirim_team_id = $teamId;
    $record->team_id = $teamId;
    $record->pengguna_id = auth()->id();
    $record->tgl_transaksi = now(); // ✅ set waktu transaksi saat pembuatan

   $record->transaksi = Str::upper(Str::random(10));

            DB::transaction(function () use ($record) {
        // ✅ Generate kode transaksi
// TransaksiAgen akan buat kode transaksi utama (di sisi pengirim)



        $akunPengirim = ModalAwal::withoutGlobalScopes()->findOrFail($record->akun_pengirim_id);
        $akunPenerima = ModalAwal::withoutGlobalScopes()->findOrFail($record->akun_penerima_id);

        // ✅ Validasi
        if ($akunPengirim->team_id != $record->pengirim_team_id) {
            throw new \Exception('Akun pengirim tidak sesuai dengan Toko Pengirim.');
        }

        if ($akunPenerima->team_id != $record->penerima_team_id) {
            throw new \Exception('Akun penerima tidak sesuai dengan Toko Penerima.');
        }

        if ($record->pengirim_team_id === $record->penerima_team_id) {
            throw new \Exception('Toko Pengirim dan Toko Penerima tidak boleh sama.');
        }

        $totalKeluar = $record->nominal + ($record->potongan_bank ?? 0);
        if ($akunPengirim->saldo_berubah < $totalKeluar) {
            throw new \Exception('Saldo Berubah pengirim tidak mencukupi untuk nominal + admin.');
        }
        if (($akunPengirim->saldo_berubah - $totalKeluar) < 0) {
    throw new \Exception('Saldo Berubah akan menjadi negatif setelah transaksi. Dibatalkan.');
}


        // ✅ Simpan saldo awal dan akhir
        $record->saldo_awal_pengirim = $akunPengirim->saldo_berubah;
        $record->saldo_akhir_pengirim = $akunPengirim->saldo_berubah - $totalKeluar;

        $record->saldo_awal_penerima = $akunPenerima->saldo_berubah;
        $record->saldo_akhir_penerima = $akunPenerima->saldo_berubah + $record->nominal;

        // ✅ Update saldo akun
        $akunPengirim->saldo_berubah -= $totalKeluar;
        $akunPenerima->saldo_berubah += $record->nominal;

        $akunPengirim->save();
        $akunPenerima->save();


                

        // ✅ Mirror ke TransaksiAgen untuk kedua tim
        if ($record->operasional !== 'TIDAK_ADA') 
            {
  $namaPengirim = Team::find($record->pengirim_team_id)?->name ?? 'Toko Pengirim';
                    $namaPenerima = Team::find($record->penerima_team_id)?->name ?? 'Toko Penerima';

            $keterangan = $record->keterangan ?? "{$record->pengirimTeam->name}➡️{$record->penerimaTeam->name}";

            // 📌 Transaksi untuk Toko Pengirim
            \App\Models\TransaksiAgen::create([
                'pengguna_id'        => $record->pengguna_id,
                'kategori_transaksi' => 'TRX ANTARTOKO',
                'transaksi'          => $record->transaksi, // ✅ gunakan yang dari dummy
                'modal_awal_id'      => $record->akun_pengirim_id,
                'transfer_ke'        => $record->akun_penerima_id,
                'saldo_awal'         => $record->saldo_awal_pengirim,
                'nominal'            => $record->nominal,
                'potongan_bank'      => $record->potongan_bank ?? 0,
                'saldo_akhir'        => $record->saldo_akhir_pengirim,
                'keterangan'         => $keterangan . " (Pengirim)",
                'team_id'            => $record->pengirim_team_id,
                'skipCashMirror'     => true,
            ]);

            // 📌 Transaksi untuk Toko Penerima
            \App\Models\TransaksiAgen::create([
                'pengguna_id'        => $record->pengguna_id,
                'kategori_transaksi' => 'TRX ANTARTOKO',
                'transaksi'          => $record->transaksi . '-PENERIMA', // kalau mau beda, beri suffix
                'modal_awal_id'      => $record->akun_penerima_id,
                'transfer_ke'        => $record->akun_pengirim_id,
                'saldo_awal'         => $record->saldo_awal_penerima,
                'nominal'            => $record->nominal,
                'potongan_bank'      => 0,
                'saldo_akhir'        => $record->saldo_akhir_penerima,
                'keterangan'         => $keterangan . " (Penerima)",
                'team_id'            => $record->penerima_team_id,
                'skipCashMirror'     => true,
            ]);
        }
    });


    });
            // Buat mirror setelah berhasil dibuat
//     static::created(function (MutasiAntarTim $record) {
//         $mirror = $record->replicate();
//         $mirror->team_id = $record->penerima_team_id;
// $mirror->transaksi = 'MIRROR-' . Str::upper(Str::random(6)); // atau string acak lain

//         $mirror->id = null;
//         $mirror->saveQuietly();
// });
    }

    // Relations
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function pengirimTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'pengirim_team_id');
    }

    public function penerimaTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'penerima_team_id');
    }

    public function akunPengirim(): BelongsTo
    {
        return $this->belongsTo(ModalAwal::class, 'akun_pengirim_id')->withoutGlobalScopes();
    }

    public function akunPenerima(): BelongsTo
    {
        return $this->belongsTo(ModalAwal::class, 'akun_penerima_id')->withoutGlobalScopes();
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


public function getSaldoAwalDetailAttribute(): HtmlString
{
    return new HtmlString(
        '<div class="text-xs space-y-1">' .
            '<div><span class="text-blue-600 font-semibold">CASH :</span> <span class="text-green-600">' . e($this->formatRupiah($this->saldo_awal_pengirim)) . '</span></div>' .
                        '<div class="text-center text-blue-500 text-sm animate-pulse">➡️</div>'


 .
                        '<div><span class="text-blue-600 font-semibold">CASH :</span> <span class="text-green-600">' . e($this->formatRupiah($this->saldo_akhir_pengirim)) . '</span></div>' .

        '</div>'
    );
}

public function getSaldoAkhirDetailAttribute(): HtmlString
{
    return new HtmlString(
        '<div class="text-xs space-y-1">' .
            '<div><span class="text-blue-600 font-semibold">CASH :</span> <span class="text-orange-500">' . e($this->formatRupiah($this->saldo_awal_penerima)) . '</span></div>' .
             '<div class="text-center text-blue-500 text-sm animate-pulse">➡️</div>'


 .
            '<div><span class="text-blue-600 font-semibold">CASH :</span> <span class="text-orange-500">' . e($this->formatRupiah($this->saldo_akhir_penerima)) . '</span></div>' .
        '</div>'
    );
}

protected function formatRupiah($value): string
{
    return number_format($value ?? 0, 0, ',', '.');
}




}
