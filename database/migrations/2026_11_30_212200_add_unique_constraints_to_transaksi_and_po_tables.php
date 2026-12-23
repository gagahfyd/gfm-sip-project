<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_pengadaan', function (Blueprint $table) {
            $table->unique('nomor_transaksi');
        });

        Schema::table('purchase_order', function (Blueprint $table) {
            $table->unique('nomor_po');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_pengadaan', function (Blueprint $table) {
            $table->dropUnique(['nomor_transaksi']);
        });

        Schema::table('purchase_order', function (Blueprint $table) {
            $table->dropUnique(['nomor_po']);
        });
    }
};
