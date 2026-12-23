<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pks', function (Blueprint $table) {
            $table->bigIncrements('id_pks');
            $table->unsignedBigInteger('id_transaksi');
            $table->unsignedBigInteger('id_tenaga_kerja');
            $table->string('nomor_pks', 50)->unique();
            $table->date('tanggal_pembuatan');
            $table->date('tanggal_penandatanganan')->nullable();
            $table->enum('status_pks', ['draft', 'menunggu_tanda_tangan', 'ditandatangani'])
                ->default('draft');
            $table->string('file_pks', 255)->nullable();

            $table->foreign('id_transaksi')
                ->references('id_transaksi')
                ->on('transaksi_pengadaan')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('id_tenaga_kerja')
                ->references('id_tenaga_kerja')
                ->on('tenaga_kerja')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pks');
    }
};
