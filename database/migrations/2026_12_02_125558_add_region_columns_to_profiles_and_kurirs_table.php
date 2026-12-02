<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom wilayah ke tabel profiles (Petani & Pembeli)
        Schema::table('profiles', function (Blueprint $table) {
            $table->char('province_id', 2)->nullable()->after('Alamat');
            $table->char('regency_id', 4)->nullable()->after('province_id');
            $table->char('district_id', 6)->nullable()->after('regency_id');
            $table->char('village_id', 10)->nullable()->after('district_id');

            $table->foreign('province_id')->references('id')->on('provinces')->nullOnDelete();
            $table->foreign('regency_id')->references('id')->on('regencies')->nullOnDelete();
            $table->foreign('district_id')->references('id')->on('districts')->nullOnDelete();
            $table->foreign('village_id')->references('id')->on('villages')->nullOnDelete();
        });

        // 2. Tambah kolom wilayah ke tabel kurirs (Kurir)
        Schema::table('kurirs', function (Blueprint $table) {
            $table->char('province_id', 2)->nullable()->after('Alamat');
            $table->char('regency_id', 4)->nullable()->after('province_id');
            $table->char('district_id', 6)->nullable()->after('regency_id');
            $table->char('village_id', 10)->nullable()->after('district_id');

            $table->foreign('province_id')->references('id')->on('provinces')->nullOnDelete();
            $table->foreign('regency_id')->references('id')->on('regencies')->nullOnDelete();
            $table->foreign('district_id')->references('id')->on('districts')->nullOnDelete();
            $table->foreign('village_id')->references('id')->on('villages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropForeign(['province_id']);
            $table->dropForeign(['regency_id']);
            $table->dropForeign(['district_id']);
            $table->dropForeign(['village_id']);
            $table->dropColumn(['province_id', 'regency_id', 'district_id', 'village_id']);
        });

        Schema::table('kurirs', function (Blueprint $table) {
            $table->dropForeign(['province_id']);
            $table->dropForeign(['regency_id']);
            $table->dropForeign(['district_id']);
            $table->dropForeign(['village_id']);
            $table->dropColumn(['province_id', 'regency_id', 'district_id', 'village_id']);
        });
    }
};