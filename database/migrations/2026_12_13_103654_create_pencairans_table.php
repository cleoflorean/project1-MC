
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pencairans', function (Blueprint $table) {
            $table->id('idPencairan');

            // Pembayaran yang menjadi sumber dana
            $table->foreignId('idPembayaran')
                ->constrained('pembayarans', 'idPembayaran')
                ->cascadeOnDelete();

            // User penerima dana: petani atau kurir
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Jenis penerima
            $table->string('jenis_penerima', 20);

            // Nominal yang akan dicairkan
            $table->decimal('nominal', 15, 2);

            // Snapshot rekening penerima
            $table->string('nama_bank', 100)->nullable();
            $table->string('nomor_rekening', 50)->nullable();
            $table->string('nama_pemilik_rekening', 255)->nullable();

            // Status pencairan
            $table->string('status_pencairan', 30)
                ->default('Menunggu');

            // Informasi dari Midtrans Iris
            $table->string('iris_reference')->nullable();
            $table->string('iris_status')->nullable();

            // Informasi percobaan dan kegagalan
            $table->unsignedInteger('jumlah_percobaan')->default(0);
            $table->text('pesan_error')->nullable();

            $table->timestamp('waktu_diajukan')->nullable();
            $table->timestamp('waktu_berhasil')->nullable();

            $table->timestamps();

            // Mencegah pencairan ganda untuk penerima yang sama
            $table->unique(
                ['idPembayaran', 'jenis_penerima'],
                'pencairan_pembayaran_penerima_unique'
            );

            $table->index('status_pencairan');
            $table->index('iris_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pencairans');
    }
};
