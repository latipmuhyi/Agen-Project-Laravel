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
        Schema::create('tambah_cash_saldos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['+', '-']);
            $table->foreignId('modal_awal_id')->constrained('modal_awals')->cascadeOnDelete();
            $table->decimal('nominal', 15, 2);
            $table->string('keterangan', 200)->nullable();
            $table->decimal('saldo_awal', 15, 2)->nullable();
            $table->decimal('saldo_akhir', 15, 2)->nullable();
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
        Schema::dropIfExists('tambah_cash_saldos');
    }
};
