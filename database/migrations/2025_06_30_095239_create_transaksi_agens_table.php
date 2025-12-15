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
        Schema::create('transaksi_agens', function (Blueprint $table) {
            $table->id();
            $table->string('transaksi')->nullable();
            $table->foreignId('pengguna_id')->constrained('users')->cascadeOnDelete();
            $table->string('kategori_transaksi'); // TARIK_TUNAI, TRANSFER, dll
            $table->string('tipe_transaksi')->nullable(); // SESAMA_BANK, ANTAR_BANK, dst            
            $table->foreignId('modal_awal_id')->nullable()->constrained('modal_awals')->nullOnDelete(); // <-- tambahkan jika belum ada
            $table->foreignId('transfer_ke')->nullable()->constrained('modal_awals')->nullOnDelete();
            $table->decimal('saldo_awal', 15, 2)->nullable();
            $table->decimal('nominal', 15, 2)->nullable();
            $table->decimal('admin_dalam', 15, 2)->nullable();
            $table->decimal('admin_luar', 15, 2)->nullable();
            $table->decimal('potongan_bank', 15, 2)->nullable();
            $table->decimal('saldo_akhir', 15, 2)->nullable();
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
        Schema::dropIfExists('transaksi_agens');
    }
};
