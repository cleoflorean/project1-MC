
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE penawaran
                MODIFY Status ENUM(
                    'Pending',
                    'Setuju',
                    'Tidak Setuju',
                    'Hangus'
                ) NOT NULL DEFAULT 'Pending'
            ");
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::table('penawaran', function (Blueprint $table) {
                $table->string('Status', 30)->default('Pending')->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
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
    }
};
