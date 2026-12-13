<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengirimans', function (Blueprint $table) {
            $table->string('StatusPesanan', 50)->default('Menyiapkan Barang')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengirimans', function (Blueprint $table) {
            $table->string('StatusPesanan', 20)->default('Menyiapkan Barang')->change();
        });
    }
};
