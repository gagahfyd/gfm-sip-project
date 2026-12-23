<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penempatan_sdm', function (Blueprint $table) {
            $table->bigIncrements('id_penempatan');
            $table->unsignedBigInteger('id_pks')->unique();
            $table->string('posisi_pekerjaan', 100);
            $table->string('lokasi_proyek', 150);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->enum('status_penempatan', ['direncanakan', 'berlangsung', 'selesai'])
                ->default('direncanakan');

            $table->foreign('id_pks')
                ->references('id_pks')
                ->on('pks')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penempatan_sdm');
    }
};
