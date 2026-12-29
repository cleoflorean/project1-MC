<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pencairans', 'bukti_transfer')) {
            Schema::table('pencairans', function (Blueprint $table) {
                $table->string('bukti_transfer')->nullable()->after('nama_pemilik_rekening');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pencairans', 'bukti_transfer')) {
            Schema::table('pencairans', function (Blueprint $table) {
                $table->dropColumn('bukti_transfer');
            });
        }
    }
};
