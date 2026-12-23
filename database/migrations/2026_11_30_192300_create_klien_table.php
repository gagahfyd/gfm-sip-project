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
        Schema::create('klien', function (Blueprint $table) {
            $table->bigIncrements('id_klien');
            $table->string('nama_perusahaan', 150);
            $table->text('alamat');
            $table->string('nama_kontak', 100)->nullable();
            $table->string('nomor_telepon', 20)->nullable();
            $table->string('email', 100)->nullable();
            // No timestamps per ERD
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('klien');
    }
};
