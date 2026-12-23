<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('invoice', 'tanggal_jatuh_tempo')) {
            Schema::table('invoice', function (Blueprint $table) {
                $table->dropColumn('tanggal_jatuh_tempo');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('invoice', 'tanggal_jatuh_tempo')) {
            Schema::table('invoice', function (Blueprint $table) {
                $table->date('tanggal_jatuh_tempo')->nullable()->after('tanggal_terbit');
            });
        }
    }
};
