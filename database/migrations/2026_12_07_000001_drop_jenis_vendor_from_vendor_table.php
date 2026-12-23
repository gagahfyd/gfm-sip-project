<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('vendor', 'jenis_vendor')) {
            Schema::table('vendor', function (Blueprint $table): void {
                $table->dropColumn('jenis_vendor');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('vendor', 'jenis_vendor')) {
            Schema::table('vendor', function (Blueprint $table): void {
                $table->enum('jenis_vendor', ['barang', 'jasa', 'keduanya'])
                    ->default('barang')
                    ->after('email');
            });
        }
    }
};
