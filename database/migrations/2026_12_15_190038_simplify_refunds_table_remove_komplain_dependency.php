<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            // 1. Hapus foreign key terlebih dahulu.
            $table->dropForeign(['idKomplain']);

            // 2. Setelah foreign key terhapus, hapus unique index.
            $table->dropUnique(['idKomplain']);

            // 3. Hapus kolom idKomplain.
            $table->dropColumn('idKomplain');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->unsignedBigInteger('idKomplain')
                ->nullable()
                ->after('idRefund');

            $table->unique('idKomplain');

            $table->foreign('idKomplain')
                ->references('idKomplain')
                ->on('komplains')
                ->restrictOnDelete();
        });
    }
};