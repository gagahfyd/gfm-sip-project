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
        Schema::create('detail_pengadaan', function (Blueprint $table) {
            $table->bigIncrements('id_detail_pengadaan');
            $table->unsignedBigInteger('id_transaksi');
            $table->string('nama_kebutuhan', 150);
            $table->text('spesifikasi')->nullable();
            $table->integer('jumlah');
            $table->string('satuan', 30);
            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->decimal('persentase_markup', 5, 2)->default(10);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->text('keterangan')->nullable();

            $table->foreign('id_transaksi')
                ->references('id_transaksi')->on('transaksi_pengadaan')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_pengadaan');
    }
};
