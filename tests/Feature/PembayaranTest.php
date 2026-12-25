<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Permintaan;
use App\Models\Penawaran;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use App\Services\MidtransPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Membuat data awal pembayaran untuk pengujian.
     */
    private function siapkanPembayaran(): array
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Setuju',
        ]);

        $pembayaran = Pembayaran::create([
            'idTawar' => $penawaran->idTawar,
            'no_pesanan' => 'ORDER-TEST-001',
            'TotalHargaBarang' => 100000,
            'BiayaLayanan' => 2000,
            'BiayaKurir' => 10000,
            'TotalBayar' => 112000,
            'StatusPembayaran' => 'Belum Dibayar',
        ]);

        $pengiriman = Pengiriman::create([
            'idTawar' => $penawaran->idTawar,
            'StatusPesanan' => 'Menunggu Pembayaran',
        ]);

        return [
            'pembeli' => $pembeli,
            'pembayaran' => $pembayaran,
            'pengiriman' => $pengiriman,
        ];
    }

    /**
     * Pengujian 1:
     * Pembayaran berhasil setelah Midtrans memberikan settlement.
     */
    public function test_pembayaran_berhasil_setelah_midtrans_settlement(): void
    {
        $data = $this->siapkanPembayaran();

        $midtrans = Mockery::mock(MidtransPaymentGateway::class);

        $midtrans->shouldReceive('getTransactionStatus')
            ->once()
            ->with('ORDER-TEST-001')
            ->andReturn((object) [
                'order_id' => 'ORDER-TEST-001',
                'status_code' => '200',
                'gross_amount' => '112000.00',
                'transaction_id' => 'TRANS-TEST-001',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
            ]);

        $this->app->instance(MidtransPaymentGateway::class, $midtrans);

        $response = $this->actingAs($data['pembeli'])
            ->from('/pembeli/riwayat')
            ->post(route(
                'pembayaran.cekStatus',
                $data['pembayaran']->idPembayaran
            ));

        $response->assertRedirect('/pembeli/riwayat');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Sudah Dibayar',
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRANS-TEST-001',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Diproses',
        ]);
    }

    /**
     * Pengujian 2:
     * Pembayaran belum dianggap berhasil jika status Midtrans pending.
     */
    public function test_pembayaran_tetap_belum_dibayar_jika_midtrans_pending(): void
    {
        $data = $this->siapkanPembayaran();

        $midtrans = Mockery::mock(MidtransPaymentGateway::class);

        $midtrans->shouldReceive('getTransactionStatus')
            ->once()
            ->with('ORDER-TEST-001')
            ->andReturn((object) [
                'order_id' => 'ORDER-TEST-001',
                'status_code' => '200',
                'gross_amount' => '112000.00',
                'transaction_id' => 'TRANS-TEST-002',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'pending',
            ]);

        $this->app->instance(MidtransPaymentGateway::class, $midtrans);

        $response = $this->actingAs($data['pembeli'])
            ->from('/pembeli/riwayat')
            ->post(route(
                'pembayaran.cekStatus',
                $data['pembayaran']->idPembayaran
            ));

        $response->assertRedirect('/pembeli/riwayat');

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Belum Dibayar',
            'transaction_status' => 'pending',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Menunggu Pembayaran',
        ]);
    }

    /**
     * Pengujian 3:
     * Sistem menolak respons Midtrans dengan order_id yang tidak sesuai.
     */
    public function test_sistem_menolak_respons_midtrans_yang_tidak_valid(): void
    {
        $data = $this->siapkanPembayaran();

        $midtrans = Mockery::mock(MidtransPaymentGateway::class);

        $midtrans->shouldReceive('getTransactionStatus')
            ->once()
            ->with('ORDER-TEST-001')
            ->andReturn((object) [
                'order_id' => 'ORDER-SALAH-999',
                'status_code' => '200',
                'gross_amount' => '112000.00',
                'transaction_id' => 'TRANS-TEST-003',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
            ]);

        $this->app->instance(MidtransPaymentGateway::class, $midtrans);

        $response = $this->actingAs($data['pembeli'])
            ->from('/pembeli/riwayat')
            ->post(route(
                'pembayaran.cekStatus',
                $data['pembayaran']->idPembayaran
            ));

        $response->assertRedirect('/pembeli/riwayat');
        $response->assertSessionHas('error', 'Status transaksi tidak valid.');

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Belum Dibayar',
            'transaction_status' => null,
            'transaction_id' => null,
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Menunggu Pembayaran',
        ]);
    }
}
