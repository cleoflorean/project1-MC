<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
use App\Models\Profile;
use App\Models\Komoditas;
use App\Models\Permintaan;
use App\Models\Penawaran;
use App\Services\RouteService;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class PembeliPermintaanTest extends TestCase
{
    use RefreshDatabase;

    // Pengujian 1: Pembeli dapat membuka halaman permintaan
    public function test_pembeli_dapat_membuka_halaman_permintaan(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $response = $this->actingAs($pembeli)
            ->get('/pembeli/permintaan');

        $response->assertStatus(200);
    }

    // Pengujian 2: Pembeli dapat membuat permintaan
    public function test_pembeli_dapat_membuat_permintaan(): void
    {
        // 1. Membuat akun pembeli
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        // 2. Membuat data provinsi sementara
        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        // 3. Membuat profil pembeli
        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        // 4. Membuat data komoditas sementara
        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        // 5. Mengirim formulir permintaan
        $response = $this->actingAs($pembeli)
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => 100,
                'batas_harga' => 25000,
                'batas_akhir' => '2027-01-15',
            ]);

        // 6. Memastikan diarahkan kembali ke halaman permintaan
        $response->assertRedirect(route('permintaan.index'));

        // 7. Memastikan data tersimpan dengan benar
        $this->assertDatabaseHas('permintaans', [
            'user_id' => $pembeli->id,
            'komoditas_id' => $komoditas->id,
            'JumlahDibutuhkan' => 100,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => '2027-01-15',
            'Status' => 'Aktif',
        ]);
    }


    // Pengujian 3: Sistem menolak permintaan dengan volume 0
    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_volume_nol(): void
    {
        // 1. Membuat akun pembeli
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        // 2. Membuat provinsi sementara
        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        // 3. Membuat profil pembeli
        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        // 4. Membuat komoditas sementara
        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        // 5. Mengirim formulir dengan volume 0
        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => 0,
                'batas_harga' => 25000,
                'batas_akhir' => '2027-01-15',
            ]);

        // 6. Memastikan validasi volume gagal
        $response->assertSessionHasErrors(['volume']);

        // 7. Memastikan permintaan tidak tersimpan
        $this->assertDatabaseCount('permintaans', 0);
    }

    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_volume_kosong(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => '',
                'batas_harga' => 25000,
                'batas_akhir' => '2027-01-15',
            ]);

        $response->assertSessionHasErrors(['volume']);

        $this->assertDatabaseCount('permintaans', 0);
    }

    // Pengujian 5: Sistem menolak harga maksimal bernilai 0
    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_harga_maksimal_nol(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => 100,
                'batas_harga' => 0,
                'batas_akhir' => '2027-01-15',
            ]);

        // Memastikan validasi harga maksimal gagal
        $response->assertSessionHasErrors(['batas_harga']);

        // Memastikan permintaan tidak tersimpan
        $this->assertDatabaseCount('permintaans', 0);
    }

    // Pengujian 6: Sistem menolak harga maksimal kosong
    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_harga_maksimal_kosong(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => 100,
                'batas_harga' => '',
                'batas_akhir' => '2027-01-15',
            ]);

        $response->assertSessionHasErrors(['batas_harga']);

        $this->assertDatabaseCount('permintaans', 0);
    }

    // Pengujian 7: Sistem menolak komoditas yang tidak terdaftar
    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_komoditas_tidak_valid(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => 999999,
                'volume' => 100,
                'batas_harga' => 25000,
                'batas_akhir' => '2027-01-15',
            ]);

        $response->assertSessionHasErrors(['komoditas_id']);

        $this->assertDatabaseCount('permintaans', 0);
    }

    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_batas_tanggal_hari_ini(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => 100,
                'batas_harga' => 25000,
                'batas_akhir' => now()->toDateString(),
            ]);

        $response->assertSessionHasErrors(['batas_akhir']);

        $this->assertDatabaseCount('permintaans', 0);
    }

    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_batas_tanggal_lampau(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => 100,
                'batas_harga' => 25000,
                'batas_akhir' => now()->subDay()->toDateString(),
            ]);

        $response->assertSessionHasErrors(['batas_akhir']);

        $this->assertDatabaseCount('permintaans', 0);
    }

    public function test_pembeli_tidak_dapat_membuat_permintaan_dengan_batas_tanggal_kosong(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $komoditas = Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/pembeli/permintaan')
            ->post('/pembeli/permintaan/store', [
                'komoditas_id' => $komoditas->id,
                'volume' => 100,
                'batas_harga' => 25000,
                'batas_akhir' => '',
            ]);

        $response->assertSessionHasErrors(['batas_akhir']);

        $this->assertDatabaseCount('permintaans', 0);
    }

    // Pengujian 3: Pembeli berhasil menghapus permintaannya sendiri
    public function test_pembeli_dapat_menghapus_permintaan_miliknya(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);

        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $response = $this->actingAs($pembeli)
            ->delete('/pembeli/permintaan/' . $permintaan->idPermintaan);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Permintaan berhasil dihapus.');

        $this->assertDatabaseMissing('permintaans', [
            'idPermintaan' => $permintaan->idPermintaan,
        ]);
    }

    // Pengujian 4: Permintaan tidak dapat dihapus jika sudah ada penawaran disetujui
    public function test_permintaan_tidak_dapat_dihapus_jika_sudah_ada_penawaran_disetujui(): void
    {
        // Membuat akun pembeli
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        // Membuat permintaan milik pembeli
        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        // Membuat akun petani
        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        // Membuat penawaran yang sudah disetujui
        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Setuju',
        ]);

        // Pembeli mencoba menghapus permintaannya
        $response = $this->actingAs($pembeli)
            ->delete('/pembeli/permintaan/' . $permintaan->idPermintaan);

        // Memastikan sistem menolak penghapusan
        $response->assertRedirect();
        $response->assertSessionHas(
            'error',
            'Permintaan tidak bisa dihapus karena sudah ada tawaran yang disetujui.'
        );

        // Memastikan permintaan masih tersimpan
        $this->assertDatabaseHas('permintaans', [
            'idPermintaan' => $permintaan->idPermintaan,
        ]);

        // Memastikan penawaran tetap tersimpan
        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $penawaran->idTawar,
            'Status' => 'Setuju',
        ]);
    }

    // Pengujian 13: Pembeli dapat melihat daftar penawaran untuk permintaannya.//
    public function test_pembeli_dapat_melihat_daftar_penawaran(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'province_id' => '32',
        ]);

        $komoditas = \App\Models\Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => $komoditas->id,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeli)
            ->get('/pembeli/permintaan/' . $permintaan->idPermintaan . '/penawaran');

        $response->assertOk();
        $response->assertViewIs('pembeli.penawaran_list');
        $response->assertViewHas('permintaan');
        $response->assertViewHas('penawarans', function ($penawarans) use ($penawaran) {
            return $penawarans->contains('idTawar', $penawaran->idTawar);
        });
    }


    /** Pengujian 14:Penawaran dari petani beda provinsi tidak ditampilkan.*/
    public function test_penawaran_dari_petani_beda_provinsi_tidak_ditampilkan(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        \DB::table('provinces')->insert([
            'id' => '33',
            'name' => 'Jawa Tengah',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Luar Provinsi',
            'province_id' => '33',
        ]);

        $komoditas = \App\Models\Komoditas::create([
            'namatanaman' => 'Jagung Manis',
            'komoditas' => 'Palawija',
        ]);

        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => $komoditas->id,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeli)
            ->get('/pembeli/permintaan/' . $permintaan->idPermintaan . '/penawaran');

        $response->assertOk();
        $response->assertViewHas('penawarans', function ($penawarans) use ($penawaran) {
            return !$penawarans->contains('idTawar', $penawaran->idTawar);
        });
    }


    // Pengujian 15:Pembeli tidak dapat melihat penawaran milik pembeli lain.//
    public function test_pembeli_tidak_dapat_melihat_penawaran_milik_pembeli_lain(): void
    {
        $pembeliPertama = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $pembeliKedua = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $permintaan = Permintaan::create([
            'user_id' => $pembeliPertama->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $response = $this->actingAs($pembeliKedua)
            ->get('/pembeli/permintaan/' . $permintaan->idPermintaan . '/penawaran');

        $response->assertNotFound();
    }


    /**
     * Pengujian 16:
     * Pembeli dapat membuka detail penawaran.
     */
    public function test_pembeli_dapat_membuka_detail_penawaran(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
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
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $routeService = \Mockery::mock(RouteService::class);

        $routeService->shouldReceive('cariKoordinat')
            ->twice()
            ->andReturn([
                'longitude' => 107.60,
                'latitude' => -6.90,
                'alamat' => 'Bandung',
            ]);

        $routeService->shouldReceive('hitungJarak')
            ->once()
            ->andReturn([
                'jarak_meter' => 5000,
                'jarak_km' => 5,
                'durasi_detik' => 600,
            ]);

        $this->app->instance(RouteService::class, $routeService);

        $response = $this->actingAs($pembeli)
            ->get('/pembeli/penawaran/' . $penawaran->idTawar . '/foto');

        $response->assertOk();
        $response->assertViewIs('pembeli.foto_penawaran');
        $response->assertViewHas('estimasi', function ($estimasi) {
            return $estimasi !== null
                && (float) $estimasi['jarakKm'] === 5.0
                && (int) $estimasi['biayaKurir'] === 10000
                && (float) $estimasi['totalHargaBarang'] === 200000.0;
        });
    }


    /**
     * Pengujian 17:
     * Pembeli tidak dapat membuka penawaran milik pembeli lain.
     */
    public function test_pembeli_tidak_dapat_membuka_detail_penawaran_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create(['role' => 'pembeli']);
        $pembeliLain = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        $permintaan = Permintaan::create([
            'user_id' => $pemilik->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeliLain)
            ->get('/pembeli/penawaran/' . $penawaran->idTawar . '/foto');

        $response->assertForbidden();
    }


    /**
     * Pengujian 18:
     * Penawaran dari petani beda provinsi ditolak.
     */
    public function test_detail_penawaran_dari_petani_beda_provinsi_ditolak(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        \DB::table('provinces')->insert([
            'id' => '33',
            'name' => 'Jawa Tengah',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'province_id' => '33',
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
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeli)
            ->get('/pembeli/penawaran/' . $penawaran->idTawar . '/foto');

        $response->assertRedirect(route('permintaan.penawaran', $permintaan->idPermintaan));
        $response->assertSessionHas(
            'error',
            'Penawaran ini tidak dapat ditampilkan karena petani berada di provinsi yang berbeda.'
        );
    }


    //Pengujian 19: Estimasi pembayaran berhasil dihitung. Sudah tercakup pada pengujian nomor 16.//


    //Pengujian 20: Halaman detail tetap ditampilkan ketika perhitungan jarak gagal.//
    public function test_detail_penawaran_tetap_ditampilkan_jika_perhitungan_jarak_gagal(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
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
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $routeService = \Mockery::mock(RouteService::class);

        $routeService->shouldReceive('cariKoordinat')
            ->once()
            ->andThrow(new \RuntimeException('API geocoding gagal'));

        $this->app->instance(RouteService::class, $routeService);

        $response = $this->actingAs($pembeli)
            ->get('/pembeli/penawaran/' . $penawaran->idTawar . '/foto');

        $response->assertOk();
        $response->assertViewIs('pembeli.foto_penawaran');
        $response->assertViewHas('estimasi', null);
        $response->assertViewHas('errorEstimasi', 'API geocoding gagal');
    }

    // Pengujian 21: Pembeli berhasil menolak penawaran petani.//
    public function test_pembeli_dapat_menolak_penawaran(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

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
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeli)
            ->patch('/pembeli/penawaran/' . $penawaran->idTawar . '/update-status', [
                'status' => 'Tidak Setuju',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas(
            'success',
            'Status penawaran berhasil diperbarui.'
        );

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $penawaran->idTawar,
            'Status' => 'Tidak Setuju',
        ]);
    }


    //Pengujian 22: Pembeli tidak dapat mengubah status penawaran milik pembeli lain.//
    public function test_pembeli_tidak_dapat_mengubah_status_penawaran_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create(['role' => 'pembeli']);
        $pembeliLain = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        $permintaan = Permintaan::create([
            'user_id' => $pemilik->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 10,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeliLain)
            ->patch('/pembeli/penawaran/' . $penawaran->idTawar . '/update-status', [
                'status' => 'Tidak Setuju',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $penawaran->idTawar,
            'Status' => 'Pending',
        ]);
    }


    /**
     * Pengujian 23:
     * Pembeli berhasil menyetujui penawaran dan sistem membuat transaksi.
     */
    public function test_pembeli_dapat_menyetujui_penawaran_dan_membuat_transaksi(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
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
            'Status' => 'Pending',
        ]);

        // Mock layanan perhitungan koordinat dan jarak.
        $routeService = \Mockery::mock(RouteService::class);

        $routeService->shouldReceive('cariKoordinat')
            ->twice()
            ->andReturn([
                'longitude' => 107.60,
                'latitude' => -6.90,
                'alamat' => 'Bandung',
            ]);

        $routeService->shouldReceive('hitungJarak')
            ->once()
            ->andReturn([
                'jarak_meter' => 5000,
                'jarak_km' => 5,
                'durasi_detik' => 600,
            ]);

        $this->app->instance(RouteService::class, $routeService);

        $response = $this->actingAs($pembeli)
            ->patch('/pembeli/penawaran/' . $penawaran->idTawar . '/update-status', [
                'status' => 'Setuju',
            ]);

        // Motor Rp2.000/km x 5 km = Rp10.000.
        // Barang 5 x Rp20.000 = Rp100.000.
        // Biaya layanan 2% = Rp2.000.
        // Total pembayaran = Rp112.000.
        $response->assertRedirect(
            '/pembeli/permintaan/' . $permintaan->idPermintaan . '/penawaran'
        );

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $penawaran->idTawar,
            'Status' => 'Setuju',
        ]);

        $this->assertDatabaseHas('pembayarans', [
            'idTawar' => $penawaran->idTawar,
            'TotalHargaBarang' => 100000,
            'BiayaLayanan' => 2000,
            'BiayaKurir' => 10000,
            'TotalBayar' => 112000,
            'StatusPembayaran' => 'Belum Dibayar',
        ]);

        $this->assertDatabaseHas('pengirimans', [
            'idTawar' => $penawaran->idTawar,
            'StatusPesanan' => 'Menunggu Pembayaran',
        ]);
    }

    /**
     * Pengujian 24:
     * Pembeli tidak dapat menyetujui penawaran milik pembeli lain.
     */
    public function test_pembeli_tidak_dapat_menyetujui_penawaran_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create(['role' => 'pembeli']);
        $pembeliLain = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        $permintaan = Permintaan::create([
            'user_id' => $pemilik->id,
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
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeliLain)
            ->patch('/pembeli/penawaran/' . $penawaran->idTawar . '/update-status', [
                'status' => 'Setuju',
            ]);

        $response->assertNotFound();

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $penawaran->idTawar,
            'Status' => 'Pending',
        ]);
    }

    /**
     * Pengujian 25:
     * Penawaran kedaluwarsa tidak dapat disetujui.
     */
    public function test_penawaran_kedaluwarsa_tidak_dapat_disetujui(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        // Membuat permintaan pembeli
        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        // Membuat penawaran petani
        $penawaran = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        // Mengatur waktu pembuatan penawaran menjadi 3 hari lalu
        DB::table('penawaran')
            ->where('idTawar', $penawaran->idTawar)
            ->update([
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDays(3),
            ]);

        $penawaran->refresh();

        // Membuat data provinsi untuk pembeli dan petani
        DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        // Membuat profil pembeli
        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        // Membuat profil petani
        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
        ]);

        // Pembeli mencoba menyetujui penawaran yang sudah kedaluwarsa
        $response = $this->actingAs($pembeli)
            ->patch('/pembeli/penawaran/' . $penawaran->idTawar . '/update-status', [
                'status' => 'Setuju',
            ]);

        // Memastikan sistem mengembalikan redirect dan pesan error
        $response->assertRedirect();

        $response->assertSessionHas(
            'error',
            'Maaf, penawaran ini sudah kedaluwarsa (melampaui batas 2x24 jam tanpa respon) atau stok petani sudah dialokasikan ke pesanan lain.'
        );

        // Memastikan status penawaran berubah menjadi Tidak Setuju
        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $penawaran->idTawar,
            'Status' => 'Tidak Setuju',
        ]);

        // Memastikan pembayaran tidak dibuat
        $this->assertDatabaseMissing('pembayarans', [
            'idTawar' => $penawaran->idTawar,
        ]);
    }


    /**
     * Pengujian 26:
     * Persetujuan ditolak jika petani dan pembeli berbeda provinsi.
     */
    public function test_persetujuan_ditolak_jika_petani_berbeda_provinsi(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        \DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        \DB::table('provinces')->insert([
            'id' => '33',
            'name' => 'Jawa Tengah',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '33',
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
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeli)
            ->patch('/pembeli/penawaran/' . $penawaran->idTawar . '/update-status', [
                'status' => 'Setuju',
            ]);

        $response->assertRedirect();

        $response->assertSessionHas(
            'error',
            'Pengiriman hanya dapat dilakukan dalam provinsi yang sama.'
        );

        $this->assertDatabaseHas('penawaran', [
            'idTawar' => $penawaran->idTawar,
            'Status' => 'Pending',
        ]);

        $this->assertDatabaseMissing('pembayarans', [
            'idTawar' => $penawaran->idTawar,
        ]);
    }

    public function test_pembeli_dapat_membuka_informasi_petani(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
        ]);

        $response = $this->actingAs($pembeli)
            ->get('/pembeli/petani/' . $petani->id . '/info');

        $response->assertStatus(200);
        $response->assertViewIs('pembeli.infopetani');
        $response->assertViewHas('petani');
    }

    public function test_informasi_petani_tidak_dapat_dibuka_jika_profil_tidak_tersedia(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        // Petani sengaja tidak dibuatkan profil.

        $response = $this->actingAs($pembeli)
            ->from('/dashboard-pembeli')
            ->get('/pembeli/petani/' . $petani->id . '/info');

        $response->assertRedirect('/dashboard-pembeli');
        $response->assertSessionHas('error');
    }

    public function test_informasi_petani_ditolak_jika_berbeda_provinsi(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        DB::table('provinces')->insert([
            ['id' => '32', 'name' => 'Jawa Barat'],
            ['id' => '33', 'name' => 'Jawa Tengah'],
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Pemuda',
            'province_id' => '33',
        ]);

        $response = $this->actingAs($pembeli)
            ->from('/dashboard-pembeli')
            ->get('/pembeli/petani/' . $petani->id . '/info');

        $response->assertRedirect('/dashboard-pembeli');
        $response->assertSessionHas('error');
    }

    public function test_informasi_petani_menampilkan_total_kontrak_selesai(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $petani = User::factory()->create([
            'role' => 'petani',
        ]);

        DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
        ]);

        // Membuat permintaan pembeli
        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 20,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        // Membuat tiga penawaran petani
        $penawaranSelesai1 = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Setuju',
        ]);

        $penawaranSelesai2 = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Setuju',
        ]);

        $penawaranProses = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Setuju',
        ]);

        // Membuat riwayat pengiriman
        Pengiriman::create([
            'idTawar' => $penawaranSelesai1->idTawar,
            'StatusPesanan' => 'Pesanan Selesai',
        ]);

        Pengiriman::create([
            'idTawar' => $penawaranSelesai2->idTawar,
            'StatusPesanan' => 'Selesai',
        ]);

        Pengiriman::create([
            'idTawar' => $penawaranProses->idTawar,
            'StatusPesanan' => 'Sedang Dikirim',
        ]);

        // Pembeli membuka informasi petani
        $response = $this->actingAs($pembeli)
            ->get('/pembeli/petani/' . $petani->id . '/info');

        $response->assertStatus(200);
        $response->assertViewIs('pembeli.infopetani');

        // Memastikan hanya dua transaksi selesai yang dihitung
        $response->assertViewHas('totalKontrak', 2);
    }

    public function test_pembeli_dapat_membuka_dashboard(): void
    {
        $pembeli = User::factory()->create([
            'role' => 'pembeli',
        ]);

        DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        $response = $this->actingAs($pembeli)
            ->get('/dashboard-pembeli');

        $response->assertStatus(200);
        $response->assertViewIs('pembeli.pembeli');
        $response->assertViewHas('penawarans');
        $response->assertViewHas('komoditas_list');
        $response->assertViewHas('provinceId', '32');
        $response->assertViewHas('provinceName', 'Jawa Barat');
    }

    public function test_dashboard_hanya_menampilkan_penawaran_petani_seprovinsi(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petaniJabar = User::factory()->create(['role' => 'petani']);
        $petaniJateng = User::factory()->create(['role' => 'petani']);

        DB::table('provinces')->insert([
            ['id' => '32', 'name' => 'Jawa Barat'],
            ['id' => '33', 'name' => 'Jawa Tengah'],
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petaniJabar->id,
            'NamaLengkap' => 'Petani Jawa Barat',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petaniJateng->id,
            'NamaLengkap' => 'Petani Jawa Tengah',
            'Alamat' => 'Jalan Pemuda',
            'province_id' => '33',
        ]);

        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 20,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaranJabar = Penawaran::create([
            'idPetani' => $petaniJabar->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $penawaranJateng = Penawaran::create([
            'idPetani' => $petaniJateng->id,
            'idMinta' => $permintaan->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeli)
            ->get('/dashboard-pembeli');

        $response->assertStatus(200);

        $response->assertViewHas('penawarans', function ($penawarans) use ($penawaranJabar, $penawaranJateng) {
            return $penawarans->contains('idTawar', $penawaranJabar->idTawar)
                && !$penawarans->contains('idTawar', $penawaranJateng->idTawar);
        });
    }

    public function test_dashboard_hanya_menampilkan_lima_penawaran_terbaru(): void
    {
        $pembeli = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        Profile::create([
            'user_id' => $pembeli->id,
            'NamaLengkap' => 'Pembeli Pengujian',
            'Alamat' => 'Jalan Merdeka',
            'province_id' => '32',
        ]);

        Profile::create([
            'user_id' => $petani->id,
            'NamaLengkap' => 'Petani Pengujian',
            'Alamat' => 'Jalan Asia Afrika',
            'province_id' => '32',
        ]);

        $permintaan = Permintaan::create([
            'user_id' => $pembeli->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 100,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $daftarPenawaran = collect();

        for ($i = 1; $i <= 6; $i++) {
            $penawaran = Penawaran::create([
                'idPetani' => $petani->id,
                'idMinta' => $permintaan->idPermintaan,
                'JumlahTawar' => 5,
                'JenisKendaraan' => 'Motor',
                'HargaTawar' => 20000,
                'Status' => 'Pending',
            ]);

            // Mengatur waktu agar urutan penawaran dapat diuji
            DB::table('penawaran')
                ->where('idTawar', $penawaran->idTawar)
                ->update([
                    'created_at' => now()->addSeconds($i),
                    'updated_at' => now()->addSeconds($i),
                ]);

            $daftarPenawaran->push($penawaran);
        }

        $response = $this->actingAs($pembeli)
            ->get('/dashboard-pembeli');

        $response->assertStatus(200);

        $response->assertViewHas('penawarans', function ($penawarans) use ($daftarPenawaran) {
            return $penawarans->count() === 5
                && $penawarans->first()->idTawar === $daftarPenawaran->last()->idTawar;
        });
    }

    public function test_dashboard_hanya_menampilkan_penawaran_dari_permintaan_milik_pembeli(): void
    {
        $pembeliA = User::factory()->create(['role' => 'pembeli']);
        $pembeliB = User::factory()->create(['role' => 'pembeli']);
        $petani = User::factory()->create(['role' => 'petani']);

        DB::table('provinces')->insert([
            'id' => '32',
            'name' => 'Jawa Barat',
        ]);

        foreach ([$pembeliA, $pembeliB, $petani] as $user) {
            Profile::create([
                'user_id' => $user->id,
                'NamaLengkap' => 'Pengguna Pengujian',
                'Alamat' => 'Jalan Merdeka',
                'province_id' => '32',
            ]);
        }

        $permintaanA = Permintaan::create([
            'user_id' => $pembeliA->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $permintaanB = Permintaan::create([
            'user_id' => $pembeliB->id,
            'komoditas_id' => null,
            'JumlahDibutuhkan' => 10,
            'HargaMaksimal' => 25000,
            'BatasTanggal' => now()->addDays(10)->toDateString(),
            'Status' => 'Aktif',
        ]);

        $penawaranA = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaanA->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $penawaranB = Penawaran::create([
            'idPetani' => $petani->id,
            'idMinta' => $permintaanB->idPermintaan,
            'JumlahTawar' => 5,
            'JenisKendaraan' => 'Motor',
            'HargaTawar' => 20000,
            'Status' => 'Pending',
        ]);

        $response = $this->actingAs($pembeliA)
            ->get('/dashboard-pembeli');

        $response->assertStatus(200);

        $response->assertViewHas('penawarans', function ($penawarans) use ($penawaranA, $penawaranB) {
            return $penawarans->contains('idTawar', $penawaranA->idTawar)
                && !$penawarans->contains('idTawar', $penawaranB->idTawar);
        });
    }

}
