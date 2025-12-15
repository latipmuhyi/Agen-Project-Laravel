<?php

namespace App\Helpers;

class TransactionHelper
{
    public static function generateKode(): string
    {
        do {
            $kode = now()->format('ymdHis') . mt_rand(1000, 9999);
        } while (\App\Models\TransaksiAgen::where('transaksi', $kode)->exists());

        return $kode;
    }
}
