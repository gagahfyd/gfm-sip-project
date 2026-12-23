<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuitansi', function (Blueprint $table) {
            $table->bigIncrements('id_kuitansi');
            $table->unsignedBigInteger('id_pembayaran')->unique();
            $table->string('nomor_kuitansi', 50)->unique();
            $table->date('tanggal_terbit');
            $table->decimal('jumlah_pembayaran', 15, 2);
            $table->string('file_kuitansi', 255)->nullable();

            $table->foreign('id_pembayaran')
                ->references('id_pembayaran')
                ->on('pembayaran')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuitansi');
    }
};
