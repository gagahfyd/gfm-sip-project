<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ketidaksesuaian', function (Blueprint $table) {
            $table->bigIncrements('id_ketidaksesuaian');
            $table->unsignedBigInteger('id_detail_penerimaan');
            $table->unsignedBigInteger('id_pengguna');
            $table->enum('jenis_ketidaksesuaian', ['rusak', 'kurang_jumlah', 'tidak_sesuai_spesifikasi', 'lainnya']);
            $table->integer('jumlah_bermasalah');
            $table->text('deskripsi');
            $table->date('tanggal_catat');
            $table->enum('status', ['belum_ditindaklanjuti', 'dalam_proses', 'selesai'])
                ->default('belum_ditindaklanjuti');

            $table->foreign('id_detail_penerimaan')
                ->references('id_detail_penerimaan')
                ->on('detail_penerimaan')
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
        Schema::dropIfExists('ketidaksesuaian');
    }
};
