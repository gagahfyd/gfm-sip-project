<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice', function (Blueprint $table) {
            $table->bigIncrements('id_invoice');
            $table->unsignedBigInteger('id_kontrak')->unique();
            $table->string('nomor_invoice', 50)->unique();
            $table->date('tanggal_terbit');
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->decimal('total_tagihan', 15, 2);
            $table->decimal('total_terbayar', 15, 2)->default(0);
            $table->enum('status_invoice', ['belum_dibayar', 'dibayar_sebagian', 'lunas'])
                ->default('belum_dibayar');

            $table->foreign('id_kontrak')
                ->references('id_kontrak')
                ->on('kontrak')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice');
    }
};
