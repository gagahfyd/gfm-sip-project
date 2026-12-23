<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateKontrakTable extends Migration
{
    public function up()
    {
        Schema::create('kontrak', function (Blueprint $table) {
            $table->bigIncrements('id_kontrak');
            $table->unsignedBigInteger('id_transaksi')->unique();
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->string('nomor_kontrak', 50)->unique();
            $table->date('tanggal_pengajuan')->nullable();
            $table->date('tanggal_persetujuan')->nullable();
            $table->date('tanggal_validasi')->nullable();
            $table->enum('status_kontrak', ['draft','diajukan','ditolak','disetujui','valid','dibatalkan'])
                ->default('draft');
            $table->string('file_kontrak', 255)->nullable();
            $table->text('catatan_penolakan')->nullable();

            $table->foreign('id_transaksi')
                ->references('id_transaksi')
                ->on('transaksi_pengadaan')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('kontrak');
    }
}
