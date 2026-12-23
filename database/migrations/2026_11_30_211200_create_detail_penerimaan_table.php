<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->bigIncrements('id_detail_penerimaan');
            $table->unsignedBigInteger('id_penerimaan');
            $table->unsignedBigInteger('id_detail_po')->unique();
            $table->integer('jumlah_diterima');
            $table->string('kondisi_barang', 100);
            $table->enum('hasil_pemeriksaan', ['sesuai', 'tidak_sesuai']);
            $table->text('catatan')->nullable();

            $table->foreign('id_penerimaan')
                ->references('id_penerimaan')
                ->on('penerimaan_barang')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('id_detail_po')
                ->references('id_detail_po')
                ->on('detail_purchase_order')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penerimaan');
    }
};
