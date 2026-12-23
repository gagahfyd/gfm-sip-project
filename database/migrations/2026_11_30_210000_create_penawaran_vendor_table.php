<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePenawaranVendorTable extends Migration
{
    public function up()
    {
        Schema::create('penawaran_vendor', function (Blueprint $table) {
            $table->bigIncrements('id_penawaran');
            $table->unsignedBigInteger('id_detail_pengadaan');
            $table->unsignedBigInteger('id_vendor');
            $table->date('tanggal_penawaran');
            $table->decimal('harga_penawaran', 15, 2);
            $table->integer('jumlah_ditawarkan');
            $table->string('estimasi_pengiriman', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status_pemilihan', ['dipilih', 'tidak_dipilih'])->default('tidak_dipilih');

            $table->foreign('id_detail_pengadaan')
                ->references('id_detail_pengadaan')
                ->on('detail_pengadaan')
                ->onUpdate('cascade')
                ->onDelete('restrict');

            $table->foreign('id_vendor')
                ->references('id_vendor')
                ->on('vendor')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down()
    {
        Schema::dropIfExists('penawaran_vendor');
    }
}
