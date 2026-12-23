<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tindak_lanjut', function (Blueprint $table) {
            $table->bigIncrements('id_tindak_lanjut');
            $table->unsignedBigInteger('id_ketidaksesuaian');
            $table->unsignedBigInteger('id_pengguna');
            $table->enum('jenis_tindak_lanjut', ['retur', 'penggantian_barang', 'pengiriman_kekurangan', 'lainnya']);
            $table->date('tanggal_tindak_lanjut');
            $table->text('hasil_tindak_lanjut')->nullable();
            $table->enum('status', ['dalam_proses', 'selesai'])
                ->default('dalam_proses');
            $table->text('keterangan')->nullable();

            $table->foreign('id_ketidaksesuaian')
                ->references('id_ketidaksesuaian')
                ->on('ketidaksesuaian')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tindak_lanjut');
    }
};
