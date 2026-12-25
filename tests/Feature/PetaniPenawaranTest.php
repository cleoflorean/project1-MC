<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use App\Models\Permintaan;
use App\Models\Penawaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

class PetaniPenawaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_petani_dapat_membuat_penawaran(): void
    {
        // Membuat data provinsi untuk pengujian
        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        // 1. Membuat akun pembeli dan petani
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        // 2. Membuat profil pembeli dan petani
        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'province_id' => '32',
        ]);

        // 3. Membuat permintaan milik pembeli
        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 100,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        // 4. Petani mengirimkan penawaran
        $response = $this->actingAs($petani)
            ->post(route('tawar.store'), [
                'idMinta' => $permintaan->idPermintaan,
                'JumlahTawar' => 50,
                'HargaTawar' => 20000,
                'JenisKendaraan' => 'Motor',
                'Catatan' => 'Jagung tersedia dan siap dikirim.',
                'Gambar' => UploadedFile::fake()->image('jagung.jpg'),
            ]);

        // 5. Memastikan proses berhasil
        $response->assertRedirect(route('tawar.index'));

        // 6. Memastikan data penawaran tersimpan
        $this->assertDatabaseHas('penawaran', [
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 50,
            'HargaTawar' => 20000,
            'JenisKendaraan' => 'Motor',
            'Status' => 'Pending',
        ]);

        // 7. Memastikan gambar berhasil disimpan
        $penawaran = Penawaran::where('idPetani', $petani->id)
            ->where('idMinta', $permintaan->idPermintaan)
            ->firstOrFail();

        $this->assertNotEmpty($penawaran->Gambar);

        $pathGambar = public_path($penawaran->Gambar);

        if (file_exists($pathGambar)) {
            unlink($pathGambar);
        }
    }

    public function test_sistem_menolak_penawaran_dengan_harga_tidak_valid(): void
    {
        // 1. Membuat akun pembeli dan petani
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        // 2. Membuat permintaan pembeli
        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 100,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        // 3. Petani mengirim penawaran dengan harga 0
        $response = $this->actingAs($petani)
            ->post(route('tawar.store'), [
                'idMinta' => $permintaan->idPermintaan,
                'JumlahTawar' => 50,
                'HargaTawar' => 0,
                'JenisKendaraan' => 'Motor',
                'Catatan' => 'Jagung tersedia.',
                'Gambar' => UploadedFile::fake()->image('jagung.jpg'),
            ]);

        // 4. Memastikan sistem menolak harga yang tidak valid
        $response->assertSessionHasErrors(['HargaTawar']);

        // 5. Memastikan penawaran tidak tersimpan
        $this->assertDatabaseMissing('penawaran', [
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
        ]);
    }

}
