<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pembayaran', 'file_bukti_pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->string('file_bukti_pembayaran', 255)->nullable()->after('keterangan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pembayaran', 'file_bukti_pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                $table->dropColumn('file_bukti_pembayaran');
            });
        }
    }
};
