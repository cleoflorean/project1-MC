<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Permintaan;
use App\Models\Penawaran;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use App\Models\Komplain;
use App\Services\PencairanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class KonfirmasiPesananTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat data awal transaksi yang siap dikonfirmasi.
     */
    private function siapkanTransaksi(): array
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $pembeliLain = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        $kurir = User::factory()->create([
            'role' => 'kurir',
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
            'no_pesanan' => 'ORDER-KONFIRMASI-001',
            'TotalHargaBarang' => 100000,
            'BiayaLayanan' => 2000,
            'BiayaKurir' => 10000,
            'TotalBayar' => 112000,
            'StatusPembayaran' => 'Sudah Dibayar',
        ]);

        $pengiriman = Pengiriman::create([
            'idTawar' => $penawaran->idTawar,
            'id_kurir' => $kurir->id,
            'StatusPesanan' => 'Menunggu Pesanan Diterima',
        ]);

        return [
            'pembeli' => $pembeli,
            'pembeliLain' => $pembeliLain,
            'petani' => $petani,
            'kurir' => $kurir,
            'pembayaran' => $pembayaran,
            'pengiriman' => $pengiriman,
        ];
    }

    /**
     * Pengujian 1:
     * Pembeli berhasil mengonfirmasi pesanan yang telah diterima.
     */
    public function test_pembeli_berhasil_mengonfirmasi_pesanan(): void
    {
        $data = $this->siapkanTransaksi();

        $pencairanService = Mockery::mock(PencairanService::class);

        $pencairanService->shouldReceive('buatCatatanSimulasi')
            ->once()
            ->with(Mockery::on(function ($pembayaran) use ($data) {
                return $pembayaran->idPembayaran ===
                    $data['pembayaran']->idPembayaran;
            }));

        $this->app->instance(
            PencairanService::class,
            $pencairanService
        );

        $response = $this->actingAs($data['pembeli'])
            ->from('/pembeli/riwayat-transaksi')
            ->post(route(
                'pembeli.pesanan.selesai',
                $data['pembayaran']->idPembayaran
            ));

        $response->assertRedirect('/pembeli/riwayat-transaksi');

        $response->assertSessionHas(
            'success',
            'Pesanan telah diterima. Catatan pencairan untuk Petani dan Kurir berhasil dibuat dan menunggu integrasi Midtrans Iris. Silakan berikan penilaian Anda.'
        );

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Pesanan Selesai',
        ]);

        $this->assertNotNull(
            Pengiriman::find(
                $data['pengiriman']->idPengiriman
            )->WaktuSelesai
        );
    }

    /**
     * Pengujian 2:
     * Pembeli lain tidak dapat mengonfirmasi transaksi milik pembeli berbeda.
     */
    public function test_pembeli_lain_ditolak_mengonfirmasi_pesanan(): void
    {
        $data = $this->siapkanTransaksi();

        $pencairanService = Mockery::mock(PencairanService::class);

        $pencairanService->shouldNotReceive('buatCatatanSimulasi');

        $this->app->instance(
            PencairanService::class,
            $pencairanService
        );

        $response = $this->actingAs($data['pembeliLain'])
            ->post(route(
                'pembeli.pesanan.selesai',
                $data['pembayaran']->idPembayaran
            ));

        $response->assertForbidden();

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Menunggu Pesanan Diterima',
        ]);

        $this->assertNull(
            Pengiriman::find(
                $data['pengiriman']->idPengiriman
            )->WaktuSelesai
        );
    }

    /**
     * Pengujian 3:
     * Jika terdapat komplain aktif, pencairan dana tidak diproses.
     */
    public function test_pencairan_ditunda_jika_terdapat_komplain_aktif(): void
    {
        $data = $this->siapkanTransaksi();

        Komplain::create([
            'user_id' => $data['pembeli']->id,
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'no_whatsapp' => '081234567890',
            'alasan_komplain' => 'Barang belum sesuai dengan pesanan.',
            'status' => 'Menunggu',
        ]);

        $pencairanService = Mockery::mock(PencairanService::class);

        $pencairanService->shouldNotReceive('buatCatatanSimulasi');

        $this->app->instance(
            PencairanService::class,
            $pencairanService
        );

        $response = $this->actingAs($data['pembeli'])
            ->from('/pembeli/riwayat-transaksi')
            ->post(route(
                'pembeli.pesanan.selesai',
                $data['pembayaran']->idPembayaran
            ));

        $response->assertRedirect('/pembeli/riwayat-transaksi');

        $response->assertSessionHas(
            'success',
            'Pesanan telah diterima. Pencairan dana menunggu penyelesaian komplain oleh Admin.'
        );

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Selesai',
        ]);

        $this->assertNotNull(
            Pengiriman::find(
                $data['pengiriman']->idPengiriman
            )->WaktuSelesai
        );
    }
}
