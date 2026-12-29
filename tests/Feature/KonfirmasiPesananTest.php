<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Permintaan;
use App\Models\Penawaran;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use App\Models\Komplain;
use App\Models\Rekening;
use App\Models\Pencairan;
use App\Services\PencairanService;
use App\Services\LaporanKeuanganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            'Pesanan telah diterima. Status pesanan Petani dan Kurir berubah menjadi Selesai; pencairan menunggu konfirmasi Admin beserta kedua bukti transfer.'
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

    public function test_admin_wajib_mengunggah_bukti_petani_dan_kurir_bersamaan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from('/admin-dashboard/konfirmasi')
            ->post(route('admin.transaksi.cairkan', 999), [
                'bukti_kurir' => UploadedFile::fake()->image('bukti-kurir.png'),
            ])
            ->assertRedirect('/admin-dashboard/konfirmasi')
            ->assertSessionHasErrors(['bukti_petani']);

        $this->actingAs($admin)
            ->from('/admin-dashboard/konfirmasi')
            ->post(route('admin.transaksi.cairkan', 999), [
                'bukti_petani' => UploadedFile::fake()->image('bukti-petani.png'),
            ])
            ->assertRedirect('/admin-dashboard/konfirmasi')
            ->assertSessionHasErrors(['bukti_kurir']);
    }

    public function test_admin_mencairkan_petani_dan_kurir_secara_atomik_dengan_bukti(): void
    {
        $data = $this->siapkanTransaksi();
        $data['pengiriman']->update(['StatusPesanan' => 'Selesai']);

        foreach ([$data['petani'], $data['kurir']] as $index => $user) {
            Rekening::create([
                'user_id' => $user->id,
                'NamaBank' => $index === 0 ? 'BCA' : 'BRI',
                'NoRekening' => $index === 0 ? '1234567890' : '9876543210',
                'AtasNama' => $user->username,
            ]);
        }

        $admin = User::factory()->create(['role' => 'admin']);
        Storage::fake('public');

        $response = $this->actingAs($admin)
            ->from('/admin-dashboard/konfirmasi')
            ->post(route('admin.transaksi.cairkan', $data['pembayaran']->idPembayaran), [
                'bukti_petani' => UploadedFile::fake()->image('bukti-petani.png'),
                'bukti_kurir' => UploadedFile::fake()->image('bukti-kurir.png'),
            ]);

        $response->assertRedirect('/admin-dashboard/konfirmasi')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pembayarans', [
            'idPembayaran' => $data['pembayaran']->idPembayaran,
            'StatusPembayaran' => 'Dana Dicairkan',
        ]);
        $this->assertDatabaseCount('pencairans', 2);

        $pencairans = Pencairan::where('idPembayaran', $data['pembayaran']->idPembayaran)->get();
        $this->assertCount(2, $pencairans);
        foreach ($pencairans as $pencairan) {
            $this->assertSame('Berhasil', $pencairan->status_pencairan);
            $this->assertNotNull($pencairan->waktu_berhasil);
            $this->assertNotEmpty($pencairan->bukti_transfer);
            Storage::disk('public')->assertExists($pencairan->bukti_transfer);
        }

        $laporan = app(LaporanKeuanganService::class)->susunLaporanBulanan(
            now()->month,
            now()->year,
            'semua',
            'semua',
            '',
            $admin
        );
        $mutasiPencairan = $laporan['mutasi']->where('jenis', 'keluar')->values();
        $this->assertCount(2, $mutasiPencairan);
        $this->assertEqualsCanonicalizing([100000.0, 10000.0], $mutasiPencairan->pluck('debit')->all());

        $this->actingAs($admin)
            ->get(route('admin.laporan.export', ['bulan' => now()->month, 'tahun' => now()->year]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin)
            ->from('/admin-dashboard/konfirmasi')
            ->post(route('admin.transaksi.cairkan', $data['pembayaran']->idPembayaran), [
                'bukti_petani' => UploadedFile::fake()->image('bukti-petani-kedua.png'),
                'bukti_kurir' => UploadedFile::fake()->image('bukti-kurir-kedua.png'),
            ])
            ->assertRedirect('/admin-dashboard/konfirmasi')
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pencairans', 2);
    }
}
