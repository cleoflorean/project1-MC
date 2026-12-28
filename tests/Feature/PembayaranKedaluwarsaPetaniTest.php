<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penawaran;
use App\Models\Pengiriman;
use App\Models\Permintaan;
use App\Models\User;
use App\Services\MidtransPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PembayaranKedaluwarsaPetaniTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function siapkanTransaksiKedaluwarsa(array $pembayaranOverrides = [], array $pengirimanOverrides = []): array
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 20,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(7)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Setuju',
            'Catatan' => 'Siap panen segar.',
        ]);

        $pembayaran = Pembayaran::create(array_merge([
            'idTawar' => $penawaran->idTawar,
            'no_pesanan' => 'ORD-EXP-001',
            'TotalHargaBarang' => 200000,
            'BiayaLayanan' => 4000,
            'BiayaKurir' => 10000,
            'TotalBayar' => 214000,
            'StatusPembayaran' => 'Belum Dibayar',
            'WaktuKedaluarsa' => now()->subMinutes(10),
        ], $pembayaranOverrides));

        $pengiriman = Pengiriman::create(array_merge([
            'idTawar' => $penawaran->idTawar,
            'StatusPesanan' => 'Menunggu Pembayaran',
        ], $pengirimanOverrides));

        return compact('pembeli', 'petani', 'permintaan', 'penawaran', 'pembayaran', 'pengiriman');
    }

    public function test_pesanan_lewat_waktu_otomatis_dibatalkan_di_sisi_petani(): void
    {
        $data = $this->siapkanTransaksiKedaluwarsa();

        $response = $this->actingAs($data['petani'])
            ->get(route('petani.pesanan'));

        $response->assertOk();
        $response->assertSee('Dibatalkan (Pembayaran Kedaluwarsa)');

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Kedaluwarsa',
        ]);

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $data['penawaran']->idTawar,
            'Status' => 'Hangus',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Dibatalkan',
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $data['petani']->id,
            'notifiable_type' => User::class,
        ]);
    }

    public function test_penawaran_hangus_digabung_ke_tab_dibatalkan_di_riwayat_penawaran_petani(): void
    {
        $data = $this->siapkanTransaksiKedaluwarsa();

        $response = $this->actingAs($data['petani'])
            ->get(route('tawar.index'));

        $response->assertOk();
        $response->assertSee('Ditolak / Dibatalkan');
        $response->assertSee('data-status="dibatalkan"', false);
        $response->assertSee('Pembeli tidak menyelesaikan pembayaran sebelum batas waktu yang ditentukan.');

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $data['penawaran']->idTawar,
            'Status' => 'Hangus',
        ]);
    }

    public function test_detail_pesanan_petani_menampilkan_status_dibatalkan_saat_kedaluwarsa(): void
    {
        $data = $this->siapkanTransaksiKedaluwarsa();

        $response = $this->actingAs($data['petani'])
            ->get(route('petani.pesanan.detail', $data['pembayaran']->idPembayaran));

        $response->assertOk();
        $response->assertSee('Pesanan Dibatalkan');
        $response->assertSee('Pesanan dibatalkan otomatis karena pembeli tidak menyelesaikan pembayaran sebelum batas waktu.');
    }

    public function test_pembayaran_snap_kedaluwarsa_dengan_status_midtrans_407_expire_dibatalkan(): void
    {
        $data = $this->siapkanTransaksiKedaluwarsa([
            'snap_token' => 'snap-token-407',
        ]);

        $midtrans = Mockery::mock(MidtransPaymentGateway::class);
        $midtrans->shouldReceive('getTransactionStatus')
            ->once()
            ->with('ORD-EXP-001')
            ->andReturn((object) [
                'order_id' => 'ORD-EXP-001',
                'status_code' => '407',
                'gross_amount' => '214000.00',
                'transaction_status' => 'expire',
            ]);

        $this->app->instance(MidtransPaymentGateway::class, $midtrans);

        $this->actingAs($data['petani'])
            ->get(route('petani.pesanan'))
            ->assertOk();

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Kedaluwarsa',
            'transaction_status' => 'expire',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Dibatalkan',
        ]);
    }

    public function test_pembayaran_snap_404_belum_pilih_metode_otomatis_dibatalkan(): void
    {
        $data = $this->siapkanTransaksiKedaluwarsa([
            'snap_token' => 'snap-token-404',
        ]);

        $midtrans = Mockery::mock(MidtransPaymentGateway::class);
        $midtrans->shouldReceive('getTransactionStatus')
            ->once()
            ->with('ORD-EXP-001')
            ->andThrow(new \Exception("Midtrans API is returning API error. HTTP status code: 404 API response: {\"status_code\":\"404\",\"status_message\":\"Transaction doesn't exist.\"}", 404));

        $this->app->instance(MidtransPaymentGateway::class, $midtrans);

        $this->actingAs($data['petani'])
            ->get(route('petani.pesanan'))
            ->assertOk();

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Kedaluwarsa',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Dibatalkan',
        ]);
    }

    public function test_pembayaran_snap_sudah_settlement_tidak_dibatalkan_melainkan_diproses(): void
    {
        $data = $this->siapkanTransaksiKedaluwarsa([
            'snap_token' => 'snap-token-paid',
        ]);

        $midtrans = Mockery::mock(MidtransPaymentGateway::class);
        $midtrans->shouldReceive('getTransactionStatus')
            ->once()
            ->with('ORD-EXP-001')
            ->andReturn((object) [
                'order_id' => 'ORD-EXP-001',
                'status_code' => '200',
                'gross_amount' => '214000.00',
                'transaction_id' => 'MID-SETTLED-001',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
            ]);

        $this->app->instance(MidtransPaymentGateway::class, $midtrans);

        $this->actingAs($data['petani'])
            ->get(route('petani.pesanan'))
            ->assertOk();

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Sudah Dibayar',
            'transaction_status' => 'settlement',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Diproses',
        ]);
    }

    public function test_data_lama_yang_sudah_kedaluwarsa_ikut_disinkronkan_ke_dibatalkan(): void
    {
        $data = $this->siapkanTransaksiKedaluwarsa(
            ['StatusPembayaran' => 'Kedaluwarsa'],
            ['StatusPesanan' => 'Menunggu Pembayaran']
        );

        $this->actingAs($data['petani'])
            ->get(route('petani.pesanan'))
            ->assertOk()
            ->assertSee('Dibatalkan (Pembayaran Kedaluwarsa)');

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $data['penawaran']->idTawar,
            'Status' => 'Hangus',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Dibatalkan',
        ]);
    }
}
