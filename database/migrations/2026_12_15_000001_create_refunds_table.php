<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id('idRefund');
            $table->unsignedBigInteger('idKomplain')->unique();
            $table->unsignedBigInteger('idPembayaran');
            $table->unsignedBigInteger('user_id');
            $table->decimal('nominal_refund', 15, 2);
            $table->string('alasan_refund', 1000);
            $table->enum('status_refund', ['Menunggu', 'Disetujui', 'Diproses', 'Berhasil', 'Ditolak', 'Gagal'])->default('Menunggu');
            $table->text('catatan_admin')->nullable();
            $table->string('nama_bank', 100)->nullable();
            $table->string('nomor_rekening', 50)->nullable();
            $table->string('nama_pemilik_rekening', 255)->nullable();
            $table->string('bukti_refund')->nullable();
            $table->timestamp('waktu_disetujui')->nullable();
            $table->timestamp('waktu_diproses')->nullable();
            $table->timestamp('waktu_refund')->nullable();
            $table->unsignedBigInteger('pembayaran_berhasil')->nullable()
                ->storedAs("CASE WHEN status_refund = 'Berhasil' THEN idPembayaran ELSE NULL END");
            $table->timestamps();

            $table->foreign('idKomplain')->references('idKomplain')->on('komplains')->restrictOnDelete();
            $table->foreign('idPembayaran')->references('idPembayaran')->on('pembayarans')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->unique('pembayaran_berhasil', 'refund_satu_berhasil_per_pembayaran');
            $table->index(['status_refund', 'created_at']);
            $table->index('idPembayaran');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
