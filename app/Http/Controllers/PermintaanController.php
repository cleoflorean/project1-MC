<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Permintaan;
use App\Models\Penawaran;
use App\Models\Pembayaran;
use App\Models\Pengiriman; 
use App\Models\User;
use App\Models\Ulasan; 
use App\Services\PaymentExpiryService;
use App\Services\RouteService;
use Illuminate\Support\Facades\DB;

class PermintaanController extends Controller
{
    public function dashboard(Request $request)
    {
        Penawaran::cleanExpired();
        $user = $request->user()->loadMissing('profile.province');
        $provinceId = $user->provinceId();
        $provinceName = $user->provinceName();

        $idPermintaans = $user->permintaans()->pluck('idPermintaan');
        $penawarans = Penawaran::with(['petani.profile.province', 'permintaan.komoditas'])
            ->whereIn('idMinta', $idPermintaans)
            ->fromPetaniInProvince($provinceId)
            ->latest()
            ->take(5)
            ->get();

        $komoditas_list = \App\Models\Komoditas::all();

        return view('pembeli.pembeli', compact('penawarans', 'komoditas_list', 'provinceId', 'provinceName'));
    }

    public function index(Request $request)
    {
        Penawaran::cleanExpired();
        $user = $request->user()->loadMissing('profile.province');
        $provinceId = $user->provinceId();
        $provinceName = $user->provinceName();

        $permintaans = $user->permintaans()
            ->with([
                'penawarans' => fn ($query) => $query->fromPetaniInProvince($provinceId),
                'komoditas',
            ])
            ->latest()
            ->get();
        $komoditas_list = \App\Models\Komoditas::all();

        return view('pembeli.permintaan', compact('permintaans', 'komoditas_list', 'provinceId', 'provinceName'));
    }

    public function destroy($id)
    {
        $permintaan = Permintaan::with('penawarans')
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        $hasApproved = $permintaan->penawarans->where('Status', 'Setuju')->count() > 0;

        if ($hasApproved) {
            return back()->with('error', 'Permintaan tidak bisa dihapus karena sudah ada tawaran yang disetujui.');
        }

        $permintaan->delete();
        return back()->with('success', 'Permintaan berhasil dihapus.');
    }

    public function store(Request $request)
    {
        $user = $request->user()->loadMissing('profile');
        if (!$user->provinceId()) {
            return redirect()->route('profil.edit')
                ->with('error', 'Silakan lengkapi provinsi pada alamat profil Anda terlebih dahulu sebelum membuat permintaan.');
        }

        $request->validate([
            'komoditas_id'  => 'required|exists:komoditas,id',
            'volume'        => 'required|numeric|min:1',
            'batas_harga'   => 'required|numeric|min:1',
            'batas_akhir'   => 'required|date|after:today',
        ]);

        $user->permintaans()->create([
            'komoditas_id'      => $request->komoditas_id,
            'JumlahDibutuhkan'  => $request->volume,
            'HargaMaksimal'     => $request->batas_harga,
            'BatasTanggal'      => $request->batas_akhir,
            'Status'            => 'Aktif',
        ]);

        return redirect()->route('permintaan.index')->with('success', 'Permintaan berhasil dibuat.');
    }

