<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->bigIncrements('id_pembayaran');
            $table->unsignedBigInteger('id_invoice');
            $table->date('tanggal_pembayaran');
            $table->decimal('jumlah_pembayaran', 15, 2);
            // Temporary VARCHAR(50) until ENUM values for metode_pembayaran are finalized in reference.md.
            $table->string('metode_pembayaran', 50);
            $table->text('keterangan')->nullable();

            $table->foreign('id_invoice')
                ->references('id_invoice')
                ->on('invoice')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
