<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('penawaran', 'JenisKendaraan')) {
            Schema::table('penawaran', function (Blueprint $table) {
                $table->string('JenisKendaraan', 50)
                        ->nullable()
                        ->after('HargaTawar');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penawaran', 'JenisKendaraan')) {
            Schema::table('penawaran', function (Blueprint $table) {
                $table->dropColumn('JenisKendaraan');
            });
        }
    }
};