    public function lihatPenawaran($id, PaymentExpiryService $expiryService)
    {
        Penawaran::cleanExpired();
        $expiryService->expireDueForPembeli((int) auth()->id());
        $user = auth()->user()->loadMissing('profile.province');
        $provinceId = $user->provinceId();

        $permintaan = Permintaan::with([
            'komoditas',
            'penawarans' => function ($query) use ($provinceId) {
                $query->fromPetaniInProvince($provinceId)
                    ->with([
                        'petani.profile.village',
                        'petani.profile.district',
                        'petani.profile.regency',
                        'petani.profile.province',
                        'pembayaran',
                    ])
                    ->latest();
            },
        ])->where('user_id', $user->id)->findOrFail($id);

        $penawarans = $permintaan->penawarans;

        return view('pembeli.penawaran_list', compact('permintaan', 'penawarans'));
    }

    
    public function lihatFoto($id, RouteService $routeService)
    {
        $tawar = Penawaran::with([
            'petani.profile.village',
            'petani.profile.district',
            'petani.profile.regency',
            'petani.profile.province',
            'permintaan.komoditas',
            'permintaan.user.profile.village',
            'permintaan.user.profile.district',
            'permintaan.user.profile.regency',
            'permintaan.user.profile.province',
        ])->findOrFail($id);

        if ((int) ($tawar->permintaan?->user_id) !== (int) auth()->id()) {
            abort(403, 'Anda tidak berhak mengakses penawaran ini.');
        }

        $provPetani = $tawar->petani?->provinceId();
        $provPembeli = $tawar->permintaan?->user?->provinceId();
        if (!$provPetani || !$provPembeli || $provPetani !== $provPembeli) {
            return redirect()->route('permintaan.penawaran', $tawar->idMinta)
                ->with('error', 'Penawaran ini tidak dapat ditampilkan karena petani berada di provinsi yang berbeda.');
        }

        // Nilai awal estimasi
        $estimasi = null;
        $errorEstimasi = null;

        try {
            $profilePetani = $tawar->petani?->profile;
            $profilePembeli = $tawar->permintaan?->user?->profile;

            $alamatPetani = $profilePetani?->alamat_lengkap;
            $alamatPembeli = $profilePembeli?->alamat_lengkap;

            if (!$alamatPetani || !$alamatPembeli) {
                throw new \RuntimeException(
                    'Alamat lengkap petani atau pembeli belum tersedia.'
                );
            }

            // Pastikan provinsi sama
            if (
                !$profilePetani->province_id ||
                !$profilePembeli->province_id ||
                (string) $profilePetani->province_id !==
                (string) $profilePembeli->province_id
            ) {
                throw new \RuntimeException(
                    'Pengiriman hanya dapat dilakukan dalam provinsi yang sama.'
                );
            }

            // Cari koordinat petani dan pembeli
            $koordinatPetani = $routeService->cariKoordinat($alamatPetani, $profilePetani->regency?->name);
            $koordinatPembeli = $routeService->cariKoordinat($alamatPembeli, $profilePembeli->regency?->name);

            // Hitung jarak rute
            $hasilRute = $routeService->hitungJarak(
                $koordinatPetani['longitude'],
                $koordinatPetani['latitude'],
                $koordinatPembeli['longitude'],
                $koordinatPembeli['latitude']
            );

            $jarakKm = $hasilRute['jarak_km'];

            if ($jarakKm <= 0) {
                throw new \RuntimeException(
                    'Jarak pengiriman tidak valid.'
                );
            }

            // Tarif berdasarkan kendaraan
            switch ($tawar->JenisKendaraan) {
                case 'Motor':
                    $tarifPerKm = 2000;
                    break;

                case 'Mobil':
                    $tarifPerKm = 4000;
                    break;

                default:
                    throw new \RuntimeException(
                        'Jenis kendaraan pada penawaran belum valid.'
                    );
            }

            // Hitung rincian transaksi
            $totalHargaBarang = $tawar->JumlahTawar * $tawar->HargaTawar;

            $biayaLayanan = round($totalHargaBarang * 0.02, 2);

            $biayaKurir = (int) round($jarakKm * $tarifPerKm);

            $totalBayar = $totalHargaBarang + $biayaLayanan + $biayaKurir;

            $estimasi = [
                'totalHargaBarang' => $totalHargaBarang,
                'biayaLayanan' => $biayaLayanan,
                'jarakKm' => $jarakKm,
                'jenisKendaraan' => $tawar->JenisKendaraan,
                'tarifPerKm' => $tarifPerKm,
                'biayaKurir' => $biayaKurir,
                'totalBayar' => $totalBayar,
            ];

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                'Gagal menghitung estimasi transaksi pada foto penawaran',
                [
                    'penawaran_id' => $tawar->idTawar,
                    'pesan' => $e->getMessage(),
                ]
            );

            $errorEstimasi = $e->getMessage();
        }

