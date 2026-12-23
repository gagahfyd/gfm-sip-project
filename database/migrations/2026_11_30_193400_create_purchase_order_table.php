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
        Schema::create('purchase_order', function (Blueprint $table) {
            $table->bigIncrements('id_po');
            $table->unsignedBigInteger('id_transaksi');
            $table->unsignedBigInteger('id_vendor');
            $table->unsignedBigInteger('id_pengguna');
            $table->string('nomor_po', 50);
            $table->date('tanggal_po');
            $table->enum('status_po', ['diterbitkan', 'diterima'])->default('diterbitkan');
            $table->foreign('id_transaksi')
                ->references('id_transaksi')
                ->on('transaksi_pengadaan')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->foreign('id_vendor')
                ->references('id_vendor')
                ->on('vendor')
                ->onUpdate('cascade')
                ->onDelete('restrict');
            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order');
    }
};
