<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mutasi_antar_tims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->string('transaksi')->unique();
            $table->foreignId('pengirim_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('penerima_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('akun_pengirim_id')->constrained('modal_awals')->cascadeOnDelete();
            $table->decimal('saldo_awal_pengirim', 15, 2)->nullable();
            $table->decimal('saldo_akhir_pengirim', 15, 2)->nullable();
            $table->foreignId('akun_penerima_id')->constrained('modal_awals')->cascadeOnDelete();
            $table->decimal('nominal', 15, 2);
            $table->decimal('potongan_bank', 15, 2)->nullable();
            $table->decimal('saldo_awal_penerima', 15, 2)->nullable();
            $table->decimal('saldo_akhir_penerima', 15, 2)->nullable();
            $table->string('keterangan', 100)->nullable();
            $table->dateTime('tgl_transaksi')->nullable();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mutasi_antar_tims');
    }
};