        return view('pembeli.foto_penawaran', compact(
            'tawar',
            'estimasi',
            'errorEstimasi'
        ));
    }


    public function updateStatusPenawaran(Request $request, $id, RouteService $routeService)
    {
        Penawaran::cleanExpired();
        if ($request->status === 'Setuju') {
            return DB::transaction(function () use ($request, $id, $routeService) {
                // 1. Kunci baris penawaran dari race condition (klik barengan)
                $penawaran = Penawaran::lockForUpdate()->findOrFail($id);

                // Cek pengaman: Kalau ternyata sudah bukan Pending lagi (misal baru saja otomatis ditutup sistem), batalkan!
                if ($penawaran->Status !== 'Pending') {
                    return back()->with('error', 'Maaf, penawaran ini sudah kedaluwarsa (melampaui batas 2x24 jam tanpa respon) atau stok petani sudah dialokasikan ke pesanan lain.');
                }

               // 1. Ambil data penawaran beserta profil petani
                $penawaran->load([
                    'petani.profile.village',
                    'petani.profile.district',
                    'petani.profile.regency',
                    'petani.profile.province',
                ]);

                // 2. Ambil data permintaan beserta profil pembeli
                $permintaan = Permintaan::with([
                    'user.profile.village',
                    'user.profile.district',
                    'user.profile.regency',
                    'user.profile.province',
                    'komoditas'
                ])->where('user_id', auth()->id())->findOrFail($penawaran->idMinta);

                // 3. Ambil alamat lengkap petani dan pembeli
                $alamatPetani = $penawaran->petani?->profile?->alamat_lengkap;
                $alamatPembeli = $permintaan->user?->profile?->alamat_lengkap;

                // 4. Pastikan kedua alamat tersedia
                if (empty($alamatPetani) || empty($alamatPembeli)) {
                    return back()->with(
                        'error',
                        'Alamat lengkap petani atau pembeli belum tersedia.'
                    );
                }

                // 5. Pastikan transaksi masih dalam provinsi yang sama
                $provincePetani = $penawaran->petani->profile->province_id;
                $provincePembeli = $permintaan->user->profile->province_id;

                if (!$provincePetani || !$provincePembeli ||
                    (string) $provincePetani !== (string) $provincePembeli) {
                    return back()->with(
                        'error',
                        'Pengiriman hanya dapat dilakukan dalam provinsi yang sama.'
                    );
                }

                // 6. Hitung jarak menggunakan HeiGIT
                try {
                    try {
                        $koordinatPetani = $routeService->cariKoordinat($alamatPetani, $penawaran->petani?->profile?->regency?->name);
                    } catch (\Throwable $e) {
                        throw new \RuntimeException(
                            'Alamat petani gagal ditemukan: ' . $alamatPetani,
                            0,
                            $e
                        );
                    }

                    try {
                        $koordinatPembeli = $routeService->cariKoordinat($alamatPembeli, $permintaan->user?->profile?->regency?->name);
                    } catch (\Throwable $e) {
                        throw new \RuntimeException(
                            'Alamat pembeli gagal ditemukan: ' . $alamatPembeli,
                            0,
                            $e
                        );
                    }

                    $hasilRute = $routeService->hitungJarak(
                        $koordinatPetani['longitude'],
                        $koordinatPetani['latitude'],
                        $koordinatPembeli['longitude'],
                        $koordinatPembeli['latitude']
                    );

                    $jarakKm = $hasilRute['jarak_km'];

                    if ($jarakKm <= 0) {
                        return back()->with(
                            'error',
                            'Jarak pengiriman tidak valid. Periksa kembali alamat petani dan pembeli.'
                        );
                    }

                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Gagal menghitung biaya pengiriman', [
                        'pesan' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'baris' => $e->getLine(),
                        'penawaran_id' => $penawaran->idTawar,
                    ]);

                    return back()->with(
                        'error',
                        'Gagal menghitung jarak: ' . $e->getMessage()
                    );
                }

                // 7. Hitung biaya berdasarkan jenis kendaraan petani
                switch ($penawaran->JenisKendaraan) {
                    case 'Motor':
                        $tarifPerKm = 2000;
                        break;

                    case 'Mobil':
                        $tarifPerKm = 4000;
                        break;

                    default:
                        return back()->with(
                            'error',
                            'Jenis kendaraan pada penawaran belum valid.'
                        );
                }

                // 8. Hitung biaya kurir
                $biayaKurir = (int) round($jarakKm * $tarifPerKm);

                // 9. Hitung total pembayaran
                $totalHargaBarang = $penawaran->JumlahTawar * $penawaran->HargaTawar;
                $biayaLayanan = round($totalHargaBarang * 0.02, 2);
                $totalBayar = $totalHargaBarang + $biayaLayanan + $biayaKurir;

                // 10. Jika seluruh perhitungan berhasil, setujui penawaran
                $acceptedAt = now();
                $penawaran->Status = 'Setuju';
                $penawaran->save();
                                
                // Generate Nomor Pesanan (jika belum ada)
                $pembayaranLama = Pembayaran::where('idTawar', $penawaran->idTawar)->first();
                $no_pesanan = $pembayaranLama?->no_pesanan;

                if (!$no_pesanan) {
                    $barang = $permintaan->komoditas->namatanaman ?? 'X';   
                    $komoditas = $permintaan->komoditas->komoditas ?? 'X';
                    $username = $permintaan->user->username ?? 'X';

                    $inisialB = strtoupper(substr($barang, 0, 1));
                    $inisialK = strtoupper(substr($komoditas, 0, 1));
                    $inisialU = strtoupper(substr($username, 0, 2));
                    $randomN = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

                    $no_pesanan = 'ORD-' . date('Ymd') . '-' . $inisialB . $inisialK . $inisialU . $randomN;
                }

                // 2. Buat tagihan pembayaran
                Pembayaran::updateOrCreate(
                    ['idTawar' => $penawaran->idTawar],
                    [
                        'no_pesanan'       => $no_pesanan,
                        'TotalHargaBarang' => $totalHargaBarang,
                        'BiayaLayanan'     => $biayaLayanan,
                        'BiayaKurir'       => $biayaKurir,
                        'TotalBayar'       => $totalBayar,
                        'WaktuKedaluarsa'  => $acceptedAt->copy()->addHour(),
                        'StatusPembayaran' => 'Belum Dibayar'
                    ]
                );

                // 3. Buat data pengiriman awal agar StatusPesanan bisa dilacak
                Pengiriman::updateOrCreate(
                    ['idTawar' => $penawaran->idTawar],
                    [
                        'StatusPesanan' => 'Menunggu Pembayaran'
                    ]
                );

                // 4. FITUR ANTI DOUBLE-BOOKING: Otomatis batalkan penawaran lain dari PETANI INI untuk JENIS TANAMAN YANG SAMA yang masih Pending
                Penawaran::where('idPetani', $penawaran->idPetani)
                        ->where('idTawar', '!=', $id)
                        ->where('Status', 'Pending')
                        ->whereHas('permintaan', function ($query) use ($permintaan) {
                            $query->where('komoditas_id', $permintaan->komoditas_id);
                        })
                        ->update([
                            'Status' => 'Tidak Setuju',
                            'Catatan' => 'Dibatalkan otomatis oleh sistem: Stok panen ' . ($permintaan->komoditas->namatanaman ?? 'tanaman ini') . ' sudah dialokasikan ke pesanan lain yang disetujui.'
                        ]);

                // 5. Cek apakah volume permintaan pembeli sudah terpenuhi
                $totalVolumeTerkumpul = Penawaran::where('idMinta', $penawaran->idMinta)
                                                ->where('Status', 'Setuju')->sum('JumlahTawar');

                if ($totalVolumeTerkumpul >= $permintaan->JumlahDibutuhkan) {
                    $permintaan->update(['Status' => 'Selesai']);
                    Penawaran::where('idMinta', $penawaran->idMinta)
                            ->where('Status', 'Pending')->update(['Status' => 'Tidak Setuju']);
                }

                app(\App\Services\NotifikasiService::class)->permintaanDisetujui($penawaran, $no_pesanan);

                return redirect()
                    ->route('permintaan.penawaran', $penawaran->idMinta)
                    ->with('success', 'Penawaran berhasil disetujui. Batas waktu pembayaran satu jam sudah dimulai. Jika lewat, penawaran akan hangus.');
            });
        } else {
            // Untuk status selain 'Setuju' (misal 'Tidak Setuju' / tolak manual)
            $penawaran = Penawaran::with(['petani.profile', 'permintaan.user.profile'])->findOrFail($id);

            if ((int) ($penawaran->permintaan?->user_id) !== (int) auth()->id()) {
                abort(403, 'Anda tidak berhak mengubah status penawaran ini.');
            }

            if (!$penawaran->petani?->hasSameProvinceWith($penawaran->permintaan?->user)) {
                return back()->with('error', 'Transaksi hanya dapat dilakukan dengan petani di provinsi yang sama.');
            }

            $penawaran->Status = $request->status;
            $penawaran->save();

            if ($penawaran->Status === 'Tidak Setuju') {
                app(\App\Services\NotifikasiService::class)->permintaanDitolak($penawaran);
            }

            return back()->with('success', 'Status penawaran berhasil diperbarui.');
        }
    }

    // ==========================================
    // METHOD PROFIL PETANI (SUDAH DISINKRONKAN)
    // ==========================================
    public function showPetani($id)
    {
        $pembeliUser = auth()->user()->loadMissing('profile');

        // 1. Cari user petani menggunakan relasi profile universal
        $petaniUser = User::with([
            'profile.province',
            'profile.regency',
            'profile.district',
            'profile.village',
        ])->findOrFail($id);

        // 2. Ambil data profil petaninya
        $petani = $petaniUser->profile;

        if (!$petani) {
            return back()->with('error', 'Petani ini belum melengkapi data profilnya.');
        }

        if (!$pembeliUser->hasSameProvinceWith($petaniUser)) {
            return redirect()->route('pembeli')
                ->with('error', 'Profil petani tidak dapat ditampilkan karena berada di luar provinsi Anda.');
        }

        $petani->setRelation('user', $petaniUser);

        // 3. FIX: StatusPesanan sekarang mengacu ke tabel pengirimans agar sinkron dengan sisi petani
        $totalKontrak = Pengiriman::whereIn('StatusPesanan', ['Pesanan Selesai', 'Selesai'])
            ->whereHas('penawaran', function ($query) use ($id) {
                $query->where('idPetani', $id);
            })->count();

        // 4. FIX: Ulasan sekarang terhubung langsung ke penawaran (tanpa lewat pembayaran)
        $rataRataRating = Ulasan::whereHas('penawaran', function ($query) use ($id) {
            $query->where('idPetani', $id); 
        })->avg('Rating');
        $rataRataRating = $rataRataRating ? round($rataRataRating, 1) : 0;

        $totalUlasan = Ulasan::whereHas('penawaran', function ($query) use ($id) {
            $query->where('idPetani', $id);
        })->count();

        // 5. FIX: Menyesuaikan rantai relasi untuk daftar rincian ulasan
        $daftarUlasan = Ulasan::with('penawaran.permintaan.user.profile')
            ->whereHas('penawaran', function ($query) use ($id) {
                $query->where('idPetani', $id); 
            })->latest()->get();

        // 6. Kirim data ke view
        return view('pembeli.infopetani', compact(
            'petani', 
            'totalKontrak', 
            'rataRataRating', 
            'totalUlasan',
            'daftarUlasan'
        ));
    }
    
}
