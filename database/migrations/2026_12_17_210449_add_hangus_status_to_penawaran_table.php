<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE penawaran
            MODIFY Status ENUM(
                'Pending',
                'Setuju',
                'Tidak Setuju',
                'Hangus'
            ) NOT NULL DEFAULT 'Pending'
        ");
    }

    public function down(): void
    {
        // Kembalikan data Hangus ke Tidak Setuju sebelum menghapus enum Hangus.
        DB::table('penawaran')
            ->where('Status', 'Hangus')
            ->update(['Status' => 'Tidak Setuju']);

        DB::statement("
            ALTER TABLE penawaran
            MODIFY Status ENUM(
                'Pending',
                'Setuju',
                'Tidak Setuju'
            ) NOT NULL DEFAULT 'Pending'
        ");
    }
};
