<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE pks MODIFY COLUMN status_pks ENUM('draft','diajukan','ditolak','disetujui','menunggu_tanda_tangan','ditandatangani') NOT NULL DEFAULT 'draft'");
        } else {
            Schema::table('pks', function (Blueprint $table): void {
                $table->string('status_pks', 30)->default('draft')->change();
            });
        }

        Schema::table('pks', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_pengguna')->nullable()->after('id_tenaga_kerja');
            $table->date('tanggal_pengajuan')->nullable()->after('tanggal_pembuatan');
            $table->date('tanggal_persetujuan')->nullable()->after('tanggal_pengajuan');
            $table->text('catatan_penolakan')->nullable()->after('file_pks');

            $table->foreign('id_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('pks', function (Blueprint $table): void {
            $table->dropForeign(['id_pengguna']);
            $table->dropColumn([
                'id_pengguna',
                'tanggal_pengajuan',
                'tanggal_persetujuan',
                'catatan_penolakan',
            ]);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pks MODIFY COLUMN status_pks ENUM('draft','menunggu_tanda_tangan','ditandatangani') NOT NULL DEFAULT 'draft'");
        }
    }
};
