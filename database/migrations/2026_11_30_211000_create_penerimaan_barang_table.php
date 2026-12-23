<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan_barang', function (Blueprint $table) {
            $table->bigIncrements('id_penerimaan');
            $table->unsignedBigInteger('id_po')->unique();
            $table->unsignedBigInteger('id_pengguna');
            $table->string('nomor_surat_jalan', 50);
            $table->date('tanggal_terima');
            $table->text('catatan_pemeriksaan')->nullable();
            $table->enum('status_penerimaan', ['sesuai', 'terdapat_ketidaksesuaian']);

            $table->foreign('id_po')
                ->references('id_po')
                ->on('purchase_order')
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
        Schema::dropIfExists('penerimaan_barang');
    }
};
