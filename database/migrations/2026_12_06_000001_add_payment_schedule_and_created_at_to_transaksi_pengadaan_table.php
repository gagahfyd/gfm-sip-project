<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_pengadaan', function (Blueprint $table) {
            $table->dateTime('created_at')->after('nomor_transaksi');
            $table->string('skema_pembayaran', 20)->after('persentase_markup');
            $table->decimal('persentase_dp', 5, 2)->nullable()->after('skema_pembayaran');
            $table->date('tanggal_jatuh_tempo_dp')->nullable()->after('persentase_dp');
            $table->date('tanggal_jatuh_tempo_pelunasan')->after('tanggal_jatuh_tempo_dp');

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_pengadaan', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropColumn([
                'created_at',
                'skema_pembayaran',
                'persentase_dp',
                'tanggal_jatuh_tempo_dp',
                'tanggal_jatuh_tempo_pelunasan',
            ]);
        });
    }
};
