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
        Schema::create('detail_purchase_order', function (Blueprint $table) {
            $table->bigIncrements('id_detail_po');
            $table->unsignedBigInteger('id_po');
            $table->unsignedBigInteger('id_detail_pengadaan');
            $table->string('nama_barang', 150);
            $table->text('spesifikasi')->nullable();
            $table->integer('jumlah_pesan');
            $table->string('satuan', 30);
            $table->decimal('harga_beli', 15, 2);

            $table->foreign('id_po')
                ->references('id_po')
                ->on('purchase_order')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->foreign('id_detail_pengadaan')
                ->references('id_detail_pengadaan')
                ->on('detail_pengadaan')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_purchase_order');
    }
};
