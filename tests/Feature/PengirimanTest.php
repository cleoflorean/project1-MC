<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Permintaan;
use App\Models\Penawaran;
use App\Models\Pengiriman;
use App\Models\PengirimanTracking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PengirimanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat data awal pengiriman untuk pengujian.
     */
    private function siapkanPengiriman(): array
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        $kurir = User::factory()->create([
            'role' => 'kurir',
        ]);

        $kurirLain = User::factory()->create([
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

        $pengiriman = Pengiriman::create([
            'idTawar' => $penawaran->idTawar,
            'id_kurir' => $kurir->id,
            'StatusPesanan' => 'Kurir Ditugaskan',
        ]);

        return [
            'kurir' => $kurir,
            'kurirLain' => $kurirLain,
            'pengiriman' => $pengiriman,
        ];
    }

    /**
     * Pengujian 1:
     * Kurir berhasil mengonfirmasi penjemputan barang dari petani.
     */
    public function test_kurir_berhasil_menjemput_barang(): void
    {
        Storage::fake('public');

        $data = $this->siapkanPengiriman();

        $response = $this->actingAs($data['kurir'])
            ->from('/kurir/dashboard')
            ->post(route(
                'kurir.pengiriman.jemput',
                $data['pengiriman']->idPengiriman
            ), [
                'catatan' => 'Barang sudah diperiksa dan siap dikirim.',
                'foto_bukti' => UploadedFile::fake()->image('bukti-jemput.jpg'),
            ]);

        $response->assertRedirect('/kurir/dashboard');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'id_kurir' => $data['kurir']->id,
            'StatusPesanan' => 'Dikirim',
        ]);

        $this->assertNotNull(
            Pengiriman::find($data['pengiriman']->idPengiriman)->WaktuKirim
        );

        $this->assertDatabaseHas('pengiriman_trackings', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'status_log' => 'Paket telah diambil oleh Kurir dari Petani',
        ]);

        $tracking = $data['pengiriman']->tracking()->firstOrFail();
        $this->assertNotEmpty($tracking->foto_bukti);
        Storage::disk('public')->assertExists($tracking->foto_bukti);
    }

    /**
     * Pengujian 2:
     * Kurir lain tidak dapat memproses paket milik kurir yang berbeda.
     */
    public function test_kurir_lain_ditolak_saat_menjemput_paket(): void
    {
        Storage::fake('public');
        $data = $this->siapkanPengiriman();

        $response = $this->actingAs($data['kurirLain'])
            ->from('/kurir/dashboard')
            ->post(route(
                'kurir.pengiriman.jemput',
                $data['pengiriman']->idPengiriman
            ), [
                'catatan' => 'Mencoba mengambil paket kurir lain.',
                'foto_bukti' => UploadedFile::fake()->image('bukti-kurir-lain.jpg'),
            ]);

        $response->assertRedirect(route('kurir.dashboard'));

        $response->assertSessionHas(
            'error',
            'Anda tidak berhak memproses paket milik kurir lain.'
        );

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'id_kurir' => $data['kurir']->id,
            'StatusPesanan' => 'Kurir Ditugaskan',
        ]);

        $this->assertDatabaseCount('pengiriman_trackings', 0);
    }

    public function test_kurir_tidak_dapat_memulai_pengiriman_tanpa_foto_bukti_penjemputan(): void
    {
        $data = $this->siapkanPengiriman();

        $this->actingAs($data['kurir'])
            ->from(route('kurir.pengiriman.detail', $data['pengiriman']->idPengiriman))
            ->post(route('kurir.pengiriman.jemput', $data['pengiriman']->idPengiriman), [
                'catatan' => 'Barang sudah diambil.',
            ])
            ->assertRedirect(route('kurir.pengiriman.detail', $data['pengiriman']->idPengiriman))
            ->assertSessionHasErrors(['foto_bukti']);

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Kurir Ditugaskan',
        ]);
        $this->assertDatabaseCount('pengiriman_trackings', 0);
    }

    /**
     * Pengujian 3:
     * Kurir berhasil menyelesaikan pengantaran kepada pembeli.
     */
    public function test_kurir_berhasil_menyelesaikan_pengantaran(): void
    {
        Storage::fake('public');

        $data = $this->siapkanPengiriman();

        $response = $this->actingAs($data['kurir'])
            ->from('/kurir/dashboard')
            ->post(route(
                'kurir.pengiriman.selesai',
                $data['pengiriman']->idPengiriman
            ), [
                'catatan' => 'Barang telah diserahkan kepada pembeli.',
                'foto_bukti' => UploadedFile::fake()->image('bukti-selesai.jpg'),
            ]);

        $response->assertRedirect('/kurir/dashboard');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengirimans', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'StatusPesanan' => 'Menunggu Pesanan Diterima',
        ]);

        $this->assertNotNull(
            Pengiriman::find($data['pengiriman']->idPengiriman)->WaktuSelesai
        );

        $this->assertDatabaseHas('pengiriman_trackings', [
            'idPengiriman' => $data['pengiriman']->idPengiriman,
            'status_log' => 'Paket telah sampai di alamat tujuan dan diterima',
        ]);
    }
}
