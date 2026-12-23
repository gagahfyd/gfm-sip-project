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
        Schema::create('transaksi_pengadaan', function (Blueprint $table) {
            $table->bigIncrements('id_transaksi');
            $table->unsignedBigInteger('id_klien');
            $table->unsignedBigInteger('id_pengguna');
            $table->string('nomor_transaksi', 30);
            $table->date('tanggal_transaksi');
            $table->string('nama_proyek', 150);
            $table->enum('jenis_pengadaan', ['barang', 'jasa']);
            $table->text('deskripsi')->nullable();
            $table->decimal('persentase_markup', 5, 2)->default(10);
            $table->string('status_transaksi'); // enum values not fully defined in reference
            $table->decimal('total_harga_beli', 15, 2)->default(0);
            $table->decimal('total_harga_jual', 15, 2)->default(0);

            // Foreign keys
            $table->foreign('id_klien')->references('id_klien')->on('klien')
                  ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('id_pengguna')->references('id_pengguna')->on('pengguna')
                  ->onUpdate('cascade')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaksi_pengadaan');
    }
};
